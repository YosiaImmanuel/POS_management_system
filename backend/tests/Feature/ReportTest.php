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
use App\Models\Permission;
use App\Models\Product;
use App\Models\Region;
use App\Models\Register;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;
    private Outlet $outlet;
    private Region $region;
    private User $superadmin;
    private User $storeManager;
    private User $cashier;
    private User $financeHead;

    private string $superadminToken;
    private string $storeManagerToken;
    private string $cashierToken;
    private string $financeHeadToken;
    private string $auditorToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create([
            'name'      => 'PT Laporan Resto',
            'code'      => 'RPT',
            'is_active' => true,
        ]);

        $brand = Brand::create([
            'organization_id' => $this->org->id,
            'name'            => 'Resto Brand',
            'code'            => 'RB',
            'is_active'       => true,
        ]);

        $this->region = Region::create([
            'organization_id' => $this->org->id,
            'name'            => 'Jakarta',
            'code'            => 'JKT',
        ]);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $this->region->id,
            'code'            => 'OUT-01',
            'name'            => 'Outlet Jakarta Pusat',
            'status'          => 'ACTIVE',
        ]);

        // Create warehouse
        $warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-01',
            'name'            => 'Gudang Outlet Jakarta',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        // Users & Tokens
        $this->superadminToken = $this->createTokenFor('SUPERADMIN_HQ', 'superadmin@rpt.test');
        $this->storeManagerToken = $this->createTokenFor('STORE_MANAGER', 'manager@rpt.test', $this->outlet);
        $this->cashierToken = $this->createTokenFor('CASHIER', 'kasir@rpt.test', $this->outlet);
        $this->financeHeadToken = $this->createTokenFor('FINANCE_HEAD', 'finance@rpt.test');
        $this->auditorToken = $this->createTokenFor('AUDITOR', 'auditor@rpt.test');

        // Create sample product and order
        $category = Category::create([
            'organization_id' => $this->org->id,
            'name'            => 'Makanan',
            'slug'            => 'makanan',
            'is_active'       => true,
        ]);

        $product = Product::create([
            'organization_id' => $this->org->id,
            'category_id'     => $category->id,
            'name'            => 'Nasi Goreng Spesial',
            'sku'             => 'NASGOR-01',
            'type'            => 'SIMPLE',
            'base_cost'       => 15000,
            'base_price'      => 25000,
            'is_active'       => true,
        ]);

        $register = Register::create([
            'outlet_id'       => $this->outlet->id,
            'register_number' => 'REG-01',
            'name'            => 'Kasir Utama',
            'is_active'       => true,
        ]);

        $shift = Shift::create([
            'outlet_id'            => $this->outlet->id,
            'register_id'          => $register->id,
            'user_id'              => $this->cashier->id,
            'opened_at'            => now()->subHours(4),
            'starting_cash'        => 200000,
            'expected_ending_cash' => 200000,
            'status'               => 'OPEN',
        ]);

        $order = Order::create([
            'organization_id'       => $this->org->id,
            'outlet_id'             => $this->outlet->id,
            'register_id'           => $register->id,
            'shift_id'              => $shift->id,
            'order_number'          => 'ORD-2026-0001',
            'idempotency_key'       => 'test-idem-0001',
            'order_type'            => 'DINE_IN',
            'subtotal'              => 50000,
            'discount_amount'       => 0,
            'tax_amount'            => 5000,
            'service_charge_amount' => 2500,
            'total_amount'          => 57500,
            'status'                => 'COMPLETED',
            'cashier_id'            => $this->cashier->id,
            'created_at'            => now(),
        ]);

        OrderItem::create([
            'order_id'       => $order->id,
            'product_id'     => $product->id,
            'quantity'       => 2,
            'unit_price'     => 25000,
            'total_price'    => 50000,
            'cost_price'     => 15000,
            'cost_resolved'  => true,
            'status'         => 'ACTIVE',
        ]);

        $paymentMethod = PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name'            => 'Tunai',
            'type'            => 'CASH',
            'code'            => 'CASH',
            'is_cash'         => true,
            'is_active'       => true,
        ]);

        Payment::create([
            'order_id'          => $order->id,
            'payment_method_id' => $paymentMethod->id,
            'amount_paid'       => 60000,
            'change_returned'   => 2500,
            'status'            => 'SUCCESS',
            'paid_at'           => now(),
            'cashier_id'        => $this->cashier->id,
        ]);
    }

    private function createTokenFor(string $roleName, string $email, ?Outlet $outlet = null): string
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name'            => $roleName,
            'email'           => $email,
            'password'        => bcrypt('password123'),
            'status'          => 'ACTIVE',
        ]);

        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        if ($outlet) {
            $user->outlets()->attach($outlet->id, ['is_primary' => true]);
        }

        if ($roleName === 'CASHIER') {
            $this->cashier = $user;
        }

        return $user->createToken('test-token')->plainTextToken;
    }

    private function authHeaders(string $token, ?Outlet $outlet = null): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];

        if ($outlet) {
            $headers['X-Outlet-Id'] = (string) $outlet->id;
        }

        return $headers;
    }

    public function test_superadmin_can_access_dashboard_summary(): void
    {
        $res = $this->getJson('/api/v1/reports/dashboard-summary', $this->authHeaders($this->superadminToken));
        $res->assertStatus(200);
        $res->assertJsonPath('success', true);
        $res->assertJsonStructure([
            'success',
            'data' => [
                'period' => ['start_date', 'end_date'],
                'metrics' => [
                    'total_orders',
                    'gross_sales',
                    'net_sales',
                    'gross_profit',
                    'average_order_value',
                ],
                'freshness',
            ],
        ]);
    }

    public function test_superadmin_can_access_all_report_endpoints(): void
    {
        $endpoints = [
            '/api/v1/reports/sales',
            '/api/v1/reports/products',
            '/api/v1/reports/payments',
            '/api/v1/reports/staff',
            '/api/v1/reports/inventory',
            '/api/v1/reports/financial',
            '/api/v1/reports/exceptions',
        ];

        foreach ($endpoints as $endpoint) {
            $res = $this->getJson($endpoint, $this->authHeaders($this->superadminToken));
            $res->assertStatus(200);
            $res->assertJsonPath('success', true);
        }
    }

    public function test_cashier_cannot_access_reports(): void
    {
        $res = $this->getJson('/api/v1/reports/sales', $this->authHeaders($this->cashierToken, $this->outlet));
        $res->assertStatus(403);
    }

    public function test_store_manager_can_access_sales_and_products(): void
    {
        $res = $this->getJson('/api/v1/reports/sales', $this->authHeaders($this->storeManagerToken, $this->outlet));
        $res->assertStatus(200);
        $res->assertJsonPath('success', true);

        $resProd = $this->getJson('/api/v1/reports/products', $this->authHeaders($this->storeManagerToken, $this->outlet));
        $resProd->assertStatus(200);
        $resProd->assertJsonPath('success', true);
    }

    public function test_store_manager_cannot_access_payment_and_exception_reports(): void
    {
        // Payment & audit/exception adalah ranah Finance/Internal Audit (FRD-10 SC-RPT-08/10).
        $this->getJson('/api/v1/reports/payments', $this->authHeaders($this->storeManagerToken, $this->outlet))
            ->assertStatus(403);

        $this->getJson('/api/v1/reports/exceptions', $this->authHeaders($this->storeManagerToken, $this->outlet))
            ->assertStatus(403);
    }

    public function test_finance_head_can_access_payment_report_but_not_exception_report(): void
    {
        $this->getJson('/api/v1/reports/payments', $this->authHeaders($this->financeHeadToken))
            ->assertStatus(200);

        // FRD-10 SC-RPT-10: audit & exception hanya untuk Internal Audit.
        $this->getJson('/api/v1/reports/exceptions', $this->authHeaders($this->financeHeadToken))
            ->assertStatus(403);
    }

    public function test_auditor_can_access_exception_report(): void
    {
        $this->getJson('/api/v1/reports/exceptions', $this->authHeaders($this->auditorToken))
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_finance_head_can_access_inventory_report(): void
    {
        // FRD-10 SC-RPT-06: Finance termasuk aktor laporan inventori.
        $this->getJson('/api/v1/reports/inventory', $this->authHeaders($this->financeHeadToken))
            ->assertStatus(200);
    }

    public function test_finance_head_can_export_inventory_report(): void
    {
        $this->get('/api/v1/reports/export?type=inventory', $this->authHeaders($this->financeHeadToken))
            ->assertStatus(200);
    }

    public function test_finance_head_can_access_financial_report(): void
    {
        $res = $this->getJson('/api/v1/reports/financial', $this->authHeaders($this->financeHeadToken));
        $res->assertStatus(200);
        $res->assertJsonPath('success', true);
        $res->assertJsonStructure([
            'success',
            'data' => [
                'financial_summary' => [
                    'gross_sales',
                    'net_sales',
                    'total_cogs',
                    'gross_profit',
                    'total_tax',
                    'total_service_charge',
                ],
            ],
        ]);
    }

    public function test_export_report_csv(): void
    {
        $res = $this->get('/api/v1/reports/export?type=sales', $this->authHeaders($this->superadminToken));
        $res->assertStatus(200);
        $res->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_store_manager_cannot_export_financial_report(): void
    {
        $res = $this->get('/api/v1/reports/export?type=financial', $this->authHeaders($this->storeManagerToken, $this->outlet));

        $res->assertStatus(403);
        $res->assertJsonPath('error_code', 'FORBIDDEN');
    }

    public function test_store_manager_cannot_export_payment_and_exception_reports(): void
    {
        // Ekspor tidak boleh menjadi jalan pintas melewati permission halaman.
        $this->get('/api/v1/reports/export?type=payments', $this->authHeaders($this->storeManagerToken, $this->outlet))
            ->assertStatus(403);

        $this->get('/api/v1/reports/export?type=exceptions', $this->authHeaders($this->storeManagerToken, $this->outlet))
            ->assertStatus(403);
    }

    public function test_finance_head_can_export_financial_report(): void
    {
        $res = $this->get('/api/v1/reports/export?type=financial', $this->authHeaders($this->financeHeadToken));

        $res->assertStatus(200);
        $this->assertStringContainsString('Laba Kotor (Gross Profit)', $res->streamedContent());
    }

    public function test_finance_head_cannot_export_exception_report(): void
    {
        $this->get('/api/v1/reports/export?type=exceptions', $this->authHeaders($this->financeHeadToken))
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'FORBIDDEN');
    }

    public function test_auditor_can_export_exception_report(): void
    {
        $this->get('/api/v1/reports/export?type=exceptions', $this->authHeaders($this->auditorToken))
            ->assertStatus(200);
    }

    public function test_product_export_hides_cost_and_margin_for_sales_only_user(): void
    {
        $res = $this->get('/api/v1/reports/export?type=products', $this->authHeaders($this->storeManagerToken, $this->outlet));

        $res->assertStatus(200);
        $csv = $res->streamedContent();

        $this->assertStringContainsString('Total Omzet', $csv);
        $this->assertStringNotContainsString('HPP', $csv);
        $this->assertStringNotContainsString('Margin', $csv);
    }

    public function test_superadmin_product_export_includes_cost_and_margin(): void
    {
        $res = $this->get('/api/v1/reports/export?type=products', $this->authHeaders($this->superadminToken));

        $res->assertStatus(200);
        $csv = $res->streamedContent();

        $this->assertStringContainsString('Total HPP', $csv);
        $this->assertStringContainsString('Margin', $csv);
    }

    public function test_export_rejects_unknown_report_type(): void
    {
        $res = $this->get('/api/v1/reports/export?type=rahasia', $this->authHeaders($this->superadminToken));

        $res->assertStatus(422);
        $res->assertJsonPath('error_code', 'INVALID_REPORT_TYPE');
    }

    public function test_dashboard_hides_financial_metrics_for_sales_only_user(): void
    {
        $res = $this->getJson('/api/v1/reports/dashboard-summary', $this->authHeaders($this->storeManagerToken, $this->outlet));

        $res->assertStatus(200);
        $res->assertJsonPath('data.can_view_financial', false);
        $res->assertJsonPath('data.metrics.gross_profit', null);
        $res->assertJsonPath('data.metrics.total_cogs', null);
        $res->assertJsonPath('data.metrics.gross_margin_percent', null);
    }

    public function test_dashboard_shows_financial_metrics_for_finance_head(): void
    {
        $res = $this->getJson('/api/v1/reports/dashboard-summary', $this->authHeaders($this->financeHeadToken));

        $res->assertStatus(200);
        $res->assertJsonPath('data.can_view_financial', true);
        $this->assertNotNull($res->json('data.metrics.gross_profit'));
    }

    public function test_product_report_hides_cost_and_margin_for_sales_only_user(): void
    {
        $res = $this->getJson('/api/v1/reports/products', $this->authHeaders($this->storeManagerToken, $this->outlet));

        $res->assertStatus(200);
        $res->assertJsonPath('data.can_view_financial', false);
        $res->assertJsonPath('data.summary.total_gross_profit', null);

        $product = $res->json('data.products.0');
        $this->assertArrayNotHasKey('total_cost', $product);
        $this->assertArrayNotHasKey('gross_profit', $product);
        $this->assertArrayNotHasKey('margin_percent', $product);
    }

    public function test_product_report_shows_cost_and_margin_for_finance_head(): void
    {
        $res = $this->getJson('/api/v1/reports/products', $this->authHeaders($this->financeHeadToken));

        $res->assertStatus(200);
        $res->assertJsonPath('data.can_view_financial', true);

        $product = $res->json('data.products.0');
        $this->assertArrayHasKey('total_cost', $product);
        $this->assertArrayHasKey('gross_profit', $product);
        $this->assertArrayHasKey('margin_percent', $product);
    }

    private function createAreaManagerToken(): string
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name'            => 'Area Manager',
            'email'           => 'area.manager@rpt.test',
            'password'        => bcrypt('password123'),
            'status'          => 'ACTIVE',
        ]);

        $user->roles()->attach(Role::where('name', 'AREA_MANAGER')->value('id'));
        $user->regions()->attach($this->region->id);

        return $user->createToken('test-token')->plainTextToken;
    }

    public function test_area_manager_can_access_staff_report_but_not_inventory(): void
    {
        $token = $this->createAreaManagerToken();

        $this->getJson('/api/v1/reports/staff', $this->authHeaders($token))
            ->assertStatus(200);

        $this->getJson('/api/v1/reports/inventory', $this->authHeaders($token))
            ->assertStatus(403);
    }

    // Rekonsiliasi kas shift (X/Z) bukan data laporan penjualan: role dengan
    // report:view_sales saja tidak boleh menerima selisih kas outlet.
    public function test_staff_report_hides_shift_reconciliation_without_shift_permission(): void
    {
        $token = $this->createAreaManagerToken();

        $this->getJson('/api/v1/reports/staff', $this->authHeaders($token))
            ->assertStatus(200)
            ->assertJsonPath('data.can_view_shift_reconciliation', false)
            ->assertJsonPath('data.summary.shifts_with_discrepancy', null)
            ->assertJsonPath('data.summary.total_difference_amount', null)
            ->assertJsonCount(0, 'data.recent_shifts');
    }

    public function test_staff_report_shows_shift_reconciliation_for_store_manager(): void
    {
        $token = $this->createTokenFor('STORE_MANAGER', 'store.manager.staff@rpt.test', $this->outlet);

        $this->getJson('/api/v1/reports/staff', $this->authHeaders($token, $this->outlet))
            ->assertStatus(200)
            ->assertJsonPath('data.can_view_shift_reconciliation', true);
    }

    private function createVoidedItem(): void
    {
        $order = Order::where('order_number', 'ORD-2026-0001')->firstOrFail();

        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => OrderItem::where('order_id', $order->id)->value('product_id'),
            'quantity'      => 1,
            'unit_price'    => 25000,
            'total_price'   => 25000,
            'cost_price'    => 15000,
            'cost_resolved' => true,
            'status'        => 'VOIDED',
        ]);
    }

    // Nilai void adalah nominal uang → hanya report:view_financial.
    public function test_staff_report_hides_void_value_without_financial_permission(): void
    {
        $this->createVoidedItem();
        $token = $this->createAreaManagerToken();

        $res = $this->getJson('/api/v1/reports/staff', $this->authHeaders($token))->assertStatus(200);
        $row = collect($res->json('data.staff_performance'))->firstWhere('user_name', 'CASHIER');

        $this->assertSame(1, $row['void_item_count']);
        $this->assertNull($row['total_void_value']);
    }

    public function test_staff_report_shows_void_value_for_finance_head(): void
    {
        $this->createVoidedItem();

        $res = $this->getJson('/api/v1/reports/staff', $this->authHeaders($this->financeHeadToken))->assertStatus(200);
        $row = collect($res->json('data.staff_performance'))->firstWhere('user_name', 'CASHIER');

        $this->assertSame(1, $row['void_item_count']);
        $this->assertEquals(25000, $row['total_void_value']);
    }

    // Outlet Manager berwenang membatalkan item (pos:void_item), jadi boleh
    // melihat nominal void outletnya sendiri.
    public function test_staff_report_shows_void_value_for_store_manager(): void
    {
        $this->createVoidedItem();

        $res = $this->getJson('/api/v1/reports/staff', $this->authHeaders($this->storeManagerToken, $this->outlet))
            ->assertStatus(200);
        $row = collect($res->json('data.staff_performance'))->firstWhere('user_name', 'CASHIER');

        $this->assertSame(1, $row['void_item_count']);
        $this->assertEquals(25000, $row['total_void_value']);
    }

    public function test_staff_export_hides_void_value_without_financial_permission(): void
    {
        $this->createVoidedItem();
        $token = $this->createAreaManagerToken();

        $res = $this->get('/api/v1/reports/export?type=staff', $this->authHeaders($token));
        $res->assertStatus(200);

        $csv = $res->streamedContent();
        $this->assertStringContainsString('Jumlah Void', $csv);
        $this->assertStringNotContainsString('Total Nilai Void', $csv);
    }

    public function test_staff_export_includes_void_value_for_store_manager(): void
    {
        $this->createVoidedItem();

        $csv = $this->get('/api/v1/reports/export?type=staff', $this->authHeaders($this->storeManagerToken, $this->outlet))
            ->assertStatus(200)
            ->streamedContent();

        $this->assertStringContainsString('Total Nilai Void', $csv);
    }

    public function test_auditor_can_access_inventory_report(): void
    {
        $this->getJson('/api/v1/reports/inventory', $this->authHeaders($this->auditorToken))
            ->assertStatus(200);
    }

    public function test_inventory_export_requires_inventory_permission(): void
    {
        $token = $this->createAreaManagerToken();

        $this->get('/api/v1/reports/export?type=inventory', $this->authHeaders($token))
            ->assertStatus(403);

        $this->get('/api/v1/reports/export?type=staff', $this->authHeaders($token))
            ->assertStatus(200);
    }

    public function test_inventory_view_alone_does_not_grant_staff_report(): void
    {
        $role = Role::create([
            'organization_id' => null,
            'name'            => 'INVENTORY_ONLY',
            'guard_name'      => 'web',
            'description'     => 'Role uji: hanya inventory:view',
            'is_system_role'  => false,
        ]);
        $role->permissions()->attach(Permission::where('name', 'inventory:view')->value('id'));

        $user = User::create([
            'organization_id' => $this->org->id,
            'name'            => 'Inventory Only',
            'email'           => 'inventory.only@rpt.test',
            'password'        => bcrypt('password123'),
            'status'          => 'ACTIVE',
        ]);
        $user->roles()->attach($role->id);
        $user->outlets()->attach($this->outlet->id, ['is_primary' => true]);

        $token = $user->createToken('test-token')->plainTextToken;

        $this->getJson('/api/v1/reports/inventory', $this->authHeaders($token))
            ->assertStatus(200);

        $this->getJson('/api/v1/reports/staff', $this->authHeaders($token))
            ->assertStatus(403);
    }

    public function test_net_sales_uses_same_definition_across_dashboard_sales_and_financial(): void
    {
        $base = Order::first();

        // Order kedua dengan diskon: subtotal 20.000 - diskon 5.000 = net 15.000.
        Order::create([
            'organization_id'       => $this->org->id,
            'outlet_id'             => $this->outlet->id,
            'register_id'           => $base->register_id,
            'shift_id'              => $base->shift_id,
            'order_number'          => 'ORD-2026-0002',
            'idempotency_key'       => 'test-idem-0002',
            'order_type'            => 'TAKE_AWAY',
            'subtotal'              => 20000,
            'discount_amount'       => 5000,
            'tax_amount'            => 2000,
            'service_charge_amount' => 0,
            'total_amount'          => 17000,
            'status'                => 'COMPLETED',
            'cashier_id'            => $this->cashier->id,
            'created_at'            => now(),
        ]);

        // Total: bruto 70.000, diskon 5.000, net 65.000, ditagihkan 74.500.
        $sales = $this->getJson('/api/v1/reports/sales', $this->authHeaders($this->superadminToken))->json('data');
        $dashboard = $this->getJson('/api/v1/reports/dashboard-summary', $this->authHeaders($this->superadminToken))->json('data.metrics');
        $financial = $this->getJson('/api/v1/reports/financial', $this->authHeaders($this->financeHeadToken))->json('data.financial_summary');

        $this->assertEqualsWithDelta(70000, $sales['summary']['gross_sales'], 0.01);
        $this->assertEqualsWithDelta(5000, $sales['summary']['total_discount'], 0.01);
        $this->assertEqualsWithDelta(65000, $sales['summary']['net_sales'], 0.01);
        $this->assertEqualsWithDelta(74500, $sales['summary']['total_revenue'], 0.01);
        $this->assertEqualsWithDelta(32500, $sales['summary']['average_order_value'], 0.01);

        // Net Sales harus sama di ketiga laporan.
        $this->assertEqualsWithDelta($sales['summary']['net_sales'], $dashboard['net_sales'], 0.01);
        $this->assertEqualsWithDelta($sales['summary']['net_sales'], $financial['net_sales'], 0.01);

        // Breakdown dan tren harian memakai basis yang sama.
        $this->assertEqualsWithDelta(65000, $sales['daily_trend'][0]['net_sales'], 0.01);
        $this->assertEqualsWithDelta(65000, $sales['outlet_breakdown'][0]['net_sales'], 0.01);
        $this->assertEqualsWithDelta(
            65000,
            array_sum(array_column($sales['order_type_breakdown'], 'net_sales')),
            0.01,
        );
    }
}
