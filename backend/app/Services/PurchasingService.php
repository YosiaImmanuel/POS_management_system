<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\OutletSetting;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Stock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchasingService
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    /**
     * Generate nomor PO unik. Format: PO-{OUTLET_CODE}-{YYYYMMDD}-{SEQ}
     */
    public function generatePoNumber(string $outletCode): string
    {
        $date   = now()->format('Ymd');
        $prefix = "PO-{$outletCode}-{$date}";

        $latest = PurchaseOrder::where('po_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('po_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate nomor GRN unik. Format: GRN-{WAREHOUSE_CODE?}-{YYYYMMDD}-{SEQ}
     */
    public function generateGrnNumber(): string
    {
        $date   = now()->format('Ymd');
        $prefix = "GRN-{$date}";

        $latest = GoodsReceipt::where('grn_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('grn_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate nomor retur pemasok. Format: PR-{YYYYMMDD}-{SEQ}
     */
    public function generatePurchaseReturnNumber(): string
    {
        $date   = now()->format('Ymd');
        $prefix = "PR-{$date}";

        $latest = PurchaseReturn::where('return_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('return_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Submit / resubmit PO untuk persetujuan manajer.
     */
    public function submitForApproval(PurchaseOrder $po): PurchaseOrder
    {
        if (!in_array($po->status, ['DRAFT', 'SUBMITTED'])) {
            throw ValidationException::withMessages([
                'status' => "PO berstatus {$po->status} tidak dapat diajukan.",
            ]);
        }

        $po->update(['status' => 'SUBMITTED']);

        return $po->fresh(['items.product', 'supplier']);
    }

    /**
     * Setujui PO (manajer). Hanya SUBMITTED yang dapat disetujui.
     */
    public function approve(PurchaseOrder $po): PurchaseOrder
    {
        if ($po->status !== 'SUBMITTED') {
            throw ValidationException::withMessages([
                'status' => 'Hanya PO berstatus SUBMITTED yang dapat disetujui.',
            ]);
        }

        $po->update([
            'status'      => 'APPROVED',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return $po->fresh(['items.product', 'supplier', 'approver']);
    }

    /**
     * Batalkan PO. Dilarang bila sudah ada penerimaan barang.
     */
    public function cancel(PurchaseOrder $po): PurchaseOrder
    {
        if (in_array($po->status, ['PARTIALLY_RECEIVED', 'FULLY_RECEIVED'])) {
            throw ValidationException::withMessages([
                'status' => 'PO yang sudah/sedang diterima tidak dapat dibatalkan.',
            ]);
        }

        if ($po->goodsReceipts()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'PO sudah memiliki penerimaan barang.',
            ]);
        }

        $po->update(['status' => 'CANCELLED']);

        return $po->fresh();
    }

    /**
     * Proses penerimaan barang fisik (Goods Receipt / GRN):
     * - Tambah stok gudang via InventoryService (tipe PURCHASE)
     * - Catat batch & expiry (Modul 2.2: product_batches)
     * - Update quantity_received per PO item
     * - Auto status PO: PARTIALLY_RECEIVED / FULLY_RECEIVED
     * - Update HPP weighted average cost produk
     *
     * @param array $lines Setiap baris: [purchase_order_item_id, quantity_accepted, quantity_rejected, batch_number?, expiry_date?]
     */
    public function processGoodsReceipt(
        PurchaseOrder $po,
        string $deliveryOrderNumber,
        array $lines,
        string $notes = ''
    ): GoodsReceipt {
        if (!in_array($po->status, ['APPROVED', 'PARTIALLY_RECEIVED'])) {
            throw ValidationException::withMessages([
                'status' => "PO berstatus {$po->status} belum dapat menerima barang (harus APPROVED).",
            ]);
        }

        $poItems = PurchaseOrderItem::whereIn('id', collect($lines)->pluck('purchase_order_item_id'))
            ->where('purchase_order_id', $po->id)
            ->get()
            ->keyBy('id');

        if ($poItems->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'Tidak ada baris yang cocok dengan PO ini.',
            ]);
        }

        [$receipt, $receivedTotals] = DB::transaction(function () use ($po, $deliveryOrderNumber, $lines, $notes, $poItems) {
            // Validasi kuantitas tidak melebihi outstanding
            foreach ($lines as $line) {
                $item = $poItems->get($line['purchase_order_item_id']);
                if (!$item) {
                    continue;
                }

                $accepted = (float) ($line['quantity_accepted'] ?? 0);
                $outstanding = (float) $item->quantity_ordered - (float) $item->quantity_received;

                if ($accepted <= 0) {
                    continue;
                }

                if ($accepted - $outstanding > 0.0001) {
                    throw ValidationException::withMessages([
                        'lines' => "Kuantitas diterima ({$accepted}) melebihi sisa pesanan ({$outstanding}) untuk item #{$item->id}.",
                    ]);
                }
            }

            $receipt = GoodsReceipt::create([
                'purchase_order_id'     => $po->id,
                'warehouse_id'          => $po->warehouse_id,
                'grn_number'            => $this->generateGrnNumber(),
                'delivery_order_number' => $deliveryOrderNumber,
                'received_date'         => now()->toDateString(),
                'status'                => 'ACCEPTED',
                'notes'                 => $notes ?: null,
                'received_by'           => Auth::id(),
            ]);

            $receivedTotals = [];

            foreach ($lines as $line) {
                $item = $poItems->get($line['purchase_order_item_id']);
                if (!$item) {
                    continue;
                }

                $accepted = (float) ($line['quantity_accepted'] ?? 0);
                $rejected = (float) ($line['quantity_rejected'] ?? 0);

                if ($accepted <= 0 && $rejected <= 0) {
                    continue;
                }

                $receipt->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'quantity_accepted'      => $accepted,
                    'quantity_rejected'      => $rejected,
                    'batch_number'           => $line['batch_number'] ?? null,
                    'expiry_date'            => $line['expiry_date'] ?? null,
                ]);

                if ($accepted > 0) {
                    // Tambah stok gudang (tipe PURCHASE, selalu atomik di InventoryService)
                    $this->inventory->mutateStock(
                        warehouseId:    $po->warehouse_id,
                        productId:      $item->product_id,
                        variantId:      $item->variant_id,
                        type:           'PURCHASE',
                        quantityChange: $accepted,
                        costPerUnit:    (float) $item->unit_cost,
                        notes:          "GRN {$receipt->grn_number} — {$po->po_number}",
                        referenceType:  'App\\Models\\GoodsReceipt',
                        referenceId:    $receipt->id,
                    );

                    // Batch tracking (Modul 2.2): catat batch/expiry bila diisi
                    if (!empty($line['batch_number'])) {
                        ProductBatch::create([
                            'warehouse_id' => $po->warehouse_id,
                            'product_id'   => $item->product_id,
                            'variant_id'   => $item->variant_id,
                            'batch_number' => $line['batch_number'],
                            'expiry_date'  => $line['expiry_date'] ?? null,
                            'quantity'     => $accepted,
                            'cost_per_unit' => (float) $item->unit_cost,
                        ]);
                    }

                    $receivedTotals[$item->id] = ($receivedTotals[$item->id] ?? 0) + $accepted;

                    // Update HPP weighted average cost
                    $this->updateWeightedAverageCost($item, $accepted);
                }
            }

            // Update quantity_received per PO item + status PO
            $allFullyReceived = true;
            foreach ($poItems as $item) {
                $delta = $receivedTotals[$item->id] ?? 0;
                if ($delta > 0) {
                    $item->increment('quantity_received', $delta);
                }

                if ((float) $item->quantity_received + 0.0001 < (float) $item->quantity_ordered) {
                    $allFullyReceived = false;
                }
            }

            $po->update([
                'status' => $allFullyReceived ? 'FULLY_RECEIVED' : 'PARTIALLY_RECEIVED',
            ]);

            return [$receipt->fresh(['items.purchaseOrderItem.product']), $receivedTotals];
        });

        return $receipt;
    }

    /**
     * HPP weighted average cost:
     * new_cost = (old_qty * old_cost + received_qty * po_cost) / (old_qty + received_qty)
     */
    private function updateWeightedAverageCost(PurchaseOrderItem $poItem, float $receivedQty): void
    {
        $product = Product::find($poItem->product_id);
        if (!$product) {
            return;
        }

        $existingQty = Stock::where('warehouse_id', $poItem->purchaseOrder->warehouse_id)
            ->where('product_id', $poItem->product_id)
            ->when($poItem->variant_id, fn ($q) => $q->where('variant_id', $poItem->variant_id))
            ->value('quantity') ?? 0;

        $oldQty  = max(0, (float) $existingQty - $receivedQty); // stok sebelum penerimaan ini
        $oldCost = (float) ($product->base_cost ?? 0);
        $newCost = (float) $poItem->unit_cost;

        $totalQty = $oldQty + $receivedQty;
        if ($totalQty <= 0) {
            return;
        }

        $wac = (($oldQty * $oldCost) + ($receivedQty * $newCost)) / $totalQty;
        $product->update(['base_cost' => round($wac, 2)]);
    }

    /**
     * Buat retur ke pemasok: kuantitas dikeluarkan dari stok (tipe PURCHASE negatif
     * tidak diperkenankan di kartu stok, gunakan WASTE dengan notes retur supplier
     * agar jejak audit tetap jelas) dan status dikembalikan ke PENDING.
     *
     * @param array $lines Setiap baris: [product_id, variant_id?, quantity, unit_cost]
     */
    public function createPurchaseReturn(
        int $organizationId,
        int $supplierId,
        ?int $goodsReceiptId,
        array $lines,
        string $reason = ''
    ): PurchaseReturn {
        if (empty($lines)) {
            throw ValidationException::withMessages(['lines' => 'Minimal satu item retur.']);
        }

        $warehouseId = $goodsReceiptId
            ? GoodsReceipt::findOrFail($goodsReceiptId)->warehouse_id
            : null;

        return DB::transaction(function () use ($organizationId, $supplierId, $goodsReceiptId, $lines, $reason, $warehouseId) {
            $total = 0;

            $return = PurchaseReturn::create([
                'organization_id'  => $organizationId,
                'supplier_id'      => $supplierId,
                'goods_receipt_id' => $goodsReceiptId,
                'return_number'    => $this->generatePurchaseReturnNumber(),
                'total_amount'     => 0,
                'reason'           => $reason ?: null,
                'status'           => 'PENDING',
                'created_by'       => Auth::id(),
            ]);

            foreach ($lines as $line) {
                $qty  = (float) $line['quantity'];
                $cost = (float) ($line['unit_cost'] ?? 0);

                if ($qty <= 0) {
                    continue;
                }

                $return->items()->create([
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'] ?? null,
                    'quantity'   => $qty,
                    'unit_cost'  => $cost,
                ]);

                $total += $qty * $cost;

                // Kurangi stok (barang keluar ke pemasok)
                if ($warehouseId) {
                    $this->inventory->mutateStock(
                        warehouseId:    $warehouseId,
                        productId:      $line['product_id'],
                        variantId:      $line['variant_id'] ?? null,
                        type:           'WASTE',
                        quantityChange: -$qty,
                        costPerUnit:    $cost,
                        notes:          "Retur pemasok {$return->return_number}" . ($reason ? ": {$reason}" : ''),
                        referenceType:  'App\\Models\\PurchaseReturn',
                        referenceId:    $return->id,
                    );
                }
            }

            $return->update(['total_amount' => round($total, 2)]);

            return $return->fresh(['items.product', 'supplier']);
        });
    }
}
