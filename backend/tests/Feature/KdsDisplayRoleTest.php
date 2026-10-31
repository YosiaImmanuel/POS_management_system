<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\KdsDisplayRoleSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * [OOS-001] Role KDS_DISPLAY read-only — lihat docs/OUT_OF_SCOPE.md.
 *
 * Memastikan akun display hanya bisa membaca antrean KDS, tidak bisa
 * mengubah status tiket maupun mengakses modul lain.
 */
class KdsDisplayRoleTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private string $displayToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(KdsDisplayRoleSeeder::class);

        $this->org = Organization::create(['name' => 'PT Display', 'code' => 'DSP', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand DSP', 'code' => 'BDSP', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'RDSP']);
        $outlet = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => 'DSP-01',
            'name'            => 'Outlet DSP',
            'status'          => 'ACTIVE',
        ]);

        $this->displayToken = $this->makeAndLogin('display@rbac.test', $outlet);
    }

    public function test_role_only_has_read_only_display_permissions(): void
    {
        $role = Role::where('name', 'KDS_DISPLAY')->firstOrFail();
        $permissions = $role->permissions()->pluck('name')->sort()->values()->all();

        $this->assertSame(['auth:login', 'fnb:view_kds_display'], $permissions);
        $this->assertFalse($role->hasPermission('fnb:operate_kds'));
    }

    public function test_display_role_can_read_kds_tickets(): void
    {
        $this->getJson('/api/v1/kds/tickets', $this->bearer($this->displayToken))
            ->assertSuccessful();

        $this->getJson('/api/v1/kds/stations', $this->bearer($this->displayToken))
            ->assertSuccessful();
    }

    public function test_display_role_cannot_update_ticket_status(): void
    {
        $this->patchJson('/api/v1/kds/tickets/1/status', [
            'status' => 'PREPARING',
        ], $this->bearer($this->displayToken))->assertStatus(403);
    }

    public function test_display_role_cannot_access_users_or_roles(): void
    {
        $this->getJson('/api/v1/users', $this->bearer($this->displayToken))
            ->assertStatus(403);

        $this->getJson('/api/v1/roles', $this->bearer($this->displayToken))
            ->assertStatus(403);
    }

    public function test_display_role_cannot_access_pos_terminal(): void
    {
        foreach (['/api/v1/pos/catalog', '/api/v1/pos/orders/active', '/api/v1/pos/orders/history'] as $uri) {
            $this->getJson($uri, $this->bearer($this->displayToken))
                ->assertStatus(403);
        }
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeAndLogin(string $email, Outlet $outlet): string
    {
        $role = Role::where('name', 'KDS_DISPLAY')->firstOrFail();
        $user = User::create([
            'organization_id' => $this->org->id,
            'name'            => 'Display TV',
            'email'           => $email,
            'password'        => 'password123',
            'status'          => 'ACTIVE',
            // Sengaja tanpa pin_hash: akun display tidak memakai PIN.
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
