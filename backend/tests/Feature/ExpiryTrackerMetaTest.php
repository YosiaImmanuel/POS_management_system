<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ringkasan Expiry Tracker: batch kedaluwarsa tidak pernah masuk rentang
 * "hari ini ke depan", jadi harus dihitung terpisah agar tetap terlihat.
 */
class ExpiryTrackerMetaTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Warehouse $warehouse;

    private Product $product;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Expiry', 'code' => 'PEX', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand PEX', 'code' => 'BPEX', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region PEX', 'code' => 'RPEX']);

        $outlet = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => 'PEX-1',
            'name'            => 'Outlet PEX',
            'status'          => 'ACTIVE',
        ]);

        $this->warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $outlet->id,
            'code'            => 'WH-PEX',
            'name'            => 'Gudang PEX',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Teh Botol 250ml',
            'sku'             => 'TB-PEX-1',
            'type'            => 'STANDARD',
            'unit'            => 'botol',
            'base_price'      => 5000,
            'base_cost'       => 1000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        $this->batch('EXPIRED', now()->subDays(10)->toDateString(), 4);
        $this->batch('SOON', now()->addDays(3)->toDateString(), 2);
        $this->batch('FAR', now()->addDays(60)->toDateString(), 5);

        $user = $this->makeUser('STORE_MANAGER', 'sm.expiry@test.id', $outlet->id);
        $this->token = $this->login($user->email);
    }

    public function test_meta_counts_expired_batches_outside_the_window(): void
    {
        $res = $this->getJson('/api/v1/retail/batches?within_days=30', $this->headers())
            ->assertSuccessful();

        // Hanya batch 3 hari yang masuk rentang 30 hari.
        $res->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total_batches', 1)
            ->assertJsonPath('meta.total_value', 2000)
            ->assertJsonPath('meta.expired_batches', 1)
            ->assertJsonPath('meta.expired_value', 4000)
            ->assertJsonPath('meta.expiring_7_days', 1);
    }

    public function test_all_batches_filter_includes_expired_rows(): void
    {
        $this->getJson('/api/v1/retail/batches?within_days=0', $this->headers())
            ->assertSuccessful()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total_batches', 3)
            ->assertJsonPath('meta.total_value', 11000)
            ->assertJsonPath('meta.expired_batches', 1)
            ->assertJsonPath('meta.expiring_7_days', 1);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function batch(string $number, string $expiry, float $quantity): void
    {
        ProductBatch::create([
            'warehouse_id'  => $this->warehouse->id,
            'product_id'    => $this->product->id,
            'variant_id'    => null,
            'batch_number'  => $number,
            'expiry_date'   => $expiry,
            'quantity'      => $quantity,
            'cost_per_unit' => 1000,
        ]);
    }

    private function headers(): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => "Bearer {$this->token}"];
    }

    private function makeUser(string $roleName, string $email, int $outletId): User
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
        $user->outlets()->attach($outletId, ['is_primary' => true]);

        return $user;
    }

    private function login(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password'   => 'password123',
        ])->json('data.token');
    }
}
