<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Region;
use App\Models\Role;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Katalog & inventori harus dibatasi brand outlet untuk role outlet-scoped
 * (PRD-04 BR-HQ-13, PRD-09): Outlet Manager tidak boleh melihat atau mengubah
 * produk brand lain dalam organisasi yang sama.
 */
class OutletCatalogScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outletA;

    private Warehouse $warehouseA;

    private Product $productA;

    private Product $productB;

    private Product $sharedProduct;

    private Category $categoryA;

    private Category $categoryB;

    private string $storeManagerToken;

    private string $superadminToken;

    private string $brandManagerToken;

    private string $brandManagerId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Katalog', 'code' => 'PKT', 'is_active' => true]);

        $brandA = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand A', 'code' => 'BA', 'is_active' => true]);
        $brandB = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand B', 'code' => 'BB', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region KT', 'code' => 'RKT']);

        $this->outletA = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brandA->id, 'region_id' => $region->id,
            'code' => 'KT-A', 'name' => 'Outlet A', 'status' => 'ACTIVE',
        ]);
        $outletB = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brandB->id, 'region_id' => $region->id,
            'code' => 'KT-B', 'name' => 'Outlet B', 'status' => 'ACTIVE',
        ]);

        $this->warehouseA = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outletA->id,
            'code'            => 'WH-KT-A',
            'name'            => 'Gudang Outlet A',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->categoryA = Category::create([
            'organization_id' => $this->org->id, 'brand_id' => $brandA->id,
            'name' => 'Minuman A', 'code' => 'MNM-A', 'slug' => 'minuman-a', 'is_active' => true,
        ]);
        $this->categoryB = Category::create([
            'organization_id' => $this->org->id, 'brand_id' => $brandB->id,
            'name' => 'Minuman B', 'code' => 'MNM-B', 'slug' => 'minuman-b', 'is_active' => true,
        ]);

        $this->productA = $this->makeProduct('Teh A', 'SKU-A', $brandA->id, $this->categoryA->id);
        $this->productB = $this->makeProduct('Teh B', 'SKU-B', $brandB->id, $this->categoryB->id);
        $this->sharedProduct = $this->makeProduct('Air Bersama', 'SKU-SHARED', null, null);

        $this->makeUser('STORE_MANAGER', 'sm.katalog@test.id', $this->outletA);
        $this->storeManagerToken = $this->login('sm.katalog@test.id');

        $this->makeUser('SUPERADMIN_HQ', 'hq.katalog@test.id', $this->outletA);
        $this->superadminToken = $this->login('hq.katalog@test.id');

        $this->brandManagerId = $this->makeUser('BRAND_MANAGER', 'bm.katalog@test.id', $this->outletA)->id;
        User::findOrFail($this->brandManagerId)->brands()->attach($brandA->id);
        $this->brandManagerToken = $this->login('bm.katalog@test.id');
    }

    public function test_store_manager_only_sees_products_of_own_brand_and_shared_catalog(): void
    {
        $ids = collect($this->getJson('/api/v1/products?per_page=200', $this->headers($this->storeManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($this->productA->id, $ids);
        $this->assertContains($this->sharedProduct->id, $ids);
        $this->assertNotContains($this->productB->id, $ids);
    }

    public function test_store_manager_only_sees_categories_of_own_brand(): void
    {
        $ids = collect($this->getJson('/api/v1/categories', $this->headers($this->storeManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($this->categoryA->id, $ids);
        $this->assertNotContains($this->categoryB->id, $ids);
    }

    public function test_superadmin_sees_products_of_every_brand(): void
    {
        $ids = collect($this->getJson('/api/v1/products?per_page=200', $this->headers($this->superadminToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($this->productA->id, $ids);
        $this->assertContains($this->productB->id, $ids);
        $this->assertContains($this->sharedProduct->id, $ids);
    }

    public function test_brand_manager_stays_scoped_to_own_brand(): void
    {
        $ids = collect($this->getJson('/api/v1/products?per_page=200', $this->headers($this->brandManagerToken))
            ->assertSuccessful()
            ->json('data'))->pluck('id')->all();

        $this->assertContains($this->productA->id, $ids);
        $this->assertNotContains($this->productB->id, $ids);
    }

    public function test_store_manager_cannot_adjust_stock_of_other_brand_product(): void
    {
        $this->postJson('/api/v1/inventory/adjustments', [
            'warehouse_id'    => $this->warehouseA->id,
            'product_id'      => $this->productB->id,
            'quantity_change' => 5,
            'notes'           => 'Coba isi stok produk brand lain',
        ], $this->headers($this->storeManagerToken))
            ->assertStatus(403);

        $this->assertDatabaseMissing('stocks', [
            'warehouse_id' => $this->warehouseA->id,
            'product_id'   => $this->productB->id,
        ]);
    }

    public function test_store_manager_can_adjust_stock_of_own_brand_product(): void
    {
        $this->postJson('/api/v1/inventory/adjustments', [
            'warehouse_id'    => $this->warehouseA->id,
            'product_id'      => $this->productA->id,
            'quantity_change' => 10,
            'notes'           => 'Stok awal',
        ], $this->headers($this->storeManagerToken))
            ->assertStatus(201);

        $this->assertSame(10.0, (float) Stock::where('warehouse_id', $this->warehouseA->id)
            ->where('product_id', $this->productA->id)
            ->value('quantity'));
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function makeProduct(string $name, string $sku, ?int $brandId, ?int $categoryId): Product
    {
        return Product::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brandId,
            'category_id'     => $categoryId,
            'name'            => $name,
            'sku'             => $sku,
            'type'            => 'STANDARD',
            'base_price'      => 5000,
            'base_cost'       => 3000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);
    }

    private function headers(string $token): array
    {
        // Token berganti antar request dalam satu test: paksa guard resolve ulang.
        $this->app['auth']->forgetGuards();

        return [
            'Authorization' => "Bearer {$token}",
            'X-Outlet-Id'   => (string) $this->outletA->id,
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
}
