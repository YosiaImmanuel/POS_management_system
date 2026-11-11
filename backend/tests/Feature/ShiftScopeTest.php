<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Register;
use App\Models\Role;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shift terikat terminal/outlet aktif (PRD-08): kasir outlet A tidak boleh
 * melihat, menutup, atau mencatat kas pada shift kasir outlet B — termasuk bila
 * state shift masih tersimpan di browser dari sesi kasir sebelumnya.
 */
class ShiftScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outletA;

    private Outlet $outletB;

    private Register $registerA;

    private Register $registerB;

    private string $cashierAToken;

    private string $cashierBToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Shift', 'code' => 'PSF', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand Shift', 'code' => 'BSF', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region Shift', 'code' => 'RSF']);

        $this->outletA = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'SF-A', 'name' => 'Outlet Shift A', 'status' => 'ACTIVE',
        ]);
        $this->outletB = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'SF-B', 'name' => 'Outlet Shift B', 'status' => 'ACTIVE',
        ]);

        $this->registerA = $this->makeRegister($this->outletA, 'REG-A');
        $this->registerB = $this->makeRegister($this->outletB, 'REG-B');

        $this->makeUser('CASHIER', 'kasir.shift.a@test.id', $this->outletA);
        $this->makeUser('CASHIER', 'kasir.shift.b@test.id', $this->outletB);

        $this->cashierAToken = $this->login('kasir.shift.a@test.id');
        $this->cashierBToken = $this->login('kasir.shift.b@test.id');
    }

    public function test_cashier_cannot_read_shift_of_another_outlet_register(): void
    {
        $shiftB = $this->openShiftFor($this->cashierBToken, $this->outletB, $this->registerB);

        $this->getJson(
            '/api/v1/pos/shifts/current?register_id=' . $this->registerB->id,
            $this->headers($this->cashierAToken, $this->outletA),
        )->assertSuccessful()
            ->assertJsonPath('data', null);

        // Register sendiri memang tidak punya shift terbuka.
        $this->getJson(
            '/api/v1/pos/shifts/current?register_id=' . $this->registerA->id,
            $this->headers($this->cashierAToken, $this->outletA),
        )->assertSuccessful()
            ->assertJsonPath('data', null);

        $this->assertDatabaseHas('shifts', ['id' => $shiftB->id, 'status' => 'OPEN']);
    }

    public function test_cashier_cannot_close_shift_of_another_outlet(): void
    {
        $shiftB = $this->openShiftFor($this->cashierBToken, $this->outletB, $this->registerB);

        $this->postJson('/api/v1/pos/shifts/close', [
            'shift_id'           => $shiftB->id,
            'actual_ending_cash' => 0,
        ], $this->headers($this->cashierAToken, $this->outletA))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shift_id']);

        $this->assertDatabaseHas('shifts', ['id' => $shiftB->id, 'status' => 'OPEN']);
    }

    public function test_cashier_cannot_record_cash_transaction_on_another_outlet_shift(): void
    {
        $shiftB = $this->openShiftFor($this->cashierBToken, $this->outletB, $this->registerB);

        $this->postJson('/api/v1/pos/shifts/cash-transaction', [
            'shift_id' => $shiftB->id,
            'type'     => 'CASH_IN',
            'amount'   => 50000,
            'reason'   => 'Coba catat kas shift outlet lain',
        ], $this->headers($this->cashierAToken, $this->outletA))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shift_id']);

        $this->assertDatabaseCount('shift_cash_transactions', 0);
    }

    public function test_shift_summary_of_another_outlet_returns_friendly_404(): void
    {
        $shiftB = $this->openShiftFor($this->cashierBToken, $this->outletB, $this->registerB);

        $this->getJson(
            "/api/v1/pos/shifts/{$shiftB->id}/summary",
            $this->headers($this->cashierAToken, $this->outletA),
        )->assertStatus(404)
            ->assertJsonPath('message', 'Shift tidak ditemukan pada outlet ini.');
    }

    public function test_cashier_can_open_and_close_own_shift(): void
    {
        $shiftA = $this->openShiftFor($this->cashierAToken, $this->outletA, $this->registerA);

        $this->getJson(
            '/api/v1/pos/shifts/current?register_id=' . $this->registerA->id,
            $this->headers($this->cashierAToken, $this->outletA),
        )->assertSuccessful()
            ->assertJsonPath('data.id', $shiftA->id);

        $this->postJson('/api/v1/pos/shifts/close', [
            'shift_id'           => $shiftA->id,
            'actual_ending_cash' => 100000,
        ], $this->headers($this->cashierAToken, $this->outletA))
            ->assertSuccessful();

        $this->assertDatabaseHas('shifts', ['id' => $shiftA->id, 'status' => 'CLOSED']);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function openShiftFor(string $token, Outlet $outlet, Register $register): Shift
    {
        $id = $this->postJson('/api/v1/pos/shifts/open', [
            'register_id'   => $register->id,
            'starting_cash' => 100000,
        ], $this->headers($token, $outlet))->assertStatus(201)->json('data.id');

        return Shift::withoutGlobalScopes()->findOrFail($id);
    }

    private function headers(string $token, Outlet $outlet): array
    {
        // Token berganti antar request dalam satu test: paksa guard resolve ulang.
        $this->app['auth']->forgetGuards();

        return [
            'Authorization' => "Bearer {$token}",
            'X-Outlet-Id'   => (string) $outlet->id,
        ];
    }

    private function makeUser(string $roleName, string $email, Outlet $outlet): User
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

        return $user;
    }

    private function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');
    }

    private function makeRegister(Outlet $outlet, string $code): Register
    {
        return Register::create([
            'outlet_id'       => $outlet->id,
            'register_number' => $code,
            'name'            => "Kasir {$code}",
            'is_active'       => true,
        ]);
    }
}
