<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\Product;
use App\Models\Region;
use App\Models\Role;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur inventori (FRD-09): adjustment, transfer approval/shipment/receiving,
 * dan stock opname full/cycle.
 */
class InventoryFlowTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outlet;

    private Warehouse $source;

    private Warehouse $destination;

    private Product $product;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create([
            'name'      => 'PT Inventori',
            'code'      => 'INV',
            'is_active' => true,
        ]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand INV', 'code' => 'BINV', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region INV', 'code' => 'RINV']);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => 'OUT-INV',
            'name'            => 'Outlet INV',
            'status'          => 'ACTIVE',
        ]);

        $this->source = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-SRC',
            'name'            => 'Gudang Sumber',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->destination = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-DST',
            'name'            => 'Gudang Tujuan',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Beras Premium',
            'sku'             => 'BR-001',
            'type'            => 'STANDARD',
            'unit'            => 'kg',
            'base_price'      => 15000,
            'base_cost'       => 12000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        Stock::create([
            'warehouse_id'     => $this->source->id,
            'product_id'       => $this->product->id,
            'variant_id'       => null,
            'quantity'         => 10,
            'reserved_quantity' => 0,
            'min_stock_alert'  => 2,
        ]);

        $manager = $this->makeUser($this->org, 'STORE_MANAGER', 'manager@inventory.test');
        $manager->outlets()->attach($this->outlet->id, ['is_primary' => true]);
        $this->token = $this->login('manager@inventory.test');
    }

    public function test_adjustment_updates_stock_and_creates_movement(): void
    {
        $this->api()->postJson('/api/v1/inventory/adjustments', [
            'warehouse_id'    => $this->source->id,
            'product_id'      => $this->product->id,
            'quantity_change' => 5,
            'notes'           => 'Koreksi stok fisik',
        ])->assertCreated();

        $this->assertSame(15.0, $this->stockQuantity($this->source->id));
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->source->id,
            'product_id'   => $this->product->id,
            'type'         => 'ADJUSTMENT',
        ]);
    }

    public function test_transfer_must_be_approved_before_shipment(): void
    {
        $transfer = $this->createTransfer(5);

        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/send")
            ->assertStatus(422);

        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/approve")
            ->assertOk();

        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/send")
            ->assertOk();

        $transfer->refresh();
        $this->assertSame('IN_TRANSIT', $transfer->status);
        $this->assertNotNull($transfer->approved_at);
        $this->assertSame(5.0, (float) $transfer->items()->first()->quantity_shipped);
        $this->assertSame(5.0, $this->stockQuantity($this->source->id));
    }

    public function test_partial_receiving_records_difference_and_destination_stock(): void
    {
        $transfer = $this->createTransfer(5);
        $this->approveAndSend($transfer);
        $item = $transfer->items()->first();

        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/receive", [
            'items' => [[
                'id'                => $item->id,
                'quantity_received' => 3,
                'reason'            => 'Sebagian rusak',
            ]],
            'notes' => 'Diterima sebagian',
        ])->assertOk();

        $transfer->refresh();
        $this->assertSame('RECEIVED', $transfer->status);
        $this->assertSame('PARTIAL', $transfer->receiving_status);
        $this->assertSame(3.0, (float) $item->fresh()->quantity_received);
        $this->assertSame(3.0, $this->stockQuantity($this->destination->id));
        $this->assertStringContainsString('Sebagian rusak', (string) $transfer->receiving_notes);
    }

    public function test_full_rejection_returns_stock_to_source(): void
    {
        $transfer = $this->createTransfer(5);
        $this->approveAndSend($transfer);
        $item = $transfer->items()->first();

        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/receive", [
            'items' => [[
                'id'                => $item->id,
                'quantity_received' => 0,
                'reason'            => 'Barang ditolak',
            ]],
        ])->assertOk();

        $transfer->refresh();
        $this->assertSame('REJECTED', $transfer->status);
        $this->assertSame('REJECTED', $transfer->receiving_status);
        $this->assertSame(10.0, $this->stockQuantity($this->source->id));
        $this->assertSame(0.0, $this->stockQuantity($this->destination->id));
    }

    public function test_full_opname_prefills_items_and_posts_variance(): void
    {
        $create = $this->api()->postJson('/api/v1/inventory/opnames', [
            'warehouse_id'   => $this->source->id,
            'scheduled_date' => now()->toDateString(),
            'type'           => 'FULL',
        ])->assertCreated();

        $opnameId = $create->json('data.id');
        $this->assertCount(1, $create->json('data.items'));

        $this->api()->putJson("/api/v1/inventory/opnames/{$opnameId}/items", [
            'items' => [[
                'product_id'        => $this->product->id,
                'variant_id'        => null,
                'physical_quantity' => 12,
                'reason'            => 'Koreksi hitung',
            ]],
        ])->assertOk();

        $this->assertSame('PENDING_APPROVAL', StockOpname::find($opnameId)->status);

        $this->api()->postJson("/api/v1/inventory/opnames/{$opnameId}/approve")->assertOk();

        $opname = StockOpname::find($opnameId);
        $this->assertSame('APPROVED', $opname->status);
        $this->assertNotNull($opname->posted_at);
        $this->assertSame(12.0, $this->stockQuantity($this->source->id));
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->source->id,
            'product_id'   => $this->product->id,
            'type'         => 'OPNAME',
        ]);
    }

    public function test_full_opname_includes_outlet_products_without_stock_row(): void
    {
        $newProduct = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Matcha Bubuk',
            'sku'             => 'MT-001',
            'type'            => 'STANDARD',
            'unit'            => 'kg',
            'base_price'      => 90000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        OutletProduct::create([
            'outlet_id'    => $this->outlet->id,
            'product_id'   => $newProduct->id,
            'is_available' => true,
            'is_featured'  => false,
        ]);

        $create = $this->api()->postJson('/api/v1/inventory/opnames', [
            'warehouse_id'   => $this->source->id,
            'scheduled_date' => now()->toDateString(),
            'type'           => 'FULL',
        ])->assertCreated();

        $items = collect($create->json('data.items'));
        $this->assertCount(2, $items);

        $item = $items->firstWhere('product_id', $newProduct->id);
        $this->assertNotNull($item);
        $this->assertSame(0.0, (float) $item['system_quantity']);
    }

    public function test_full_opname_category_scope_keeps_products_with_stock_outside_category(): void
    {
        $drinks = Category::create([
            'organization_id' => $this->org->id,
            'name'            => 'Minuman',
            'slug'            => 'minuman',
            'is_active'       => true,
        ]);

        $foods = Category::create([
            'organization_id' => $this->org->id,
            'name'            => 'Makanan',
            'slug'            => 'makanan',
            'is_active'       => true,
        ]);

        // Produk berstok di luar kategori tetap ikut dihitung.
        $this->product->update(['category_id' => $foods->id]);

        // Produk kategori terpilih, belum punya stok.
        $matcha = Product::create([
            'organization_id' => $this->org->id,
            'category_id'     => $drinks->id,
            'name'            => 'Matcha Latte',
            'sku'             => 'MT-900',
            'type'            => 'STANDARD',
            'unit'            => 'PCS',
            'base_price'      => 25000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        // Produk di luar kategori tanpa stok → tidak ikut.
        $fries = Product::create([
            'organization_id' => $this->org->id,
            'category_id'     => $foods->id,
            'name'            => 'French Fries',
            'sku'             => 'FF-900',
            'type'            => 'STANDARD',
            'unit'            => 'PCS',
            'base_price'      => 20000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        foreach ([$matcha, $fries] as $product) {
            OutletProduct::create([
                'outlet_id'    => $this->outlet->id,
                'product_id'   => $product->id,
                'is_available' => true,
                'is_featured'  => false,
            ]);
        }

        $create = $this->api()->postJson('/api/v1/inventory/opnames', [
            'warehouse_id'   => $this->source->id,
            'category_id'    => $drinks->id,
            'scheduled_date' => now()->toDateString(),
            'type'           => 'FULL',
        ])->assertCreated();

        $items = collect($create->json('data.items'));

        $this->assertCount(2, $items);
        $this->assertTrue($items->contains('product_id', $matcha->id));
        $this->assertTrue($items->contains('product_id', $this->product->id));
        $this->assertFalse($items->contains('product_id', $fries->id));
        $this->assertSame($drinks->id, $create->json('data.category_id'));
    }

    public function test_cycle_opname_only_contains_selected_products(): void
    {
        $other = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Gula Pasir',
            'sku'             => 'GP-001',
            'type'            => 'STANDARD',
            'unit'            => 'kg',
            'base_price'      => 14000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        Stock::create([
            'warehouse_id'     => $this->source->id,
            'product_id'       => $other->id,
            'quantity'         => 4,
            'reserved_quantity' => 0,
            'min_stock_alert'  => 1,
        ]);

        $create = $this->api()->postJson('/api/v1/inventory/opnames', [
            'warehouse_id'   => $this->source->id,
            'scheduled_date' => now()->toDateString(),
            'type'           => 'CYCLE',
            'product_ids'    => [$other->id],
        ])->assertCreated();

        $this->assertCount(1, $create->json('data.items'));
        $this->assertSame($other->id, $create->json('data.items.0.product_id'));
    }

    public function test_user_without_inventory_permission_is_forbidden(): void
    {
        $cashier = $this->makeUser($this->org, 'CASHIER', 'cashier@inventory.test');
        $cashier->outlets()->attach($this->outlet->id, ['is_primary' => true]);
        $token = $this->login('cashier@inventory.test');

        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson('/api/v1/inventory/stocks')
            ->assertStatus(403);
    }

    public function test_adjustment_rejects_warehouse_from_another_tenant(): void
    {
        $otherOrg = Organization::create(['name' => 'PT Lain', 'code' => 'LAIN', 'is_active' => true]);
        $otherWarehouse = Warehouse::create([
            'organization_id' => $otherOrg->id,
            'code'            => 'WH-LAIN',
            'name'            => 'Gudang Lain',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->api()->postJson('/api/v1/inventory/adjustments', [
            'warehouse_id'    => $otherWarehouse->id,
            'product_id'      => $this->product->id,
            'quantity_change' => 1,
            'notes'           => 'Tes tenant',
        ])->assertStatus(422);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function api()
    {
        return $this->withHeaders(['Authorization' => "Bearer {$this->token}"]);
    }

    private function createTransfer(float $quantity): StockTransfer
    {
        $response = $this->api()->postJson('/api/v1/inventory/transfers', [
            'from_warehouse_id' => $this->source->id,
            'to_warehouse_id'   => $this->destination->id,
            'notes'             => 'Tes transfer',
            'items'             => [[
                'product_id'         => $this->product->id,
                'quantity_requested' => $quantity,
            ]],
        ])->assertCreated();

        return StockTransfer::findOrFail($response->json('data.id'));
    }

    private function approveAndSend(StockTransfer $transfer): void
    {
        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/approve")->assertOk();
        $this->api()->postJson("/api/v1/inventory/transfers/{$transfer->id}/send")->assertOk();
    }

    private function stockQuantity(int $warehouseId): float
    {
        return (float) Stock::where('warehouse_id', $warehouseId)
            ->where('product_id', $this->product->id)
            ->whereNull('variant_id')
            ->value('quantity');
    }

    private function makeUser(Organization $org, string $roleName, string $email): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        $user = User::create([
            'organization_id' => $org->id,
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
}
