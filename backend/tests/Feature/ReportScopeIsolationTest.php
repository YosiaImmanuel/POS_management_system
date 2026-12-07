<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Region;
use App\Models\Register;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ReportService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifikasi BRU-12: laporan tidak boleh membocorkan data outlet di luar scope,
 * baik lewat daftar default maupun parameter ?outlet_id=.
 */
class ReportScopeIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Organization $orgA;
    private Organization $orgB;

    private Brand $brandA1;
    private Brand $brandA2;

    private Region $regionA1;
    private Region $regionA2;

    private Outlet $outletA1;
    private Outlet $outletA2;
    private Outlet $outletB;

    private User $storeManager;
    private User $brandManager;
    private User $areaManager;
    private User $superadmin;

    private string $storeManagerToken;
    private string $brandManagerToken;
    private string $areaManagerToken;
    private string $superadminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->orgA = Organization::create([
            'name'      => 'Org A',
            'code'      => 'ORGA',
            'is_active' => true,
        ]);
        $this->orgB = Organization::create([
            'name'      => 'Org B',
            'code'      => 'ORGB',
            'is_active' => true,
        ]);

        $this->brandA1 = Brand::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Brand A1',
            'code'            => 'BA1',
            'is_active'       => true,
        ]);
        $this->brandA2 = Brand::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Brand A2',
            'code'            => 'BA2',
            'is_active'       => true,
        ]);
        $brandB = Brand::create([
            'organization_id' => $this->orgB->id,
            'name'            => 'Brand B',
            'code'            => 'BB',
            'is_active'       => true,
        ]);

        $this->regionA1 = Region::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Region A1',
            'code'            => 'RA1',
        ]);
        $this->regionA2 = Region::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Region A2',
            'code'            => 'RA2',
        ]);
        $regionB = Region::create([
            'organization_id' => $this->orgB->id,
            'name'            => 'Region B',
            'code'            => 'RB',
        ]);

        $this->outletA1 = $this->createOutlet($this->orgA, $this->brandA1, $this->regionA1, 'OUT-A1');
        $this->outletA2 = $this->createOutlet($this->orgA, $this->brandA2, $this->regionA2, 'OUT-A2');
        $this->outletB  = $this->createOutlet($this->orgB, $brandB, $regionB, 'OUT-B');

        $category = Category::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Makanan',
            'slug'            => 'makanan',
            'is_active'       => true,
        ]);

        $product = Product::create([
            'organization_id' => $this->orgA->id,
            'category_id'     => $category->id,
            'name'            => 'Nasi Goreng',
            'sku'             => 'NASGOR-01',
            'type'            => 'SIMPLE',
            'base_cost'       => 5000,
            'base_price'      => 10000,
            'is_active'       => true,
        ]);

        $paymentMethod = PaymentMethod::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Tunai',
            'type'            => 'CASH',
            'code'            => 'CASH',
            'is_cash'         => true,
            'is_active'       => true,
        ]);

        // Data transaksi berbeda di setiap outlet: A1 = 10.000, A2 = 20.000, B = 30.000.
        $cashierA1 = $this->createCashier($this->orgA, $this->outletA1, 'kasir.a1@test.com');
        $cashierA2 = $this->createCashier($this->orgA, $this->outletA2, 'kasir.a2@test.com');
        $cashierB  = $this->createCashier($this->orgB, $this->outletB, 'kasir.b@test.com');

        $this->createOrder($this->orgA, $this->outletA1, $cashierA1, $product, $paymentMethod, 10000, 'ORD-A1');
        $this->createOrder($this->orgA, $this->outletA2, $cashierA2, $product, $paymentMethod, 20000, 'ORD-A2');
        $this->createOrder($this->orgB, $this->outletB, $cashierB, $product, $paymentMethod, 30000, 'ORD-B');

        $this->createWarehouse($this->orgA, $this->outletA1, $product, 'WH-A1');
        $this->createWarehouse($this->orgA, $this->outletA2, $product, 'WH-A2');
        $this->createWarehouse($this->orgB, $this->outletB, $product, 'WH-B');

        // Users & tokens
        $this->storeManager = $this->createUser($this->orgA, 'Store Manager A1', 'sm.a1@test.com');
        $this->storeManager->roles()->attach($this->roleId('STORE_MANAGER'));
        $this->storeManager->outlets()->attach($this->outletA1->id, ['is_primary' => true]);
        $this->storeManagerToken = $this->storeManager->createToken('test')->plainTextToken;

        $this->brandManager = $this->createUser($this->orgA, 'Brand Manager A1', 'bm.a1@test.com');
        $this->brandManager->roles()->attach($this->roleId('BRAND_MANAGER'));
        $this->brandManager->brands()->attach($this->brandA1->id);
        $this->brandManagerToken = $this->brandManager->createToken('test')->plainTextToken;

        $this->areaManager = $this->createUser($this->orgA, 'Area Manager A1', 'am.a1@test.com');
        $this->areaManager->roles()->attach($this->roleId('AREA_MANAGER'));
        $this->areaManager->regions()->attach($this->regionA1->id);
        $this->areaManagerToken = $this->areaManager->createToken('test')->plainTextToken;

        $this->superadmin = $this->createUser($this->orgA, 'Superadmin A', 'super.a@test.com');
        $this->superadmin->roles()->attach($this->roleId('SUPERADMIN_HQ'));
        $this->superadminToken = $this->superadmin->createToken('test')->plainTextToken;
    }

    private function createOutlet(Organization $org, Brand $brand, Region $region, string $code): Outlet
    {
        return Outlet::create([
            'organization_id' => $org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => $code,
            'name'            => "Outlet {$code}",
            'status'          => 'ACTIVE',
        ]);
    }

    private function createUser(Organization $org, string $name, string $email): User
    {
        return User::create([
            'organization_id' => $org->id,
            'name'            => $name,
            'email'           => $email,
            'password'        => bcrypt('password123'),
            'status'          => 'ACTIVE',
        ]);
    }

    private function createCashier(Organization $org, Outlet $outlet, string $email): User
    {
        $cashier = $this->createUser($org, "Kasir {$outlet->code}", $email);
        $cashier->roles()->attach($this->roleId('CASHIER'));
        $cashier->outlets()->attach($outlet->id, ['is_primary' => true]);

        return $cashier;
    }

    private function createOrder(
        Organization $org,
        Outlet $outlet,
        User $cashier,
        Product $product,
        PaymentMethod $paymentMethod,
        float $amount,
        string $orderNumber,
    ): Order {
        $register = Register::create([
            'outlet_id'       => $outlet->id,
            'register_number' => "REG-{$outlet->code}",
            'name'            => "Kasir {$outlet->code}",
            'is_active'       => true,
        ]);

        $shift = Shift::create([
            'outlet_id'            => $outlet->id,
            'register_id'          => $register->id,
            'user_id'              => $cashier->id,
            'opened_at'            => now()->subHour(),
            'starting_cash'        => 100000,
            'expected_ending_cash' => 100000,
            'status'               => 'OPEN',
        ]);

        $order = Order::create([
            'organization_id'       => $org->id,
            'outlet_id'             => $outlet->id,
            'register_id'           => $register->id,
            'shift_id'              => $shift->id,
            'order_number'          => $orderNumber,
            'idempotency_key'       => "idem-{$orderNumber}",
            'order_type'            => 'DINE_IN',
            'subtotal'              => $amount,
            'discount_amount'       => 0,
            'tax_amount'            => 0,
            'service_charge_amount' => 0,
            'total_amount'          => $amount,
            'status'                => 'COMPLETED',
            'cashier_id'            => $cashier->id,
            'created_at'            => now(),
        ]);

        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $product->id,
            'quantity'      => 1,
            'unit_price'    => $amount,
            'total_price'   => $amount,
            'cost_price'    => 5000,
            'cost_resolved' => true,
            'status'        => 'ACTIVE',
        ]);

        Payment::create([
            'order_id'          => $order->id,
            'payment_method_id' => $paymentMethod->id,
            'amount_paid'       => $amount,
            'change_returned'   => 0,
            'status'            => 'SUCCESS',
            'paid_at'           => now(),
            'cashier_id'        => $cashier->id,
        ]);

        return $order;
    }

    private function createWarehouse(Organization $org, Outlet $outlet, Product $product, string $code): void
    {
        $warehouse = Warehouse::create([
            'organization_id' => $org->id,
            'outlet_id'       => $outlet->id,
            'code'            => $code,
            'name'            => "Gudang {$outlet->code}",
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        Stock::create([
            'warehouse_id'    => $warehouse->id,
            'product_id'      => $product->id,
            'quantity'        => 10,
            'min_stock_alert' => 2,
        ]);
    }

    private function roleId(string $name): int
    {
        return (int) Role::where('name', $name)->value('id');
    }

    private function headers(string $token): array
    {
        return [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];
    }

    public function test_store_manager_only_sees_assigned_outlet_by_default(): void
    {
        $res = $this->getJson('/api/v1/reports/sales', $this->headers($this->storeManagerToken));

        $res->assertStatus(200);
        $res->assertJsonPath('data.summary.total_orders', 1);
        $this->assertEqualsWithDelta(10000, $res->json('data.summary.net_sales'), 0.01);
    }

    public function test_store_manager_cannot_request_another_outlet(): void
    {
        $otherOutlet = $this->getJson(
            "/api/v1/reports/sales?outlet_id={$this->outletA2->id}",
            $this->headers($this->storeManagerToken),
        );
        $otherOutlet->assertStatus(403);
        $otherOutlet->assertJsonPath('error_code', 'OUTLET_ACCESS_DENIED');

        $crossTenant = $this->getJson(
            "/api/v1/reports/sales?outlet_id={$this->outletB->id}",
            $this->headers($this->storeManagerToken),
        );
        $crossTenant->assertStatus(403);

        // Ekspor memakai middleware dan resolver scope yang sama.
        $this->get(
            "/api/v1/reports/export?type=sales&outlet_id={$this->outletA2->id}",
            $this->headers($this->storeManagerToken),
        )->assertStatus(403);
    }

    public function test_all_store_manager_reports_stay_inside_assigned_outlet(): void
    {
        $headers = $this->headers($this->storeManagerToken);

        $products = $this->getJson('/api/v1/reports/products', $headers);
        $products->assertStatus(200);
        $this->assertEqualsWithDelta(10000, $products->json('data.summary.total_revenue'), 0.01);

        $staff = $this->getJson('/api/v1/reports/staff', $headers);
        $staff->assertStatus(200);
        $staff->assertJsonPath('data.summary.total_cashiers', 1);
        $this->assertEqualsWithDelta(10000, $staff->json('data.staff_performance.0.total_sales'), 0.01);

        $inventory = $this->getJson('/api/v1/reports/inventory', $headers);
        $inventory->assertStatus(200);
        $inventory->assertJsonPath('data.summary.total_warehouses', 1);
    }

    public function test_staff_report_includes_shifts_from_all_scoped_outlets(): void
    {
        // Superadmin tidak punya outlet primary; OutletScope akan memilih satu
        // outlet secara fallback. Laporan harus tetap memuat shift seluruh outlet
        // dalam scope (A1 + A2), bukan hanya outlet fallback tersebut.
        $res = $this->getJson('/api/v1/reports/staff', $this->headers($this->superadminToken));

        $res->assertStatus(200);
        $this->assertCount(2, $res->json('data.recent_shifts'));
    }

    public function test_exception_report_includes_shift_discrepancies_from_all_scoped_outlets(): void
    {
        DB::table('shifts')
            ->whereIn('outlet_id', [$this->outletA1->id, $this->outletA2->id])
            ->update([
                'status'             => 'CLOSED',
                'closed_at'          => now(),
                'actual_ending_cash' => 90000,
                'difference_amount'  => -10000,
                'difference_reason'  => 'Selisih uji',
            ]);

        $res = $this->getJson('/api/v1/reports/exceptions', $this->headers($this->superadminToken));

        $res->assertStatus(200);
        $this->assertCount(2, $res->json('data.shift_discrepancies'));
    }

    public function test_brand_manager_scope_and_outlet_filter(): void
    {
        $headers = $this->headers($this->brandManagerToken);

        $own = $this->getJson('/api/v1/reports/sales', $headers);
        $own->assertStatus(200);
        $own->assertJsonPath('data.summary.total_orders', 1);
        $this->assertEqualsWithDelta(10000, $own->json('data.summary.net_sales'), 0.01);

        $this->getJson(
            "/api/v1/reports/sales?outlet_id={$this->outletA2->id}",
            $headers,
        )->assertStatus(403);
    }

    public function test_area_manager_scope_and_outlet_filter(): void
    {
        $headers = $this->headers($this->areaManagerToken);

        $own = $this->getJson('/api/v1/reports/sales', $headers);
        $own->assertStatus(200);
        $own->assertJsonPath('data.summary.total_orders', 1);
        $this->assertEqualsWithDelta(10000, $own->json('data.summary.net_sales'), 0.01);

        $this->getJson(
            "/api/v1/reports/sales?outlet_id={$this->outletA2->id}",
            $headers,
        )->assertStatus(403);
    }

    public function test_superadmin_sees_all_org_outlets_but_not_other_tenant(): void
    {
        $headers = $this->headers($this->superadminToken);

        $all = $this->getJson('/api/v1/reports/sales', $headers);
        $all->assertStatus(200);
        $all->assertJsonPath('data.summary.total_orders', 2);
        $this->assertEqualsWithDelta(30000, $all->json('data.summary.net_sales'), 0.01);

        $this->getJson(
            "/api/v1/reports/sales?outlet_id={$this->outletB->id}",
            $headers,
        )->assertStatus(403);
    }

    // Finance Head & Auditor adalah role org-wide: boleh memfilter satu outlet
    // di organisasinya, tetapi tetap ditolak untuk outlet tenant lain.
    public function test_finance_head_can_filter_any_outlet_in_own_org_only(): void
    {
        $financeHead = $this->createUser($this->orgA, 'Finance Head A', 'finance.head@scope.test');
        $financeHead->roles()->attach($this->roleId('FINANCE_HEAD'));
        $token = $financeHead->createToken('test')->plainTextToken;

        $res = $this->getJson("/api/v1/reports/sales?outlet_id={$this->outletA2->id}", $this->headers($token));
        $res->assertStatus(200);
        $res->assertJsonPath('data.summary.total_orders', 1);
        $this->assertEqualsWithDelta(20000, $res->json('data.summary.net_sales'), 0.01);

        $this->getJson("/api/v1/reports/sales?outlet_id={$this->outletB->id}", $this->headers($token))
            ->assertStatus(403);
    }

    public function test_resolve_scope_rejects_out_of_scope_outlet_even_without_middleware(): void
    {
        $service = app(ReportService::class);

        // Store Manager: hanya outlet A1.
        $this->assertSame(
            [$this->outletA1->id],
            $service->resolveScope($this->storeManager, [])['outlet_ids'],
        );
        $this->assertSame(
            [],
            $service->resolveScope($this->storeManager, ['outlet_id' => $this->outletA2->id])['outlet_ids'],
        );

        // Brand Manager: outlet A2 beda brand.
        $this->assertSame(
            [],
            $service->resolveScope($this->brandManager, ['outlet_id' => $this->outletA2->id])['outlet_ids'],
        );

        // Area Manager: outlet A2 beda region.
        $this->assertSame(
            [],
            $service->resolveScope($this->areaManager, ['outlet_id' => $this->outletA2->id])['outlet_ids'],
        );

        // Superadmin: outlet tenant lain.
        $this->assertSame(
            [],
            $service->resolveScope($this->superadmin, ['outlet_id' => $this->outletB->id])['outlet_ids'],
        );
    }

    public function test_platform_admin_resolves_all_outlets(): void
    {
        $role = Role::create([
            'organization_id' => null,
            'name'            => 'PLATFORM_ADMIN',
            'guard_name'      => 'web',
            'description'     => 'Operator platform (uji)',
            'is_system_role'  => true,
        ]);

        $platformAdmin = User::create([
            'organization_id' => null,
            'name'            => 'Platform Admin',
            'email'           => 'platform@test.com',
            'password'        => bcrypt('password123'),
            'status'          => 'ACTIVE',
        ]);
        $platformAdmin->roles()->attach($role->id);

        $ids = app(ReportService::class)->resolveScope($platformAdmin, [])['outlet_ids'];
        sort($ids);

        $expected = [$this->outletA1->id, $this->outletA2->id, $this->outletB->id];
        sort($expected);

        $this->assertSame($expected, $ids);
    }

    public function test_dashboard_outlet_status_stays_inside_scope(): void
    {
        $res = $this->getJson('/api/v1/reports/dashboard-summary', $this->headers($this->storeManagerToken));

        $res->assertStatus(200);
        $res->assertJsonStructure([
            'data' => [
                'outlets' => [['id', 'name', 'status', 'is_active', 'last_transaction_at', 'has_transaction_today']],
                'freshness' => ['last_updated_at', 'has_transaction_today', 'is_delayed', 'status_label'],
            ],
        ]);

        $outlets = $res->json('data.outlets');
        $this->assertCount(1, $outlets);
        $this->assertSame($this->outletA1->id, $outlets[0]['id']);
        $this->assertSame('ACTIVE', $outlets[0]['status']);
        $this->assertTrue($outlets[0]['is_active']);
        $this->assertTrue($outlets[0]['has_transaction_today']);
    }

    public function test_dashboard_outlet_status_for_superadmin_lists_all_tenant_outlets(): void
    {
        $res = $this->getJson('/api/v1/reports/dashboard-summary', $this->headers($this->superadminToken));

        $res->assertStatus(200);

        $ids = collect($res->json('data.outlets'))->pluck('id')->sort()->values()->all();
        $expected = [$this->outletA1->id, $this->outletA2->id];
        sort($expected);

        $this->assertSame($expected, $ids);
        $res->assertJsonPath('data.metrics.active_outlets', 2);
    }
}
