<?php

namespace Tests\Feature\Platform;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private User $platformAdmin;

    private function seedPlatformAdmin(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(PlatformAdminSeeder::class);
        $this->platformAdmin = User::where('email', 'platform@pos.com')->firstOrFail();
    }

    private function loginPlatformAdmin(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'platform@pos.com',
            'password' => 'platform123',
        ]);

        $response->assertSuccessful();

        return $response->json('data.token');
    }

    public function test_platform_admin_can_onboard_new_tenant(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        $response = $this->postJson('/api/v1/platform/organizations', [
            'name' => 'PT Maju Jaya Sentosa',
            'code' => 'MJS',
            'admin_name' => 'Andi Wijaya',
            'admin_email' => 'andi@majujaya.com',
        ], $this->bearer($token));

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.organization.code', 'MJS')
            ->assertJsonPath('data.admin.email', 'andi@majujaya.com');

        // Password otomatis ter-generate & dikembalikan sekali
        $this->assertNotEmpty($response->json('data.generated_password'));
        $this->assertTrue($response->json('data.password_is_generated'));

        // Organization & superadmin tersimpan di DB
        $org = Organization::where('code', 'MJS')->firstOrFail();
        $this->assertTrue($org->is_active);

        $admin = User::where('email', 'andi@majujaya.com')->firstOrFail();
        $this->assertSame($org->id, $admin->organization_id);
        $this->assertTrue($admin->hasRole('SUPERADMIN_HQ'));
    }

    public function test_superadmin_of_new_tenant_can_login_and_was_redirected_setup(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        $this->postJson('/api/v1/platform/organizations', [
            'name' => 'PT Maju Jaya Sentosa',
            'code' => 'MJS',
            'admin_name' => 'Andi Wijaya',
            'admin_email' => 'andi@majujaya.com',
            'admin_password' => 'rahasia123',
        ], $this->bearer($token))->assertStatus(201);

        // Superadmin tenant bisa login dengan password yang ditentukan operator
        $login = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'andi@majujaya.com',
            'password' => 'rahasia123',
        ]);

        $login->assertSuccessful()
            ->assertJsonPath('data.user.organization.code', 'MJS');
    }

    public function test_onboarding_validates_unique_code_and_email(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        $payload = [
            'name' => 'PT Duplikat',
            'code' => 'MJS',
            'admin_name' => 'Andi',
            'admin_email' => 'andi@majujaya.com',
        ];

        $this->postJson('/api/v1/platform/organizations', $payload, $this->bearer($token))
            ->assertStatus(201);

        $this->postJson('/api/v1/platform/organizations', $payload, $this->bearer($token))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code', 'admin_email']);
    }

    public function test_non_platform_admin_cannot_access_platform_routes(): void
    {
        $this->seedPlatformAdmin();

        // Seed tenant + superadmin
        $org = Organization::create(['name' => 'PT Tenant', 'code' => 'TNT', 'is_active' => true]);
        $superadminRole = Role::where('name', 'SUPERADMIN_HQ')->firstOrFail();
        $superadmin = User::create([
            'organization_id' => $org->id,
            'name' => 'Super Tenant',
            'email' => 'super@tenant.com',
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $superadmin->roles()->sync([$superadminRole->id]);

        $login = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'super@tenant.com',
            'password' => 'password123',
        ]);
        $token = $login->json('data.token');

        // SUPERADMIN_HQ tidak boleh akses route platform
        $this->getJson('/api/v1/platform/organizations', $this->bearer($token))
            ->assertStatus(403);

        $this->postJson('/api/v1/platform/organizations', [
            'name' => 'PT Lain',
            'code' => 'LN',
            'admin_name' => 'X',
            'admin_email' => 'x@lain.com',
        ], $this->bearer($token))->assertStatus(403);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->seedPlatformAdmin();

        $this->getJson('/api/v1/platform/organizations')
            ->assertStatus(401);
    }

    public function test_platform_admin_can_list_organizations(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        Organization::create(['name' => 'PT Satu', 'code' => 'SATU', 'is_active' => true]);
        Organization::create(['name' => 'PT Dua', 'code' => 'DUA', 'is_active' => true]);

        $response = $this->getJson('/api/v1/platform/organizations', $this->bearer($token));

        $response->assertSuccessful()
            ->assertJsonCount(2, 'data.organizations')
            ->assertJsonPath('data.organizations.0.code', 'DUA'); // urut terbaru dulu
    }

    public function test_platform_admin_can_suspend_and_activate_tenant(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        $org = Organization::create(['name' => 'PT Suspensi', 'code' => 'SPS', 'is_active' => true]);

        // Suspend
        $this->patchJson("/api/v1/platform/organizations/{$org->id}/status", [
            'is_active' => false,
        ], $this->bearer($token))->assertSuccessful()
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($org->fresh()->is_active);

        // Login superadmin tenant harus ditolak karena org suspended
        $superadminRole = Role::where('name', 'SUPERADMIN_HQ')->firstOrFail();
        $superadmin = User::create([
            'organization_id' => $org->id,
            'name' => 'Super SPS',
            'email' => 'super@sps.com',
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $superadmin->roles()->sync([$superadminRole->id]);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'super@sps.com',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'ORGANIZATION_SUSPENDED');

        // Activate kembali
        $this->patchJson("/api/v1/platform/organizations/{$org->id}/status", [
            'is_active' => true,
        ], $this->bearer($token))->assertSuccessful();

        $this->assertTrue($org->fresh()->is_active);
    }

    public function test_platform_admin_can_reset_superadmin_password(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        $org = Organization::create(['name' => 'PT Reset', 'code' => 'RST', 'is_active' => true]);
        $superadminRole = Role::where('name', 'SUPERADMIN_HQ')->firstOrFail();
        $superadmin = User::create([
            'organization_id' => $org->id,
            'name' => 'Super RST',
            'email' => 'super@rst.com',
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $superadmin->roles()->sync([$superadminRole->id]);

        $response = $this->postJson("/api/v1/platform/organizations/{$org->id}/superadmin/reset-password", [], $this->bearer($token));

        $response->assertSuccessful();
        $newPassword = $response->json('data.generated_password');
        $this->assertNotEmpty($newPassword);

        // Password lama tidak berlaku, yang baru berlaku
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'super@rst.com',
            'password' => 'password123',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'super@rst.com',
            'password' => $newPassword,
        ])->assertSuccessful();
    }

    public function test_platform_admin_can_login_with_pin_flow(): void
    {
        $this->seedPlatformAdmin();
        $token = $this->loginPlatformAdmin();

        // Platform admin punya pin_hash dan bisa verifikasi PIN (login berlapis)
        $this->postJson('/api/v1/auth/verify-pin', [
            'pin' => '123456',
        ], $this->bearer($token))->assertSuccessful();
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }
}
