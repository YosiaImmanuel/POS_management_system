<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sinkronisasi batch dengan stok agregat:
 * setiap pengurangan stok (bukan hanya penjualan) harus ikut memotong batch
 * dengan urutan FEFO, supaya qty batch tidak pernah melebihi stok fisik.
 */
class BatchSyncTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Warehouse $warehouse;

    private Product $product;

    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create(['name' => 'PT Batch Sync', 'code' => 'PBS', 'is_active' => true]);

        $this->warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => null,
            'code'            => 'WH-PBS',
            'name'            => 'Gudang PBS',
            'type'            => 'CENTRAL',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Teh Botol 250ml',
            'sku'             => 'TB-PBS-1',
            'type'            => 'STANDARD',
            'unit'            => 'botol',
            'base_price'      => 5000,
            'base_cost'       => 3000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        Stock::create([
            'warehouse_id'      => $this->warehouse->id,
            'product_id'        => $this->product->id,
            'variant_id'        => null,
            'quantity'          => 10,
            'reserved_quantity' => 0,
            'min_stock_alert'   => 0,
        ]);

        // Dua batch: A kedaluwarsa lebih dulu, B belakangan.
        $this->batch('TB-A', '2027-01-31', 5);
        $this->batch('TB-B', '2027-06-30', 5);

        $this->inventory = app(InventoryService::class);
    }

    public function test_purchase_return_deducts_batches_fefo(): void
    {
        $this->inventory->mutateStock(
            warehouseId:    $this->warehouse->id,
            productId:      $this->product->id,
            variantId:      null,
            type:           'WASTE',
            quantityChange: -7,
            costPerUnit:    3000,
            notes:          'Retur pemasok',
        );

        $this->assertSame(0.0, $this->batchQty('TB-A'));
        $this->assertSame(3.0, $this->batchQty('TB-B'));
        $this->assertSame(3.0, $this->stock());
        $this->assertSame($this->stock(), $this->totalBatchQty());
    }

    public function test_negative_adjustment_deducts_batches_fefo(): void
    {
        $this->inventory->mutateStock(
            warehouseId:    $this->warehouse->id,
            productId:      $this->product->id,
            variantId:      null,
            type:           'ADJUSTMENT',
            quantityChange: -2,
            costPerUnit:    3000,
        );

        $this->assertSame(3.0, $this->batchQty('TB-A'));
        $this->assertSame(5.0, $this->batchQty('TB-B'));
        $this->assertSame(8.0, $this->stock());
    }

    public function test_sale_does_not_deduct_batches_twice(): void
    {
        $this->inventory->deductForSale($this->warehouse->id, [
            [
                'product_id' => $this->product->id,
                'variant_id' => null,
                'quantity'   => 7,
                'cost_price' => 3000,
            ],
        ], 1);

        // Batch A habis (5), sisa 2 diambil dari batch B → B = 3, bukan 0.
        $this->assertSame(0.0, $this->batchQty('TB-A'));
        $this->assertSame(3.0, $this->batchQty('TB-B'));
        $this->assertSame(3.0, $this->stock());
    }

    public function test_positive_movement_does_not_create_batch(): void
    {
        $this->inventory->mutateStock(
            warehouseId:    $this->warehouse->id,
            productId:      $this->product->id,
            variantId:      null,
            type:           'RETURN',
            quantityChange: 5,
            costPerUnit:    3000,
            notes:          'Retur pemasok ditolak',
        );

        $this->assertSame(2, ProductBatch::count());
        $this->assertSame(15.0, $this->stock());
        $this->assertSame(10.0, $this->totalBatchQty());
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function batch(string $number, string $expiry, float $quantity): void
    {
        ProductBatch::create([
            'warehouse_id'  => $this->warehouse->id,
            'product_id'    => $this->product->id,
            'variant_id'    => null,
            'batch_number'  => $number,
            'expiry_date'   => $expiry,
            'quantity'      => $quantity,
            'cost_per_unit' => 3000,
        ]);
    }

    private function batchQty(string $number): float
    {
        return (float) ProductBatch::where('batch_number', $number)->value('quantity');
    }

    private function totalBatchQty(): float
    {
        return (float) ProductBatch::where('product_id', $this->product->id)->sum('quantity');
    }

    private function stock(): float
    {
        return (float) Stock::where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }
}
