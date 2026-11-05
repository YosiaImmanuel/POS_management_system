<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\KdsDisplayRoleSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Region scoping untuk Regional Manager / AREA_MANAGER (BR-HQ-12).
 *
 * Dokumen hanya memberi satu job untuk role ini: MELIHAT data sesuai region
 * (PRD-10:86, acceptance PRD-10:728). Tidak ada job mengelola staf, gudang,
 * brand, region, atau override — itu kewenangan HQ (PRD-02). Karena itu role
 * ini read-only dan hanya memiliki permission yang tercatat di dokumen.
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
        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->areaManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($this->outletBandungA->id, $ids);
        $this->assertContains($this->outletBandungB->id, $ids);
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

    public function test_area_manager_has_only_documented_permissions(): void
    {
        $permissions = $this->getJson('/api/v1/auth/me', $this->bearer($this->areaManagerToken))
            ->assertSuccessful()
            ->json('data.user.permissions');

        sort($permissions);

        $this->assertSame(
            ['auth:login', 'outlet:view', 'report:export', 'report:view_sales'],
            $permissions
        );
    }

    public function test_area_manager_cannot_access_organization_structure(): void
    {
        // Profil organisasi, brand, dan region adalah kewenangan HQ (PRD-02).
        $this->getJson('/api/v1/organization', $this->bearer($this->areaManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/brands', $this->bearer($this->areaManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/regions', $this->bearer($this->areaManagerToken))->assertStatus(403);
    }

    public function test_area_manager_cannot_manage_staff(): void
    {
        // PRD-03 tidak memberi job pengelolaan user kepada Regional Manager.
        $this->getJson('/api/v1/users', $this->bearer($this->areaManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/roles', $this->bearer($this->areaManagerToken))->assertStatus(403);

        $this->postJson('/api/v1/users', [
            'name' => 'Staf Baru',
            'email' => 'staf.baru@region.test',
            'password' => 'password123',
            'role_ids' => [$this->roleId('CASHIER')],
            'outlet_ids' => [$this->outletBandungA->id],
        ], $this->bearer($this->areaManagerToken))->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => 'staf.baru@region.test']);
    }

    public function test_area_manager_cannot_view_overrides(): void
    {
        // Monitoring override adalah kewenangan HQ (PRD-02 BR-HQ-08).
        $this->getJson('/api/v1/overrides/active', $this->bearer($this->areaManagerToken))
            ->assertStatus(403);
    }

    public function test_area_manager_cannot_view_warehouses(): void
    {
        // Pengelolaan warehouse adalah kewenangan HQ (PRD-02).
        $this->getJson('/api/v1/warehouses', $this->bearer($this->areaManagerToken))
            ->assertStatus(403);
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

    public function test_superadmin_still_sees_all_outlets(): void
    {
        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->superadminToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertCount(3, $ids);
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

    private function makeUser(string $roleName, string $email, array $regions = []): User
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name' => "User {$email}",
            'email' => $email,
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);

        $user->roles()->sync([$this->roleId($roleName)]);

        if ($regions !== []) {
            $user->regions()->attach(collect($regions)->pluck('id')->all());
        }

        return $user;
    }

    private function makeAndLogin(string $roleName, string $email, array $regions): string
    {
        $this->makeUser($roleName, $email, $regions);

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
