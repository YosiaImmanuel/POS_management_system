<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OutletSetting;
use App\Models\Shift;
use Illuminate\Support\Str;

class OrderCalculationService
{
    /**
     * Normalisasi pengaturan outlet untuk kalkulasi:
     * - Rate diseragamkan dalam desimal (0.10 = 10%), karena outlet.tax_rate tersimpan dalam persen (10.00).
     * - Fallback ke kolom tax_rate/service_charge_rate di tabel outlets bila baris outlet_settings belum ada.
     */
    public static function settingsForOutlet(int $outletId): array
    {
        $settings = OutletSetting::where('outlet_id', $outletId)->get()->keyBy('setting_key');
        $outlet   = \App\Models\Outlet::find($outletId);

        $getRate = function (string $key, ?string $outletColumn) use ($settings, $outlet): float {
            $raw = $settings->has($key)
                ? data_get($settings->get($key)->setting_value, 'value')
                : ($outlet?->{$outletColumn} ?? 0);

            $rate = (float) $raw;
            // Normalisasi: nilai >= 1 dianggap persen (contoh 10.00 -> 0.10)
            if ($rate >= 1) {
                $rate = $rate / 100;
            }

            return $rate;
        };
        $getBool = function (string $key, bool $default = false) use ($settings): bool {
            if (!$settings->has($key)) {
                return $default;
            }

            return (bool) data_get($settings->get($key)->setting_value, 'value', $default);
        };

        return [
            'tax_rate'            => $getRate('tax_rate', 'tax_rate'),
            'service_charge_rate' => $getRate('service_charge_rate', 'service_charge_rate'),
            'tax_included'        => $getBool('tax_included', (bool) ($outlet->tax_included ?? false)),
            'prevent_negative_stock' => $getBool('prevent_negative_stock', false),
            'rounding_enabled'    => $getBool('rounding_enabled', true),
        ];
    }

    /**
     * Calculate all financial totals for an order.
     * Formula: (Subtotal - Discount) + Tax + Service Charge + Rounding = Total
     *
     * @param array $items  Each item: [product_id, variant_id, quantity, unit_price, discount_amount, modifiers[]]
     * @param array $outlet_settings
     * @param float $manualDiscountAmount  Global discount applied to the whole order
     * @return array Computed totals
     */
    public function calculate(array $items, array $outletSettings = [], float $manualDiscountAmount = 0): array
    {
        $taxRate           = (float) ($outletSettings['tax_rate'] ?? 0);       // desimal: 0.10 = 10%
        $serviceChargeRate = (float) ($outletSettings['service_charge_rate'] ?? 0); // desimal: 0.05 = 5%
        $taxIsInclusive    = (bool)  ($outletSettings['tax_included'] ?? false);

        $subtotal         = 0;
        $totalItemDiscount = 0;
        $computedItems    = [];

        foreach ($items as $item) {
            $qty           = (int) $item['quantity'];
            $unitPrice     = (float) $item['unit_price'];
            $itemDiscount  = (float) ($item['discount_amount'] ?? 0);
            $modifierTotal = 0;

            foreach ($item['modifiers'] ?? [] as $modifier) {
                $modifierTotal += (float) ($modifier['price'] ?? 0);
            }

            $effectiveUnitPrice = $unitPrice + $modifierTotal;
            $lineTotal          = ($effectiveUnitPrice * $qty) - $itemDiscount;

            $subtotal          += $lineTotal;
            $totalItemDiscount += $itemDiscount;

            $computedItems[] = array_merge($item, [
                'total_price' => $lineTotal,
            ]);
        }

        $discountableSubtotal = $subtotal - $manualDiscountAmount;
        $totalDiscount        = $totalItemDiscount + $manualDiscountAmount;

        if ($taxIsInclusive) {
            // Tax already embedded in price — extract it for display
            $taxAmount     = $discountableSubtotal - ($discountableSubtotal / (1 + $taxRate));
            $serviceCharge = ($discountableSubtotal - $taxAmount) * $serviceChargeRate;
        } else {
            $serviceCharge = $discountableSubtotal * $serviceChargeRate;
            $taxAmount     = ($discountableSubtotal + $serviceCharge) * $taxRate;
        }

        $preRounding = $discountableSubtotal + $serviceCharge + $taxAmount;

        // Round to nearest 100 (Indonesian Rupiah convention)
        $rounded        = round($preRounding / 100) * 100;
        $roundingAmount = $rounded - $preRounding;
        $totalAmount    = $rounded;

        return [
            'items'                  => $computedItems,
            'subtotal'               => round($subtotal, 2),
            'discount_amount'        => round($totalDiscount, 2),
            'tax_amount'             => round($taxAmount, 2),
            'service_charge_amount'  => round($serviceCharge, 2),
            'rounding_amount'        => round($roundingAmount, 2),
            'total_amount'           => round($totalAmount, 2),
        ];
    }

    /**
     * Generate a unique, human-readable order number.
     * Format: ORD-{OUTLET_CODE}-{YYYYMMDD}-{SEQUENCE}
     */
    public function generateOrderNumber(string $outletCode): string
    {
        $date   = now()->format('Ymd');
        $prefix = "ORD-{$outletCode}-{$date}";

        $latest = Order::where('order_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('order_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Check if an order with the given idempotency key already exists.
     * Returns the existing order or null.
     */
    public function findByIdempotencyKey(string $key): ?Order
    {
        return Order::where('idempotency_key', $key)->first();
    }

    /**
     * Recalculate an order's totals from its ACTIVE items (dipakai setelah
     * void item tunggal / split bill). Formula sama dengan calculate().
     *
     * Order-level discount yang dihitung ulang = diskon manual order dipastikan
     * tidak melebihi subtotal baru; diskon per item tetap terbawa dari items.
     */
    public function recalculateOrder(Order $order): void
    {
        $outletSettings = self::settingsForOutlet($order->outlet_id);

        $freshItems = OrderItem::with('modifiers')
            ->where('order_id', $order->id)
            ->where('status', 'ACTIVE')
            ->get();

        $itemsData = $freshItems->map(fn (OrderItem $item) => [
            'product_id'      => $item->product_id,
            'variant_id'      => $item->variant_id,
            'quantity'        => $item->quantity,
            'unit_price'      => (float) $item->unit_price,
            'discount_amount' => (float) $item->discount_amount,
            'modifiers'       => $item->modifiers->map(fn ($m) => [
                'modifier_option_id' => $m->modifier_option_id,
                'name'               => $m->name,
                'price'              => (float) $m->price,
            ])->toArray(),
        ])->toArray();

        // Diskon manual level order = order.discount_amount dikurangi total diskon per item
        $itemDiscountTotal = $freshItems->sum(fn ($i) => (float) $i->discount_amount);
        $manualDiscount    = max(0, (float) $order->discount_amount - $itemDiscountTotal);

        if (empty($itemsData)) {
            // Tidak ada item aktif: reset total menjadi nol (order tanpa item)
            $order->update([
                'subtotal'              => 0,
                'discount_amount'       => 0,
                'tax_amount'            => 0,
                'service_charge_amount' => 0,
                'rounding_amount'       => 0,
                'total_amount'          => 0,
            ]);

            return;
        }

        $totals = $this->calculate($itemsData, $outletSettings, $manualDiscount);

        $order->update([
            'subtotal'              => $totals['subtotal'],
            'discount_amount'       => $totals['discount_amount'],
            'tax_amount'            => $totals['tax_amount'],
            'service_charge_amount' => $totals['service_charge_amount'],
            'rounding_amount'       => $totals['rounding_amount'],
            'total_amount'          => $totals['total_amount'],
        ]);
    }

    /**
     * Update the expected ending cash of the shift after a payment.
     */
    public function updateShiftExpectedCash(Shift $shift, float $cashAmountPaid, float $cashChangeReturned): void
    {
        $netCash = $cashAmountPaid - $cashChangeReturned;
        $shift->increment('expected_ending_cash', $netCash);
    }
}
