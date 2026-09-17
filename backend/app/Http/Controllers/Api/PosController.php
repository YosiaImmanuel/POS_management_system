<?php

namespace App\Http\Controllers\Api;

use App\Events\DiningTableStatusChanged;
use App\Events\KdsTicketCreated;
use App\Events\KdsTicketStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\HeldOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\OutletSetting;
use App\Models\PaymentMethod;
use App\Models\Shift;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\KdsService;
use App\Services\OrderCalculationService;
use App\Services\TableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PosController extends Controller
{
    public function __construct(
        private OrderCalculationService $calculator,
        private InventoryService        $inventory,
        private TableService            $tables,
        private KdsService              $kds,
    ) {}

    // ─── Shift Management ─────────────────────────────────────────────────────

    public function currentShift(Request $request): JsonResponse
    {
        $shift = Shift::where('register_id', $request->register_id)
            ->where('status', 'OPEN')
            ->with('user')
            ->first();

        return response()->json(['data' => $shift]);
    }

    public function openShift(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'register_id'   => 'required|exists:registers,id',
            'starting_cash' => 'required|numeric|min:0',
        ]);

        // Ensure no existing open shift on this register
        $existing = Shift::where('register_id', $validated['register_id'])
            ->where('status', 'OPEN')
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'Shift sudah aktif di register ini.'], 422);
        }

        $shift = Shift::create([
            'outlet_id'            => Auth::user()->current_outlet_id,
            'register_id'          => $validated['register_id'],
            'user_id'              => Auth::id(),
            'opened_at'            => now(),
            'starting_cash'        => $validated['starting_cash'],
            'expected_ending_cash' => $validated['starting_cash'],
            'status'               => 'OPEN',
        ]);

        return response()->json(['data' => $shift], 201);
    }

    public function cashTransaction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shift_id'               => 'required|exists:shifts,id',
            'type'                   => 'required|in:CASH_IN,CASH_OUT',
            'amount'                 => 'required|numeric|min:0.01',
            'reason'                 => 'required|string|max:255',
            'supervisor_approved_by' => 'nullable|exists:users,id',
        ]);

        $shift = Shift::findOrFail($validated['shift_id']);

        $transaction = $shift->cashTransactions()->create($validated);

        // Update expected ending cash
        $delta = $validated['type'] === 'CASH_IN' ? $validated['amount'] : -$validated['amount'];
        $shift->increment('expected_ending_cash', $delta);

        return response()->json(['data' => $transaction], 201);
    }

    public function closeShift(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shift_id'           => 'required|exists:shifts,id',
            'actual_ending_cash' => 'required|numeric|min:0',
            'difference_reason'  => 'nullable|string',
        ]);

        $shift = Shift::findOrFail($validated['shift_id']);

        if ($shift->status !== 'OPEN') {
            return response()->json(['message' => 'Shift sudah ditutup.'], 422);
        }

        $difference = (float) $validated['actual_ending_cash'] - (float) $shift->expected_ending_cash;

        $shift->update([
            'closed_at'          => now(),
            'actual_ending_cash' => $validated['actual_ending_cash'],
            'difference_amount'  => $difference,
            'difference_reason'  => $validated['difference_reason'] ?? null,
            'status'             => 'CLOSED',
        ]);

        return response()->json(['data' => $shift->fresh(), 'message' => 'Shift ditutup.']);
    }

    public function shiftSummary(int $id): JsonResponse
    {
        $shift = Shift::with(['cashTransactions', 'user', 'register', 'outlet'])->findOrFail($id);

        $orders = Order::where('shift_id', $id)->where('status', 'COMPLETED')->get();

        $summary = [
            'shift'          => $shift,
            'total_sales'    => $orders->sum('total_amount'),
            'total_orders'   => $orders->count(),
            'cash_in_total'  => $shift->cashTransactions->where('type', 'CASH_IN')->sum('amount'),
            'cash_out_total' => $shift->cashTransactions->where('type', 'CASH_OUT')->sum('amount'),
            'expected_cash'  => $shift->expected_ending_cash,
            'actual_cash'    => $shift->actual_ending_cash,
            'difference'     => $shift->difference_amount,
        ];

        return response()->json(['data' => $summary]);
    }

    // ─── Order Management ─────────────────────────────────────────────────────

    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idempotency_key'           => 'required|string',
            'shift_id'                  => 'required|exists:shifts,id',
            'register_id'               => 'required|exists:registers,id',
            'customer_id'               => 'nullable|exists:customers,id',
            'order_type'                => 'required|in:DINE_IN,TAKE_AWAY,DELIVERY',
            'table_identifier'          => 'nullable|string',
            'dining_table_id'           => 'nullable|exists:dining_tables,id',
            'notes'                     => 'nullable|string',
            'discount_amount'           => 'numeric|min:0',
            'transaction_time'          => 'nullable|date', // For offline sync
            'items'                     => 'required|array|min:1',
            'items.*.product_id'        => 'required|exists:products,id',
            'items.*.variant_id'        => 'nullable|exists:product_variants,id',
            'items.*.quantity'          => 'required|integer|min:1',
            'items.*.unit_price'        => 'required|numeric|min:0',
            'items.*.discount_amount'   => 'numeric|min:0',
            'items.*.notes'             => 'nullable|string',
            'items.*.modifiers'         => 'array',
            'items.*.modifiers.*.modifier_option_id' => 'required|exists:modifier_options,id',
            'items.*.modifiers.*.name'               => 'required|string',
            'items.*.modifiers.*.price'              => 'required|numeric|min:0',
        ]);

        // Idempotency check
        $existingOrder = $this->calculator->findByIdempotencyKey($validated['idempotency_key']);
        if ($existingOrder) {
            return response()->json(['data' => $existingOrder->load('items.modifiers'), 'idempotent' => true]);
        }

        $user     = Auth::user();
        $outletId = $user->current_outlet_id;
        $outlet   = \App\Models\Outlet::findOrFail($outletId);

        // Get outlet settings for tax/service charge
        $outletSettings = \App\Models\OutletSetting::where('outlet_id', $outletId)->first();
        $settingsArr    = $outletSettings ? $outletSettings->toArray() : [];

        // Calculate totals
        $calculated = $this->calculator->calculate(
            $validated['items'],
            $settingsArr,
            (float) ($validated['discount_amount'] ?? 0)
        );

        $orderNumber = $this->calculator->generateOrderNumber($outlet->code ?? 'OUT');

        // Resolve & guard dining table (F&B dine-in flow)
        $diningTable = null;
        if (!empty($validated['dining_table_id'])) {
            $diningTable = DiningTable::with('area')->findOrFail($validated['dining_table_id']);

            if ($diningTable->area->outlet_id !== $outletId
                || $diningTable->current_order_id !== null
                || !in_array($diningTable->status, ['AVAILABLE', 'RESERVED'])
            ) {
                return response()->json(['message' => 'Meja tidak tersedia untuk pesanan baru.'], 422);
            }
        }

        $order = DB::transaction(function () use ($validated, $calculated, $orderNumber, $outletId, $user, $diningTable) {
            $shift = Shift::findOrFail($validated['shift_id']);

            $order = Order::create([
                'organization_id'       => $user->organization_id,
                'outlet_id'             => $outletId,
                'register_id'           => $validated['register_id'],
                'shift_id'              => $validated['shift_id'],
                'customer_id'           => $validated['customer_id'] ?? null,
                'order_number'          => $orderNumber,
                'idempotency_key'       => $validated['idempotency_key'],
                'order_type'            => $validated['order_type'],
                'table_identifier'      => $diningTable ? $diningTable->table_number : ($validated['table_identifier'] ?? null),
                'dining_table_id'       => $diningTable?->id,
                'subtotal'              => $calculated['subtotal'],
                'discount_amount'       => $calculated['discount_amount'],
                'tax_amount'            => $calculated['tax_amount'],
                'service_charge_amount' => $calculated['service_charge_amount'],
                'rounding_amount'       => $calculated['rounding_amount'],
                'total_amount'          => $calculated['total_amount'],
                'status'                => 'OPEN',
                'notes'                 => $validated['notes'] ?? null,
                'cashier_id'            => $user->id,
            ]);

            foreach ($calculated['items'] as $itemData) {
                $item = OrderItem::create([
                    'order_id'        => $order->id,
                    'product_id'      => $itemData['product_id'],
                    'variant_id'      => $itemData['variant_id'] ?? null,
                    'quantity'        => $itemData['quantity'],
                    'unit_price'      => $itemData['unit_price'],
                    'total_price'     => $itemData['total_price'],
                    'cost_price'      => 0, // TODO: resolved from product/variant
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'notes'           => $itemData['notes'] ?? null,
                    'status'          => 'ACTIVE',
                ]);

                foreach ($itemData['modifiers'] ?? [] as $modifier) {
                    OrderItemModifier::create([
                        'order_item_id'      => $item->id,
                        'modifier_option_id' => $modifier['modifier_option_id'],
                        'name'               => $modifier['name'],
                        'price'              => $modifier['price'],
                    ]);
                }
            }

            // F&B: occupy the table and route items to kitchen stations
            if ($diningTable) {
                $this->tables->occupyForOrder($diningTable, $order);
            }

            $tickets = $this->kds->createTicketsForOrder($order);

            return [$order, $tickets];
        });

        [$order, $tickets] = $order;

        // Broadcast after commit
        if ($diningTable) {
            $this->broadcast(new DiningTableStatusChanged($diningTable->fresh(['area', 'currentOrder'])));
        }
        foreach ($tickets as $ticket) {
            $this->broadcast(new KdsTicketCreated($ticket));
        }

        return response()->json(['data' => $order->load('items.modifiers')], 201);
    }

    public function activeOrders(Request $request): JsonResponse
    {
        $orders = Order::with(['items.product', 'customer', 'cashier'])
            ->where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->when($request->shift_id, fn($q) => $q->where('shift_id', $request->shift_id))
            ->latest()
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function splitOrder(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'item_ids'   => 'required|array|min:1',
            'item_ids.*' => 'required|integer',
        ]);

        $order = Order::with('items.modifiers')
            ->where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->findOrFail($id);

        if ($order->items->count() <= count($validated['item_ids'])) {
            return response()->json(['message' => 'Tidak dapat memecah seluruh item sekaligus.'], 422);
        }

        $user           = Auth::user();
        $outlet         = \App\Models\Outlet::findOrFail($order->outlet_id);
        $outletSettings = \App\Models\OutletSetting::where('outlet_id', $order->outlet_id)->first();
        $settingsArr    = $outletSettings ? $outletSettings->toArray() : [];

        $newOrder = DB::transaction(function () use ($order, $validated, $outlet, $settingsArr, $user) {
            $orderNumber = $this->calculator->generateOrderNumber($outlet->code ?? 'OUT');

            $newOrder = Order::create([
                'organization_id'       => $order->organization_id,
                'outlet_id'             => $order->outlet_id,
                'register_id'           => $order->register_id,
                'shift_id'              => $order->shift_id,
                'customer_id'           => $order->customer_id,
                'order_number'          => $orderNumber,
                'idempotency_key'       => (string) \Illuminate\Support\Str::uuid(),
                'order_type'            => $order->order_type,
                'table_identifier'      => $order->table_identifier,
                'subtotal'              => 0,
                'discount_amount'       => 0,
                'tax_amount'            => 0,
                'service_charge_amount' => 0,
                'rounding_amount'       => 0,
                'total_amount'          => 0,
                'status'                => 'OPEN',
                'notes'                 => "Split dari {$order->order_number}",
                'cashier_id'            => $user->id,
            ]);

            OrderItem::where('order_id', $order->id)
                ->whereIn('id', $validated['item_ids'])
                ->update(['order_id' => $newOrder->id]);

            foreach ([$order, $newOrder] as $ord) {
                $freshItems = OrderItem::with('modifiers')->where('order_id', $ord->id)->get();
                $itemsData = $freshItems->map(fn($item) => [
                    'product_id'      => $item->product_id,
                    'variant_id'      => $item->variant_id,
                    'quantity'        => $item->quantity,
                    'unit_price'      => $item->unit_price,
                    'discount_amount' => $item->discount_amount,
                    'modifiers'       => $item->modifiers->map(fn($m) => [
                        'modifier_option_id' => $m->modifier_option_id,
                        'name'               => $m->name,
                        'price'              => $m->price,
                    ])->toArray(),
                ])->toArray();

                $calc = $this->calculator->calculate($itemsData, $settingsArr, (float) $ord->discount_amount);
                $ord->update([
                    'subtotal'              => $calc['subtotal'],
                    'tax_amount'            => $calc['tax_amount'],
                    'service_charge_amount' => $calc['service_charge_amount'],
                    'rounding_amount'       => $calc['rounding_amount'],
                    'total_amount'          => $calc['total_amount'],
                ]);
            }

            return $newOrder;
        });

        return response()->json([
            'message'        => 'Order berhasil dipecah.',
            'original_order' => $order->fresh('items.modifiers'),
            'new_order'      => $newOrder->fresh('items.modifiers'),
        ]);
    }

    public function voidOrder(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason'             => 'required|string',
            'supervisor_pin'     => 'nullable|string',
            'supervisor_user_id' => 'nullable|exists:users,id',
        ]);

        $order = Order::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->findOrFail($id);

        // Check if cashier has void permission, else verify supervisor
        $user = Auth::user();
        if (!$user->hasPermission('pos:override_void')) {
            if (empty($validated['supervisor_user_id']) || empty($validated['supervisor_pin'])) {
                return response()->json(['message' => 'Otorisasi supervisor diperlukan.'], 403);
            }

            $supervisor = User::findOrFail($validated['supervisor_user_id']);
            if (!Hash::check($validated['supervisor_pin'], $supervisor->pin)) {
                return response()->json(['message' => 'PIN supervisor tidak valid.'], 403);
            }
        }

        [$cancelledTickets, $releasedTable] = DB::transaction(function () use ($order, $validated) {
            $order->update(['status' => 'CANCELLED']);

            $order->items()->where('status', 'ACTIVE')->update([
                'status'      => 'VOIDED',
                'void_reason' => $validated['reason'],
                'void_by'     => Auth::id(),
            ]);

            // F&B: cancel pending kitchen tickets and release the dining table
            $cancelledTickets = $this->kds->cancelTicketsForOrder($order);
            $releasedTable    = $this->tables->releaseByOrder($order);

            // Restore inventory if order was already paid (COMPLETED)
            // For OPEN orders, stock was not yet deducted

            return [$cancelledTickets, $releasedTable];
        });

        if ($releasedTable) {
            $this->broadcast(new DiningTableStatusChanged($releasedTable->fresh(['area', 'currentOrder'])));
        }
        foreach ($cancelledTickets as $ticket) {
            $this->broadcast(new KdsTicketStatusChanged($ticket));
        }

        return response()->json(['data' => $order->fresh(), 'message' => 'Pesanan dibatalkan.']);
    }

    public function receiptData(int $id): JsonResponse
    {
        $order = Order::with([
            'items.product', 'items.variant', 'items.modifiers',
            'payments.paymentMethod', 'cashier', 'outlet', 'customer',
        ])->findOrFail($id);

        return response()->json(['data' => $order]);
    }

    // ─── Hold Orders ──────────────────────────────────────────────────────────

    public function holdOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'register_id'          => 'required|exists:registers,id',
            'hold_reference_name'  => 'required|string|max:100',
            'cart_data'            => 'required|array',
        ]);

        $held = HeldOrder::create([
            'outlet_id'           => Auth::user()->current_outlet_id,
            'register_id'         => $validated['register_id'],
            'hold_reference_name' => $validated['hold_reference_name'],
            'cart_data'           => $validated['cart_data'],
            'cashier_id'          => Auth::id(),
        ]);

        return response()->json(['data' => $held], 201);
    }

    public function heldOrders(Request $request): JsonResponse
    {
        $held = HeldOrder::where('outlet_id', Auth::user()->current_outlet_id)
            ->when($request->register_id, fn($q) => $q->where('register_id', $request->register_id))
            ->get();

        return response()->json(['data' => $held]);
    }

    public function resumeHeldOrder(int $id): JsonResponse
    {
        $held = HeldOrder::where('outlet_id', Auth::user()->current_outlet_id)->findOrFail($id);
        $cartData = $held->cart_data;
        $held->delete();

        return response()->json(['data' => $cartData, 'message' => 'Pesanan dilanjutkan.']);
    }

    // ─── Payment ──────────────────────────────────────────────────────────────

    public function paymentMethods(): JsonResponse
    {
        $methods = PaymentMethod::where('organization_id', Auth::user()->organization_id)
            ->where('is_active', true)
            ->get();

        return response()->json(['data' => $methods]);
    }

    public function processPayment(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'payments'                          => 'required|array|min:1',
            'payments.*.payment_method_id'      => 'required|exists:payment_methods,id',
            'payments.*.amount_paid'            => 'required|numeric|min:0.01',
            'payments.*.payment_reference_no'   => 'nullable|string',
            'payments.*.card_last_four'         => 'nullable|string|max:4',
            'payments.*.approval_code'          => 'nullable|string',
        ]);

        $order = Order::with('items')->where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->findOrFail($orderId);

        $totalPaid = collect($validated['payments'])->sum('amount_paid');

        if ($totalPaid < (float) $order->total_amount) {
            return response()->json([
                'message' => 'Jumlah pembayaran tidak mencukupi.',
                'required' => $order->total_amount,
                'paid'     => $totalPaid,
            ], 422);
        }

        $payments = DB::transaction(function () use ($order, $validated, $totalPaid) {
            $payments = [];
            $cashMethod = null;

            foreach ($validated['payments'] as $paymentData) {
                $method = PaymentMethod::find($paymentData['payment_method_id']);
                $change = 0;

                // Calculate change for cash payments (only the last / only cash method gets change)
                if ($method->is_cash && $totalPaid > (float) $order->total_amount) {
                    $change = $totalPaid - (float) $order->total_amount;
                }

                $payment = $order->payments()->create([
                    'payment_method_id'    => $paymentData['payment_method_id'],
                    'payment_reference_no' => $paymentData['payment_reference_no'] ?? null,
                    'amount_paid'          => $paymentData['amount_paid'],
                    'change_returned'      => $change,
                    'status'               => 'SUCCESS',
                    'card_last_four'       => $paymentData['card_last_four'] ?? null,
                    'approval_code'        => $paymentData['approval_code'] ?? null,
                    'paid_at'              => now(),
                    'cashier_id'           => Auth::id(),
                ]);

                $payments[] = $payment;

                // Update shift cash for cash payments
                if ($method->is_cash) {
                    $order->shift->increment('expected_ending_cash', $paymentData['amount_paid'] - $change);
                }
            }

            // Mark order as completed
            $order->update(['status' => 'COMPLETED']);

            // F&B: release the dining table linked to this order
            $releasedTable = $this->tables->releaseByOrder($order);

            // Deduct inventory
            $warehouse = Warehouse::where('outlet_id', $order->outlet_id)->first()
                ?? Warehouse::where('organization_id', $order->organization_id)->first()
                ?? Warehouse::first();
            if ($warehouse) {
                $itemsData = $order->items->where('status', 'ACTIVE')->map(fn($item) => [
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'quantity'   => $item->quantity,
                    'cost_price' => $item->cost_price,
                ])->toArray();

                $this->inventory->deductForSale($warehouse->id, $itemsData, $order->id);
            }

            return [$payments, $releasedTable];
        });

        [$payments, $releasedTable] = $payments;

        if ($releasedTable) {
            $this->broadcast(new DiningTableStatusChanged($releasedTable->fresh(['area', 'currentOrder'])));
        }

        return response()->json([
            'data'    => $order->fresh(['payments.paymentMethod']),
            'message' => 'Pembayaran berhasil.',
        ]);
    }

    // ─── Offline Batch Sync ───────────────────────────────────────────────────

    public function batchSync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'orders' => 'required|array',
        ]);

        $results = [];

        foreach ($validated['orders'] as $orderPayload) {
            try {
                $request->merge($orderPayload);
                $response = $this->createOrder($request);
                $results[] = ['status' => 'success', 'idempotency_key' => $orderPayload['idempotency_key']];
            } catch (\Throwable $e) {
                $results[] = [
                    'status'          => 'failed',
                    'idempotency_key' => $orderPayload['idempotency_key'] ?? null,
                    'error'           => $e->getMessage(),
                ];
            }
        }

        return response()->json(['results' => $results]);
    }

    // ─── Supervisor Override (In-Place) ───────────────────────────────────────

    public function authorizeInPlace(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supervisor_user_id' => 'required|exists:users,id',
            'pin'                => 'required|string',
            'action_type'        => 'required|string',
        ]);

        $supervisor = User::findOrFail($validated['supervisor_user_id']);

        if (!Hash::check($validated['pin'], $supervisor->pin)) {
            return response()->json(['message' => 'PIN tidak valid.'], 403);
        }

        // Check supervisor has override capability
        $permissionMap = [
            'VOID_ORDER'      => 'pos:override_void',
            'REFUND'          => 'pos:process_refund',
            'MANUAL_DISCOUNT' => 'pos:override_discount',
            'CASH_OUT'        => 'pos:manage_cash',
        ];

        $requiredPermission = $permissionMap[$validated['action_type']] ?? null;

        if ($requiredPermission && !$supervisor->hasPermission($requiredPermission)) {
            return response()->json(['message' => 'Supervisor tidak memiliki izin untuk aksi ini.'], 403);
        }

        return response()->json(['authorized' => true, 'supervisor' => $supervisor->only(['id', 'name', 'role_id'])]);
    }

    /**
     * Dispatch a broadcast event; never let a websocket failure break the API.
     */
    private function broadcast(object $event): void
    {
        try {
            event($event);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Broadcast gagal: ' . $e->getMessage());
        }
    }
}
