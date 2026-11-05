<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\ConfigurationTemplate;
use App\Models\ConfigDistribution;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletGroup;
use App\Models\OutletProduct;
use App\Models\Product;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Paket 1 PRD-02: CRUD lengkap brand/region/warehouse, create organization
 * (fitur tambahan), region wajib, outlet default DRAFT.
 */
class OrganizationStructureTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private string $superadminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Struktur', 'code' => 'STR', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand STR', 'code' => 'BSTR', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'JKT', 'code' => 'RSTR']);

        $this->superadminToken = $this->makeAndLogin('SUPERADMIN_HQ', 'admin@str.test', $brand, $region);
    }

    // ─── Brand CRUD ───────────────────────────────────────────────────────────

    public function test_update_brand(): void
    {
        $brand = Brand::create(['organization_id' => $this->org->id, 'name' => 'Lama', 'code' => 'BLAMA', 'is_active' => true]);

        $this->putJson("/api/v1/brands/{$brand->id}", ['name' => 'Baru'], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Baru');
    }

    public function test_delete_brand_without_outlets(): void
    {
        $brand = Brand::create(['organization_id' => $this->org->id, 'name' => 'Hapus', 'code' => 'BHAP', 'is_active' => true]);

        $this->deleteJson("/api/v1/brands/{$brand->id}", [], $this->bearer($this->superadminToken))
            ->assertStatus(200);

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
    }

    public function test_delete_brand_with_outlets_is_rejected(): void
    {
        $brand = Brand::create(['organization_id' => $this->org->id, 'name' => 'Pakai', 'code' => 'BPak', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'BDG', 'code' => 'RBDG']);
        Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'OUT-1', 'name' => 'Outlet 1', 'status' => 'ACTIVE',
        ]);

        $this->deleteJson("/api/v1/brands/{$brand->id}", [], $this->bearer($this->superadminToken))
            ->assertStatus(422);
    }

    // ─── Region CRUD ──────────────────────────────────────────────────────────

    public function test_update_region(): void
    {
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Lama', 'code' => 'RLAMA']);

        $this->putJson("/api/v1/regions/{$region->id}", ['name' => 'Surabaya'], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Surabaya');
    }

    public function test_delete_region_without_outlets(): void
    {
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Hapus', 'code' => 'RHAP']);

        $this->deleteJson("/api/v1/regions/{$region->id}", [], $this->bearer($this->superadminToken))
            ->assertStatus(200);

        $this->assertDatabaseMissing('regions', ['id' => $region->id]);
    }

    // ─── Warehouse CRUD ───────────────────────────────────────────────────────

    public function test_update_and_delete_central_warehouse(): void
    {
        $wh = Warehouse::create([
            'organization_id' => $this->org->id, 'outlet_id' => null,
            'code' => 'CW-1', 'name' => 'Central Warehouse', 'type' => 'CENTRAL_WAREHOUSE', 'is_active' => true,
        ]);

        $this->putJson("/api/v1/warehouses/{$wh->id}", ['name' => 'CW Baru'], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'CW Baru');

        $this->deleteJson("/api/v1/warehouses/{$wh->id}", [], $this->bearer($this->superadminToken))
            ->assertStatus(200);

        $this->assertDatabaseMissing('warehouses', ['id' => $wh->id]);
    }

    // ─── Create Organization (fitur tambahan) ─────────────────────────────────

    public function test_superadmin_cannot_create_organization(): void
    {
        // SUPERADMIN_HQ hanya mengelola organisasinya sendiri — buat org baru = PLATFORM_ADMIN.
        $this->postJson('/api/v1/organization', [
            'name' => 'PT Baru',
            'code' => 'BARU',
            'admin_name' => 'Admin Baru',
            'admin_email' => 'admin@baru.test',
        ], $this->bearer($this->superadminToken))
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'PLATFORM_ADMIN_ONLY');

        $this->assertDatabaseMissing('organizations', ['code' => 'BARU']);
    }

    public function test_platform_admin_can_create_organization(): void
    {
        $platformToken = $this->makePlatformAdminAndLogin();

        $this->postJson('/api/v1/organization', [
            'name' => 'PT Baru',
            'code' => 'BARU',
            'admin_name' => 'Admin Baru',
            'admin_email' => 'admin@baru.test',
        ], $this->bearer($platformToken))
            ->assertStatus(201)
            ->assertJsonPath('data.organization.code', 'BARU')
            ->assertJsonPath('data.password_is_generated', true);

        $this->assertDatabaseHas('organizations', ['code' => 'BARU']);
    }

    public function test_create_organization_rejects_duplicate_code(): void
    {
        $platformToken = $this->makePlatformAdminAndLogin();

        $this->postJson('/api/v1/organization', [
            'name' => 'Duplikat',
            'code' => 'STR', // sudah dipakai org setUp
            'admin_name' => 'Admin',
            'admin_email' => 'dup@baru.test',
        ], $this->bearer($platformToken))
            ->assertStatus(422);
    }

    // ─── Outlet: region wajib + default DRAFT ─────────────────────────────────

    public function test_create_outlet_requires_region_and_defaults_to_draft(): void
    {
        $brand = Brand::create(['organization_id' => $this->org->id, 'name' => 'B', 'code' => 'BREQ', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'R', 'code' => 'RREQ']);

        // 1. region_id wajib → tanpa region harus 422
        $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id,
            'code' => 'NO-REGION',
            'name' => 'Tanpa Region',
        ], $this->bearer($this->superadminToken))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['region_id']);

        // 2. dengan region → sukses, status default DRAFT
        $res = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'code' => 'DRAFT-01',
            'name' => 'Outlet DRAFT',
        ], $this->bearer($this->superadminToken));

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'DRAFT');
    }

    // ─── Configuration Template (BR-HQ-04) ───────────────────────────────────

    public function test_crud_configuration_template(): void
    {
        // Create
        $res = $this->postJson('/api/v1/config-templates', [
            'name' => 'Template Standar',
            'code' => 'STD',
            'description' => 'Pajak 11%, service 5%',
            'config' => ['tax_rate' => 11, 'service_charge_rate' => 5, 'timezone' => 'Asia/Jakarta', 'currency' => 'IDR'],
        ], $this->bearer($this->superadminToken));

        $res->assertStatus(201)
            ->assertJsonPath('data.code', 'STD')
            ->assertJsonPath('data.config.tax_rate', 11);

        $templateId = $res->json('data.id');

        // List
        $this->getJson('/api/v1/config-templates', $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Update
        $this->putJson("/api/v1/config-templates/{$templateId}", [
            'name' => 'Template Premium',
            'config' => ['tax_rate' => 12],
        ], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Template Premium');

        // Delete (belum dipakai outlet)
        $this->deleteJson("/api/v1/config-templates/{$templateId}", [], $this->bearer($this->superadminToken))
            ->assertStatus(200);

        $this->assertDatabaseMissing('configuration_templates', ['id' => $templateId]);
    }

    public function test_create_outlet_applies_template_config(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'BT', 'code' => 'BTEMP', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'RT', 'code' => 'RTEMP']);

        $tpl = $this->postJson('/api/v1/config-templates', [
            'name' => 'Tpl Pajak 11',
            'code' => 'P11',
            'config' => ['tax_rate' => 11, 'service_charge_rate' => 5, 'timezone' => 'Asia/Jakarta', 'currency' => 'IDR'],
        ], $this->bearer($this->superadminToken))->json('data');

        $res = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'configuration_template_id' => $tpl['id'],
            'code' => 'TPL-01',
            'name' => 'Outlet Pakai Template',
        ], $this->bearer($this->superadminToken));

        $res->assertStatus(201)
            ->assertJsonPath('data.tax_rate', '11.00')
            ->assertJsonPath('data.service_charge_rate', '5.00')
            ->assertJsonPath('data.timezone', 'Asia/Jakarta')
            ->assertJsonPath('data.template_applied', 'P11');
    }

    // ─── Profil Operasional Outlet (business_type di template) ────────────────

    public function test_configuration_template_accepts_business_type(): void
    {
        $this->postJson('/api/v1/config-templates', [
            'name' => 'Template Resto',
            'code' => 'FNB-STD',
            'config' => ['business_type' => 'FNB', 'tax_rate' => 10, 'service_charge_rate' => 5],
        ], $this->bearer($this->superadminToken))
            ->assertStatus(201)
            ->assertJsonPath('data.config.business_type', 'FNB');
    }

    public function test_configuration_template_rejects_unknown_business_type(): void
    {
        $this->postJson('/api/v1/config-templates', [
            'name' => 'Template Salah',
            'code' => 'BAD-STD',
            'config' => ['business_type' => 'SALON'],
        ], $this->bearer($this->superadminToken))
            ->assertStatus(422)
            ->assertJsonValidationErrors('config.business_type');
    }

    public function test_outlet_inherits_business_type_from_template(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand Profil', 'code' => 'BPRF', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region Profil', 'code' => 'RPRF']);

        $tpl = $this->postJson('/api/v1/config-templates', [
            'name' => 'Template Retail',
            'code' => 'RTL-STD',
            'config' => ['business_type' => 'RETAIL'],
        ], $this->bearer($this->superadminToken))->json('data');

        $withTemplate = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'configuration_template_id' => $tpl['id'],
            'code' => 'RTL-01',
            'name' => 'Outlet Retail',
        ], $this->bearer($this->superadminToken))->assertStatus(201)->json('data.id');

        $withoutTemplate = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'code' => 'RTL-02',
            'name' => 'Outlet Tanpa Template',
        ], $this->bearer($this->superadminToken))->assertStatus(201)->json('data.id');

        $this->assertSame('RETAIL', Outlet::find($withTemplate)->business_type);
        $this->assertSame('HYBRID', Outlet::find($withoutTemplate)->business_type);
    }

    public function test_outlet_template_can_be_changed_on_update(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand Ganti', 'code' => 'BGNT', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region Ganti', 'code' => 'RGNT']);

        $fnb = $this->postJson('/api/v1/config-templates', [
            'name' => 'Tpl FNB', 'code' => 'FNB-UPD', 'config' => ['business_type' => 'FNB'],
        ], $this->bearer($this->superadminToken))->json('data');

        $retail = $this->postJson('/api/v1/config-templates', [
            'name' => 'Tpl Retail', 'code' => 'RTL-UPD', 'config' => ['business_type' => 'RETAIL'],
        ], $this->bearer($this->superadminToken))->json('data');

        $outletId = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id,
            'region_id' => $region->id,
            'configuration_template_id' => $fnb['id'],
            'code' => 'UPD-01',
            'name' => 'Outlet Ganti Template',
        ], $this->bearer($this->superadminToken))->assertStatus(201)->json('data.id');

        $this->assertSame('FNB', Outlet::find($outletId)->business_type);

        $this->putJson("/api/v1/outlets/{$outletId}", [
            'configuration_template_id' => $retail['id'],
        ], $this->bearer($this->superadminToken))->assertStatus(200);

        $this->assertSame('RETAIL', Outlet::find($outletId)->business_type);

        // Template boleh dilepas kembali -> profil HYBRID.
        $this->putJson("/api/v1/outlets/{$outletId}", [
            'configuration_template_id' => null,
        ], $this->bearer($this->superadminToken))->assertStatus(200);

        $this->assertSame('HYBRID', Outlet::find($outletId)->business_type);
    }

    public function test_retail_outlet_does_not_inherit_fnb_catalog(): void
    {
        Product::create([
            'organization_id' => $this->org->id,
            'name' => 'Chicken Katsu',
            'sku' => 'KATSU-01',
            'base_price' => 25000,
            'unit' => 'PCS',
            'is_active' => true,
        ]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand Katalog', 'code' => 'BKAT', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region Katalog', 'code' => 'RKAT']);

        $fnbTpl = $this->postJson('/api/v1/config-templates', [
            'name' => 'Tpl FNB', 'code' => 'FNB-CAT', 'config' => ['business_type' => 'FNB'],
        ], $this->bearer($this->superadminToken))->json('data');

        $retailTpl = $this->postJson('/api/v1/config-templates', [
            'name' => 'Tpl Retail', 'code' => 'RTL-CAT', 'config' => ['business_type' => 'RETAIL'],
        ], $this->bearer($this->superadminToken))->json('data');

        $fnbOutlet = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id, 'region_id' => $region->id,
            'configuration_template_id' => $fnbTpl['id'],
            'code' => 'CAT-01', 'name' => 'Outlet F&B Katalog',
        ], $this->bearer($this->superadminToken))->assertStatus(201)->json('data.id');

        $retailOutlet = $this->postJson('/api/v1/outlets', [
            'brand_id' => $brand->id, 'region_id' => $region->id,
            'configuration_template_id' => $retailTpl['id'],
            'code' => 'CAT-02', 'name' => 'Outlet Retail Katalog',
        ], $this->bearer($this->superadminToken))->assertStatus(201)->json('data.id');

        $this->assertGreaterThan(0, OutletProduct::where('outlet_id', $fnbOutlet)->count());
        $this->assertSame(0, OutletProduct::where('outlet_id', $retailOutlet)->count());
    }

    public function test_auth_payload_exposes_outlet_business_type(): void
    {
        $tpl = ConfigurationTemplate::create([
            'organization_id' => $this->org->id,
            'name' => 'Template F&B',
            'code' => 'FNB-AUTH',
            'config' => ['business_type' => 'FNB'],
            'is_active' => true,
        ]);

        $outlet = Outlet::where('organization_id', $this->org->id)->firstOrFail();
        $outlet->update(['configuration_template_id' => $tpl->id]);

        $this->getJson('/api/v1/auth/me', $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.user.active_outlet.business_type', 'FNB');

        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'admin@str.test',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonPath('data.user.active_outlet.business_type', 'FNB');
    }

    // ─── Distribusi Konfigurasi Pusat (BR-HQ-05/06) ──────────────────────────

    public function test_crud_outlet_group(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'BG', 'code' => 'BG1', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'RG', 'code' => 'RG1']);
        $outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'GRP-1', 'name' => 'Outlet Group Test', 'status' => 'ACTIVE',
        ]);

        // Create group dengan 1 member
        $res = $this->postJson('/api/v1/outlet-groups', [
            'name' => 'Grup Jabodetabek',
            'code' => 'JBD',
            'outlet_ids' => [$outlet->id],
        ], $this->bearer($this->superadminToken));

        $res->assertStatus(201)
            ->assertJsonPath('data.name', 'Grup Jabodetabek')
            ->assertJsonPath('data.outlets.0.id', $outlet->id);

        $groupId = $res->json('data.id');

        // Update members
        $this->putJson("/api/v1/outlet-groups/{$groupId}", [
            'outlet_ids' => [],
        ], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.outlets', []);

        // Delete
        $this->deleteJson("/api/v1/outlet-groups/{$groupId}", [], $this->bearer($this->superadminToken))
            ->assertStatus(200);
    }

    public function test_distribute_tax_service_updates_outlet_and_settings(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'BD', 'code' => 'BD1', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'RD', 'code' => 'RD1']);
        $outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'DIST-1', 'name' => 'Outlet Distribusi', 'status' => 'ACTIVE',
            'tax_rate' => 10, 'service_charge_rate' => 0,
        ]);

        $group = OutletGroup::create(['organization_id' => $this->org->id, 'name' => 'G Dist', 'code' => 'GD']);
        $group->outlets()->attach($outlet->id);

        $res = $this->postJson('/api/v1/distributions', [
            'outlet_group_id' => $group->id,
            'config_type' => 'TAX_SERVICE',
            'payload' => ['tax_rate' => 11, 'service_charge_rate' => 5],
            'notes' => 'Update pajak 2026',
        ], $this->bearer($this->superadminToken));

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'COMPLETED')
            ->assertJsonPath('data.outlet_statuses.0.status', 'APPLIED');

        // Outlet updated
        $outlet->refresh();
        $this->assertEquals('11.00', (string) $outlet->tax_rate);
        $this->assertEquals('5.00', (string) $outlet->service_charge_rate);

        // outlet_settings sinkron
        $this->assertDatabaseHas('outlet_settings', [
            'outlet_id' => $outlet->id, 'setting_key' => 'tax_rate',
        ]);
        $this->assertDatabaseHas('outlet_settings', [
            'outlet_id' => $outlet->id, 'setting_key' => 'service_charge_rate',
        ]);
    }

    public function test_distribute_catalog_registers_products_and_resets_price(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'BC', 'code' => 'BC1', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'RC', 'code' => 'RC1']);
        $outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'CAT-1', 'name' => 'Outlet Katalog', 'status' => 'ACTIVE',
        ]);

        // Buat 1 produk aktif
        $product = \App\Models\Product::create([
            'organization_id' => $this->org->id, 'category_id' => null,
            'sku' => 'SKU-CAT-1', 'name' => 'Nasi Goreng', 'base_price' => 25000,
            'is_active' => true,
        ]);

        // Daftarkan produk ke outlet dengan custom_price
        OutletProduct::create([
            'outlet_id' => $outlet->id, 'product_id' => $product->id,
            'custom_price' => 30000, 'is_available' => true,
        ]);

        $group = OutletGroup::create(['organization_id' => $this->org->id, 'name' => 'G Cat', 'code' => 'GC']);
        $group->outlets()->attach($outlet->id);

        $res = $this->postJson('/api/v1/distributions', [
            'outlet_group_id' => $group->id,
            'config_type' => 'CATALOG',
            'payload' => ['reset_custom_price' => true],
        ], $this->bearer($this->superadminToken));

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'COMPLETED');

        // custom_price di-reset ke null
        $this->assertNull(OutletProduct::where('outlet_id', $outlet->id)->first()->custom_price);
    }

    // ─── Override Governance (BR-HQ-07/08/09) ────────────────────────────────

    public function test_override_policy_upsert_and_list(): void
    {
        // HQ mengizinkan tax_rate di-override
        $this->putJson('/api/v1/override-policies', [
            'config_key' => 'tax_rate',
            'is_allowed' => true,
        ], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.is_allowed', true);

        // List: tax_rate = true, lainnya default false
        $res = $this->getJson('/api/v1/override-policies', $this->bearer($this->superadminToken))
            ->assertStatus(200);

        $data = collect($res->json('data'));
        $this->assertTrue($data->firstWhere('config_key', 'tax_rate')['is_allowed']);
        $this->assertFalse($data->firstWhere('config_key', 'service_charge_rate')['is_allowed']);
    }

    public function test_non_superadmin_cannot_change_locked_config(): void
    {
        // Policy: tax_rate TIDAK diizinkan di-override (default).
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'BO', 'code' => 'BO1', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'RO', 'code' => 'RO1']);
        $outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'OVR-1', 'name' => 'Outlet Override', 'status' => 'ACTIVE', 'tax_rate' => 10,
        ]);

        // Buat role khusus test: boleh manage outlet + price, tapi BUKAN superadmin.
        $testRole = Role::create([
            'organization_id' => $this->org->id,
            'name' => 'OUTLET_MANAGER_TEST',
            'guard_name' => 'web',
            'description' => 'Role test override guard',
            'is_system_role' => false,
        ]);
        $testRole->permissions()->sync(
            \App\Models\Permission::whereIn('name', ['outlet:view', 'outlet:manage', 'price:manage'])->pluck('id')
        );

        $mgr  = User::create([
            'organization_id' => $this->org->id, 'name' => 'Mgr', 'email' => 'mgr@ovr.test',
            'password' => 'password123', 'status' => 'ACTIVE',
        ]);
        $mgr->roles()->sync([$testRole->id]);
        $mgr->outlets()->attach($outlet->id, ['is_primary' => true]);

        $mgrToken = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'mgr@ovr.test', 'password' => 'password123',
        ])->json('data.token');

        // Coba ubah tax_rate → harus 403 (policy default: tidak diizinkan)
        $this->putJson("/api/v1/outlets/{$outlet->id}", [
            'tax_rate' => 15,
        ], $this->bearer($mgrToken))
            ->assertStatus(403);

        // HQ izinkan override tax_rate
        $this->putJson('/api/v1/override-policies', [
            'config_key' => 'tax_rate', 'is_allowed' => true,
        ], $this->bearer($this->superadminToken))
            ->assertStatus(200);

        // Sekarang manager boleh ubah tax_rate → 200 + override tercatat
        $this->putJson("/api/v1/outlets/{$outlet->id}", [
            'tax_rate' => 15,
        ], $this->bearer($mgrToken))
            ->assertStatus(200);

        // Override aktif tercatat dengan pelaku
        $res = $this->getJson('/api/v1/overrides/active', $this->bearer($this->superadminToken))
            ->assertStatus(200);

        $override = collect($res->json('data'))->firstWhere('config_key', 'tax_rate');
        $this->assertNotNull($override);
        $this->assertEquals($outlet->id, $override['outlet_id']);
        $this->assertEquals((string) $mgr->id, (string) $override['overridden_by']);
        $this->assertEquals('10.00', $override['central_value']);
        $this->assertEquals('15', $override['override_value']);
    }

    public function test_revert_override_restores_central_value(): void
    {
        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'BR', 'code' => 'BR1', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'RR', 'code' => 'RR1']);
        $outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'REV-1', 'name' => 'Outlet Revert', 'status' => 'ACTIVE', 'tax_rate' => 10,
        ]);

        // HQ izinkan override + manager ubah
        $this->putJson('/api/v1/override-policies', [
            'config_key' => 'tax_rate', 'is_allowed' => true,
        ], $this->bearer($this->superadminToken))->assertStatus(200);

        // Buat role khusus test (manage outlet, bukan superadmin)
        $testRole = Role::create([
            'organization_id' => $this->org->id,
            'name' => 'OUTLET_MANAGER_TEST2',
            'guard_name' => 'web',
            'description' => 'Role test revert override',
            'is_system_role' => false,
        ]);
        $testRole->permissions()->sync(
            \App\Models\Permission::whereIn('name', ['outlet:view', 'outlet:manage'])->pluck('id')
        );
        $mgr  = User::create([
            'organization_id' => $this->org->id, 'name' => 'Mgr2', 'email' => 'mgr2@rev.test',
            'password' => 'password123', 'status' => 'ACTIVE',
        ]);
        $mgr->roles()->sync([$testRole->id]);
        $mgr->outlets()->attach($outlet->id, ['is_primary' => true]);

        $mgrToken = $this->postJson('/api/v1/auth/login', [
            'identifier' => 'mgr2@rev.test', 'password' => 'password123',
        ])->json('data.token');

        $this->putJson("/api/v1/outlets/{$outlet->id}", ['tax_rate' => 15], $this->bearer($mgrToken))
            ->assertStatus(200);

        // Ambil override aktif
        $active = collect($this->getJson('/api/v1/overrides/active', $this->bearer($this->superadminToken))->json('data'))
            ->firstWhere('config_key', 'tax_rate');
        $this->assertNotNull($active);

        // HQ revert
        $this->postJson("/api/v1/overrides/{$active['id']}/revert", [], $this->bearer($this->superadminToken))
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'REVERTED');

        // Outlet kembali ke nilai pusat (10)
        $outlet->refresh();
        $this->assertEquals('10.00', (string) $outlet->tax_rate);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeAndLogin(string $roleName, string $email, Brand $brand, Region $region): string
    {
        $role = Role::where('name', $roleName)->firstOrFail();
        $user = User::create([
            'organization_id' => $this->org->id,
            'name' => "User {$email}",
            'email' => $email,
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $user->roles()->sync([$role->id]);

        $outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'STR-01', 'name' => 'Outlet STR', 'status' => 'ACTIVE',
        ]);
        $user->outlets()->attach($outlet->id, ['is_primary' => true]);

        return $this->postJson('/api/v1/auth/login', [
            'identifier' => $email,
            'password' => 'password123',
        ])->json('data.token');
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    private function makePlatformAdminAndLogin(): string
    {
        $role = Role::firstOrCreate(
            ['name' => 'PLATFORM_ADMIN', 'organization_id' => null],
            ['guard_name' => 'web', 'description' => 'Platform admin test', 'is_system_role' => true],
        );

        $user = User::create([
            'organization_id' => null,
            'name' => 'Platform Admin',
            'email' => 'platform@ostest.test',
            'password' => 'password123',
            'status' => 'ACTIVE',
        ]);
        $user->roles()->sync([$role->id]);

        return $this->postJson('/api/v1/auth/login', [
            'identifier' => 'platform@ostest.test',
            'password' => 'password123',
        ])->json('data.token');
    }
}
