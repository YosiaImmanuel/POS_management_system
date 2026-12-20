<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\ConfigurationTemplate;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletOverride;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\KdsDisplayRoleSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guard pengelolaan staf & gudang oleh Outlet Manager (STORE_MANAGER).
 *
 * Batas kewenangan: hanya role operasional outlet (CASHIER, KITCHEN_STAFF,
 * WAITER, KDS_DISPLAY) dan hanya outlet/gudang miliknya — BR-HQ-12.
 */
class StaffManagementScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Brand $brand;

    private Region $region;

    private Outlet $outletA;

    private Outlet $outletB;

    private string $storeManagerToken;

    private string $superadminToken;

    private string $brandManagerToken;

    private string $financeHeadToken;

    private string $auditorToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(KdsDisplayRoleSeeder::class);
        $this->seed(PlatformAdminSeeder::class);

        $this->org = Organization::create(['name' => 'PT Scope', 'code' => 'SCP', 'is_active' => true]);

        $this->brand = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand SCP', 'code' => 'BSCP', 'is_active' => true]);
        $brand = $this->brand;
        $this->region = Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'RSCP']);

        $this->outletA = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $this->region->id,
            'code' => 'SCP-01', 'name' => 'Outlet A', 'status' => 'ACTIVE',
        ]);
        $this->outletB = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $this->region->id,
            'code' => 'SCP-02', 'name' => 'Outlet B', 'status' => 'ACTIVE',
        ]);

        $this->storeManagerToken = $this->makeAndLogin('STORE_MANAGER', 'sm@scope.test', [$this->outletA]);
        $this->superadminToken   = $this->makeAndLogin('SUPERADMIN_HQ', 'hq@scope.test', [$this->outletA]);
        $this->brandManagerToken = $this->makeAndLogin('BRAND_MANAGER', 'bm.scope@scope.test', [$this->outletA]);
        $this->financeHeadToken  = $this->makeAndLogin('FINANCE_HEAD', 'fin@scope.test', [$this->outletA]);
        $this->auditorToken      = $this->makeAndLogin('AUDITOR', 'audit@scope.test', [$this->outletA]);
    }

    public function test_store_manager_can_create_staff_in_own_outlet(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasir.baru@scope.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('CASHIER')],
            'outlet_ids' => [$this->outletA->id],
            'primary_outlet_id' => $this->outletA->id,
        ], $this->bearer($this->storeManagerToken))->assertCreated();
    }

    public function test_store_manager_cannot_assign_privileged_role(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Penyusup',
            'email' => 'penyusup@scope.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('SUPERADMIN_HQ')],
            'outlet_ids' => [$this->outletA->id],
        ], $this->bearer($this->storeManagerToken))->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@scope.test']);
    }

    public function test_store_manager_cannot_assign_outlet_outside_scope(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Kasir Outlet B',
            'email' => 'kasir.b@scope.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('CASHIER')],
            'outlet_ids' => [$this->outletB->id],
        ], $this->bearer($this->storeManagerToken))->assertStatus(422);
    }

    public function test_store_manager_can_update_own_outlet_cashier(): void
    {
        $cashier = $this->makeUser('CASHIER', 'kasir@scope.test', [$this->outletA]);

        $this->putJson("/api/v1/users/{$cashier->id}", [
            'name' => 'Kasir Diubah',
        ], $this->bearer($this->storeManagerToken))->assertSuccessful();
    }

    public function test_store_manager_cannot_update_user_with_higher_role(): void
    {
        $brandManager = $this->makeUser('BRAND_MANAGER', 'bm@scope.test', [$this->outletA]);

        $this->putJson("/api/v1/users/{$brandManager->id}", [
            'name' => 'Diubah',
        ], $this->bearer($this->storeManagerToken))->assertStatus(403);

        $this->patchJson("/api/v1/users/{$brandManager->id}/status", [
            'status' => 'SUSPENDED',
        ], $this->bearer($this->storeManagerToken))->assertStatus(403);
    }

    public function test_role_list_for_store_manager_only_shows_assignable_roles(): void
    {
        $names = collect(
            $this->getJson('/api/v1/roles', $this->bearer($this->storeManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->sort()->values()->all();

        $this->assertSame(['CASHIER', 'KDS_DISPLAY', 'KITCHEN_STAFF', 'WAITER'], $names);
    }

    public function test_retail_store_manager_cannot_list_or_assign_fnb_roles(): void
    {
        $retailOutlet = $this->makeOutletWithBusinessType('RETAIL', 'SCP-RTL');
        $token = $this->makeAndLogin('STORE_MANAGER', 'sm.retail@scope.test', [$retailOutlet]);

        $names = collect(
            $this->getJson('/api/v1/roles', $this->bearer($token))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->sort()->values()->all();

        $this->assertSame(['CASHIER'], $names);

        foreach (['KITCHEN_STAFF', 'WAITER', 'KDS_DISPLAY'] as $roleName) {
            $email = strtolower($roleName).'.retail@scope.test';

            $this->postJson('/api/v1/users', [
                'name' => "Staf {$roleName}",
                'email' => $email,
                'password' => 'password123',
                'role_ids' => [$this->roleId($roleName)],
                'outlet_ids' => [$retailOutlet->id],
            ], $this->bearer($token))->assertStatus(422);

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        $this->postJson('/api/v1/users', [
            'name' => 'Kasir Retail',
            'email' => 'kasir.retail@scope.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('CASHIER')],
            'outlet_ids' => [$retailOutlet->id],
        ], $this->bearer($token))->assertCreated();
    }

    public function test_fnb_store_manager_can_still_list_and_assign_fnb_roles(): void
    {
        $fnbOutlet = $this->makeOutletWithBusinessType('FNB', 'SCP-FNB');
        $token = $this->makeAndLogin('STORE_MANAGER', 'sm.fnb@scope.test', [$fnbOutlet]);

        $names = collect(
            $this->getJson('/api/v1/roles', $this->bearer($token))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->sort()->values()->all();

        $this->assertSame(['CASHIER', 'KDS_DISPLAY', 'KITCHEN_STAFF', 'WAITER'], $names);

        $this->postJson('/api/v1/users', [
            'name' => 'Pelayan Baru',
            'email' => 'waiter.fnb@scope.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('WAITER')],
            'outlet_ids' => [$fnbOutlet->id],
        ], $this->bearer($token))->assertCreated();
    }

    public function test_role_list_excludes_platform_admin(): void
    {
        $names = collect(
            $this->getJson('/api/v1/roles', $this->bearer($this->superadminToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->all();

        $this->assertNotContains('PLATFORM_ADMIN', $names);
        $this->assertContains('BRAND_MANAGER', $names);
    }

    public function test_store_manager_can_create_store_warehouse_for_own_outlet(): void
    {
        $this->postJson('/api/v1/warehouses', [
            'outlet_id' => $this->outletA->id,
            'code' => 'WH-A',
            'name' => 'Gudang Outlet A',
            'type' => 'STORE_STORAGE',
        ], $this->bearer($this->storeManagerToken))->assertCreated();
    }

    public function test_store_manager_cannot_create_central_warehouse(): void
    {
        $this->postJson('/api/v1/warehouses', [
            'outlet_id' => null,
            'code' => 'WH-PUSAT',
            'name' => 'Gudang Pusat',
            'type' => 'CENTRAL_WAREHOUSE',
        ], $this->bearer($this->storeManagerToken))->assertStatus(422);

        $this->postJson('/api/v1/warehouses', [
            'outlet_id' => $this->outletA->id,
            'code' => 'WH-CK',
            'name' => 'Central Kitchen',
            'type' => 'CENTRAL_KITCHEN',
        ], $this->bearer($this->storeManagerToken))->assertStatus(422);
    }

    public function test_store_manager_cannot_manage_other_outlet_warehouse(): void
    {
        $warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id' => $this->outletB->id,
            'code' => 'WH-B',
            'name' => 'Gudang Outlet B',
            'type' => 'STORE_STORAGE',
        ]);

        $this->putJson("/api/v1/warehouses/{$warehouse->id}", [
            'name' => 'Diubah',
        ], $this->bearer($this->storeManagerToken))->assertStatus(403);

        $this->deleteJson("/api/v1/warehouses/{$warehouse->id}", [], $this->bearer($this->storeManagerToken))
            ->assertStatus(403);
    }

    public function test_store_manager_only_lists_and_opens_staff_of_own_outlet(): void
    {
        $ownCashier   = $this->makeUser('CASHIER', 'kasir.a@scope.test', [$this->outletA]);
        $otherCashier = $this->makeUser('CASHIER', 'kasir.b@scope.test', [$this->outletB]);

        $list = $this->getJson('/api/v1/users', $this->bearer($this->storeManagerToken))
            ->assertSuccessful();
        $emails = collect($list->json('data.data'))->pluck('email')->all();

        $this->assertContains('kasir.a@scope.test', $emails);
        $this->assertNotContains('kasir.b@scope.test', $emails);

        $this->getJson("/api/v1/users/{$otherCashier->id}", $this->bearer($this->storeManagerToken))
            ->assertStatus(403);
        $this->getJson("/api/v1/users/{$ownCashier->id}", $this->bearer($this->storeManagerToken))
            ->assertSuccessful();
    }

    public function test_superadmin_keeps_full_staff_and_warehouse_access(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Manajer Brand',
            'email' => 'bm.baru@scope.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('BRAND_MANAGER')],
            'outlet_ids' => [$this->outletB->id],
            'brand_ids' => [$this->brand->id],
        ], $this->bearer($this->superadminToken))->assertCreated();

        $this->postJson('/api/v1/warehouses', [
            'outlet_id' => null,
            'code' => 'WH-HQ',
            'name' => 'Gudang Pusat HQ',
            'type' => 'CENTRAL_WAREHOUSE',
        ], $this->bearer($this->superadminToken))->assertCreated();
    }

    public function test_org_wide_roles_see_all_outlets_without_assignment(): void
    {
        // Brand Manager bukan org-wide: ia hanya melihat outlet brand-nya
        // (diuji di BrandCatalogScopeTest).
        foreach ([$this->financeHeadToken, $this->auditorToken] as $token) {
            $ids = collect(
                $this->getJson('/api/v1/outlets', $this->bearer($token))->assertSuccessful()->json('data')
            )->pluck('id')->all();

            $this->assertContains($this->outletA->id, $ids);
            $this->assertContains($this->outletB->id, $ids);
        }
    }

    public function test_outlet_manager_list_stays_scoped_to_assigned_outlets(): void
    {
        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->storeManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertSame([$this->outletA->id], $ids);
    }

    public function test_org_wide_roles_see_overrides_of_all_outlets(): void
    {
        foreach ([$this->outletA, $this->outletB] as $outlet) {
            OutletOverride::create([
                'organization_id' => $this->org->id,
                'outlet_id'       => $outlet->id,
                'config_key'      => 'tax_rate',
                'central_value'   => '10',
                'override_value'  => '11',
                'status'          => 'ACTIVE',
            ]);
        }

        // Brand Manager hanya melihat override brand-nya (BrandCatalogScopeTest).
        $storeView = $this->getJson('/api/v1/overrides/active', $this->bearer($this->storeManagerToken))
            ->assertSuccessful();
        $this->assertCount(1, $storeView->json('data'));
    }

    public function test_creating_outlet_bound_role_without_outlet_fails(): void
    {
        $cashierRoleId = $this->roleId('CASHIER');

        $response = $this->postJson('/api/v1/users', [
            'name'       => 'Kasir Tanpa Cabang',
            'email'      => 'kasir_no_outlet@test.com',
            'password'   => 'password123',
            'role_ids'   => [$cashierRoleId],
            'outlet_ids' => [],
        ], $this->bearer($this->superadminToken));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['outlet_ids']);
    }

    public function test_creating_org_wide_role_without_outlet_succeeds(): void
    {
        $financeRoleId = $this->roleId('FINANCE_HEAD');

        $response = $this->postJson('/api/v1/users', [
            'name'       => 'Head Finance Baru',
            'email'      => 'head_finance_new@test.com',
            'password'   => 'password123',
            'role_ids'   => [$financeRoleId],
            'outlet_ids' => [],
        ], $this->bearer($this->superadminToken));

        $response->assertStatus(201)
            ->assertJsonPath('data.roles.0.name', 'FINANCE_HEAD');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function roleId(string $name): int
    {
        return Role::where('name', $name)->firstOrFail()->id;
    }

    private function makeOutletWithBusinessType(string $businessType, string $code): Outlet
    {
        $template = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => "Tpl {$code}",
            'code' => "TPL-{$code}",
            'config' => ['business_type' => $businessType],
            'is_active' => true,
        ]);

        return Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id' => $this->brand->id,
            'region_id' => $this->region->id,
            'configuration_template_id' => $template->id,
            'code' => $code,
            'name' => "Outlet {$code}",
            'status' => 'ACTIVE',
        ]);
    }

    private function makeUser(string $roleName, string $email, array $outlets): User
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name' => "User {$email}",
            'email' => $email,
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $user->roles()->sync([$this->roleId($roleName)]);
        $user->outlets()->attach(collect($outlets)->pluck('id')->all(), ['is_primary' => true]);

        return $user;
    }

    private function makeAndLogin(string $roleName, string $email, array $outlets): string
    {
        $this->makeUser($roleName, $email, $outlets);

        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password' => 'password123',
        ])->json('data.token');
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }
}
