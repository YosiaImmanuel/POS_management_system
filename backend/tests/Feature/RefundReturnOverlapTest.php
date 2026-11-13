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
use App\Models\Shift;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Retur pelanggan dan refund POS mengembalikan uang yang sama. Keduanya harus
 * saling memperhitungkan agar kas tidak keluar dua kali dan stok tidak
 * bertambah dua kali untuk transaksi yang sama.
 */
class RefundReturnOverlapTest extends TestCase
{
    use RefreshDatabase;

    private Organization $org;

    private Outlet $outlet;

    private Warehouse $warehouse;

    private Register $register;

    private Product $product;

    private PaymentMethod $cash;

    private string $token;

    private int $shiftId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->org = Organization::create(['name' => 'PT Refund', 'code' => 'PRF', 'is_active' => true]);

        $brand  = Brand::create(['organization_id' => $this->org->id, 'name' => 'Brand Refund', 'code' => 'BRF', 'is_active' => true]);
        $region = Region::create(['organization_id' => $this->org->id, 'name' => 'Region Refund', 'code' => 'RRF']);

        $this->outlet = Outlet::create([
            'organization_id' => $this->org->id, 'brand_id' => $brand->id, 'region_id' => $region->id,
            'code' => 'RF-1', 'name' => 'Outlet Refund', 'status' => 'ACTIVE',
        ]);

        $this->warehouse = Warehouse::create([
            'organization_id' => $this->org->id,
            'outlet_id'       => $this->outlet->id,
            'code'            => 'WH-RF',
            'name'            => 'Gudang Refund',
            'type'            => 'STORE_STORAGE',
            'is_active'       => true,
        ]);

        $this->register = Register::create([
            'outlet_id'       => $this->outlet->id,
            'register_number' => 'REG-RF',
            'name'            => 'Kasir RF',
            'is_active'       => true,
        ]);

        $this->product = Product::create([
            'organization_id' => $this->org->id,
            'name'            => 'Teh Botol',
            'sku'             => 'TEH-RF-1',
            'type'            => 'STANDARD',
            'base_price'      => 5000,
            'base_cost'       => 3000,
            'is_track_stock'  => true,
            'is_active'       => true,
        ]);

        Stock::create([
            'warehouse_id'      => $this->warehouse->id,
            'product_id'        => $this->product->id,
            'variant_id'        => null,
            'quantity'          => 10,
            'reserved_quantity' => 0,
            'min_stock_alert'   => 0,
        ]);

        $this->cash = PaymentMethod::create([
            'organization_id' => $this->org->id,
            'name'            => 'Tunai', 'code' => 'CASH', 'type' => 'CASH',
            'is_cash'         => true, 'is_active' => true,
        ]);

        // Store Manager memegang pos:refund + retail:return sekaligus.
        $this->makeUser('STORE_MANAGER', 'sm.refund@test.id');
        $this->token = $this->login('sm.refund@test.id');

        $this->shiftId = $this->postJson('/api/v1/pos/shifts/open', [
            'register_id'   => $this->register->id,
            'starting_cash' => 200000,
        ], $this->headers())->assertStatus(201)->json('data.id');
    }

    public function test_refund_is_blocked_after_customer_return_refunds_the_money(): void
    {
        [$order, $payment, $netPaid] = $this->sellTwoUnits();

        $this->postReturn($order, 1)->assertStatus(201);
        $this->assertSame(9.0, $this->stock());

        $this->postJson("/api/v1/pos/payments/{$payment->id}/refund", [
            'amount' => $netPaid,
            'reason' => 'Refund ganda setelah retur',
        ], $this->headers())->assertStatus(422);

        $this->assertSame(9.0, $this->stock());
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'COMPLETED']);
        $this->assertSame(0.0, (float) $payment->fresh()->refunded_amount);
    }

    public function test_remaining_amount_can_be_refunded_without_restoring_returned_stock_twice(): void
    {
        [$order, $payment, $netPaid] = $this->sellTwoUnits();

        $this->postReturn($order, 1)->assertStatus(201);
        $this->assertSame(9.0, $this->stock());

        $returned = (float) OrderReturn::where('original_order_id', $order->id)->sum('total_refund_amount');
        $this->assertGreaterThan(0, $returned);

        $this->postJson("/api/v1/pos/payments/{$payment->id}/refund", [
            'amount' => $netPaid - $returned,
            'reason' => 'Sisa dana setelah retur',
        ], $this->headers())->assertSuccessful();

        // Hanya sisa 1 unit yang dipulihkan refund; 1 unit lain sudah lewat retur.
        $this->assertSame(10.0, $this->stock());
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'REFUNDED']);
    }

    public function test_return_is_blocked_when_the_money_was_already_refunded(): void
    {
        [$order, $payment, $netPaid] = $this->sellTwoUnits();

        // Refund sebagian: sisa dana 5000 (harga 1 unit).
        $this->postJson("/api/v1/pos/payments/{$payment->id}/refund", [
            'amount' => $netPaid - 5000,
            'reason' => 'Refund sebagian',
        ], $this->headers())->assertSuccessful();

        $this->assertSame(8.0, $this->stock());

        // Retur 2 unit (nilai 10.000) melebihi sisa dana 5.000 → ditolak.
        $this->postReturn($order, 2)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lines']);

        $this->assertSame(8.0, $this->stock());
        $this->assertDatabaseCount('order_returns', 0);

        // Retur 1 unit (nilai 5.000) masih boleh.
        $this->postReturn($order, 1)->assertStatus(201);
        $this->assertSame(9.0, $this->stock());
    }

    public function test_full_refund_without_return_restores_stock_once(): void
    {
        [$order, $payment, $netPaid] = $this->sellTwoUnits();

        $this->assertSame(8.0, $this->stock());

        $this->postJson("/api/v1/pos/payments/{$payment->id}/refund", [
            'amount' => $netPaid,
            'reason' => 'Batal beli',
        ], $this->headers())->assertSuccessful();

        $this->assertSame(10.0, $this->stock());
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'REFUNDED']);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    /** @return array{0: Order, 1: \App\Models\Payment, 2: float} */
    private function sellTwoUnits(): array
    {
        $orderId = $this->postJson('/api/v1/pos/orders', [
            'idempotency_key' => 'refund-' . uniqid(),
            'shift_id'        => $this->shiftId,
            'register_id'     => $this->register->id,
            'order_type'      => 'TAKE_AWAY',
            'items'           => [
                ['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 5000],
            ],
        ], $this->headers())->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/pos/orders/{$orderId}/payments", [
            'payments' => [
                ['payment_method_id' => $this->cash->id, 'amount_paid' => 100000],
            ],
        ], $this->headers())->assertSuccessful();

        $order   = Order::findOrFail($orderId);
        $payment = $order->payments()->firstOrFail();
        $netPaid = (float) $payment->amount_paid - (float) $payment->change_returned;

        $this->assertSame(8.0, $this->stock());

        return [$order, $payment, $netPaid];
    }

    private function postReturn(Order $order, float $quantity)
    {
        $itemId = $order->items()->value('id');

        return $this->postJson('/api/v1/retail/returns', [
            'receipt_no'  => $order->order_number,
            'return_type' => 'REFUND_CASH',
            'reason'      => 'Pelanggan mengembalikan barang',
            'lines'       => [
                ['original_order_item_id' => $itemId, 'quantity' => $quantity, 'condition' => 'GOOD_RETURN_TO_STOCK'],
            ],
        ], $this->headers());
    }

    private function stock(): float
    {
        return (float) Stock::where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $this->product->id)
            ->value('quantity');
    }

    private function headers(): array
    {
        $this->app['auth']->forgetGuards();

        return [
            'Authorization' => "Bearer {$this->token}",
            'X-Outlet-Id'   => (string) $this->outlet->id,
        ];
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
        $user->outlets()->attach($this->outlet->id, ['is_primary' => true]);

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
