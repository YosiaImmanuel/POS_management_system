<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ConfigurationTemplate;
use App\Models\ModifierGroup;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletOverride;
use App\Models\OutletOverridePolicy;
use App\Models\Product;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Brand scoping katalog (BR-HQ-13): BRAND_MANAGER hanya mengelola brand-nya.
 * Produk/kategori dengan brand_id NULL adalah katalog bersama milik HQ.
 */
class BrandCatalogScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Brand $brandA;

    private Brand $brandB;

    private Outlet $outletA;

    private Outlet $outletB;

    private string $brandManagerToken;

    private string $superadminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Brand', 'code' => 'BRD', 'is_active' => true]);

        $this->brandA = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand A', 'code' => 'BRA', 'is_active' => true]);
        $this->brandB = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand B', 'code' => 'BRB', 'is_active' => true]);

        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'RJKT']);

        $this->outletA = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $this->brandA->id, 'region_id' => $region->id,
            'code' => 'BRA-01', 'name' => 'Outlet A', 'status' => 'ACTIVE',
        ]);
        $this->outletB = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $this->brandB->id, 'region_id' => $region->id,
            'code' => 'BRB-01', 'name' => 'Outlet B', 'status' => 'ACTIVE',
        ]);

        $this->brandManagerToken = $this->makeAndLogin('BRAND_MANAGER', 'bm@brand.test', [$this->brandA->id]);
        $this->superadminToken   = $this->makeAndLogin('SUPERADMIN_HQ', 'hq@brand.test', []);
    }

    public function test_brand_manager_only_lists_own_brand_and_shared_products(): void
    {
        $this->makeProduct('Produk A', $this->brandA->id);
        $this->makeProduct('Produk B', $this->brandB->id);
        $this->makeProduct('Produk Bersama', null);

        $names = collect(
            $this->getJson('/api/v1/products', $this->bearer($this->brandManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->all();

        $this->assertContains('Produk A', $names);
        $this->assertContains('Produk Bersama', $names);
        $this->assertNotContains('Produk B', $names);
    }

    public function test_brand_manager_cannot_create_product_for_other_brand(): void
    {
        $this->postJson('/api/v1/products', [
            'brand_id' => $this->brandB->id,
            'name' => 'Penyusup',
            'sku' => 'SKU-B',
            'base_price' => 1000,
        ], $this->bearer($this->brandManagerToken))->assertStatus(422);

        $this->assertDatabaseMissing('products', ['sku' => 'SKU-B']);
    }

    public function test_brand_manager_single_brand_is_assigned_automatically(): void
    {
        $res = $this->postJson('/api/v1/products', [
            'name' => 'Produk Baru',
            'sku' => 'SKU-NEW',
            'base_price' => 5000,
        ], $this->bearer($this->brandManagerToken))->assertCreated();

        $this->assertSame($this->brandA->id, $res->json('data.brand_id'));
    }

    public function test_brand_manager_cannot_update_other_brand_or_shared_product(): void
    {
        $other = $this->makeProduct('Produk B', $this->brandB->id);
        $shared = $this->makeProduct('Produk Bersama', null);

        $this->putJson("/api/v1/products/{$other->id}", ['name' => 'Diubah'], $this->bearer($this->brandManagerToken))
            ->assertStatus(403);

        $this->putJson("/api/v1/products/{$shared->id}", ['name' => 'Diubah'], $this->bearer($this->brandManagerToken))
            ->assertStatus(403);
    }

    public function test_brand_manager_only_sees_own_brand_categories(): void
    {
        $this->makeCategory('Kategori A', $this->brandA->id);
        $this->makeCategory('Kategori B', $this->brandB->id);
        $this->makeCategory('Kategori Bersama', null);

        $names = collect(
            $this->getJson('/api/v1/categories', $this->bearer($this->brandManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('name')->all();

        $this->assertContains('Kategori A', $names);
        $this->assertContains('Kategori Bersama', $names);
        $this->assertNotContains('Kategori B', $names);
    }

    public function test_brand_manager_cannot_create_category_for_other_brand(): void
    {
        $this->postJson('/api/v1/categories', [
            'brand_id' => $this->brandB->id,
            'name' => 'Kategori Penyusup',
        ], $this->bearer($this->brandManagerToken))->assertStatus(422);
    }

    public function test_brand_manager_cannot_set_price_at_other_brand_outlet(): void
    {
        // HQ mengizinkan override harga; guard brand tetap harus menolak outlet brand lain.
        OutletOverridePolicy::create([
            'organization_id' => $this->org->id,
            'config_key' => 'custom_price',
            'is_allowed' => true,
        ]);

        $product = $this->makeProduct('Produk A', $this->brandA->id);

        $this->putJson("/api/v1/outlets/{$this->outletB->id}/products/{$product->id}/price", [
            'custom_price' => 9000,
        ], $this->bearer($this->brandManagerToken))->assertStatus(403);

        $this->putJson("/api/v1/outlets/{$this->outletA->id}/products/{$product->id}/price", [
            'custom_price' => 9000,
        ], $this->bearer($this->brandManagerToken))->assertSuccessful();
    }

    public function test_pos_catalog_is_isolated_per_outlet_brand(): void
    {
        $category = $this->makeCategory('Menu', null);
        $this->makeProduct('Produk A', $this->brandA->id, $category->id);
        $this->makeProduct('Produk Bersama', null, $category->id);

        $namesAtA = $this->posProductNames($this->outletA->id);
        $this->assertContains('Produk A', $namesAtA);
        $this->assertContains('Produk Bersama', $namesAtA);

        $namesAtB = $this->posProductNames($this->outletB->id);
        $this->assertNotContains('Produk A', $namesAtB);
        $this->assertContains('Produk Bersama', $namesAtB);
    }

    public function test_superadmin_can_create_shared_or_any_brand_product(): void
    {
        $this->postJson('/api/v1/products', [
            'name' => 'Produk Bersama HQ',
            'sku' => 'SKU-SHARED',
            'base_price' => 1000,
        ], $this->bearer($this->superadminToken))->assertCreated();

        $this->postJson('/api/v1/products', [
            'brand_id' => $this->brandB->id,
            'name' => 'Produk Brand B',
            'sku' => 'SKU-BRANDB',
            'base_price' => 1000,
        ], $this->bearer($this->superadminToken))->assertCreated();
    }

    public function test_brand_scope_is_returned_on_login_and_can_be_assigned(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'bm@brand.test',
            'password' => 'password123',
        ])->assertSuccessful();

        $this->assertSame(
            [$this->brandA->id],
            collect($login->json('data.user.brands'))->pluck('id')->all()
        );

        $created = $this->postJson('/api/v1/users', [
            'name' => 'Brand Manager B',
            'email' => 'bm.b@brand.test',
            'password' => 'password123',
            'role_ids' => [Role::where('name', 'BRAND_MANAGER')->firstOrFail()->id],
            'brand_ids' => [$this->brandB->id],
        ], $this->bearer($this->superadminToken))->assertCreated();

        $this->assertSame([$this->brandB->id], collect($created->json('data.brands'))->pluck('id')->all());
    }

    public function test_brand_manager_must_have_at_least_one_brand(): void
    {
        $this->postJson('/api/v1/users', [
            'name' => 'Brand Manager Kosong',
            'email' => 'bm.kosong@brand.test',
            'password' => 'password123',
            'role_ids' => [Role::where('name', 'BRAND_MANAGER')->firstOrFail()->id],
        ], $this->bearer($this->superadminToken))->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'bm.kosong@brand.test']);
    }

    public function test_brand_manager_only_lists_own_brand_and_shared_modifiers(): void
    {
        $own = $this->makeModifier('Level Pedas', $this->brandA->id);
        $this->makeModifier('Ukuran Gelas', $this->brandB->id);
        $shared = $this->makeModifier('Topping Bersama', null);

        $ids = collect(
            $this->getJson('/api/v1/modifier-groups', $this->bearer($this->brandManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($own->id, $ids);
        $this->assertContains($shared->id, $ids);
        $this->assertCount(2, $ids);
    }

    public function test_brand_manager_cannot_update_or_delete_other_brand_modifier(): void
    {
        $other = $this->makeModifier('Topping Brand B', $this->brandB->id);

        $this->putJson("/api/v1/modifier-groups/{$other->id}", [
            'name' => 'Diubah',
        ], $this->bearer($this->brandManagerToken))->assertStatus(403);

        $this->deleteJson("/api/v1/modifier-groups/{$other->id}", [], $this->bearer($this->brandManagerToken))
            ->assertStatus(403);
    }

    public function test_brand_manager_creates_modifier_for_own_brand(): void
    {
        $this->postJson('/api/v1/modifier-groups', [
            'name' => 'Extra Shot',
            'max_selection' => 1,
            'options' => [['name' => 'Espresso', 'additional_price' => 5000]],
        ], $this->bearer($this->brandManagerToken))->assertCreated();

        $this->assertDatabaseHas('modifier_groups', [
            'name' => 'Extra Shot',
            'brand_id' => $this->brandA->id,
        ]);
    }

    public function test_brand_manager_cannot_attach_other_brand_modifier_to_product(): void
    {
        $other = $this->makeModifier('Topping Brand B', $this->brandB->id);

        $this->postJson('/api/v1/products', [
            'name' => 'Produk Baru',
            'sku' => 'SKU-BM-MOD',
            'base_price' => 10000,
            'modifier_group_ids' => [$other->id],
        ], $this->bearer($this->brandManagerToken))->assertStatus(422);

        $this->assertDatabaseMissing('products', ['sku' => 'SKU-BM-MOD']);
    }

    public function test_superadmin_can_create_shared_modifier(): void
    {
        $this->postJson('/api/v1/modifier-groups', [
            'name' => 'Shared Topping',
            'max_selection' => 1,
            'options' => [['name' => 'Opsi', 'additional_price' => 0]],
        ], $this->bearer($this->superadminToken))->assertCreated();

        $this->assertDatabaseHas('modifier_groups', [
            'name' => 'Shared Topping',
            'brand_id' => null,
        ]);
    }

    public function test_brand_manager_business_type_follows_brand_outlet(): void
    {
        // Brand Manager tidak punya outlet aktif; tipe operasional diambil dari
        // outlet brand-nya agar menu retail tidak menampilkan fitur F&B.
        $template = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => 'Retail Standard',
            'code' => 'RTL-TEST',
            'config' => ['business_type' => 'RETAIL'],
            'is_active' => true,
        ]);

        $this->outletA->update(['configuration_template_id' => $template->id]);

        $type = $this->getJson('/api/v1/auth/me', $this->bearer($this->brandManagerToken))
            ->assertSuccessful()
            ->json('data.user.business_type');

        $this->assertSame('RETAIL', $type);
    }

    public function test_brand_list_returns_derived_business_type(): void
    {
        $retail = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => 'Retail',
            'code' => 'RTL-LIST',
            'config' => ['business_type' => 'RETAIL'],
            'is_active' => true,
        ]);
        $fnb = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => 'F&B',
            'code' => 'FNB-LIST',
            'config' => ['business_type' => 'FNB'],
            'is_active' => true,
        ]);

        $this->outletA->update(['configuration_template_id' => $retail->id]);
        $this->outletB->update(['configuration_template_id' => $fnb->id]);

        $empty = Brand::create([
            'organization_id' => $this->org->id,
            'name' => 'Brand Tanpa Outlet',
            'code' => 'BRC',
            'is_active' => true,
        ]);

        $brands = collect(
            $this->getJson('/api/v1/brands', $this->bearer($this->superadminToken))
                ->assertSuccessful()
                ->json('data')
        )->keyBy('id');

        $this->assertSame('RETAIL', $brands[$this->brandA->id]['business_type']);
        $this->assertSame('FNB', $brands[$this->brandB->id]['business_type']);
        $this->assertSame('HYBRID', $brands[$empty->id]['business_type']);
    }

    public function test_brand_manager_cannot_access_organization_structure(): void
    {
        // Profil organisasi, daftar brand, dan region adalah kewenangan HQ (PRD-02).
        $this->getJson('/api/v1/organization', $this->bearer($this->brandManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/brands', $this->bearer($this->brandManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/regions', $this->bearer($this->brandManagerToken))->assertStatus(403);
    }

    public function test_login_payload_includes_brand_business_type(): void
    {
        $template = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => 'Retail',
            'code' => 'RTL-PAYLOAD',
            'config' => ['business_type' => 'RETAIL'],
            'is_active' => true,
        ]);

        $this->outletA->update(['configuration_template_id' => $template->id]);

        $brands = $this->getJson('/api/v1/auth/me', $this->bearer($this->brandManagerToken))
            ->assertSuccessful()
            ->json('data.user.brands');

        $this->assertSame('RETAIL', $brands[0]['business_type']);
    }

    public function test_brand_manager_only_sees_outlets_of_own_brand(): void
    {
        $ids = collect(
            $this->getJson('/api/v1/outlets', $this->bearer($this->brandManagerToken))
                ->assertSuccessful()
                ->json('data')
        )->pluck('id')->all();

        $this->assertSame([$this->outletA->id], $ids);
    }

    public function test_brand_manager_cannot_open_other_brand_outlet(): void
    {
        $this->getJson("/api/v1/outlets/{$this->outletB->id}", $this->bearer($this->brandManagerToken))
            ->assertStatus(403);
        $this->getJson("/api/v1/outlets/{$this->outletA->id}", $this->bearer($this->brandManagerToken))
            ->assertSuccessful();
    }

    public function test_brand_manager_only_sees_overrides_of_own_brand(): void
    {
        foreach ([$this->outletA, $this->outletB] as $outlet) {
            OutletOverride::create([
                'organization_id' => $this->org->id,
                'outlet_id' => $outlet->id,
                'config_key' => 'tax_rate',
                'central_value' => '10',
                'override_value' => '11',
                'status' => 'ACTIVE',
            ]);
        }

        $data = $this->getJson('/api/v1/overrides/active', $this->bearer($this->brandManagerToken))
            ->assertSuccessful()
            ->json('data');

        $this->assertCount(1, $data);
        $this->assertSame($this->outletA->id, $data[0]['outlet_id']);
    }

    public function test_brand_manager_cannot_access_hq_governance(): void
    {
        // Template & distribusi konfigurasi ditetapkan HQ (PRD-02 BR-HQ-04/05).
        $this->getJson('/api/v1/config-templates', $this->bearer($this->brandManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/outlet-groups', $this->bearer($this->brandManagerToken))->assertStatus(403);
        $this->getJson('/api/v1/distributions', $this->bearer($this->brandManagerToken))->assertStatus(403);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeProduct(string $name, ?int $brandId, ?int $categoryId = null): Product
    {
        return Product::create([
            'organization_id' => $this->org->id,
            'brand_id' => $brandId,
            'category_id' => $categoryId,
            'name' => $name,
            'sku' => 'SKU-' . md5($name . $brandId),
            'base_price' => 1000,
            'is_active' => true,
        ]);
    }

    private function makeModifier(string $name, ?int $brandId): ModifierGroup
    {
        return ModifierGroup::create([
            'organization_id' => $this->org->id,
            'brand_id' => $brandId,
            'name' => $name,
            'min_selection' => 0,
            'max_selection' => 1,
            'is_required' => false,
        ]);
    }

    private function makeCategory(string $name, ?int $brandId): Category
    {
        return Category::create([
            'organization_id' => $this->org->id,
            'brand_id' => $brandId,
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name),
            'is_active' => true,
        ]);
    }

    private function posProductNames(int $outletId): array
    {
        $catalog = $this->getJson("/api/v1/pos/catalog?outlet_id={$outletId}", $this->bearer($this->superadminToken))
            ->assertSuccessful()
            ->json('data');

        return collect($catalog)->flatMap(fn ($category) => collect($category['products'])->pluck('name'))->all();
    }

    private function makeAndLogin(string $roleName, string $email, array $brandIds): string
    {
        $user = User::create([
            'organization_id' => $this->org->id,
            'name' => "User {$email}",
            'email' => $email,
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $user->roles()->sync([Role::where('name', $roleName)->firstOrFail()->id]);
        $user->brands()->sync($brandIds);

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
