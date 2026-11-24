<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\OutletSetting;
use App\Models\ProductBatch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        private RecipeService $recipes,
    ) {}

    /**
     * Atomically mutate stock and record the movement.
     * All stock changes MUST go through this method.
     */
    public function mutateStock(
        int    $warehouseId,
        int    $productId,
        ?int   $variantId,
        string $type,
        float  $quantityChange,
        float  $costPerUnit = 0,
        string $notes = '',
        ?string $referenceType = null,
        ?int   $referenceId = null,
        ?int   $creatorId = null,
        // Penjualan sudah memotong batch sendiri di deductWithFefo; pemanggil itu
        // mengirim false agar batch tidak terpotong dua kali.
        bool   $syncBatches = true,
    ): StockMovement {
        return DB::transaction(function () use (
            $warehouseId, $productId, $variantId, $type,
            $quantityChange, $costPerUnit, $notes, $referenceType, $referenceId, $creatorId,
            $syncBatches
        ) {
            // Lock the row for update to prevent race conditions
            $stock = Stock::lockForUpdate()->firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $productId, 'variant_id' => $variantId],
                ['quantity' => 0, 'reserved_quantity' => 0, 'min_stock_alert' => 0]
            );

            $before = (float) $stock->quantity;
            $after  = $before + $quantityChange;

            // Cegah stok minus. Default aktif; bisa dimatikan per outlet lewat
            // setting prevent_negative_stock (FR-INV-11).
            if ($after < 0) {
                $warehouse = Warehouse::find($warehouseId);
                $outlet    = $warehouse?->outlet;
                $setting   = $outlet
                    ? OutletSetting::where('outlet_id', $outlet->id)
                        ->where('setting_key', 'prevent_negative_stock')
                        ->first()
                    : null;

                $preventNegative = $setting
                    ? (bool) data_get($setting->setting_value, 'value', true)
                    : true;

                if ($preventNegative) {
                    $productName   = Product::find($productId)?->name ?? "Produk #{$productId}";
                    $warehouseName = $warehouse?->name ?? "Gudang #{$warehouseId}";
                    $needed        = abs($quantityChange);

                    throw ValidationException::withMessages([
                        'quantity' => "Stok {$productName} di {$warehouseName} tidak mencukupi. Tersedia: {$before}, dibutuhkan: {$needed}.",
                    ]);
                }
            }

            $stock->quantity = $after;
            $stock->save();

            // Pengurangan stok wajib ikut mengurangi batch (FEFO) supaya qty
            // batch tidak pernah lebih besar dari stok fisik — retur pemasok,
            // penyesuaian, opname, dan transfer keluar sebelumnya hanya
            // mengubah stok agregat sehingga batch jadi basi.
            if ($syncBatches && $quantityChange < 0) {
                $this->consumeBatchesFefo($warehouseId, $productId, $variantId, abs($quantityChange));
            }

            return StockMovement::create([
                'warehouse_id'    => $warehouseId,
                'product_id'      => $productId,
                'variant_id'      => $variantId,
                'type'            => $type,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'quantity_change' => $quantityChange,
                'quantity_before' => $before,
                'quantity_after'  => $after,
                'cost_per_unit'   => $costPerUnit,
                'notes'           => $notes,
                'creator_id'      => $creatorId ?? Auth::id(),
            ]);
        });
    }

    /**
     * Deduct stock for a completed sale order.
     * Called within the order creation transaction.
     */
    public function deductForSale(int $warehouseId, array $orderItems, int $orderId): void
    {
        foreach ($orderItems as $item) {
            $product = Product::find($item['product_id']);
            if (!$product || !$product->is_track_stock) {
                continue;
            }

            // Recipe/BOM: deduct raw ingredients instead of the finished product
            $recipe = $this->recipes->resolveFor($item['product_id'], $item['variant_id'] ?? null);

            if ($recipe) {
                $portions = (float) $item['quantity'] / max((float) $recipe->yield_quantity, 0.001);

                foreach ($recipe->ingredients as $ingredient) {
                    $ingredientProduct = $ingredient->ingredientProduct;
                    if (!$ingredientProduct || !$ingredientProduct->is_track_stock) {
                        continue;
                    }

                    $this->mutateStock(
                        warehouseId:    $warehouseId,
                        productId:      $ingredient->ingredient_product_id,
                        variantId:      null,
                        type:           'SALE',
                        quantityChange: -($portions * (float) $ingredient->quantity * (1 + (float) $ingredient->waste_percentage / 100)),
                        costPerUnit:    (float) ($ingredientProduct->base_cost ?? 0),
                        notes:          "BOM: {$product->name}",
                        referenceType:  'App\Models\Order',
                        referenceId:    $orderId,
                    );
                }

                continue;
            }

            $this->deductWithFefo(
                warehouseId:   $warehouseId,
                productId:     $item['product_id'],
                variantId:     $item['variant_id'] ?? null,
                quantity:      (float) $item['quantity'],
                costPerUnit:   (float) ($item['cost_price'] ?? 0),
                orderId:       $orderId,
            );
        }
    }

    /**
     * Pengurangan stok dengan FEFO (First Expired, First Out) untuk produk
     * berbatch: batch dengan expiry terdekat dipotong lebih dulu. Sisa
     * kekurangan dialokasikan ke stok tanpa batch.
     */
    private function deductWithFefo(
        int    $warehouseId,
        int    $productId,
        ?int   $variantId,
        float  $quantity,
        float  $costPerUnit,
        int    $orderId,
    ): void {
        $batches = ProductBatch::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->where('quantity', '>', 0)
            ->when($variantId, fn ($q) => $q->where('variant_id', $variantId))
            ->orderByRaw('expiry_date IS NULL, expiry_date ASC')
            ->lockForUpdate()
            ->get();

        $remaining = $quantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min((float) $batch->quantity, $remaining);
            $batch->decrement('quantity', $take);
            $remaining -= $take;
        }

        // Stok agregat SELALU dipotong penuh: batch hanya sub-ledger alokasi
        // FEFO. Dulu stok agregat tidak ikut berkurang saat batch menutupi
        // seluruh qty, sehingga laporan stok dan batch saling bertentangan.
        $this->mutateStock(
            warehouseId:   $warehouseId,
            productId:     $productId,
            variantId:     $variantId,
            type:          'SALE',
            quantityChange: -$quantity,
            costPerUnit:   $costPerUnit,
            referenceType: 'App\Models\Order',
            referenceId:   $orderId,
            notes:         $remaining > 0 ? 'FEFO sisa tanpa batch' : '',
            syncBatches:   false,
        );
    }

    /**
     * Kurangi batch dengan urutan FEFO (expiry terdekat dulu) untuk pengurangan
     * stok non-penjualan. Qty batch dibatasi qty yang tersedia; sisa yang tidak
     * tertutup batch tetap dianggap stok tanpa batch.
     */
    private function consumeBatchesFefo(
        int   $warehouseId,
        int   $productId,
        ?int  $variantId,
        float $quantity,
    ): void {
        if ($quantity <= 0) {
            return;
        }

        $batches = ProductBatch::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->where('quantity', '>', 0)
            ->when(
                $variantId === null,
                fn ($q) => $q->whereNull('variant_id'),
                fn ($q) => $q->where('variant_id', $variantId),
            )
            ->orderByRaw('expiry_date IS NULL, expiry_date ASC')
            ->lockForUpdate()
            ->get();

        $remaining = $quantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min((float) $batch->quantity, $remaining);
            $batch->decrement('quantity', $take);
            $remaining -= $take;
        }
    }

    /**
     * Restore stock when an order or item is voided.
     */
    public function restoreForVoid(int $warehouseId, array $orderItems, int $orderId): void
    {
        foreach ($orderItems as $item) {
            $product = Product::find($item['product_id']);
            if (!$product || !$product->is_track_stock) {
                continue;
            }

            $this->mutateStock(
                warehouseId:   $warehouseId,
                productId:     $item['product_id'],
                variantId:     $item['variant_id'] ?? null,
                type:          'RETURN',
                quantityChange: (float) $item['quantity'],
                costPerUnit:   (float) ($item['cost_price'] ?? 0),
                referenceType: 'App\Models\Order',
                referenceId:   $orderId,
            );
        }
    }

    /**
     * Restore stock for a specific voided order item row.
     * Dipakai void item tunggal: mengembalikan kuantitas produk jadi
     * (BOM: pengurangan SALE hanya pernah menyentuh bahan baku → restore
     * dikunci ke produk jadi agar stok konsisten dengan kartu stok).
     */
    public function restoreForVoidItem(int $warehouseId, OrderItem $item, int $orderId): void
    {
        $product = Product::find($item->product_id);
        if (!$product || !$product->is_track_stock) {
            return;
        }

        $this->mutateStock(
            warehouseId:    $warehouseId,
            productId:      $item->product_id,
            variantId:      $item->variant_id,
            type:           'RETURN',
            quantityChange: (float) $item->quantity,
            costPerUnit:    (float) ($item->cost_price ?? 0),
            referenceType:  'App\Models\Order',
            referenceId:    $orderId,
            notes:          'Void item: ' . ($product->name ?? ''),
        );
    }

    /**
     * Process a stock transfer: REQUESTED (approved) → IN_TRANSIT → RECEIVED/REJECTED.
     * Stok keluar dari gudang asal saat shipment dan masuk ke gudang tujuan saat receiving.
     */
    public function processTransfer(StockTransfer $transfer, string $action, array $payload = []): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $action, $payload) {
            match ($action) {
                'send' => $this->sendTransfer($transfer),
                'receive' => $this->receiveTransfer(
                    $transfer,
                    $payload['items'] ?? [],
                    $payload['notes'] ?? null,
                ),
                default => throw new \InvalidArgumentException("Unknown transfer action: {$action}"),
            };

            return $transfer->fresh(['items.product', 'items.variant', 'fromWarehouse', 'toWarehouse', 'approver', 'receiver']);
        });
    }

    private function sendTransfer(StockTransfer $transfer): void
    {
        if ($transfer->status !== 'REQUESTED') {
            throw ValidationException::withMessages(['status' => 'Transfer harus berstatus REQUESTED untuk dikirim.']);
        }

        if (! $transfer->approved_at) {
            throw ValidationException::withMessages(['status' => 'Transfer harus disetujui sebelum dikirim.']);
        }

        foreach ($transfer->items as $item) {
            $stock = Stock::where('warehouse_id', $transfer->from_warehouse_id)
                ->where('product_id', $item->product_id)
                ->where('variant_id', $item->variant_id)
                ->first();

            $available = $stock
                ? (float) $stock->quantity - (float) $stock->reserved_quantity
                : 0.0;
            $requested = (float) $item->quantity_requested;

            if ($requested > $available) {
                throw ValidationException::withMessages([
                    'items' => "Stok tidak mencukupi untuk dikirim. Tersedia: {$available}, diminta: {$requested}.",
                ]);
            }

            $this->mutateStock(
                warehouseId:    $transfer->from_warehouse_id,
                productId:      $item->product_id,
                variantId:      $item->variant_id,
                type:           'TRANSFER_OUT',
                quantityChange: -$requested,
                referenceType:  'App\Models\StockTransfer',
                referenceId:    $transfer->id,
                notes:          "Pengiriman transfer {$transfer->transfer_number}",
            );

            $item->update(['quantity_shipped' => $requested]);
        }

        $transfer->update([
            'status'      => 'IN_TRANSIT',
            'shipped_by'  => Auth::id(),
            'shipped_at'  => now(),
        ]);
    }

    /**
     * Receiving full / partial / rejected.
     *
     * @param array<int, array{id:int, quantity_received:float, reason?:?string}> $receivedItems
     */
    private function receiveTransfer(StockTransfer $transfer, array $receivedItems, ?string $notes): void
    {
        if ($transfer->status !== 'IN_TRANSIT') {
            throw ValidationException::withMessages(['status' => 'Transfer harus berstatus IN_TRANSIT untuk diterima.']);
        }

        $expectedIds = $transfer->items->pluck('id')->sort()->values()->all();
        $providedIds = collect($receivedItems)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        if ($expectedIds !== $providedIds) {
            throw ValidationException::withMessages([
                'items' => 'Semua item transfer wajib dicantumkan saat penerimaan.',
            ]);
        }

        $inputs = collect($receivedItems)->keyBy('id');
        $allFull = true;
        $anyReceived = false;
        $discrepancyNotes = [];

        foreach ($transfer->items as $item) {
            $input    = $inputs->get($item->id);
            $received = $input ? (float) $input['quantity_received'] : 0.0;
            $shipped  = (float) $item->quantity_shipped;

            if ($received < 0 || $received > $shipped) {
                throw ValidationException::withMessages([
                    'items' => "Jumlah diterima harus antara 0 dan {$shipped}.",
                ]);
            }

            if ($received > 0) {
                $anyReceived = true;

                $this->mutateStock(
                    warehouseId:    $transfer->to_warehouse_id,
                    productId:      $item->product_id,
                    variantId:      $item->variant_id,
                    type:           'TRANSFER_IN',
                    quantityChange: $received,
                    referenceType:  'App\Models\StockTransfer',
                    referenceId:    $transfer->id,
                    notes:          "Penerimaan transfer {$transfer->transfer_number}",
                );
            }

            if ($received < $shipped) {
                $allFull = false;
                $reason = $input['reason'] ?? null;
                $discrepancyNotes[] = "Item #{$item->id}: dikirim {$shipped}, diterima {$received}"
                    . ($reason ? " ({$reason})" : '');
            }

            $item->update(['quantity_received' => $received]);
        }

        // Penerimaan ditolak seluruhnya: barang kembali ke stok gudang asal.
        if (! $anyReceived) {
            foreach ($transfer->items as $item) {
                $this->mutateStock(
                    warehouseId:    $transfer->from_warehouse_id,
                    productId:      $item->product_id,
                    variantId:      $item->variant_id,
                    type:           'RETURN',
                    quantityChange: (float) $item->quantity_shipped,
                    referenceType:  'App\Models\StockTransfer',
                    referenceId:    $transfer->id,
                    notes:          "Transfer {$transfer->transfer_number} ditolak penerimaannya",
                );
            }
        }

        $receivingStatus = ! $anyReceived ? 'REJECTED' : ($allFull ? 'FULL' : 'PARTIAL');
        $combinedNotes   = trim(implode("\n", array_filter([
            $notes,
            $discrepancyNotes ? "Selisih:\n" . implode("\n", $discrepancyNotes) : null,
        ])));

        $transfer->update([
            'status'           => $anyReceived ? 'RECEIVED' : 'REJECTED',
            'receiving_status' => $receivingStatus,
            'receiving_notes'  => $combinedNotes ?: null,
            'received_by'      => Auth::id(),
            'received_at'      => now(),
        ]);
    }

    /**
     * Apply approved stock opname adjustments to actual stock levels.
     */
    public function applyOpname(StockOpname $opname): void
    {
        if ($opname->status !== 'PENDING_APPROVAL') {
            throw ValidationException::withMessages(['status' => 'Opname harus berstatus PENDING_APPROVAL.']);
        }

        DB::transaction(function () use ($opname) {
            foreach ($opname->items as $item) {
                if ((float) $item->difference_quantity === 0.0) {
                    continue;
                }

                $this->mutateStock(
                    warehouseId:    $opname->warehouse_id,
                    productId:      $item->product_id,
                    variantId:      $item->variant_id,
                    type:           'OPNAME',
                    quantityChange: (float) $item->difference_quantity,
                    notes:          $item->reason,
                    referenceType:  'App\Models\StockOpname',
                    referenceId:    $opname->id,
                );
            }

            $opname->update([
                'status'      => 'APPROVED',
                'approved_by' => Auth::id(),
                'posted_at'   => now(),
            ]);
        });
    }
}
