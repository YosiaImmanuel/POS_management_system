<?php

namespace App\Services;

use App\Models\ConfigDistribution;
use App\Models\ConfigDistributionOutlet;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\OutletSetting;
use Illuminate\Support\Facades\DB;

/**
 * PRD-02 BR-HQ-05/06: Distribusi konfigurasi pusat ke kelompok outlet.
 *
 * Jenis yang didukung (fase ini):
 * - TAX_SERVICE : update tax_rate & service_charge_rate outlet (+ sinkron outlet_settings).
 * - CATALOG     : sinkron outlet_products (register produk aktif, reset custom_price, set availability).
 */
class ConfigDistributionService
{
    /**
     * Terapkan satu distribusi ke seluruh outlet target.
     * Dipanggil setelah ConfigDistribution dibuat (status PENDING).
     */
    public function apply(ConfigDistribution $distribution): void
    {
        $distribution->update(['status' => 'IN_PROGRESS']);

        $outletIds = $distribution->outletGroup->outlets()->pluck('outlets.id');

        foreach ($outletIds as $outletId) {
            $row = ConfigDistributionOutlet::firstOrCreate(
                ['config_distribution_id' => $distribution->id, 'outlet_id' => $outletId],
                ['status' => 'PENDING']
            );

            if ($row->status === 'APPLIED') {
                continue;
            }

            try {
                DB::transaction(function () use ($distribution, $outletId) {
                    match ($distribution->config_type) {
                        'TAX_SERVICE' => $this->applyTaxService($distribution, $outletId),
                        'CATALOG' => $this->applyCatalog($distribution, $outletId),
                        default => throw new \RuntimeException("Tipe konfigurasi tidak dikenal: {$distribution->config_type}"),
                    };
                });

                $row->update(['status' => 'APPLIED', 'applied_at' => now(), 'error_message' => null]);
            } catch (\Throwable $e) {
                $row->update(['status' => 'FAILED', 'error_message' => $e->getMessage()]);
            }
        }

        $allApplied = ! $distribution->outletStatuses()->where('status', '!=', 'APPLIED')->exists();
        $distribution->update([
            'status' => $allApplied ? 'COMPLETED' : 'FAILED',
            'distributed_at' => now(),
        ]);
    }

    private function applyTaxService(ConfigDistribution $distribution, int $outletId): void
    {
        $payload = $distribution->payload;
        $outlet  = Outlet::findOrFail($outletId);

        $updates = [];
        if (isset($payload['tax_rate'])) {
            $updates['tax_rate'] = $payload['tax_rate'];
        }
        if (isset($payload['service_charge_rate'])) {
            $updates['service_charge_rate'] = $payload['service_charge_rate'];
        }
        if ($updates) {
            $outlet->update($updates);
        }

        // Sinkron outlet_settings agar konsisten dengan kolom outlets.
        foreach (['tax_rate', 'service_charge_rate'] as $key) {
            if (isset($payload[$key])) {
                OutletSetting::updateOrCreate(
                    ['outlet_id' => $outletId, 'setting_key' => $key],
                    ['setting_value' => ['value' => $payload[$key]]]
                );
            }
        }
    }

    private function applyCatalog(ConfigDistribution $distribution, int $outletId): void
    {
        $payload = $distribution->payload;
        $outlet  = Outlet::findOrFail($outletId);

        // 1) Daftarkan produk yang memang milik outlet ini: katalog bersama
        //    (brand_id NULL) + katalog brand outlet. Outlet retail tidak mewarisi
        //    katalog F&B — produk ditautkan manual lewat ketersediaan per outlet.
        $products = $outlet->business_type === 'RETAIL'
            ? collect()
            : \App\Models\Product::where('organization_id', $outlet->organization_id)
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('brand_id')->orWhere('brand_id', $outlet->brand_id))
                ->pluck('id');

        foreach ($products as $productId) {
            OutletProduct::firstOrCreate(
                ['outlet_id' => $outletId, 'product_id' => $productId],
                ['is_available' => true, 'is_featured' => false]
            );
        }

        // 2) Opsional: reset custom_price ke null (kembali ke harga master).
        if (! empty($payload['reset_custom_price'])) {
            OutletProduct::where('outlet_id', $outletId)->update(['custom_price' => null]);
        }

        // 3) Opsional: set availability produk tertentu.
        if (! empty($payload['set_availability']) && is_array($payload['set_availability'])) {
            foreach ($payload['set_availability'] as $item) {
                OutletProduct::where('outlet_id', $outletId)
                    ->where('product_id', $item['product_id'])
                    ->update(['is_available' => (bool) ($item['is_available'] ?? true)]);
            }
        }
    }
}
