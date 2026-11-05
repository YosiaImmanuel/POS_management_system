<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\OutletOverride;
use App\Models\OutletOverridePolicy;
use App\Models\OutletProduct;
use App\Models\OutletSetting;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PRD-02 BR-HQ-08/09: Monitoring override aktif + revert ke standar pusat.
 *
 * Alur PRD: HQ Define Override Area → Outlet Override → Check Allowed →
 * Save → Record Actor → HQ Review → Revert.
 */
class OverrideController extends Controller
{
    /**
     * Daftar override aktif beserta pelaku (untuk monitoring HQ).
     */
    public function activeOverrides(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = OutletOverride::with(['outlet', 'overriddenByUser'])
            ->where('organization_id', $user->organization_id)
            ->where('status', 'ACTIVE');

        // Role org-wide (HQ, brand, finance, auditor) melihat seluruh organisasi;
        // Regional Manager melihat regionnya; role outlet-scoped hanya outlet miliknya
        // (PRD-02 BR-HQ-08).
        if (! RoleScope::isOrgWide($user)) {
            $query->whereIn('outlet_id', RoleScope::manageableOutletIds($user));
        }

        $overrides = $query->orderByDesc('created_at')->get();

        return response()->json([
            'success' => true,
            'data' => $overrides,
        ]);
    }

    /**
     * Revert satu override ke nilai standar pusat (BR-HQ-09).
     * Nilai pusat diambil dari: kolom outlet (tax/service), outlet_settings,
     * atau base_price produk (custom_price).
     */
    public function revert(Request $request, int $id): JsonResponse
    {
        $override = OutletOverride::where('organization_id', $request->user()->organization_id)
            ->where('status', 'ACTIVE')
            ->findOrFail($id);

        $outlet = Outlet::findOrFail($override->outlet_id);

        // Kembalikan nilai berdasar config_key.
        switch ($override->config_key) {
            case 'tax_rate':
            case 'service_charge_rate':
                $central = $override->central_value;
                if ($central !== null) {
                    $outlet->update([$override->config_key => $central]);
                    OutletSetting::updateOrCreate(
                        ['outlet_id' => $outlet->id, 'setting_key' => $override->config_key],
                        ['setting_value' => ['value' => $central]]
                    );
                }
                break;

            case 'operating_hours':
                // operating_hours tidak punya "nilai pusat" tunggal; revert ke null (ikuti default).
                $outlet->update(['operating_hours' => null]);
                break;

            case 'custom_price':
                // custom_price tersimpan per outlet_product; central_value berisi product_id.
                $productId = (int) $override->central_value;
                if ($productId > 0) {
                    OutletProduct::where('outlet_id', $outlet->id)
                        ->where('product_id', $productId)
                        ->update(['custom_price' => null]);
                }
                break;
        }

        $override->update([
            'status' => 'REVERTED',
            'reverted_by' => $request->user()->id,
            'reverted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Override \"{$override->config_key}\" berhasil dikembalikan ke standar pusat.",
            'data' => $override->load(['outlet', 'overriddenByUser', 'revertedByUser']),
        ]);
    }

    /**
     * Cek apakah outlet boleh meng-override config_key tertentu.
     * Dipanggil dari OutletController::update / updateSettings / CatalogController::setOutletProductPrice.
     *
     * @return array{allowed: bool, message?: string, central_value?: mixed}
     */
    public static function checkAllowed(int $orgId, string $configKey): array
    {
        $policy = OutletOverridePolicy::where('organization_id', $orgId)
            ->where('config_key', $configKey)
            ->first();

        // Default: TIDAK diizinkan bila belum ada keputusan HQ.
        if (! $policy || ! $policy->is_allowed) {
            return [
                'allowed' => false,
                'message' => 'Konfigurasi ini tidak dapat diubah oleh outlet.',
            ];
        }

        return ['allowed' => true];
    }

    /**
     * Catat override aktif (panggil setelah perubahan berhasil disimpan).
     */
    public static function record(
        int $orgId,
        int $outletId,
        string $configKey,
        mixed $centralValue,
        mixed $overrideValue,
        ?int $userId,
    ): void {
        // Jika sudah ada override ACTIVE untuk key yang sama, perbarui nilainya.
        $existing = OutletOverride::where('outlet_id', $outletId)
            ->where('config_key', $configKey)
            ->where('status', 'ACTIVE')
            ->first();

        if ($existing) {
            $existing->update([
                'override_value' => is_scalar($overrideValue) ? (string) $overrideValue : json_encode($overrideValue),
                'overridden_by' => $userId,
            ]);

            return;
        }

        OutletOverride::create([
            'organization_id' => $orgId,
            'outlet_id' => $outletId,
            'config_key' => $configKey,
            'central_value' => $centralValue !== null
                ? (is_scalar($centralValue) ? (string) $centralValue : json_encode($centralValue))
                : null,
            'override_value' => is_scalar($overrideValue) ? (string) $overrideValue : json_encode($overrideValue),
            'overridden_by' => $userId,
            'status' => 'ACTIVE',
        ]);
    }
}
