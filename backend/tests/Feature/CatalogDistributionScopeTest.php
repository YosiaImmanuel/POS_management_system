<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\ConfigDistribution;
use App\Models\ConfigurationTemplate;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletGroup;
use App\Models\OutletProduct;
use App\Models\Product;
use App\Models\Region;
use App\Services\ConfigDistributionService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Distribusi katalog (PRD-02 BR-HQ-05, PRD-04): hanya produk yang relevan
 * dengan outlet tujuan yang boleh didaftarkan ke outlet_products.
 */
class CatalogDistributionScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;
    private Brand $brandA;
    private Brand $brandB;
    private Outlet $outletA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Distribusi', 'code' => 'DST', 'is_active' => true]);
        $this->brandA = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand A', 'code' => 'DA', 'is_active' => true]);
        $this->brandB = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand B', 'code' => 'DB', 'is_active' => true]);

        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'RD']);

        $this->outletA = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id' => $this->brandA->id,
            'region_id' => $region->id,
            'code' => 'DA-01',
            'name' => 'Outlet A',
            'status' => 'ACTIVE',
        ]);
    }

    public function test_catalog_distribution_only_registers_shared_and_same_brand_products(): void
    {
        $own = $this->makeProduct('Produk Brand A', 'SKU-DA', $this->brandA->id);
        $other = $this->makeProduct('Produk Brand B', 'SKU-DB', $this->brandB->id);
        $shared = $this->makeProduct('Produk Bersama', 'SKU-SH', null);

        $this->applyCatalogTo($this->outletA);

        $ids = OutletProduct::where('outlet_id', $this->outletA->id)->pluck('product_id')->all();

        $this->assertContains($own->id, $ids);
        $this->assertContains($shared->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_catalog_distribution_skips_retail_outlet(): void
    {
        $template = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => 'Retail',
            'code' => 'RTL-DST',
            'config' => ['business_type' => 'RETAIL'],
            'is_active' => true,
        ]);

        $this->outletA->update(['configuration_template_id' => $template->id]);

        $this->makeProduct('Produk Brand A', 'SKU-DA', $this->brandA->id);
        $this->makeProduct('Produk Bersama', 'SKU-SH', null);

        $this->applyCatalogTo($this->outletA);

        $this->assertSame(0, OutletProduct::where('outlet_id', $this->outletA->id)->count());
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function applyCatalogTo(Outlet $outlet): void
    {
        $group = OutletGroup::create([
            'organization_id' => $this->org->id,
            'name' => 'Grup Outlet',
            'code' => 'GRP-' . $outlet->id,
        ]);
        $group->outlets()->attach($outlet->id);

        $distribution = ConfigDistribution::create([
            'organization_id' => $this->org->id,
            'outlet_group_id' => $group->id,
            'config_type' => 'CATALOG',
            'payload' => [],
            'status' => 'PENDING',
        ]);

        app(ConfigDistributionService::class)->apply($distribution);
    }

    private function makeProduct(string $name, string $sku, ?int $brandId): Product
    {
        return Product::create([
            'organization_id' => $this->org->id,
            'brand_id' => $brandId,
            'name' => $name,
            'sku' => $sku,
            'base_price' => 10000,
            'is_active' => true,
        ]);
    }
}
