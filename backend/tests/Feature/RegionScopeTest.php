<?php

namespace Tests\Feature;

use App\Models\Brand;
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
 * Region scoping untuk Regional Manager / AREA_MANAGER (BR-HQ-12, PRD-10:728).
 *
 * Region adalah dimensi level organisasi (PRD-02:244-246): cakupannya melintasi
 * brand, jadi satu Regional Manager melihat semua outlet di regionnya — apa pun
 * brand-nya — dan tidak melihat region lain.
 */
class RegionScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;
    private Brand $brandA;
    private Brand $brandB;
    private Region $bandung;
    private Region $surabaya;
    private Outlet $outletBandungA;
    private Outlet $outletBandungB;
    private Outlet $outletSurabaya;
    private string $areaManagerToken;
    private string $superadminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(KdsDisplayRoleSeeder::class);
        $this->seed(PlatformAdminSeeder::class);

        $this->org = Organization::create(['name' => 'PT Region', 'code' => 'RGN', 'is_active' => true]);

        $this->brandA = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand A', 'code' => 'BRA', 'is_active' => true]);
        $this->brandB = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand B', 'code' => 'BRB', 'is_active' => true]);

        $this->bandung = Region::create(['organization_id' => $this->org->id, 'name' => 'Bandung', 'code' => 'BDG']);
        $this->surabaya = Region::create(['organization_id' => $this->org->id, 'name' => 'Surabaya', 'code' => 'SBY']);

        $this->outletBandungA = $this->makeOutlet('BDG-A', 'Outlet Bandung A', $this->brandA, $this->bandung);
        $this->outletBandungB = $this->makeOutlet('BDG-B', 'Outlet Bandung B', $this->brandB, $this->bandung);
        $this->outletSurabaya = $this->makeOutlet('SBY-A', 'Outlet Surabaya A', $this->brandA, $this->surabaya);

        $this->areaManagerToken = $this->makeAndLogin('AREA_MANAGER', 'rm@region.test', [$this->bandung]);
        $this->superadminToken = $this->makeAndLogin('SUPERADMIN_HQ', 'hq@region.test', []);
    }

    public function test_area_manager_only_sees_outlets_in_assigned_regions(): void
    {
        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->areaManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->sort()->values()->all();

        // Dua outlet Bandung (beda brand) terlihat; outlet Surabaya tidak.
        $this->assertSame(
            collect([$this->outletBandungA->id, $this->outletBandungB->id])->sort()->values()->all(),
            $ids
        );
    }

    public function test_region_scope_spans_brands(): void
    {
        $this->assertNotSame($this->brandA->id, $this->brandB->id);

        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->areaManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($this->outletBandungA->id, $ids);
        $this->assertContains($this->outletBandungB->id, $ids);
    }

    public function test_area_manager_can_create_staff_inside_region(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Manajer Bandung',
            'email' => 'sm.bandung@region.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('STORE_MANAGER')],
            'outlet_ids' => [$this->outletBandungA->id],
            'primary_outlet_id' => $this->outletBandungA->id,
        ], $this->bearer($this->areaManagerToken))->assertCreated();
    }

    public function test_area_manager_cannot_create_staff_outside_region(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Manajer Surabaya',
            'email' => 'sm.surabaya@region.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('STORE_MANAGER')],
            'outlet_ids' => [$this->outletSurabaya->id],
        ], $this->bearer($this->areaManagerToken))->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'sm.surabaya@region.test']);
    }

    public function test_area_manager_cannot_assign_privileged_role(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Penyusup',
            'email' => 'penyusup.region@region.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('SUPERADMIN_HQ')],
            'outlet_ids' => [$this->outletBandungA->id],
        ], $this->bearer($this->areaManagerToken))->assertStatus(422);
    }

    public function test_area_manager_only_lists_staff_of_own_region(): void
    {
        $this->makeUser('STORE_MANAGER', 'sm.bdg@region.test', [$this->outletBandungA], [$this->bandung]);
        $this->makeUser('STORE_MANAGER', 'sm.sby@region.test', [$this->outletSurabaya], [$this->surabaya]);

        $emails = collect(
            $this->getJson('/api/v1/users', $this->bearer($this->areaManagerToken))
                ->assertSuccessful()
                ->json('data.data')
        )->pluck('email')->all();

        $this->assertContains('sm.bdg@region.test', $emails);
        $this->assertNotContains('sm.sby@region.test', $emails);
    }

    public function test_area_manager_cannot_open_staff_outside_region(): void
    {
        $other = $this->makeUser('STORE_MANAGER', 'sm.sby2@region.test', [$this->outletSurabaya], [$this->surabaya]);

        $this->getJson("/api/v1/users/{$other->id}", $this->bearer($this->areaManagerToken))
            ->assertStatus(403);
    }

    public function test_area_manager_only_sees_overrides_of_own_region(): void
    {
        foreach ([$this->outletBandungA, $this->outletSurabaya] as $outlet) {
            OutletOverride::create([
                'organization_id' => $this->org->id,
                'outlet_id' => $outlet->id,
                'config_key' => 'tax_rate',
                'central_value' => '10',
                'override_value' => '11',
                'status' => 'ACTIVE',
            ]);
        }

        $data = $this->getJson('/api/v1/overrides/active', $this->bearer($this->areaManagerToken))
            ->assertSuccessful()
            ->json('data');

        $this->assertCount(1, $data);
        $this->assertSame($this->outletBandungA->id, $data[0]['outlet_id']);
    }

    public function test_area_manager_requires_at_least_one_region(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'RM Tanpa Region',
            'email' => 'rm.kosong@region.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('AREA_MANAGER')],
        ], $this->bearer($this->superadminToken))->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'rm.kosong@region.test']);
    }

    public function test_role_list_for_area_manager_only_shows_region_assignable_roles(): void
    {
        $names = collect(
            $this->getJson('/api/v1/roles', $this->bearer($this->areaManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->sort()->values()->all();

        $this->assertSame(['CASHIER', 'KDS_DISPLAY', 'KITCHEN_STAFF', 'STORE_MANAGER', 'WAITER'], $names);
    }

    public function test_superadmin_still_sees_all_outlets(): void
    {
        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->superadminToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertCount(3, $ids);
    }

    public function test_area_manager_cannot_access_organization_structure(): void
    {
        // Menu Profil Organisasi, Brand, dan Region tidak diberikan ke Regional
        // Manager — region miliknya sudah ada di payload login.
        $this->getJson('/api/v1/organization', $this->bearer($this->areaManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/brands', $this->bearer($this->areaManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/regions', $this->bearer($this->areaManagerToken))->assertStatus(403);
    }

    public function test_area_manager_can_open_outlet_inside_region(): void
    {
        $this->getJson("/api/v1/outlets/{$this->outletBandungB->id}", $this->bearer($this->areaManagerToken))
            ->assertSuccessful();
    }

    public function test_area_manager_cannot_open_outlet_outside_region(): void
    {
        $this->getJson("/api/v1/outlets/{$this->outletSurabaya->id}", $this->bearer($this->areaManagerToken))
            ->assertStatus(403);
    }

    public function test_area_manager_only_sees_warehouses_of_own_region(): void
    {
        $own = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id' => $this->outletBandungA->id,
            'code' => 'WH-BDG',
            'name' => 'Gudang Bandung',
            'type' => 'STORE_STORAGE',
        ]);

        Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id' => $this->outletSurabaya->id,
            'code' => 'WH-SBY',
            'name' => 'Gudang Surabaya',
            'type' => 'STORE_STORAGE',
        ]);

        Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id' => null,
            'code' => 'WH-HQ',
            'name' => 'Gudang Pusat',
            'type' => 'CENTRAL_WAREHOUSE',
        ]);

        $ids = collect(
            $this->getJson('/api/v1/warehouses', $this->bearer($this->areaManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertSame([$own->id], $ids);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeOutlet(string $code, string $name, Brand $brand, Region $region): Outlet
    {
        return Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'code' => $code,
            'name' => $name,
            'status' => 'ACTIVE',
        ]);
    }

    private function roleId(string $name): int
    {
        return Role::where('name', $name)->firstOrFail()->id;
    }

    private function makeUser(string $roleName, string $email, array $outlets, array $regions = []): User
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name' => "User {$email}",
            'email' => $email,
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);

        $user->roles()->sync([$this->roleId($roleName)]);

        if ($outlets !== []) {
            $user->outlets()->attach(collect($outlets)->pluck('id')->all(), ['is_primary' => true]);
        }

        if ($regions !== []) {
            $user->regions()->attach(collect($regions)->pluck('id')->all());
        }

        return $user;
    }

    private function makeAndLogin(string $roleName, string $email, array $regions): string
    {
        $this->makeUser($roleName, $email, [], $regions);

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
