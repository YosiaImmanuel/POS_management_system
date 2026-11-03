<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Scope outlet pada pengelolaan area & layout meja (FR-FNB-01/02/03).
 *
 * Regresi: halaman Layout Meja dulu selalu memakai current_outlet_id user,
 * sehingga superadmin hanya bisa mengatur outlet pertama organisasi dan outlet
 * lain (mis. Depok) tidak pernah punya area.
 */
class TableLayoutOutletScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outletX;

    private Outlet $outletY;

    private DiningArea $areaX;

    private DiningArea $areaY;

    private DiningTable $tableY;

    private string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Layout', 'code' => 'LYT', 'is_active' => true]);
        $this->outletX = $this->makeOutlet('X');
        $this->outletY = $this->makeOutlet('Y');

        $this->areaX = DiningArea::create([
            'outlet_id' => $this->outletX->id,
            'name'      => 'Lantai 1 X',
            'is_active' => true,
        ]);

        $this->areaY = DiningArea::create([
            'outlet_id' => $this->outletY->id,
            'name'      => 'Lantai 1 Y',
            'is_active' => true,
        ]);

        $this->tableY = DiningTable::create([
            'dining_area_id' => $this->areaY->id,
            'table_number'   => 'A1',
            'capacity'       => 4,
            'pos_x'          => 0,
            'pos_y'          => 0,
            'status'         => 'AVAILABLE',
        ]);

        // Superadmin hanya punya outlet X sebagai outlet aktif.
        $admin = $this->makeUser('SUPERADMIN_HQ', 'admin@layout.test');
        $admin->outlets()->attach($this->outletX->id, ['is_primary' => true]);
        $this->adminToken = $this->login('admin@layout.test');
    }

    public function test_area_is_created_for_the_selected_outlet_not_the_active_one(): void
    {
        $this->postJson('/api/v1/fnb/areas', [
            'outlet_id' => $this->outletY->id,
            'name'      => 'Lantai 2 Y',
        ], $this->bearer($this->adminToken))->assertStatus(201);

        $this->assertDatabaseHas('dining_areas', [
            'name'      => 'Lantai 2 Y',
            'outlet_id' => $this->outletY->id,
        ]);
        $this->assertDatabaseMissing('dining_areas', [
            'name'      => 'Lantai 2 Y',
            'outlet_id' => $this->outletX->id,
        ]);
    }

    public function test_area_list_follows_the_requested_outlet(): void
    {
        $this->getJson("/api/v1/fnb/areas?outlet_id={$this->outletY->id}", $this->bearer($this->adminToken))
            ->assertSuccessful()
            ->assertJsonPath('data.0.name', 'Lantai 1 Y');

        // Tanpa outlet_id → tetap memakai outlet aktif admin (X).
        $this->getJson('/api/v1/fnb/areas', $this->bearer($this->adminToken))
            ->assertSuccessful()
            ->assertJsonPath('data.0.name', 'Lantai 1 X');
    }

    public function test_table_position_can_be_saved_for_another_outlet(): void
    {
        $this->putJson("/api/v1/fnb/tables/{$this->tableY->id}", [
            'outlet_id' => $this->outletY->id,
            'pos_x'     => 120,
            'pos_y'     => 80,
        ], $this->bearer($this->adminToken))->assertSuccessful();

        $this->assertDatabaseHas('dining_tables', [
            'id'    => $this->tableY->id,
            'pos_x' => 120,
            'pos_y' => 80,
        ]);

        // Tanpa konteks outlet, meja outlet Y tidak terlihat dari outlet X.
        $this->putJson("/api/v1/fnb/tables/{$this->tableY->id}", [
            'pos_x' => 10,
            'pos_y' => 10,
        ], $this->bearer($this->adminToken))->assertStatus(404);
    }

    public function test_outlet_of_another_tenant_is_rejected(): void
    {
        $otherOrg = Organization::create(['name' => 'PT Lain', 'code' => 'LAIN', 'is_active' => true]);
        $brand = Brand::create(['organization_id' => $otherOrg->id, 'name' => 'Brand Lain', 'code' => 'BL', 'is_active' => true]);
        $region = Region::create(['organization_id' => $otherOrg->id, 'name' => 'Lain', 'code' => 'RL']);
        $foreign = Outlet::create([
            'organization_id' => $otherOrg->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => 'LAIN-01',
            'name'            => 'Outlet Lain',
            'status'          => 'ACTIVE',
        ]);

        $this->postJson('/api/v1/fnb/areas', [
            'outlet_id' => $foreign->id,
            'name'      => 'Area Liar',
        ], $this->bearer($this->adminToken))->assertStatus(403);

        $this->assertDatabaseMissing('dining_areas', ['name' => 'Area Liar']);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeUser(string $roleName, string $email): User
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

        return $user;
    }

    private function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    private function makeOutlet(string $suffix): Outlet
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => "Brand {$suffix}", 'code' => "B{$suffix}", 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => $suffix, 'code' => "R{$suffix}"]);

        return Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => "O{$suffix}",
            'name'            => "Outlet {$suffix}",
            'status'          => 'ACTIVE',
        ]);
    }
}
