<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Region;
use App\Models\Role;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Scope outlet untuk data purchasing (PRD-14 FR-PUR-10) dan inventori (PRD-09):
 * Outlet Manager hanya boleh membaca/mengubah data outletnya sendiri, sedangkan
 * role org-wide (HQ, finance, auditor) tetap melihat seluruh organisasi.
 */
class PurchasingInventoryScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outletA;

    private Outlet $outletB;

    private Warehouse $whA;

    private Warehouse $whA2;

    private Warehouse $whB;

    private Warehouse $whB2;

    private Warehouse $whCentral;

    private Product $product;

    private Supplier $supplier;

    private Brand $brandA;

    private Outlet $outletC;

    private Warehouse $whC;

    private string $storeManagerToken;

    private string $superadminToken;

    private string $brandManagerToken;

    private string $financeHeadToken;

    private int $storeManagerId;

    private int $brandManagerId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Scope Belanja', 'code' => 'PSB', 'is_active' => true]);

        $this->brandA = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand PSB', 'code' => 'BPSB', 'is_active' => true]);
        $brandB       = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand PSB Lain', 'code' => 'BPSB2', 'is_active' => true]);
        $region       = Region::create(['organization_id' => $this->org->id, 'name' => 'Region PSB', 'code' => 'RPSB']);

        $this->outletA = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $this->brandA->id, 'region_id' => $region->id,
            'code' => 'PSB-A', 'name' => 'Outlet A', 'status' => 'ACTIVE',
        ]);
        $this->outletB = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $this->brandA->id, 'region_id' => $region->id,
            'code' => 'PSB-B', 'name' => 'Outlet B', 'status' => 'ACTIVE',
        ]);
        $this->outletC = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brandB->id, 'region_id' => $region->id,
            'code' => 'PSB-C', 'name' => 'Outlet C', 'status' => 'ACTIVE',
        ]);

        $this->whA = $this->makeWarehouse($this->outletA->id, 'WH-A', 'Gudang Outlet A');
        $this->whA2 = $this->makeWarehouse($this->outletA->id, 'WH-A2', 'Gudang Outlet A 2');
        $this->whB = $this->makeWarehouse($this->outletB->id, 'WH-B', 'Gudang Outlet B');
        $this->whB2 = $this->makeWarehouse($this->outletB->id, 'WH-B2', 'Gudang Outlet B 2');
        $this->whC = $this->makeWarehouse($this->outletC->id, 'WH-C', 'Gudang Outlet C');
        $this->whCentral = $this->makeWarehouse(null, 'WH-HQ', 'Gudang Pusat', 'CENTRAL_WAREHOUSE');

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Beras Scope',
            'sku'             => 'SCOPE-001',
            'type'            => 'STANDARD',
            'unit'            => 'kg',
            'base_price'      => 15000,
            'base_cost'       => 12000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        $this->supplier = Supplier::create([
            'organization_id' => $this->org->id,
            'code'            => 'SUP-1',
            'name'            => 'Supplier Satu',
            'is_active'       => true,
        ]);

        $this->storeManagerId  = $this->makeUser('STORE_MANAGER', 'sm.belanja@scope.test', [$this->outletA]);
        $this->storeManagerToken = $this->login('sm.belanja@scope.test');
        $this->superadminToken   = $this->loginWith($this->makeUser('SUPERADMIN_HQ', 'hq.belanja@scope.test', [$this->outletA]));

        $this->brandManagerId    = $this->makeUser('BRAND_MANAGER', 'bm.belanja@scope.test', [$this->outletA]);
        User::findOrFail($this->brandManagerId)->brands()->attach($this->brandA->id);
        $this->brandManagerToken = $this->login('bm.belanja@scope.test');
        $this->financeHeadToken  = $this->loginWith($this->makeUser('FINANCE_HEAD', 'fin.belanja@scope.test', [$this->outletA]));
    }

    // ─── Purchasing ────────────────────────────────────────────────────────────

    public function test_store_manager_only_sees_purchase_orders_of_own_outlet(): void
    {
        $own   = $this->makePo($this->outletA, $this->whA, 'DRAFT', 'PO-A-1');
        $other = $this->makePo($this->outletB, $this->whB, 'DRAFT', 'PO-B-1');

        $ids = collect($this->getJson('/api/v1/purchasing/orders', $this->bearer($this->storeManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($own->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_store_manager_cannot_approve_other_outlet_purchase_order(): void
    {
        $other = $this->makePo($this->outletB, $this->whB, 'SUBMITTED', 'PO-B-2');

        $this->postJson("/api/v1/purchasing/orders/{$other->id}/approve", [], $this->bearer($this->storeManagerToken))
            ->assertStatus(403);

        $this->assertDatabaseHas('purchase_orders', ['id' => $other->id, 'status' => 'SUBMITTED']);
    }

    public function test_store_manager_cannot_approve_purchase_order(): void
    {
        // Pembuat PO tidak memegang izin approve (PRD-16 BRU-17).
        $own = $this->makePo($this->outletA, $this->whA, 'SUBMITTED', 'PO-A-2');

        $this->postJson("/api/v1/purchasing/orders/{$own->id}/approve", [], $this->bearer($this->storeManagerToken))
            ->assertStatus(403);

        $this->assertDatabaseHas('purchase_orders', ['id' => $own->id, 'status' => 'SUBMITTED']);
    }

    public function test_brand_manager_can_approve_purchase_order_of_own_brand(): void
    {
        $po = $this->makePo($this->outletA, $this->whA, 'SUBMITTED', 'PO-A-3');

        $this->postJson("/api/v1/purchasing/orders/{$po->id}/approve", [], $this->bearer($this->brandManagerToken))
            ->assertSuccessful();

        $this->assertDatabaseHas('purchase_orders', ['id' => $po->id, 'status' => 'APPROVED']);
    }

    public function test_brand_manager_cannot_approve_purchase_order_of_other_brand(): void
    {
        $po = $this->makePo($this->outletC, $this->whC, 'SUBMITTED', 'PO-C-1');

        $this->postJson("/api/v1/purchasing/orders/{$po->id}/approve", [], $this->bearer($this->brandManagerToken))
            ->assertStatus(403);

        $this->assertDatabaseHas('purchase_orders', ['id' => $po->id, 'status' => 'SUBMITTED']);
    }

    public function test_finance_head_can_approve_purchase_order_of_any_brand(): void
    {
        $po = $this->makePo($this->outletC, $this->whC, 'SUBMITTED', 'PO-C-2');

        $this->postJson("/api/v1/purchasing/orders/{$po->id}/approve", [], $this->bearer($this->financeHeadToken))
            ->assertSuccessful();

        $this->assertDatabaseHas('purchase_orders', ['id' => $po->id, 'status' => 'APPROVED']);
    }

    public function test_approver_cannot_approve_purchase_order_they_created(): void
    {
        // BRU-17: self-approval ditolak walau punya izin purchasing:approve.
        $po = $this->makePo($this->outletA, $this->whA, 'SUBMITTED', 'PO-A-4', $this->brandManagerId);

        $this->postJson("/api/v1/purchasing/orders/{$po->id}/approve", [], $this->bearer($this->brandManagerToken))
            ->assertStatus(403);

        $this->assertDatabaseHas('purchase_orders', ['id' => $po->id, 'status' => 'SUBMITTED']);
    }

    public function test_store_manager_cannot_create_purchase_order_for_other_outlet(): void
    {
        $this->postJson('/api/v1/purchasing/orders', [
            'outlet_id'    => $this->outletB->id,
            'warehouse_id' => $this->whB->id,
            'supplier_id'  => $this->supplier->id,
            'items'        => [[
                'product_id'       => $this->product->id,
                'quantity_ordered' => 1,
                'unit_cost'        => 10000,
            ]],
        ], $this->bearer($this->storeManagerToken))->assertStatus(403);

        $this->assertDatabaseMissing('purchase_orders', ['outlet_id' => $this->outletB->id]);
    }

    // ─── Inventori ─────────────────────────────────────────────────────────────

    public function test_store_manager_only_lists_own_outlet_warehouses(): void
    {
        $names = collect($this->getJson('/api/v1/warehouses', $this->bearer($this->storeManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('name')->all();

        $this->assertEqualsCanonicalizing(['Gudang Outlet A', 'Gudang Outlet A 2'], $names);
    }

    public function test_store_manager_only_sees_stock_of_own_outlet(): void
    {
        $this->makeStock($this->whA);
        $this->makeStock($this->whB);
        $this->makeStock($this->whCentral);

        $warehouseIds = collect($this->getJson('/api/v1/inventory/stocks', $this->bearer($this->storeManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('warehouse_id')->unique()->all();

        $this->assertSame([$this->whA->id], array_values($warehouseIds));
    }

    public function test_store_manager_cannot_adjust_stock_of_other_outlet_warehouse(): void
    {
        $this->postJson('/api/v1/inventory/adjustments', [
            'warehouse_id'    => $this->whB->id,
            'product_id'      => $this->product->id,
            'quantity_change' => 5,
            'notes'           => 'Coba ubah stok outlet lain',
        ], $this->bearer($this->storeManagerToken))->assertStatus(403);

        $this->assertDatabaseMissing('stock_movements', ['warehouse_id' => $this->whB->id]);
    }

    public function test_store_manager_can_adjust_stock_of_own_outlet_warehouse(): void
    {
        $this->postJson('/api/v1/inventory/adjustments', [
            'warehouse_id'    => $this->whA->id,
            'product_id'      => $this->product->id,
            'quantity_change' => 5,
            'notes'           => 'Koreksi stok sendiri',
        ], $this->bearer($this->storeManagerToken))->assertCreated();
    }

    public function test_store_manager_only_sees_transfers_touching_own_outlet(): void
    {
        $own   = $this->makeTransfer($this->whA, $this->whA2, 'TRF-A');
        $other = $this->makeTransfer($this->whB, $this->whB2, 'TRF-B');
        // Kiriman dari gudang pusat ke outletnya tetap terlihat.
        $inbound = $this->makeTransfer($this->whCentral, $this->whA, 'TRF-HQ-A');

        $ids = collect($this->getJson('/api/v1/inventory/transfers', $this->bearer($this->storeManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($own->id, $ids);
        $this->assertContains($inbound->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_store_manager_cannot_send_transfer_from_other_outlet_warehouse(): void
    {
        $transfer = $this->makeTransfer($this->whB, $this->whA, 'TRF-B-A');

        $this->postJson("/api/v1/inventory/transfers/{$transfer->id}/send", [], $this->bearer($this->storeManagerToken))
            ->assertStatus(403);

        $this->assertDatabaseHas('stock_transfers', ['id' => $transfer->id, 'status' => 'REQUESTED']);
    }

    public function test_store_manager_cannot_create_opname_on_other_outlet_warehouse(): void
    {
        $this->postJson('/api/v1/inventory/opnames', [
            'warehouse_id'   => $this->whB->id,
            'scheduled_date' => now()->toDateString(),
            'type'           => 'FULL',
        ], $this->bearer($this->storeManagerToken))->assertStatus(403);

        $this->assertDatabaseMissing('stock_opnames', ['warehouse_id' => $this->whB->id]);
    }

    public function test_store_manager_cannot_open_other_outlet_opname(): void
    {
        $opname = \App\Models\StockOpname::create([
            'warehouse_id'   => $this->whB->id,
            'opname_number'  => 'OPN-B-1',
            'type'           => 'FULL',
            'scheduled_date' => now()->toDateString(),
            'status'         => 'DRAFT',
        ]);

        $this->getJson("/api/v1/inventory/opnames/{$opname->id}", $this->bearer($this->storeManagerToken))
            ->assertStatus(404);
    }

    // ─── Role org-wide tidak terpengaruh ───────────────────────────────────────

    public function test_superadmin_still_sees_all_purchase_orders(): void
    {
        $own   = $this->makePo($this->outletA, $this->whA, 'DRAFT', 'PO-A-3');
        $other = $this->makePo($this->outletB, $this->whB, 'DRAFT', 'PO-B-3');

        $ids = collect($this->getJson('/api/v1/purchasing/orders', $this->bearer($this->superadminToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($own->id, $ids);
        $this->assertContains($other->id, $ids);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function makeWarehouse(?int $outletId, string $code, string $name, string $type = 'STORE_STORAGE'): Warehouse
    {
        return Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $outletId,
            'code'            => $code,
            'name'            => $name,
            'type'            => $type,
            'is_active'       => true,
        ]);
    }

    private function makeStock(Warehouse $warehouse): Stock
    {
        return Stock::create([
            'warehouse_id'      => $warehouse->id,
            'product_id'        => $this->product->id,
            'variant_id'        => null,
            'quantity'          => 10,
            'reserved_quantity' => 0,
            'min_stock_alert'   => 2,
        ]);
    }

    private function makePo(Outlet $outlet, Warehouse $warehouse, string $status, string $number, ?int $creatorId = null): PurchaseOrder
    {
        return PurchaseOrder::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $outlet->id,
            'warehouse_id'    => $warehouse->id,
            'supplier_id'     => $this->supplier->id,
            'po_number'       => $number,
            'order_date'      => now()->toDateString(),
            'subtotal'        => 10000,
            'total_amount'    => 10000,
            'status'          => $status,
            'created_by'      => $creatorId ?? $this->storeManagerId,
        ]);
    }

    private function makeTransfer(Warehouse $from, Warehouse $to, string $number): StockTransfer
    {
        return StockTransfer::create([
            'organization_id'   => $this->org->id,
            'transfer_number'   => $number,
            'from_warehouse_id' => $from->id,
            'to_warehouse_id'   => $to->id,
            'status'            => 'REQUESTED',
            'created_by'        => $this->storeManagerId,
        ]);
    }

    private function roleId(string $name): int
    {
        return Role::where('name', $name)->firstOrFail()->id;
    }

    private function makeUser(string $roleName, string $email, array $outlets): int
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name'            => "User {$email}",
            'email'           => $email,
            'password'        => 'password123',
            'status'          => 'ACTIVE',
        ]);
        $user->roles()->sync([$this->roleId($roleName)]);
        $user->outlets()->attach(collect($outlets)->pluck('id')->all(), ['is_primary' => true]);

        return $user->id;
    }

    private function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');
    }

    private function loginWith(int $userId): string
    {
        return $this->login(User::findOrFail($userId)->email);
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }
}
