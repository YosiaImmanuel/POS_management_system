<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletOverride;
use App\Models\Brand;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * RBAC end-to-end: middleware CheckUserPermission (BRF-19).
 */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outlet;

    private string $cashierToken;

    private string $brandManagerToken;

    private string $storeManagerToken;

    private string $auditorToken;

    private string $kitchenToken;

    private string $superadminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT RBAC', 'code' => 'RBC', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand RBC', 'code' => 'BRBC', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'RJKT']);
        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'RBC-01', 'name' => 'Outlet RBC', 'status' => 'ACTIVE',
        ]);

        $outlet = $this->outlet;

        $this->cashierToken      = $this->makeAndLogin('CASHIER', 'kasir@rbac.test', $outlet);
        $this->brandManagerToken = $this->makeAndLogin('BRAND_MANAGER', 'brand@rbac.test', $outlet);
        $this->storeManagerToken = $this->makeAndLogin('STORE_MANAGER', 'manager@rbac.test', $outlet);
        $this->auditorToken    = $this->makeAndLogin('AUDITOR', 'auditor@rbac.test', $outlet);
        $this->kitchenToken    = $this->makeAndLogin('KITCHEN_STAFF', 'dapur@rbac.test', $outlet);
        $this->superadminToken = $this->makeAndLogin('SUPERADMIN_HQ', 'admin@rbac.test', $outlet);
    }

    public function test_cashier_cannot_list_users(): void
    {
        $this->getJson('/api/v1/users', $this->bearer($this->cashierToken))
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'FORBIDDEN');
    }

    public function test_cashier_cannot_list_roles(): void
    {
        $this->getJson('/api/v1/roles', $this->bearer($this->cashierToken))
            ->assertStatus(403);
    }

    public function test_cashier_cannot_create_kds_station(): void
    {
        $this->postJson('/api/v1/kds/stations', [
            'name' => 'Station Grill', 'outlet_id' => 1,
        ], $this->bearer($this->cashierToken))->assertStatus(403);
    }

    public function test_cashier_cannot_manage_categories(): void
    {
        $this->postJson('/api/v1/categories', [
            'name' => 'Makanan',
        ], $this->bearer($this->cashierToken))->assertStatus(403);
    }

    public function test_kitchen_staff_can_read_kds_tickets_but_not_manage_stations(): void
    {
        $this->getJson('/api/v1/kds/tickets', $this->bearer($this->kitchenToken))
            ->assertSuccessful();

        $this->postJson('/api/v1/kds/stations', [
            'name' => 'Station Grill', 'outlet_id' => 1,
        ], $this->bearer($this->kitchenToken))->assertStatus(403);
    }

    public function test_auditor_can_read_products_but_not_create_them(): void
    {
        $this->getJson('/api/v1/products', $this->bearer($this->auditorToken))
            ->assertSuccessful();

        $this->postJson('/api/v1/products', [
            'name' => 'Produk Baru', 'sku' => 'SKU-NEW', 'base_price' => 1000,
        ], $this->bearer($this->auditorToken))->assertStatus(403);
    }

    public function test_get_warehouses_allowed_for_inventory_viewer(): void
    {
        // Auditor punya inventory:view → daftar gudang (untuk dropdown) tetap boleh.
        $this->getJson('/api/v1/warehouses', $this->bearer($this->auditorToken))
            ->assertSuccessful();
    }

    public function test_superadmin_passes_all_permission_gates(): void
    {
        $this->getJson('/api/v1/users', $this->bearer($this->superadminToken))
            ->assertSuccessful();

        $this->getJson('/api/v1/roles', $this->bearer($this->superadminToken))
            ->assertSuccessful();
    }

    public function test_pos_terminal_routes_require_pos_access(): void
    {
        // Auditor tidak punya pos:access → seluruh endpoint terminal kasir ditolak.
        foreach (['/api/v1/pos/catalog', '/api/v1/pos/orders/active', '/api/v1/pos/orders/history'] as $uri) {
            $this->getJson($uri, $this->bearer($this->auditorToken))
                ->assertStatus(403);
        }
    }

    public function test_governance_permissions_are_read_only_for_brand_and_outlet_roles(): void
    {
        $brandManager = Role::where('name', 'BRAND_MANAGER')->firstOrFail();
        foreach (['template:view', 'distribution:view', 'override:view'] as $perm) {
            $this->assertTrue($brandManager->hasPermission($perm), "BRAND_MANAGER harus punya {$perm}");
        }
        foreach (['template:manage', 'distribution:manage', 'override:manage'] as $perm) {
            $this->assertFalse($brandManager->hasPermission($perm), "BRAND_MANAGER tidak boleh punya {$perm}");
        }

        $storeManager = Role::where('name', 'STORE_MANAGER')->firstOrFail();
        $this->assertTrue($storeManager->hasPermission('override:view'));
        $this->assertFalse($storeManager->hasPermission('override:manage'));
        $this->assertFalse($storeManager->hasPermission('template:view'));
        $this->assertFalse($storeManager->hasPermission('distribution:view'));
    }

    public function test_brand_manager_can_read_governance_but_not_manage(): void
    {
        // PRD-02: template, distribusi, dan override ditetapkan HQ — brand hanya memantau.
        $this->getJson('/api/v1/config-templates', $this->bearer($this->brandManagerToken))
            ->assertSuccessful();
        $this->postJson('/api/v1/config-templates', [
            'name' => 'Template Baru', 'code' => 'TPL-NEW',
        ], $this->bearer($this->brandManagerToken))->assertStatus(403);

        $this->getJson('/api/v1/outlet-groups', $this->bearer($this->brandManagerToken))
            ->assertSuccessful();
        $this->postJson('/api/v1/outlet-groups', [
            'name' => 'Grup Baru',
        ], $this->bearer($this->brandManagerToken))->assertStatus(403);

        $this->getJson('/api/v1/distributions', $this->bearer($this->brandManagerToken))
            ->assertSuccessful();
        $this->getJson('/api/v1/overrides/active', $this->bearer($this->brandManagerToken))
            ->assertSuccessful();
        $this->postJson('/api/v1/overrides/1/revert', [], $this->bearer($this->brandManagerToken))
            ->assertStatus(403);
    }

    public function test_store_manager_only_sees_overrides_of_assigned_outlets(): void
    {
        $otherOutlet = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $this->outlet->brand_id,
            'region_id'       => $this->outlet->region_id,
            'code'            => 'RBC-02',
            'name'            => 'Outlet RBC 2',
            'status'          => 'ACTIVE',
        ]);

        foreach ([$this->outlet, $otherOutlet] as $outlet) {
            OutletOverride::create([
                'organization_id' => $this->org->id,
                'outlet_id'       => $outlet->id,
                'config_key'      => 'tax_rate',
                'central_value'   => '10',
                'override_value'  => '11',
                'status'          => 'ACTIVE',
            ]);
        }

        $storeManager = $this->getJson('/api/v1/overrides/active', $this->bearer($this->storeManagerToken))
            ->assertSuccessful();
        $this->assertCount(1, $storeManager->json('data'));
        $this->assertSame($this->outlet->id, $storeManager->json('data.0.outlet_id'));

        // HQ tetap melihat seluruh organisasi.
        $superadmin = $this->getJson('/api/v1/overrides/active', $this->bearer($this->superadminToken))
            ->assertSuccessful();
        $this->assertCount(2, $superadmin->json('data'));
    }

    public function test_store_manager_cannot_revert_override(): void
    {
        // Revert adalah kewenangan HQ (BR-HQ-09), bukan outlet.
        $this->postJson('/api/v1/overrides/1/revert', [], $this->bearer($this->storeManagerToken))
            ->assertStatus(403);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeAndLogin(string $roleName, string $email, Outlet $outlet): string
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
        $user->outlets()->attach($outlet->id, ['is_primary' => true]);

        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }
}
