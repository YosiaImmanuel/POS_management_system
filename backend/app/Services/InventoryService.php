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
        ?int   $creatorId = null
    ): StockMovement {
        return DB::transaction(function () use (
            $warehouseId, $productId, $variantId, $type,
            $quantityChange, $costPerUnit, $notes, $referenceType, $referenceId, $creatorId
        ) {
            // Lock the row for update to prevent race conditions
            $stock = Stock::lockForUpdate()->firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $productId, 'variant_id' => $variantId],
                ['quantity' => 0, 'reserved_quantity' => 0, 'min_stock_alert' => 0]
            );

            $before = (float) $stock->quantity;
            $after  = $before + $quantityChange;

            // Prevent negative stock if outlet setting is enabled
            if ($after < 0) {
                $outlet   = Warehouse::find($warehouseId)?->outlet;
                $settings = $outlet ? OutletSetting::where('outlet_id', $outlet->id)->first() : null;
                $preventNegative = $settings?->prevent_negative_stock ?? false;

                if ($preventNegative) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stok tidak mencukupi. Tersedia: {$before}, diminta: {$quantityChange}.",
                    ]);
                }
            }

            $stock->quantity = $after;
            $stock->save();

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

        // Produk tidak berbatch / batch habis → potong stok agregat seperti biasa
        if ($batches->isEmpty()) {
            $this->mutateStock(
                warehouseId:   $warehouseId,
                productId:     $productId,
                variantId:     $variantId,
                type:          'SALE',
                quantityChange: -$quantity,
                costPerUnit:   $costPerUnit,
                referenceType: 'App\Models\Order',
                referenceId:   $orderId,
            );

            return;
        }

        $remaining = $quantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min((float) $batch->quantity, $remaining);
            $batch->decrement('quantity', $take);
            $remaining -= $take;
        }

        // Sisa kekurangan (batch tidak menutup seluruh qty) → potong agregat
        if ($remaining > 0) {
            $this->mutateStock(
                warehouseId:   $warehouseId,
                productId:     $productId,
                variantId:     $variantId,
                type:          'SALE',
                quantityChange: -$remaining,
                costPerUnit:   $costPerUnit,
                referenceType: 'App\Models\Order',
                referenceId:   $orderId,
                notes:         'FEFO sisa tanpa batch',
            );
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
     * Process a stock transfer: DRAFT → REQUESTED → IN_TRANSIT → RECEIVED.
     * Stock is deducted from source on IN_TRANSIT and credited to destination on RECEIVED.
     */
    public function processTransfer(StockTransfer $transfer, string $action): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $action) {
            match ($action) {
                'send' => $this->sendTransfer($transfer),
                'receive' => $this->receiveTransfer($transfer),
                default => throw new \InvalidArgumentException("Unknown transfer action: {$action}"),
            };

            return $transfer->fresh(['items.product', 'fromWarehouse', 'toWarehouse']);
        });
    }

    private function sendTransfer(StockTransfer $transfer): void
    {
        if ($transfer->status !== 'REQUESTED') {
            throw ValidationException::withMessages(['status' => 'Transfer harus berstatus REQUESTED untuk dikirim.']);
        }

        foreach ($transfer->items as $item) {
            $this->mutateStock(
                warehouseId:    $transfer->from_warehouse_id,
                productId:      $item->product_id,
                variantId:      $item->variant_id,
                type:           'TRANSFER_OUT',
                quantityChange: -(float) $item->quantity_requested,
                referenceType:  'App\Models\StockTransfer',
                referenceId:    $transfer->id,
            );
        }

        $transfer->update([
            'status'      => 'IN_TRANSIT',
            'shipped_at'  => now(),
        ]);
    }

    private function receiveTransfer(StockTransfer $transfer): void
    {
        if ($transfer->status !== 'IN_TRANSIT') {
            throw ValidationException::withMessages(['status' => 'Transfer harus berstatus IN_TRANSIT untuk diterima.']);
        }

        foreach ($transfer->items as $item) {
            $this->mutateStock(
                warehouseId:    $transfer->to_warehouse_id,
                productId:      $item->product_id,
                variantId:      $item->variant_id,
                type:           'TRANSFER_IN',
                quantityChange: (float) $item->quantity_shipped,
                referenceType:  'App\Models\StockTransfer',
                referenceId:    $transfer->id,
            );
        }

        $transfer->update([
            'status'       => 'RECEIVED',
            'received_at'  => now(),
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
            ]);
        });
    }
}
