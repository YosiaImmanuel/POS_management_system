<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\KitchenStation;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Register;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Routing tiket KDS per outlet.
 *
 * Regresi: stasiun dapur dulu selalu disimpan ke current_outlet_id admin
 * (outlet aktif), sehingga stasiun yang dibuat untuk Depok bisa mendarat di
 * Bandung dan KDS Depok tidak pernah menerima tiket.
 */
class KdsRoutingTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outletX;

    private Outlet $outletY;

    private Register $registerX;

    private Register $registerY;

    private int $productId;

    private string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT KDS', 'code' => 'KDS', 'is_active' => true]);
        $this->outletX = $this->makeOutlet('X');
        $this->outletY = $this->makeOutlet('Y');
        $this->registerX = $this->makeRegister($this->outletX, 'RX');
        $this->registerY = $this->makeRegister($this->outletY, 'RY');

        $this->productId = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Chicken Katsu',
            'sku'             => 'CK-KDS',
            'base_price'      => 25000,
        ])->id;

        // Admin hanya punya outlet X sebagai outlet aktif — stasiun Y harus tetap
        // bisa dibuat lewat outlet_id eksplisit.
        $admin = $this->makeUser('SUPERADMIN_HQ', 'admin@kds.test');
        $admin->outlets()->attach($this->outletX->id, ['is_primary' => true]);
        $this->adminToken = $this->login('admin@kds.test');
    }

    public function test_station_is_saved_to_the_selected_outlet_not_the_active_one(): void
    {
        $this->postJson('/api/v1/kds/stations', [
            'outlet_id' => $this->outletY->id,
            'name'      => 'Dapur Depok',
        ], $this->bearer($this->adminToken))->assertStatus(201);

        $this->assertDatabaseHas('kitchen_stations', [
            'name'      => 'Dapur Depok',
            'outlet_id' => $this->outletY->id,
        ]);
        $this->assertDatabaseMissing('kitchen_stations', [
            'name'      => 'Dapur Depok',
            'outlet_id' => $this->outletX->id,
        ]);

        $this->getJson("/api/v1/kds/stations?outlet_id={$this->outletY->id}", $this->bearer($this->adminToken))
            ->assertSuccessful()
            ->assertJsonPath('data.0.name', 'Dapur Depok');
    }

    public function test_station_cannot_be_created_for_an_outlet_of_another_tenant(): void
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

        $this->postJson('/api/v1/kds/stations', [
            'outlet_id' => $foreign->id,
            'name'      => 'Dapur Liar',
        ], $this->bearer($this->adminToken))->assertStatus(403);

        $this->assertDatabaseMissing('kitchen_stations', ['name' => 'Dapur Liar']);
    }

    public function test_order_at_outlet_with_station_creates_ticket_visible_to_that_outlet_kds(): void
    {
        $station = KitchenStation::create([
            'outlet_id'      => $this->outletX->id,
            'name'           => 'Dapur X',
            'is_kds_enabled' => true,
        ]);

        $cashierToken = $this->makeStaff('CASHIER', 'kasir@kds.test', $this->outletX);
        $kitchenToken = $this->makeStaff('KITCHEN_STAFF', 'dapur@kds.test', $this->outletX);

        $orderId = $this->createOrderAt($cashierToken, $this->outletX, $this->registerX);

        $this->assertDatabaseHas('kds_tickets', [
            'order_id'           => $orderId,
            'kitchen_station_id' => $station->id,
            'status'             => 'PENDING',
        ]);

        $this->getJson('/api/v1/kds/tickets', $this->bearer($kitchenToken, $this->outletX->id))
            ->assertSuccessful()
            ->assertJsonPath('data.0.order_id', $orderId);
    }

    public function test_order_at_outlet_without_station_creates_no_ticket(): void
    {
        // Outlet Y tidak punya stasiun dapur — inilah kondisi yang membuat
        // pesanan Depok tidak pernah muncul di layar KDS.
        $cashierToken = $this->makeStaff('CASHIER', 'kasir.y@kds.test', $this->outletY);

        $orderId = $this->createOrderAt($cashierToken, $this->outletY, $this->registerY);

        $this->assertDatabaseMissing('kds_tickets', ['order_id' => $orderId]);
    }

    public function test_order_at_outlet_without_station_never_leaks_to_another_outlet_station(): void
    {
        // Stasiun hanya ada di outlet X. Order di outlet Y tidak boleh menempel
        // ke stasiun X (kasus yang dikhawatirkan: tiket Depok nyasar ke Bandung).
        $stationX = KitchenStation::create([
            'outlet_id'      => $this->outletX->id,
            'name'           => 'Dapur X',
            'is_kds_enabled' => true,
        ]);

        $cashierY = $this->makeStaff('CASHIER', 'kasir.y2@kds.test', $this->outletY);
        $kitchenY = $this->makeStaff('KITCHEN_STAFF', 'dapur.y@kds.test', $this->outletY);

        $orderId = $this->createOrderAt($cashierY, $this->outletY, $this->registerY);

        $this->assertDatabaseMissing('kds_tickets', ['order_id' => $orderId]);
        $this->assertDatabaseMissing('kds_tickets', ['kitchen_station_id' => $stationX->id]);

        // KDS outlet Y kosong, bukan menampilkan tiket outlet X.
        $this->getJson('/api/v1/kds/tickets', $this->bearer($kitchenY, $this->outletY->id))
            ->assertSuccessful()
            ->assertJsonCount(0, 'data');

        // KDS outlet X juga tidak ikut terisi oleh order outlet Y.
        $kitchenX = $this->makeStaff('KITCHEN_STAFF', 'dapur.x@kds.test', $this->outletX);
        $this->getJson('/api/v1/kds/tickets', $this->bearer($kitchenX, $this->outletX->id))
            ->assertSuccessful()
            ->assertJsonCount(0, 'data');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function createOrderAt(string $cashierToken, Outlet $outlet, Register $register): int
    {
        $headers = $this->bearer($cashierToken, $outlet->id);

        $shiftId = $this->postJson('/api/v1/pos/shifts/open', [
            'register_id'   => $register->id,
            'starting_cash' => 100000,
        ], $headers)->assertStatus(201)->json('data.id');

        return $this->postJson('/api/v1/pos/orders', [
            'idempotency_key' => 'kds-' . uniqid(),
            'shift_id'        => $shiftId,
            'register_id'     => $register->id,
            'order_type'      => 'DINE_IN',
            'items'           => [
                ['product_id' => $this->productId, 'quantity' => 1, 'unit_price' => 25000],
            ],
        ], $headers)->assertStatus(201)->json('data.id');
    }

    private function makeStaff(string $roleName, string $email, Outlet $outlet): string
    {
        $user = $this->makeUser($roleName, $email);
        $user->outlets()->attach($outlet->id, ['is_primary' => true]);

        return $this->login($email);
    }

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

    private function bearer(string $token, ?int $outletId = null): array
    {
        $headers = ['Authorization' => "Bearer {$token}"];
        if ($outletId !== null) {
            $headers['X-Outlet-Id'] = (string) $outletId;
        }

        return $headers;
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
