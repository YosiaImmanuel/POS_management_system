<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Region;
use App\Models\Role;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Penerimaan barang (FR-PUR-04) dan pencatatan batch/expiry (Modul 2.2):
 * batch hanya dibuat bila nomor batch diisi, dan qty batch = qty diterima.
 */
class GoodsReceiptBatchTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outlet;

    private Warehouse $warehouse;

    private Product $product;

    private Supplier $supplier;

    private PurchaseOrder $po;

    private PurchaseOrderItem $poItem;

    private User $storeManager;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Batch', 'code' => 'PBT', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand PBT', 'code' => 'BPBT', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region PBT', 'code' => 'RPBT']);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'PBT-1', 'name' => 'Outlet PBT', 'status' => 'ACTIVE',
        ]);

        $this->warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-PBT',
            'name'            => 'Gudang PBT',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Teh Botol 250ml',
            'sku'             => 'TB-PBT-1',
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
            'quantity'          => 0,
            'reserved_quantity' => 0,
            'min_stock_alert'   => 0,
        ]);

        $this->supplier = Supplier::create([
            'organization_id' => $this->org->id,
            'code'            => 'SUP-PBT',
            'name'            => 'Supplier PBT',
            'is_active'       => true,
        ]);

        $this->storeManager = $this->makeUser('STORE_MANAGER', 'sm.batch@test.id');
        $this->token        = $this->login('sm.batch@test.id');

        $this->po = PurchaseOrder::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'warehouse_id'    => $this->warehouse->id,
            'supplier_id'     => $this->supplier->id,
            'po_number'       => 'PO-PBT-001',
            'order_date'      => now()->toDateString(),
            'status'          => 'APPROVED',
            'created_by'      => $this->storeManager->id,
        ]);

        $this->poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $this->po->id,
            'product_id'        => $this->product->id,
            'quantity_ordered'  => 100,
            'quantity_received' => 0,
            'unit_cost'         => 3000,
            'total_cost'        => 300000,
        ]);
    }

    public function test_receiving_with_batch_creates_product_batch(): void
    {
        $this->receive(['batch_number' => 'TB-261101', 'expiry_date' => '2027-01-31'])
            ->assertStatus(201);

        $this->assertDatabaseHas('product_batches', [
            'warehouse_id'  => $this->warehouse->id,
            'product_id'    => $this->product->id,
            'batch_number'  => 'TB-261101',
            'quantity'      => 100,
            'cost_per_unit' => 3000,
        ]);

        $batch = ProductBatch::where('batch_number', 'TB-261101')->firstOrFail();
        $this->assertSame('2027-01-31', $batch->expiry_date->toDateString());
        $this->assertSame(100.0, $this->stock());
    }

    public function test_receiving_without_batch_does_not_create_product_batch(): void
    {
        $this->receive(['batch_number' => '', 'expiry_date' => null])->assertStatus(201);

        $this->assertSame(0, ProductBatch::count());
        $this->assertSame(100.0, $this->stock());
    }

    public function test_receipt_is_rejected_when_po_not_approved(): void
    {
        $this->po->update(['status' => 'DRAFT']);

        $this->receive(['batch_number' => 'TB-261101'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(0.0, $this->stock());
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function receive(array $line)
    {
        return $this->postJson("/api/v1/purchasing/orders/{$this->po->id}/goods-receipt", [
            'delivery_order_number' => 'SJ-PBT-001',
            'lines'                 => [
                [
                    'purchase_order_item_id' => $this->poItem->id,
                    'quantity_accepted'      => 100,
                    'quantity_rejected'      => 0,
                    'batch_number'           => $line['batch_number'] ?? null,
                    'expiry_date'            => $line['expiry_date'] ?? null,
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
