<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodManagementTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Chicken Indonesia', 'code' => 'CHK', 'is_active' => true]);

        $superadminRole = Role::where('name', 'SUPERADMIN_HQ')->firstOrFail();
        $superadmin = User::create([
            'organization_id' => $this->org->id,
            'name' => 'Super CHK',
            'email' => 'super@chk.com',
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $superadmin->roles()->sync([$superadminRole->id]);

        $this->token = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'super@chk.com',
            'password' => 'password123',
        ])->json('data.token');
    }

    public function test_superadmin_can_list_payment_methods_with_available_types(): void
    {
        PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name' => 'Tunai (Cash)', 'code' => 'CASH', 'type' => 'CASH',
            'is_cash' => true, 'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/payment-methods/manage', $this->bearer());

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data.payment_methods')
            // 7 tipe enum tertutup PRD-07 tersedia untuk dikonfigurasi
            ->assertJsonCount(7, 'data.available_types');
    }

    public function test_superadmin_can_create_payment_method(): void
    {
        $response = $this->postJson('/api/v1/payment-methods/manage', [
            'type' => 'EWALLET',
            'name' => 'GoPay',
        ], $this->bearer());

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'EWALLET')
            ->assertJsonPath('data.code', 'EWALLET')
            ->assertJsonPath('data.is_cash', false);

        $this->assertDatabaseHas('payment_methods', [
            'organization_id' => $this->org->id,
            'type' => 'EWALLET',
        ]);
    }

    public function test_type_behavior_is_derived_not_user_input(): void
    {
        // CARD selalu requires_trace_number sesuai PRD-07, tidak bisa dipalsukan dari payload
        $response = $this->postJson('/api/v1/payment-methods/manage', [
            'type' => 'CARD',
            'name' => 'BCA EDC',
            'is_cash' => true, // diabaikan
            'requires_trace_number' => false, // diabaikan
        ], $this->bearer());

        $response->assertStatus(201)
            ->assertJsonPath('data.is_cash', false)
            ->assertJsonPath('data.requires_trace_number', true);
    }

    public function test_duplicate_type_per_organization_is_rejected(): void
    {
        PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name' => 'QRIS', 'code' => 'QRIS', 'type' => 'QRIS', 'is_active' => true,
        ]);

        $this->postJson('/api/v1/payment-methods/manage', [
            'type' => 'QRIS',
            'name' => 'QRIS Lain',
        ], $this->bearer())->assertStatus(422)
            ->assertJsonPath('error_code', 'PAYMENT_METHOD_TYPE_EXISTS');
    }

    public function test_invalid_type_is_rejected_by_validation(): void
    {
        $this->postJson('/api/v1/payment-methods/manage', [
            'type' => 'POIN_MEMBER', // di luar enum PRD-07
            'name' => 'Bayar Poin',
        ], $this->bearer())->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_used_method_is_deactivated_not_deleted(): void
    {
        $method = PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name' => 'CASH', 'code' => 'CASH', 'type' => 'CASH', 'is_active' => true,
        ]);

        // Simulasi metode sudah dipakai transaksi (buat chain referensi minimal)
        $brand = \App\Models\Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand CHK', 'code' => 'CHK-B', 'is_active' => true]);
        $region = \App\Models\Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'JKT']);
        $outlet = \App\Models\Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'CHK-01', 'name' => 'Outlet CHK', 'status' => 'ACTIVE',
        ]);
        $register = \App\Models\Register::create(['outlet_id' => $outlet->id, 'register_number' => 'REG-01', 'name' => 'Kasir 1', 'is_active' => true]);
        $superadmin = User::where('email', 'super@chk.com')->firstOrFail();
        $shift = \App\Models\Shift::create([
            'outlet_id' => $outlet->id, 'register_id' => $register->id, 'user_id' => $superadmin->id,
            'opened_at' => now(), 'starting_cash' => 0,
        ]);
        $order = \App\Models\Order::create([
            'organization_id' => $this->org->id,
            'outlet_id' => $outlet->id,
            'register_id' => $register->id,
            'shift_id' => $shift->id,
            'cashier_id' => $superadmin->id,
            'order_number' => 'TEST-001',
            'idempotency_key' => 'TEST-001',
            'status' => 'COMPLETED',
        ]);
        \App\Models\Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $method->id,
            'amount_paid' => 10000,
            'status' => 'SUCCESS',
            'paid_at' => now(),
            'cashier_id' => $superadmin->id,
        ]);

        $response = $this->deleteJson("/api/v1/payment-methods/manage/{$method->id}", [], $this->bearer());

        $response->assertSuccessful()
            ->assertJsonPath('deactivated_instead_of_deleted', true);

        $this->assertFalse($method->fresh()->is_active);
        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);
    }

    public function test_unused_method_can_be_deleted(): void
    {
        $method = PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name' => 'VOUCHER', 'code' => 'VOUCHER', 'type' => 'VOUCHER', 'is_active' => true,
        ]);

        $this->deleteJson("/api/v1/payment-methods/manage/{$method->id}", [], $this->bearer())
            ->assertSuccessful();

        $this->assertDatabaseMissing('payment_methods', ['id' => $method->id]);
    }

    public function test_cashier_cannot_manage_payment_methods(): void
    {
        $cashierRole = Role::where('name', 'CASHIER')->firstOrFail();
        $cashier = User::create([
            'organization_id' => $this->org->id,
            'name' => 'Kasir CHK',
            'email' => 'kasir@chk.com',
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $cashier->roles()->sync([$cashierRole->id]);

        $cashierToken = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'kasir@chk.com',
            'password' => 'password123',
        ])->json('data.token');

        // Kasir tetap bisa MEMBACA metode untuk kasir (endpoint lama)...
        $this->getJson('/api/v1/pos/payment-methods', ['Authorization' => "Bearer {$cashierToken}"])
            ->assertSuccessful();

        // ...tapi tidak bisa mengelola
        $this->getJson('/api/v1/payment-methods/manage', ['Authorization' => "Bearer {$cashierToken}"])
            ->assertStatus(403);

        $this->postJson('/api/v1/payment-methods/manage', [
            'type' => 'CASH',
            'name' => 'Tunai',
        ], ['Authorization' => "Bearer {$cashierToken}"])->assertStatus(403);
    }

    public function test_new_tenant_gets_three_must_payment_methods_on_onboarding(): void
    {
        $this->seed(PlatformAdminSeeder::class);
        $platformToken = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'platform@pos.com',
            'password' => 'platform123',
        ])->json('data.token');

        // Onboarding tenant baru via panel platform (password eksplisit)
        $onboard = $this->postJson('/api/v1/platform/organizations', [
            'name' => 'PT Maju Berkah',
            'code' => 'MJB',
            'admin_name' => 'Admin MJB',
            'admin_email' => 'admin@mjb.com',
            'admin_password' => 'rahasia123',
        ], ['Authorization' => "Bearer {$platformToken}"]);
        $onboard->assertStatus(201);

        $mjb = Organization::where('code', 'MJB')->firstOrFail();

        $types = PaymentMethod::where('organization_id', $mjb->id)->pluck('type')->sort()->values()->toArray();

        $this->assertSame(['CARD', 'CASH', 'QRIS'], $types); // 3 metode MUST PRD-07

        // Superadmin tenant baru langsung bisa melihat metodenya.
        // Login via HTTP untuk membuktikan end-to-end auth tenant baru.
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'admin@mjb.com',
            'password' => 'rahasia123',
        ])->assertSuccessful();

        // Cookie session platform masih menempel di cookie jar test dan menimpa
        // bearer token, jadi request berikutnya memakai actingAs (deterministik).
        $admin = User::where('email', 'admin@mjb.com')->firstOrFail();
        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/v1/payment-methods/manage');
        $response->assertSuccessful()
            ->assertJsonCount(3, 'data.payment_methods');
    }

    private function bearer(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }
}
