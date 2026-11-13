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
 * Approval retur pemasok (PRD-14 FR-PUR-09 + PRD-16 BRU-17/KPI-05):
 * retur bernilai besar tidak boleh dikirim oleh pembuatnya sendiri,
 * harus disetujui pemegang purchasing:approve.
 */
class PurchaseReturnApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Brand $brand;

    private Outlet $outlet;

    private Warehouse $warehouse;

    private Product $product;

    private Supplier $supplier;

    private PurchaseOrder $po;

    private GoodsReceipt $receipt;

    private User $storeManager;

    private string $smToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        config(['purchasing.return_approval_threshold' => 1_000_000]);

        $this->org = Organization::create(['name' => 'PT Approval Retur', 'code' => 'PAR', 'is_active' => true]);

        $this->brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand PAR', 'code' => 'BPAR', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region PAR', 'code' => 'RPAR']);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $this->brand->id, 'region_id' => $region->id,
            'code' => 'PAR-1', 'name' => 'Outlet PAR', 'status' => 'ACTIVE',
        ]);

        $this->warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-PAR',
            'name'            => 'Gudang PAR',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Minyak Goreng',
            'sku'             => 'MGR-PAR-1',
            'type'            => 'STANDARD',
            'unit'            => 'liter',
            'base_price'      => 20000,
            'base_cost'       => 15000,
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
            'code'            => 'SUP-PAR',
            'name'            => 'Supplier PAR',
            'is_active'       => true,
        ]);

        $this->storeManager = $this->makeUser('STORE_MANAGER', 'sm.approval@test.id');
        $this->smToken      = $this->login('sm.approval@test.id');

        $this->po = PurchaseOrder::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'warehouse_id'    => $this->warehouse->id,
            'supplier_id'     => $this->supplier->id,
            'po_number'       => 'PO-PAR-001',
            'order_date'      => now()->toDateString(),
            'status'          => 'APPROVED',
            'created_by'      => $this->storeManager->id,
        ]);

        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $this->po->id,
            'product_id'        => $this->product->id,
            'quantity_ordered'  => 5,
            'quantity_received' => 5,
            'unit_cost'         => 30000,
            'total_cost'        => 150000,
        ]);

        $this->receipt = GoodsReceipt::create([
            'purchase_order_id'     => $this->po->id,
            'warehouse_id'          => $this->warehouse->id,
            'grn_number'            => 'GRN-PAR-001',
            'delivery_order_number' => 'SJ-PAR-001',
            'received_date'         => now()->toDateString(),
            'status'                => 'ACCEPTED',
            'received_by'           => $this->storeManager->id,
        ]);

        GoodsReceiptItem::create([
            'goods_receipt_id'       => $this->receipt->id,
            'purchase_order_item_id' => $poItem->id,
            'quantity_accepted'      => 5,
            'quantity_rejected'      => 0,
        ]);
    }

    public function test_small_return_can_be_shipped_by_store_manager_without_approval(): void
    {
        $id = $this->postReturn(2, 30000)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$id}/status", ['status' => 'SHIPPED'], $this->headers())
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'SHIPPED')
            ->assertJsonPath('data.requires_approval', false);

        $this->assertDatabaseHas('purchase_returns', [
            'id'          => $id,
            'status'      => 'SHIPPED',
            'approved_by' => null,
        ]);
    }

    public function test_large_return_cannot_be_shipped_without_approver(): void
    {
        $id = $this->postReturn(5, 300000)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$id}/status", ['status' => 'SHIPPED'], $this->headers())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('purchase_returns', [
            'id'          => $id,
            'status'      => 'PENDING',
            'approved_by' => null,
        ]);
    }

    public function test_brand_manager_can_approve_large_return(): void
    {
        $this->makeUser('BRAND_MANAGER', 'bm.approval@test.id', [$this->brand->id]);
        $bmToken = $this->login('bm.approval@test.id');

        $id = $this->postReturn(5, 300000)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$id}/status", ['status' => 'SHIPPED'], $this->headers($bmToken))
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'SHIPPED');

        $bm = User::where('email', 'bm.approval@test.id')->firstOrFail();
        $this->assertDatabaseHas('purchase_returns', [
            'id'          => $id,
            'status'      => 'SHIPPED',
            'approved_by' => $bm->id,
        ]);
    }

    public function test_creator_cannot_approve_own_large_return(): void
    {
        // HQ memegang purchasing:manage sekaligus purchasing:approve.
        $this->makeUser('SUPERADMIN_HQ', 'hq.approval@test.id');
        $hqToken = $this->login('hq.approval@test.id');

        $id = $this->postReturn(5, 300000, $hqToken)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$id}/status", ['status' => 'SHIPPED'], $this->headers($hqToken))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('purchase_returns', ['id' => $id, 'status' => 'PENDING']);
    }

    public function test_rejected_large_return_does_not_need_approval(): void
    {
        $id = $this->postReturn(5, 300000)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$id}/status", ['status' => 'REJECTED'], $this->headers())
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'REJECTED');

        // Stok dipulihkan penuh karena barang batal keluar.
        $this->assertSame(10.0, $this->stock());
    }

    public function test_goods_receipt_list_and_returnable_lines(): void
    {
        $this->getJson('/api/v1/purchasing/goods-receipts', $this->headers())
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.grn_number', 'GRN-PAR-001');

        $this->getJson("/api/v1/purchasing/goods-receipts/{$this->receipt->id}/returnable", $this->headers())
            ->assertSuccessful()
            ->assertJsonPath('data.lines.0.quantity_accepted', 5)
            ->assertJsonPath('data.lines.0.quantity_returned', 0)
            ->assertJsonPath('data.lines.0.quantity_returnable', 5);

        $this->postReturn(2, 30000)->assertStatus(201);

        $this->getJson("/api/v1/purchasing/goods-receipts/{$this->receipt->id}/returnable", $this->headers())
            ->assertSuccessful()
            ->assertJsonPath('data.lines.0.quantity_returned', 2)
            ->assertJsonPath('data.lines.0.quantity_returnable', 3);
    }

    public function test_approver_cannot_ship_small_return_without_manage_permission(): void
    {
        // Finance Head punya purchasing:approve, bukan purchasing:manage.
        $this->makeUser('FINANCE_HEAD', 'fin.approval@test.id');
        $finToken = $this->login('fin.approval@test.id');

        $id = $this->postReturn(2, 30000)->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/purchasing/returns/{$id}/status", ['status' => 'SHIPPED'], $this->headers($finToken))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('purchase_returns', ['id' => $id, 'status' => 'PENDING']);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function postReturn(float $quantity, float $unitCost, ?string $token = null)
    {
        return $this->postJson('/api/v1/purchasing/returns', [
            'supplier_id'      => $this->supplier->id,
            'goods_receipt_id' => $this->receipt->id,
            'reason'           => 'Barang rusak',
            'lines'            => [
                [
                    'product_id' => $this->product->id,
                    'quantity'   => $quantity,
                    'unit_cost'  => $unitCost,
                ],
            ],
        ], $this->headers($token));
    }

    private function stock(): float
    {
        return (float) Stock::where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }

    private function headers(?string $token = null): array
    {
        // Token/guard bisa terbawa dari request sebelumnya dalam satu test.
        $this->app['auth']->forgetGuards();

        return [
            'Authorization' => 'Bearer ' . ($token ?? $this->smToken),
            'X-Outlet-Id'   => (string) $this->outlet->id,
        ];
    }

    private function makeUser(string $roleName, string $email, array $brandIds = []): User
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

        if ($brandIds !== []) {
            $user->brands()->attach($brandIds);
        }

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
