<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TableService
{
    public function __construct(
        private OrderCalculationService $calculation
    ) {}

    /**
     * Mark a table as occupied by an order.
     */
    public function occupyForOrder(DiningTable $table, Order $order): DiningTable
    {
        $table->update([
            'status'           => 'OCCUPIED',
            'current_order_id' => $order->id,
        ]);

        return $table->fresh();
    }

    /**
     * Release the table linked to an order (after payment or void).
     * Returns the released table or null if none linked.
     */
    public function releaseByOrder(Order $order): ?DiningTable
    {
        if (!$order->dining_table_id) {
            return null;
        }

        $table = DiningTable::find($order->dining_table_id);

        if ($table && $table->current_order_id === $order->id) {
            $table->update([
                'status'           => 'AVAILABLE',
                'current_order_id' => null,
            ]);

            return $table->fresh();
        }

        return null;
    }

    /**
     * Move an order from its current table to another table.
     */
    public function moveOrder(Order $order, DiningTable $target): DiningTable
    {
        return DB::transaction(function () use ($order, $target) {
            if ($target->current_order_id !== null || !in_array($target->status, ['AVAILABLE', 'RESERVED'])) {
                throw ValidationException::withMessages([
                    'target_table_id' => 'Meja tujuan sedang tidak tersedia.',
                ]);
            }

            $current = $order->dining_table_id ? DiningTable::find($order->dining_table_id) : null;

            if ($current && $current->current_order_id === $order->id) {
                $current->update(['status' => 'AVAILABLE', 'current_order_id' => null]);
            }

            $order->update([
                'dining_table_id'  => $target->id,
                'table_identifier' => $target->table_number,
            ]);

            $target->update([
                'status'           => 'OCCUPIED',
                'current_order_id' => $order->id,
            ]);

            return $target->fresh();
        });
    }

    /**
     * Merge source order into target order: move all ACTIVE items,
     * cancel source, re-point its KDS tickets, recalculate target totals,
     * and release the source order's table.
     */
    public function mergeOrders(Order $target, Order $source): Order
    {
        if ($target->id === $source->id) {
            throw ValidationException::withMessages(['source_order_id' => 'Tidak dapat menggabungkan order dengan dirinya sendiri.']);
        }

        if ($target->status !== 'OPEN' || $source->status !== 'OPEN') {
            throw ValidationException::withMessages(['orders' => 'Kedua order harus berstatus OPEN untuk digabungkan.']);
        }

        return DB::transaction(function () use ($target, $source) {
            OrderItem::where('order_id', $source->id)
                ->where('status', 'ACTIVE')
                ->update(['order_id' => $target->id]);

            $source->update([
                'status' => 'CANCELLED',
                'notes'  => trim(($source->notes ? $source->notes . ' ' : '') . "Digabung ke {$target->order_number}"),
            ]);

            $source->kdsTickets()->update(['order_id' => $target->id]);

            $this->releaseByOrder($source);

            $this->recalculateTotals($target);

            return $target->fresh(['items.modifiers']);
        });
    }

    /**
     * Staff-manual status change. OCCUPIED is lifecycle-managed, not manual.
     */
    public function setManualStatus(DiningTable $table, string $status): DiningTable
    {
        if ($status === 'OCCUPIED') {
            throw ValidationException::withMessages([
                'status' => 'Status OCCUPIED hanya dapat diatur oleh sistem saat ada pesanan.',
            ]);
        }

        if ($status === 'AVAILABLE' && $table->current_order_id !== null) {
            throw ValidationException::withMessages([
                'status' => 'Meja masih memiliki pesanan aktif. Selesaikan pembayaran terlebih dahulu.',
            ]);
        }

        $table->update(['status' => $status]);

        return $table->fresh();
    }

    /**
     * Recalculate order totals after items change (merge).
     * Follows the splitOrder recalculation pattern.
     */
    private function recalculateTotals(Order $order): void
    {
        $outletSettings = \App\Models\OutletSetting::where('outlet_id', $order->outlet_id)->first();
        $settingsArr    = $outletSettings ? $outletSettings->toArray() : [];

        $freshItems = OrderItem::with('modifiers')->where('order_id', $order->id)->where('status', 'ACTIVE')->get();
        $itemsData = $freshItems->map(fn (OrderItem $item) => [
            'product_id'      => $item->product_id,
            'variant_id'      => $item->variant_id,
            'quantity'        => $item->quantity,
            'unit_price'      => $item->unit_price,
            'discount_amount' => $item->discount_amount,
            'modifiers'       => $item->modifiers->map(fn ($m) => [
                'modifier_option_id' => $m->modifier_option_id,
                'name'               => $m->name,
                'price'              => $m->price,
            ])->toArray(),
        ])->toArray();

        // Order-level discount = stored discount_amount minus per-item discounts
        $itemDiscountTotal = $freshItems->sum(fn ($i) => (float) $i->discount_amount);
        $manualDiscount    = max(0, (float) $order->discount_amount - $itemDiscountTotal);

        $totals = $this->calculation->calculate($itemsData, $settingsArr, $manualDiscount);

        $order->update([
            'subtotal'              => $totals['subtotal'],
            'tax_amount'            => $totals['tax_amount'],
            'service_charge_amount' => $totals['service_charge_amount'],
            'rounding_amount'       => $totals['rounding_amount'],
            'total_amount'          => $totals['total_amount'],
        ]);
    }
}
