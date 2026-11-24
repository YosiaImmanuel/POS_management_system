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
    private User $superadmin;
    private User $storeManager;
    private User $cashier;
    private User $financeHead;

    private string $superadminToken;
    private string $storeManagerToken;
    private string $cashierToken;
    private string $financeHeadToken;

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

        $region = Region::create([
            'organization_id' => $this->org->id,
            'name'            => 'Jakarta',
            'code'            => 'JKT',
        ]);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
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
}
