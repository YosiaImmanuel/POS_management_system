<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Region;
use App\Models\Register;
use App\Models\Role;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Retur pelanggan harus terikat outlet struk (FRD-21 SC-RTL-01/02):
 * struk outlet lain tidak boleh dicari maupun diretur, karena stok akan
 * dipulihkan ke gudang outlet yang salah.
 */
class RetailReturnScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outletX;

    private Outlet $outletY;

    private Register $registerX;

    private Register $registerY;

    private Product $product;

    private PaymentMethod $cashMethod;

    private string $cashierXToken;

    private string $cashierYToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Retur', 'code' => 'PRT', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand Retur', 'code' => 'BRT', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region Retur', 'code' => 'RRT']);

        $this->outletX = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'RT-X', 'name' => 'Outlet Retur X', 'status' => 'ACTIVE',
        ]);
        $this->outletY = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'RT-Y', 'name' => 'Outlet Retur Y', 'status' => 'ACTIVE',
        ]);

        $this->registerX = $this->makeRegister($this->outletX, 'RX');
        $this->registerY = $this->makeRegister($this->outletY, 'RY');

        $warehouseX = $this->makeWarehouse($this->outletX, 'WH-RX');
        $warehouseY = $this->makeWarehouse($this->outletY, 'WH-RY');

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Kaos Retur',
            'sku'             => 'KAOS-RT-1',
            'type'            => 'STANDARD',
            'base_price'      => 100000,
            'base_cost'       => 60000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        foreach ([$warehouseX, $warehouseY] as $warehouse) {
            Stock::create([
                'warehouse_id'      => $warehouse->id,
                'product_id'        => $this->product->id,
                'variant_id'        => null,
                'quantity'          => 10,
                'reserved_quantity' => 0,
                'min_stock_alert'   => 0,
            ]);
        }

        $this->cashMethod = PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name'            => 'Tunai', 'code' => 'CASH', 'type' => 'CASH',
            'is_cash'         => true, 'is_active' => true,
        ]);

        $this->makeUser('CASHIER', 'kasir.retur.x@test.id', $this->outletX);
        $this->makeUser('CASHIER', 'kasir.retur.y@test.id', $this->outletY);

        $this->cashierXToken = $this->login('kasir.retur.x@test.id');
        $this->cashierYToken = $this->login('kasir.retur.y@test.id');
    }

    public function test_lookup_rejects_receipt_from_another_outlet(): void
    {
        $receipt = $this->completedOrderNumber($this->outletY, $this->registerY, $this->cashierYToken);

        $this->getJson(
            '/api/v1/retail/orders/lookup-receipt?receipt_no=' . urlencode($receipt),
            $this->headers($this->cashierXToken, $this->outletX),
        )->assertStatus(422)->assertJsonValidationErrors(['order_number']);
    }

    public function test_return_rejects_receipt_from_another_outlet(): void
    {
        $receipt = $this->completedOrderNumber($this->outletY, $this->registerY, $this->cashierYToken);
        $itemId  = Order::where('order_number', $receipt)->firstOrFail()->items()->value('id');
        $stockY  = $this->stockAt($this->outletY);

        $this->postJson('/api/v1/retail/returns', [
            'receipt_no'  => $receipt,
            'return_type' => 'REFUND_CASH',
            'reason'      => 'Coba retur lintas outlet',
            'lines'       => [
                ['original_order_item_id' => $itemId, 'quantity' => 1, 'condition' => 'GOOD_RETURN_TO_STOCK'],
            ],
        ], $this->headers($this->cashierXToken, $this->outletX))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt_no']);

        $this->assertDatabaseCount('order_returns', 0);

        // Stok outlet asal struk tidak berubah karena retur ditolak.
        $this->assertSame($stockY, $this->stockAt($this->outletY));
    }

    public function test_lookup_and_return_succeed_for_receipt_of_own_outlet(): void
    {
        $receipt = $this->completedOrderNumber($this->outletX, $this->registerX, $this->cashierXToken);

        $this->getJson(
            '/api/v1/retail/orders/lookup-receipt?receipt_no=' . urlencode($receipt),
            $this->headers($this->cashierXToken, $this->outletX),
        )->assertSuccessful()
            ->assertJsonPath('data.order.order_number', $receipt);

        $itemId = Order::where('order_number', $receipt)->firstOrFail()->items()->value('id');
        $before = $this->stockAt($this->outletX);

        $this->postJson('/api/v1/retail/returns', [
            'receipt_no'  => $receipt,
            'return_type' => 'REFUND_CASH',
            'reason'      => 'Ukuran tidak cocok',
            'lines'       => [
                ['original_order_item_id' => $itemId, 'quantity' => 1, 'condition' => 'GOOD_RETURN_TO_STOCK'],
            ],
        ], $this->headers($this->cashierXToken, $this->outletX))
            ->assertStatus(201);

        $this->assertSame(1, OrderReturn::count());
        $this->assertSame($before + 1, $this->stockAt($this->outletX));
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    /** Jalankan satu transaksi tunai sampai COMPLETED, kembalikan nomor struknya. */
    private function completedOrderNumber(Outlet $outlet, Register $register, string $token): string
    {
        $headers = $this->headers($token, $outlet);

        $shiftId = $this->postJson('/api/v1/pos/shifts/open', [
            'register_id'   => $register->id,
            'starting_cash' => 100000,
        ], $headers)->assertStatus(201)->json('data.id');

        $orderId = $this->postJson('/api/v1/pos/orders', [
            'idempotency_key' => 'retur-' . uniqid(),
            'shift_id'        => $shiftId,
            'register_id'     => $register->id,
            'order_type'      => 'TAKE_AWAY',
            'items'           => [
                ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 100000],
            ],
        ], $headers)->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->cashMethod->id, 'amount_paid' => 250000],
            ],
        ], $headers)->assertSuccessful();

        return Order::findOrFail($orderId)->order_number;
    }

    private function stockAt(Outlet $outlet): float
    {
        return (float) Stock::where('warehouse_id', Warehouse::where('outlet_id', $outlet->id)->value('id'))
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }

    private function headers(string $token, Outlet $outlet): array
    {
        // Token berganti antar request dalam satu test: paksa guard resolve ulang
        // agar user dari request sebelumnya tidak ikut terbawa.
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
