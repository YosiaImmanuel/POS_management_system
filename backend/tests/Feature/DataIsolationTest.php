<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Customer;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Register;
use App\Models\Region;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji isolasi data antar-tenant (Global Scope + validasi outlet) (BRF-20).
 */
class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Organization $orgA;

    private Organization $orgB;

    private string $tokenA;

    private string $tokenB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        [$this->orgA, $this->tokenA] = $this->makeTenant('TNA', 'admin@tna.test');
        [$this->orgB, $this->tokenB] = $this->makeTenant('TNB', 'admin@tnb.test');
    }

    public function test_receipt_from_other_tenant_returns_404(): void
    {
        $outletB = $this->makeOutlet($this->orgB, 'B');
        $adminB  = User::where('email', 'admin@tnb.test')->firstOrFail();
        $orderB  = $this->makeOrder($this->orgB, $outletB, $adminB, 'ORD-TNB-001');

        $this->withHeaders($this->bearer($this->tokenA))
            ->getJson("/api/v1/pos/orders/{$orderB->id}/receipt")
            ->assertStatus(404);
    }

    public function test_receipt_from_other_outlet_same_tenant_returns_404(): void
    {
        $outletX = $this->makeOutlet($this->orgA, 'X');
        $outletY = $this->makeOutlet($this->orgA, 'Y');
        $adminA  = User::where('email', 'admin@tna.test')->firstOrFail();
        $orderY  = $this->makeOrder($this->orgA, $outletY, $adminA, 'ORD-TNA-Y');

        // Konteks aktif outlet X: struk order outlet Y tidak boleh terlihat.
        $this->withHeaders($this->bearer($this->tokenA) + ['X-Outlet-Id' => (string) $outletX->id])
            ->getJson("/api/v1/pos/orders/{$orderY->id}/receipt")
            ->assertStatus(404);
    }

    public function test_foreign_outlet_header_is_rejected_with_403(): void
    {
        $outletB = $this->makeOutlet($this->orgB, 'HB');

        $this->withHeaders($this->bearer($this->tokenA) + ['X-Outlet-Id' => (string) $outletB->id])
            ->getJson('/api/v1/pos/orders/active')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'OUTLET_ACCESS_DENIED');
    }

    public function test_product_search_returns_only_own_tenant_products(): void
    {
        Product::create([
            'organization_id' => $this->orgA->id, 'name' => 'Es Kopi Susu', 'sku' => 'ESP-A',
        ]);
        Product::create([
            'organization_id' => $this->orgB->id, 'name' => 'Es Teh Manis', 'sku' => 'EST-B',
        ]);

        $response = $this->withHeaders($this->bearer($this->tokenA))
            ->getJson('/api/v1/products?search=es')
            ->assertSuccessful();

        // Sekaligus membuktikan pencarian LOWER(...)-LIKE portabel jalan di SQLite.
        $response->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'ESP-A');
    }

    public function test_customer_search_returns_only_own_tenant_customers(): void
    {
        Customer::create([
            'organization_id' => $this->orgA->id, 'customer_code' => 'CUS-A',
            'name' => 'Budi', 'phone' => '0811000001',
        ]);
        Customer::create([
            'organization_id' => $this->orgB->id, 'customer_code' => 'CUS-B',
            'name' => 'Budi Santoso', 'phone' => '0811000002',
        ]);

        $this->withHeaders($this->bearer($this->tokenA))
            ->getJson('/api/v1/customers/search?q=budi')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customer_code', 'CUS-A');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeTenant(string $code, string $email): array
    {
        $org = Organization::create(['name' => "PT {$code}", 'code' => $code, 'is_active' => true]);

        $role = Role::where('name', 'SUPERADMIN_HQ')->firstOrFail();
        $user = User::create([
            'organization_id' => $org->id,
            'name'            => "Admin {$code}",
            'email'           => $email,
            'password'        => 'password123',
            'status'          => 'ACTIVE',
        ]);
        $user->roles()->sync([$role->id]);

        $token = $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');

        return [$org, $token];
    }

    private function makeOutlet(Organization $org, string $suffix): Outlet
    {
        $brand  = Brand::create(['organization_id' => $org->id, 'name' => "Brand {$suffix}", 'code' => "B{$suffix}", 'is_active' => true]);
        $region = Region::create(['organization_id' => $org->id, 'name' => $suffix, 'code' => "R{$suffix}"]);

        return Outlet::create([
            'organization_id' => $org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => "O{$suffix}",
            'name'            => "Outlet {$suffix}",
            'status'          => 'ACTIVE',
        ]);
    }

    private function makeOrder(Organization $org, Outlet $outlet, User $cashier, string $num): Order
    {
        $register = Register::create([
            'outlet_id' => $outlet->id, 'register_number' => "REG{$num}",
            'name' => "Kasir {$num}", 'is_active' => true,
        ]);
        $shift = Shift::create([
            'outlet_id' => $outlet->id, 'register_id' => $register->id,
            'user_id' => $cashier->id, 'opened_at' => now(),
            'starting_cash' => 0, 'status' => 'OPEN',
        ]);

        return Order::create([
            'organization_id' => $org->id,
            'outlet_id'       => $outlet->id,
            'register_id'     => $register->id,
            'shift_id'        => $shift->id,
            'cashier_id'      => $cashier->id,
            'order_number'    => $num,
            'idempotency_key' => $num,
            'status'          => 'COMPLETED',
        ]);
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }
}
