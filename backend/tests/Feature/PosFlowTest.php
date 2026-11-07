<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\OutletSetting;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Register;
use App\Models\Region;
use App\Models\Role;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur kasir inti (FRD-05) + guard validasi tenant (BRF-20).
 */
class PosFlowTest extends TestCase
{
    use RefreshDatabase;

    private Organization $orgA;

    private Organization $orgB;

    private Outlet $outletX;

    private Outlet $outletY;

    private Register $registerX;

    private Register $registerY;

    private Warehouse $warehouseX;

    private string $adminTokenA;

    private string $adminTokenB;

    private string $cashierToken;

    private User $adminA;

    private User $cashier;

    private int $productIdA;

    private int $productIdB;

    private int $paymentMethodIdA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        // Tenant A
        $this->orgA = Organization::create(['name' => 'PT Alpha', 'code' => 'ALP', 'is_active' => true]);
        $this->adminA = $this->makeUser($this->orgA, 'SUPERADMIN_HQ', 'admin@alpha.test');
        $this->adminTokenA = $this->login('admin@alpha.test');
        $this->outletX = $this->makeOutlet($this->orgA, 'X');
        $this->outletY = $this->makeOutlet($this->orgA, 'Y');
        $this->registerX = $this->makeRegister($this->outletX, 'RX');
        $this->registerY = $this->makeRegister($this->outletY, 'RY');
        $this->productIdA = \App\Models\Product::create([
            'organization_id' => $this->orgA->id, 'name' => 'Nasi Goreng', 'sku' => 'NG-A',
            'base_price' => 25000,
        ])->id;
        $this->paymentMethodIdA = PaymentMethod::create([
            'organization_id' => $this->orgA->id,
            'name' => 'Tunai', 'code' => 'CASH', 'type' => 'CASH',
            'is_cash' => true, 'is_active' => true,
        ])->id;

        // Tenant B
        $this->orgB = Organization::create(['name' => 'PT Beta', 'code' => 'BET', 'is_active' => true]);
        $adminB = $this->makeUser($this->orgB, 'SUPERADMIN_HQ', 'admin@beta.test');
        $this->adminTokenB = $this->login('admin@beta.test');
        $this->productIdB = \App\Models\Product::create([
            'organization_id' => $this->orgB->id, 'name' => 'Sate Ayam', 'sku' => 'SA-B',
            'base_price' => 30000,
        ])->id;

        // Kasir tenant A di outlet X
        $this->cashier = $this->makeUser($this->orgA, 'CASHIER', 'kasir@alpha.test');
        $this->cashier->outlets()->attach($this->outletX->id, ['is_primary' => true]);
        $this->cashierToken = $this->login('kasir@alpha.test');

        // Gudang toko outlet X — pembayaran ditolak bila outlet tanpa gudang.
        $this->warehouseX = Warehouse::create([
            'organization_id' => $this->orgA->id,
            'outlet_id'       => $this->outletX->id,
            'code'            => 'WH-X',
            'name'            => 'Gudang Outlet X',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        Stock::create([
            'warehouse_id'      => $this->warehouseX->id,
            'product_id'        => $this->productIdA,
            'variant_id'        => null,
            'quantity'          => 100,
            'reserved_quantity' => 0,
            'min_stock_alert'   => 0,
        ]);
    }

    public function test_open_shift_rejects_register_from_other_outlet(): void
    {
        $this->cashierPost('/api/v1/pos/shifts/open', [
            'register_id'   => $this->registerY->id, // outlet Y, bukan outlet aktif X
            'starting_cash' => 100000,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['register_id']);
    }

    public function test_create_order_rejects_product_from_other_tenant(): void
    {
        $shiftId = $this->openShiftAsCashier();

        $this->cashierPost('/api/v1/pos/orders', [
            'idempotency_key' => 'isolasi-tenant-1',
            'shift_id'        => $shiftId,
            'register_id'     => $this->registerX->id,
            'order_type'      => 'TAKE_AWAY',
            'items'           => [
                ['product_id' => $this->productIdB, 'quantity' => 1, 'unit_price' => 30000],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.product_id']);
    }

    public function test_payment_method_from_other_tenant_is_rejected(): void
    {
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $foreignMethod = PaymentMethod::create([
            'organization_id' => $this->orgB->id,
            'name' => 'Tunai B', 'code' => 'CASH', 'type' => 'CASH',
            'is_cash' => true, 'is_active' => true,
        ]);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $foreignMethod->id, 'amount_paid' => 30000],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['payments.0.payment_method_id']);
    }

    public function test_cashier_completes_order_flow_and_reads_receipt(): void
    {
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierGet("/api/v1/pos/orders/{$orderId}/receipt")
            ->assertSuccessful()
            ->assertJsonPath('data.id', $orderId);

        // Bayar tunai (lebih bayar → kembalian dihitung otomatis)
        $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->paymentMethodIdA, 'amount_paid' => 100000],
            ],
        ])->assertSuccessful();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'COMPLETED']);
    }

    public function test_void_order_requires_supervisor_for_cashier(): void
    {
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/void", [
            'reason' => 'Salah input',
        ])->assertStatus(403)
            ->assertJsonPath('message', 'Otorisasi supervisor diperlukan.');
    }

    public function test_void_order_with_valid_supervisor_pin_succeeds(): void
    {
        $this->adminA->setPin('9999');
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/void", [
            'reason'             => 'Order salah cetak',
            'supervisor_user_id' => $this->adminA->id,
            'supervisor_pin'     => '9999',
        ])->assertSuccessful();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'CANCELLED']);
    }

    public function test_void_order_rejects_supervisor_from_other_tenant(): void
    {
        $adminB = User::where('email', 'admin@beta.test')->firstOrFail();
        $adminB->setPin('9999');
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/void", [
            'reason'             => 'Coba supervisor lintas tenant',
            'supervisor_user_id' => $adminB->id,
            'supervisor_pin'     => '9999',
        ])->assertStatus(403);
    }

    public function test_void_item_requires_supervisor_for_cashier(): void
    {
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);
        $itemId = OrderItem::where('order_id', $orderId)->value('id');

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/items/{$itemId}/void", [
            'reason' => 'Salah input item',
        ])->assertStatus(403)
            ->assertJsonPath('message', 'Otorisasi supervisor diperlukan.');
    }

    public function test_void_item_rejects_supervisor_without_void_item_permission(): void
    {
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);
        $itemId = OrderItem::where('order_id', $orderId)->value('id');

        // Supervisor punya pos:void_order, tetapi TIDAK punya pos:void_item.
        $role = Role::create([
            'organization_id' => null,
            'name'            => 'VOID_ORDER_ONLY',
            'guard_name'      => 'web',
            'description'     => 'Hanya boleh void order penuh',
        ]);
        $role->permissions()->sync(
            Permission::whereIn('name', ['pos:void_order'])->pluck('id')
        );

        $supervisor = User::create([
            'organization_id' => $this->orgA->id,
            'name'            => 'Supervisor Void Order',
            'email'           => 'supervisor-void-order@alpha.test',
            'password'        => 'password123',
            'status'          => 'ACTIVE',
        ]);
        $supervisor->roles()->sync([$role->id]);
        $supervisor->outlets()->attach($this->outletX->id, ['is_primary' => true]);
        $supervisor->setPin('9999');

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/items/{$itemId}/void", [
            'reason'             => 'Void item oleh supervisor tanpa izin item',
            'supervisor_user_id' => $supervisor->id,
            'supervisor_pin'     => '9999',
        ])->assertStatus(403);

        $this->assertDatabaseHas('order_items', ['id' => $itemId, 'status' => 'ACTIVE']);
    }

    public function test_void_item_succeeds_with_supervisor_having_void_item_permission(): void
    {
        $this->adminA->setPin('9999');
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);
        $itemId = OrderItem::where('order_id', $orderId)->value('id');

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/items/{$itemId}/void", [
            'reason'             => 'Item salah input',
            'supervisor_user_id' => $this->adminA->id,
            'supervisor_pin'     => '9999',
        ])->assertSuccessful();

        $this->assertDatabaseHas('order_items', ['id' => $itemId, 'status' => 'VOIDED']);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function test_payment_is_rejected_when_stock_would_go_negative(): void
    {
        $warehouse = $this->warehouseX;

        Stock::where('warehouse_id', $warehouse->id)
            ->where('product_id', $this->productIdA)
            ->update(['quantity' => 0]);

        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $response = $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->paymentMethodIdA, 'amount_paid' => 50000],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('tidak mencukupi', (string) $response->json('message'));

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'OPEN']);
        $this->assertSame(0.0, (float) Stock::where('warehouse_id', $warehouse->id)->value('quantity'));
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'App\\Models\\Order',
            'reference_id'   => $orderId,
            'type'           => 'SALE',
        ]);
    }

    public function test_payment_deducts_stock_when_available(): void
    {
        $warehouse = $this->warehouseX;

        Stock::where('warehouse_id', $warehouse->id)
            ->where('product_id', $this->productIdA)
            ->update(['quantity' => 5]);

        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->paymentMethodIdA, 'amount_paid' => 50000],
            ],
        ])->assertSuccessful();

        $this->assertSame(4.0, (float) Stock::where('warehouse_id', $warehouse->id)->value('quantity'));
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id'    => $warehouse->id,
            'product_id'      => $this->productIdA,
            'type'            => 'SALE',
            'quantity_change' => -1,
        ]);
    }

    public function test_negative_stock_is_allowed_when_outlet_setting_disabled(): void
    {
        $warehouse = $this->warehouseX;

        OutletSetting::create([
            'outlet_id'     => $this->outletX->id,
            'setting_key'   => 'prevent_negative_stock',
            'setting_value' => ['value' => false],
        ]);

        Stock::where('warehouse_id', $warehouse->id)
            ->where('product_id', $this->productIdA)
            ->update(['quantity' => 0]);

        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->paymentMethodIdA, 'amount_paid' => 50000],
            ],
        ])->assertSuccessful();

        $this->assertSame(-1.0, (float) Stock::where('warehouse_id', $warehouse->id)->value('quantity'));
    }

    public function test_payment_is_rejected_when_outlet_has_no_warehouse(): void
    {
        $this->warehouseX->delete();

        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $response = $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->paymentMethodIdA, 'amount_paid' => 50000],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('belum memiliki gudang', (string) $response->json('message'));
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'OPEN']);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_id' => $orderId,
            'type'         => 'SALE',
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function test_create_order_rejects_product_unavailable_at_outlet(): void
    {
        \App\Models\OutletProduct::create([
            'outlet_id'    => $this->outletX->id,
            'product_id'   => $this->productIdA,
            'is_available' => false,
        ]);

        $shiftId = $this->openShiftAsCashier();

        $this->cashierPost('/api/v1/pos/orders', [
            'idempotency_key' => 'unavailable-' . uniqid(),
            'shift_id'        => $shiftId,
            'register_id'     => $this->registerX->id,
            'order_type'      => 'TAKE_AWAY',
            'items'           => [
                ['product_id' => $this->productIdA, 'quantity' => 1, 'unit_price' => 30000],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_outlet_availability_flag_only_affects_its_own_outlet(): void
    {
        // Produk dinonaktifkan di outlet Y, bukan di outlet X tempat kasir bertransaksi.
        \App\Models\OutletProduct::create([
            'outlet_id'    => $this->outletY->id,
            'product_id'   => $this->productIdA,
            'is_available' => false,
        ]);

        $shiftId = $this->openShiftAsCashier();
        $this->createOrderAsCashier($shiftId);

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_append_items_adds_to_open_table_bill_without_new_order(): void
    {
        $area = \App\Models\DiningArea::create([
            'outlet_id' => $this->outletX->id,
            'name'      => 'Lantai 1',
            'is_active' => true,
        ]);
        $table = \App\Models\DiningTable::create([
            'dining_area_id' => $area->id,
            'table_number'   => 'A1',
            'capacity'       => 4,
            'status'         => 'AVAILABLE',
        ]);
        \App\Models\KitchenStation::create([
            'outlet_id'      => $this->outletX->id,
            'name'           => 'Dapur X',
            'is_kds_enabled' => true,
        ]);

        $shiftId = $this->openShiftAsCashier();

        $orderId = $this->cashierPost('/api/v1/pos/orders', [
            'idempotency_key'  => 'second-round-' . uniqid(),
            'shift_id'         => $shiftId,
            'register_id'      => $this->registerX->id,
            'order_type'       => 'DINE_IN',
            'dining_table_id'  => $table->id,
            'items'            => [
                ['product_id' => $this->productIdA, 'quantity' => 1, 'unit_price' => 30000],
            ],
        ])->assertStatus(201)->json('data.id');

        $totalBefore = (float) \App\Models\Order::find($orderId)->total_amount;

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/items", [
            'items' => [
                ['product_id' => $this->productIdA, 'quantity' => 1, 'unit_price' => 30000],
            ],
        ])->assertStatus(201);

        $order = \App\Models\Order::with('items')->find($orderId);

        $this->assertSame('OPEN', $order->status);
        $this->assertCount(2, $order->items);
        $this->assertGreaterThan($totalBefore, (float) $order->total_amount);
        $this->assertSame($table->id, $order->dining_table_id);
        $this->assertDatabaseHas('dining_tables', [
            'id'               => $table->id,
            'status'           => 'OCCUPIED',
            'current_order_id' => $orderId,
        ]);
        // Satu tiket saat order dibuat + satu tiket untuk item tambahan.
        $this->assertSame(2, \App\Models\KdsTicket::where('order_id', $orderId)->count());
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_append_items_rejects_order_that_is_already_paid(): void
    {
        $shiftId = $this->openShiftAsCashier();
        $orderId = $this->createOrderAsCashier($shiftId);

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->paymentMethodIdA, 'amount_paid' => 100000],
            ],
        ])->assertSuccessful();

        $this->cashierPost("/api/v1/pos/orders/{$orderId}/items", [
            'items' => [
                ['product_id' => $this->productIdA, 'quantity' => 1, 'unit_price' => 30000],
            ],
        ])->assertStatus(404);
    }

    private function openShiftAsCashier(): int
    {
        return $this->cashierPost('/api/v1/pos/shifts/open', [
            'register_id'   => $this->registerX->id,
            'starting_cash' => 100000,
        ])->assertStatus(201)->json('data.id');
    }

    private function createOrderAsCashier(int $shiftId): int
    {
        return $this->cashierPost('/api/v1/pos/orders', [
            'idempotency_key' => 'flow-' . uniqid(),
            'shift_id'        => $shiftId,
            'register_id'     => $this->registerX->id,
            'order_type'      => 'TAKE_AWAY',
            'items'           => [
                ['product_id' => $this->productIdA, 'quantity' => 1, 'unit_price' => 30000],
            ],
        ])->assertStatus(201)->json('data.id');
    }

    private function cashierPost(string $uri, array $data)
    {
        return $this->postJson($uri, $data, $this->cashierHeaders());
    }

    private function cashierGet(string $uri)
    {
        return $this->getJson($uri, $this->cashierHeaders());
    }

    private function cashierHeaders(): array
    {
        return [
            'Authorization' => "Bearer {$this->cashierToken}",
            'X-Outlet-Id'   => (string) $this->outletX->id,
        ];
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

    private function makeOutlet(Organization $org, string $suffix): Outlet
    {
        $brand  = Brand::create(['organization_id' => $org->id, 'name' => "Brand {$suffix}", 'code' => "B{$suffix}", 'is_active' => true]);
        $region = Region::create(['organization_id' => $org->id, 'name' => $suffix, 'code' => "R{$suffix}"]);

        return Outlet::create([
            'organization_id' => $org->id,
            'brand_id'        => $brand->id,
            'region_id'       => $region->id,
            'code'            => "O{$suffix}",
            'name'            => "Outlet {$suffix}",
            'status'          => 'ACTIVE',
        ]);
    }

    private function makeWarehouse(Outlet $outlet, string $code): Warehouse
    {
        return Warehouse::create([
            'organization_id' => $outlet->organization_id,
            'outlet_id'       => $outlet->id,
            'code'            => $code,
            'name'            => "Gudang {$code}",
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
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
