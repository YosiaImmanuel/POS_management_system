<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\Region;
use App\Models\Role;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Retur pemasok (PRD-14 FR-PUR-05/06):
 * - kuantitas retur dibatasi kuantitas yang diterima pada surat jalan,
 * - retur yang ditolak pemasok mengembalikan stok yang sempat dipotong.
 */
class PurchaseReturnFlowTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outlet;

    private Warehouse $warehouse;

    private Product $product;

    private Supplier $supplier;

    private PurchaseOrder $po;

    private PurchaseOrderItem $poItem;

    private GoodsReceipt $receipt;

    private User $storeManager;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Retur Beli', 'code' => 'PRB', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand PRB', 'code' => 'BPRB', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region PRB', 'code' => 'RPRB']);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'PRB-1', 'name' => 'Outlet PRB', 'status' => 'ACTIVE',
        ]);

        $this->warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-PRB',
            'name'            => 'Gudang PRB',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Ayam Fillet',
            'sku'             => 'AYM-RT-1',
            'type'            => 'STANDARD',
            'unit'            => 'kg',
            'base_price'      => 45000,
            'base_cost'       => 30000,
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

        $this->supplier = Supplier::create([
            'organization_id' => $this->org->id,
            'code'            => 'SUP-PRB',
            'name'            => 'Supplier PRB',
            'is_active'       => true,
        ]);

        $this->storeManager = $this->makeUser('STORE_MANAGER', 'sm.returbeli@test.id');
        $this->token        = $this->login('sm.returbeli@test.id');

        $this->po = PurchaseOrder::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'warehouse_id'    => $this->warehouse->id,
            'supplier_id'     => $this->supplier->id,
            'po_number'       => 'PO-PRB-001',
            'order_date'      => now()->toDateString(),
            'status'          => 'APPROVED',
            'created_by'      => $this->storeManager->id,
        ]);

        $this->poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $this->po->id,
            'product_id'        => $this->product->id,
            'quantity_ordered'  => 5,
            'quantity_received' => 5,
            'unit_cost'         => 30000,
            'total_cost'        => 150000,
        ]);

        // Surat jalan: hanya 5 kg yang benar-benar diterima.
        $this->receipt = GoodsReceipt::create([
            'purchase_order_id'     => $this->po->id,
            'warehouse_id'          => $this->warehouse->id,
            'grn_number'            => 'GRN-PRB-001',
            'delivery_order_number' => 'SJ-PRB-001',
            'received_date'         => now()->toDateString(),
            'status'                => 'ACCEPTED',
            'received_by'           => $this->storeManager->id,
        ]);

        GoodsReceiptItem::create([
            'goods_receipt_id'      => $this->receipt->id,
            'purchase_order_item_id' => $this->poItem->id,
            'quantity_accepted'     => 5,
            'quantity_rejected'     => 0,
        ]);
    }

    public function test_return_quantity_cannot_exceed_received_quantity(): void
    {
        $this->postReturn(6)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lines']);

        $this->assertDatabaseCount('purchase_returns', 0);
        $this->assertSame(10.0, $this->stock());
    }

    public function test_return_within_received_quantity_deducts_stock(): void
    {
        $this->postReturn(3)->assertStatus(201);

        $this->assertSame(7.0, $this->stock());
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => 'App\\Models\\PurchaseReturn',
            'type'           => 'WASTE',
        ]);
    }

    public function test_remaining_returnable_quantity_accounts_for_previous_returns(): void
    {
        $this->postReturn(3)->assertStatus(201);

        // Sisa yang boleh diretur hanya 2 kg dari 5 kg yang diterima.
        $this->postReturn(3)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lines']);

        $this->assertDatabaseCount('purchase_returns', 1);
        $this->assertSame(7.0, $this->stock());
    }

    public function test_rejected_return_restores_stock(): void
    {
        $returnId = $this->postReturn(2)->assertStatus(201)->json('data.id');
        $this->assertSame(8.0, $this->stock());

        $this->patchJson("/api/v1/purchasing/returns/{$returnId}/status", ['status' => 'REJECTED'], $this->headers())
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'REJECTED');

        $this->assertSame(10.0, $this->stock());
        $this->assertDatabaseHas('stock_movements', [
            'reference_type'  => 'App\\Models\\PurchaseReturn',
            'reference_id'    => $returnId,
            'type'            => 'RETURN',
            'quantity_change' => 2,
        ]);

        // Rejected membebaskan kuota retur lagi.
        $this->postReturn(5)->assertStatus(201);
    }

    public function test_rejected_return_is_terminal_and_does_not_restore_stock_twice(): void
    {
        $returnId = $this->postReturn(2)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$returnId}/status", ['status' => 'REJECTED'], $this->headers())
            ->assertSuccessful();

        $this->patchJson("/api/v1/purchasing/returns/{$returnId}/status", ['status' => 'REJECTED'], $this->headers())
            ->assertStatus(422);

        $this->assertSame(10.0, $this->stock());
        $this->assertSame(1, StockMovement::where('type', 'RETURN')->count());
    }

    public function test_refunded_return_cannot_be_rejected(): void
    {
        $returnId = $this->postReturn(2)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$returnId}/status", ['status' => 'SHIPPED'], $this->headers())
            ->assertSuccessful();
        $this->patchJson("/api/v1/purchasing/returns/{$returnId}/status", ['status' => 'REFUNDED'], $this->headers())
            ->assertSuccessful();

        $this->patchJson("/api/v1/purchasing/returns/{$returnId}/status", ['status' => 'REJECTED'], $this->headers())
            ->assertStatus(422);

        // Barang sudah dikredit pemasok: stok tetap terpotong.
        $this->assertSame(8.0, $this->stock());
        $this->assertDatabaseHas('purchase_returns', ['id' => $returnId, 'status' => 'REFUNDED']);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function postReturn(float $quantity)
    {
        return $this->postJson('/api/v1/purchasing/returns', [
            'supplier_id'      => $this->supplier->id,
            'goods_receipt_id' => $this->receipt->id,
            'reason'           => 'Barang rusak',
            'lines'            => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => $quantity,
                    'unit_cost'  => 30000,
                ],
            ],
        ], $this->headers());
    }

    private function stock(): float
    {
        return (float) Stock::where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }

    private function headers(): array
    {
        // Token/guard bisa terbawa dari request sebelumnya dalam satu test.
        $this->app['auth']->forgetGuards();

        return [
            'Authorization' => "Bearer {$this->token}",
            'X-Outlet-Id'   => (string) $this->outlet->id,
        ];
    }

    private function makeUser(string $roleName, string $email): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();
        $user = User::create([
            'organization_id' => $this->org->id,
            'name'            => "User {$email}",
            'email'           => $email,
            'password'        => 'password123',
            'status'          => 'ACTIVE',
        ]);
        $user->roles()->sync([$role->id]);
        $user->outlets()->attach($this->outlet->id, ['is_primary' => true]);

        return $user;
    }

    private function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');
    }
}
