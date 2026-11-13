<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\OutletSetting;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Stock;
use App\Models\User;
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
     * Buat retur ke pemasok: kuantitas dikeluarkan dari stok (tipe WASTE agar
     * jejak audit jelas) dan status dikembalikan ke PENDING.
     *
     * Retur wajib merujuk satu surat jalan (goods receipt) — FR-PUR-06 — karena
     * kuantitas yang boleh diretur dibatasi kuantitas yang benar-benar diterima
     * pada GR tersebut (FR-PUR-05 outstanding quantity).
     *
     * @param array $lines Setiap baris: [product_id, variant_id?, quantity, unit_cost]
     */
    public function createPurchaseReturn(
        int $organizationId,
        int $supplierId,
        int $goodsReceiptId,
        array $lines,
        string $reason = ''
    ): PurchaseReturn {
        if (empty($lines)) {
            throw ValidationException::withMessages(['lines' => 'Minimal satu item retur.']);
        }

        $warehouseId = GoodsReceipt::findOrFail($goodsReceiptId)->warehouse_id;

        $this->assertReturnableQuantity($goodsReceiptId, $lines);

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

            return $return->fresh(['items.product', 'supplier', 'approver:id,name']);
        });
    }

    /**
     * Batasi kuantitas retur pada kuantitas yang benar-benar diterima di GR
     * (FR-PUR-05/06). Retur yang ditolak pemasok mengembalikan barang ke gudang,
     * sehingga kuotanya dibebaskan lagi.
     *
     * @param array $lines Setiap baris: [product_id, variant_id?, quantity, unit_cost]
     */
    private function assertReturnableQuantity(int $goodsReceiptId, array $lines): void
    {
        $requested = [];

        foreach ($lines as $line) {
            $qty = (float) $line['quantity'];
            if ($qty <= 0) {
                continue;
            }

            $key = $line['product_id'] . ':' . ($line['variant_id'] ?? 0);
            $requested[$key] = ($requested[$key] ?? 0) + $qty;
        }

        foreach ($requested as $key => $qty) {
            [$productId, $variantId] = array_map('intval', explode(':', $key));
            $variantId = $variantId ?: null;

            $received = (float) GoodsReceiptItem::where('goods_receipt_id', $goodsReceiptId)
                ->whereHas('purchaseOrderItem', function ($query) use ($productId, $variantId) {
                    $query->where('product_id', $productId);

                    $variantId === null
                        ? $query->whereNull('variant_id')
                        : $query->where('variant_id', $variantId);
                })
                ->sum('quantity_accepted');

            $alreadyReturned = (float) PurchaseReturnItem::where('product_id', $productId)
                ->when(
                    $variantId === null,
                    fn ($query) => $query->whereNull('variant_id'),
                    fn ($query) => $query->where('variant_id', $variantId),
                )
                ->whereHas('purchaseReturn', fn ($query) => $query
                    ->where('goods_receipt_id', $goodsReceiptId)
                    ->where('status', '!=', 'REJECTED'))
                ->sum('quantity');

            $returnable = max(0, $received - $alreadyReturned);

            if ($qty - $returnable > 0.0001) {
                throw ValidationException::withMessages([
                    'lines' => "Kuantitas retur melebihi jumlah diterima untuk produk #{$productId} (sisa yang dapat diretur: {$returnable}).",
                ]);
            }
        }
    }

    /**
     * Ubah status retur pemasok dengan transisi yang dijaga. Saat retur ditolak
     * pemasok, barang kembali ke gudang sehingga stok yang dipotong saat retur
     * dibuat harus dipulihkan (kompensasi mutasi WASTE saat pembuatan).
     */
    public function updateReturnStatus(PurchaseReturn $return, string $status, User $actor): PurchaseReturn
    {
        $allowed = [
            'PENDING' => ['SHIPPED', 'REJECTED'],
            'SHIPPED' => ['REFUNDED', 'REJECTED'],
        ];

        if (! in_array($status, $allowed[$return->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => "Status retur {$return->status} tidak dapat diubah menjadi {$status}.",
            ]);
        }

        // PRD-14 FR-PUR-09 + PRD-16 BRU-17: barang keluar gudang lewat retur
        // bernilai besar wajib disetujui pemegang purchasing:approve yang bukan
        // pembuat retur (anti self-approval).
        $needsApproval = $status === 'SHIPPED' && $return->requiresApproval();

        if ($needsApproval) {
            if (! $actor->hasPermission('purchasing:approve')) {
                throw ValidationException::withMessages([
                    'status' => 'Retur senilai ' . number_format((float) $return->total_amount, 0, ',', '.')
                        . ' memerlukan persetujuan Brand Manager / Finance Head sebelum barang dikirim.',
                ]);
            }

            if ((int) $return->created_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'status' => 'Anda tidak dapat menyetujui retur yang Anda buat sendiri.',
                ]);
            }
        } elseif (! $actor->hasPermission('purchasing:manage')) {
            // Approver tidak otomatis boleh mengirim/menolak retur bernilai kecil.
            throw ValidationException::withMessages([
                'status' => 'Hanya pengelola pembelian yang dapat mengubah status retur ini.',
            ]);
        }

        return DB::transaction(function () use ($return, $status, $actor, $needsApproval) {
            $attributes = ['status' => $status];

            if ($needsApproval) {
                $attributes['approved_by'] = $actor->id;
                $attributes['approved_at'] = now();
            }

            $return->update($attributes);

            if ($status === 'REJECTED') {
                $warehouseId = $return->goodsReceipt?->warehouse_id;

                if (! $warehouseId) {
                    throw ValidationException::withMessages([
                        'status' => 'Surat jalan retur tidak ditemukan; stok tidak dapat dipulihkan.',
                    ]);
                }

                foreach ($return->items as $item) {
                    $this->inventory->mutateStock(
                        warehouseId:    $warehouseId,
                        productId:      $item->product_id,
                        variantId:      $item->variant_id,
                        type:           'RETURN',
                        quantityChange: (float) $item->quantity,
                        costPerUnit:    (float) $item->unit_cost,
                        notes:          "Retur pemasok {$return->return_number} ditolak, stok dikembalikan",
                        referenceType:  'App\\Models\\PurchaseReturn',
                        referenceId:    $return->id,
                    );
                }
            }

            return $return->fresh(['items.product', 'supplier', 'approver:id,name']);
        });
    }
}
