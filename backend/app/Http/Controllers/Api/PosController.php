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
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\ApprovalRequest;
use App\Models\OutletProduct;
use App\Models\OutletSetting;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Register;
use App\Models\Shift;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\KdsService;
use App\Services\OrderCalculationService;
use App\Services\TableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    /**
     * Daftar register pada outlet aktif. Dipakai terminal POS untuk menemukan
     * register tanpa butuh permission outlet:view (yang tidak dimiliki kasir).
     */
    public function registers(): JsonResponse
    {
        $registers = Register::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'outlet_id', 'register_number', 'name', 'is_active', 'current_shift_id']);

        return response()->json(['data' => $registers]);
    }

    public function currentShift(Request $request): JsonResponse
    {
        $outletId = Auth::user()->current_outlet_id;

        if ($outletId === null || ! $request->filled('register_id') || ! is_numeric($request->register_id)) {
            return response()->json(['data' => null]);
        }

        // Shift hanya boleh dibaca dari register pada outlet aktif — register
        // outlet lain tidak boleh membocorkan shift kasir lain.
        $shift = Shift::where('register_id', (int) $request->register_id)
            ->where('outlet_id', $outletId)
            ->where('status', 'OPEN')
            ->with('user')
            ->first();

        return response()->json(['data' => $shift]);
    }

    public function openShift(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'register_id'   => ['required', $this->outletExists('registers')],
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
            'shift_id'               => ['required', $this->outletExists('shifts')],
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
            'shift_id'           => ['required', $this->outletExists('shifts')],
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
        $shift = Shift::with(['cashTransactions', 'user', 'register', 'outlet'])->find($id);

        abort_if(! $shift, 404, 'Shift tidak ditemukan pada outlet ini.');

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
            'shift_id'                  => ['required', $this->outletExists('shifts')],
            'register_id'               => ['required', $this->outletExists('registers')],
            'customer_id'               => ['nullable', $this->orgExists('customers')],
            'order_type'                => 'required|in:DINE_IN,TAKE_AWAY,DELIVERY',
            'table_identifier'          => 'nullable|string',
            'dining_table_id'           => 'nullable|exists:dining_tables,id',
            'notes'                     => 'nullable|string',
            'discount_amount'           => 'numeric|min:0',
            'transaction_time'          => 'nullable|date', // For offline sync
            'items'                     => 'required|array|min:1',
            'items.*.product_id'        => ['required', $this->orgExists('products')],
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

        // Varian & modifier option tidak punya kolom organization_id, sehingga
        // divalidasi lewat induknya: varian harus menempel pada produk milik
        // organisasi ini, dan modifier option pada grup modifier organisasi ini.
        $variantIds = collect($validated['items'])->pluck('variant_id')->filter()->unique()->values();
        if ($variantIds->isNotEmpty()) {
            $owned = \App\Models\ProductVariant::whereIn('id', $variantIds)->whereHas('product')->count();
            if ($owned !== $variantIds->count()) {
                return response()->json(['message' => 'Varian produk tidak valid.'], 422);
            }
        }

        $modifierIds = collect($validated['items'])
            ->flatMap(fn ($item) => collect($item['modifiers'] ?? [])->pluck('modifier_option_id'))
            ->filter()->unique()->values();
        if ($modifierIds->isNotEmpty()) {
            $owned = \App\Models\ModifierOption::whereIn('id', $modifierIds)->whereHas('group')->count();
            if ($owned !== $modifierIds->count()) {
                return response()->json(['message' => 'Pilihan modifier tidak valid.'], 422);
            }
        }

        // Idempotency check
        $existingOrder = $this->calculator->findByIdempotencyKey($validated['idempotency_key']);
        if ($existingOrder) {
            return response()->json(['data' => $existingOrder->load('items.modifiers'), 'idempotent' => true]);
        }

        $user     = Auth::user();
        $outletId = $user->current_outlet_id;
        $outlet   = \App\Models\Outlet::findOrFail($outletId);

        // Guard ketersediaan per outlet: produk yang dinonaktifkan lewat
        // "Harga per Outlet" (is_available = false) tidak boleh dijual di outlet
        // ini, walau keranjang klien masih menyimpannya.
        $productIds = collect($validated['items'])->pluck('product_id')->unique()->values();

        $unavailable = OutletProduct::where('outlet_id', $outletId)
            ->where('is_available', false)
            ->whereIn('product_id', $productIds)
            ->with('product:id,name')
            ->get();

        if ($unavailable->isNotEmpty()) {
            $names = $unavailable->pluck('product.name')->filter()->implode(', ');

            throw ValidationException::withMessages([
                'items' => "Produk berikut tidak tersedia di outlet ini: {$names}.",
            ]);
        }

        // Get outlet settings for tax/service charge (dinormalisasi ke desimal)
        $settingsArr = $this->calculator::settingsForOutlet($outletId);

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
            // whereHas('area') memberlakukan OutletScope pada DiningArea,
            // sehingga meja milik outlet lain otomatis 404.
            $diningTable = DiningTable::with('area')
                ->whereHas('area')
                ->findOrFail($validated['dining_table_id']);

            if ($diningTable->current_order_id !== null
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
                'transaction_time'      => $validated['transaction_time'] ?? now(),
                'cashier_id'            => $user->id,
            ]);

            foreach ($calculated['items'] as $itemData) {
                // Resolve HPP dari master produk/varian (fallback base_cost produk)
                $costPrice = 0;
                if (!empty($itemData['variant_id'])) {
                    $variant    = ProductVariant::find($itemData['variant_id']);
                    $parentProd = $variant ? Product::find($itemData['product_id']) : null;
                    $costPrice  = (float) (($variant?->cost_adjustment ?? 0) !== 0
                        ? $variant?->cost_adjustment
                        : ($parentProd?->base_cost ?? 0));
                } else {
                    $prodCost  = Product::find($itemData['product_id']);
                    $costPrice = (float) ($prodCost?->base_cost ?? 0);
                }

                $item = OrderItem::create([
                    'order_id'        => $order->id,
                    'product_id'      => $itemData['product_id'],
                    'variant_id'      => $itemData['variant_id'] ?? null,
                    'quantity'        => $itemData['quantity'],
                    'unit_price'      => $itemData['unit_price'],
                    'total_price'     => $itemData['total_price'],
                    'cost_price'      => $costPrice,
                    'cost_resolved'   => true,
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

    /**
     * Tambah item ke order yang masih OPEN (second round dine-in).
     *
     * Tidak membuat order baru dan tidak menyentuh meja: item ditambahkan ke
     * bill yang sama, total dihitung ulang, dan hanya item baru yang dibuatkan
     * tiket KDS.
     */
    public function appendOrderItems(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'items'                                  => 'required|array|min:1',
            'items.*.product_id'                     => ['required', $this->orgExists('products')],
            'items.*.variant_id'                     => 'nullable|exists:product_variants,id',
            'items.*.quantity'                       => 'required|integer|min:1',
            'items.*.unit_price'                     => 'required|numeric|min:0',
            'items.*.discount_amount'                => 'numeric|min:0',
            'items.*.notes'                          => 'nullable|string',
            'items.*.modifiers'                      => 'array',
            'items.*.modifiers.*.modifier_option_id' => 'required|exists:modifier_options,id',
            'items.*.modifiers.*.name'               => 'required|string',
            'items.*.modifiers.*.price'              => 'required|numeric|min:0',
        ]);

        $order = Order::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->findOrFail($orderId);

        // Guard ketersediaan per outlet (sama seperti createOrder).
        $productIds = collect($validated['items'])->pluck('product_id')->unique()->values();

        $unavailable = OutletProduct::where('outlet_id', $order->outlet_id)
            ->where('is_available', false)
            ->whereIn('product_id', $productIds)
            ->with('product:id,name')
            ->get();

        if ($unavailable->isNotEmpty()) {
            $names = $unavailable->pluck('product.name')->filter()->implode(', ');

            throw ValidationException::withMessages([
                'items' => "Produk berikut tidak tersedia di outlet ini: {$names}.",
            ]);
        }

        $settingsArr = $this->calculator::settingsForOutlet($order->outlet_id);
        $calculated  = $this->calculator->calculate($validated['items'], $settingsArr, 0);

        // Diskon manual order = total diskon tersimpan - diskon per item yang sudah ada.
        $existingItemDiscount = (float) OrderItem::where('order_id', $order->id)
            ->where('status', 'ACTIVE')
            ->sum('discount_amount');
        $manualDiscount = max(0, (float) $order->discount_amount - $existingItemDiscount);

        [$order, $tickets] = DB::transaction(function () use ($order, $calculated, $settingsArr, $manualDiscount) {
            $newItemIds = [];

            foreach ($calculated['items'] as $itemData) {
                // Resolve HPP dari master produk/varian (fallback base_cost produk)
                $costPrice = 0;
                if (!empty($itemData['variant_id'])) {
                    $variant    = ProductVariant::find($itemData['variant_id']);
                    $parentProd = $variant ? Product::find($itemData['product_id']) : null;
                    $costPrice  = (float) (($variant?->cost_adjustment ?? 0) !== 0
                        ? $variant?->cost_adjustment
                        : ($parentProd?->base_cost ?? 0));
                } else {
                    $prodCost  = Product::find($itemData['product_id']);
                    $costPrice = (float) ($prodCost?->base_cost ?? 0);
                }

                $item = OrderItem::create([
                    'order_id'        => $order->id,
                    'product_id'      => $itemData['product_id'],
                    'variant_id'      => $itemData['variant_id'] ?? null,
                    'quantity'        => $itemData['quantity'],
                    'unit_price'      => $itemData['unit_price'],
                    'total_price'     => $itemData['total_price'],
                    'cost_price'      => $costPrice,
                    'cost_resolved'   => true,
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

                $newItemIds[] = $item->id;
            }

            // Hitung ulang total seluruh item aktif (item lama + tambahan).
            $freshItems = OrderItem::with('modifiers')
                ->where('order_id', $order->id)
                ->where('status', 'ACTIVE')
                ->get();

            $itemsData = $freshItems->map(fn (OrderItem $item) => [
                'product_id'      => $item->product_id,
                'variant_id'      => $item->variant_id,
                'quantity'        => $item->quantity,
                'unit_price'      => $item->unit_price,
                'discount_amount' => $item->discount_amount,
                'modifiers'       => $item->modifiers->map(fn ($m) => [
                    'modifier_option_id' => $m->modifier_option_id,
                    'name'               => $m->name,
                    'price'              => $m->price,
                ])->toArray(),
            ])->toArray();

            $totals = $this->calculator->calculate($itemsData, $settingsArr, $manualDiscount);

            $order->update([
                'subtotal'              => $totals['subtotal'],
                'discount_amount'       => $totals['discount_amount'],
                'tax_amount'            => $totals['tax_amount'],
                'service_charge_amount' => $totals['service_charge_amount'],
                'rounding_amount'       => $totals['rounding_amount'],
                'total_amount'          => $totals['total_amount'],
            ]);

            // Tiket KDS hanya untuk item yang baru ditambahkan.
            $tickets = $this->kds->createTicketsForOrder($order->fresh(), $newItemIds);

            return [$order->fresh(['items.modifiers']), $tickets];
        });

        foreach ($tickets as $ticket) {
            $this->broadcast(new KdsTicketCreated($ticket));
        }

        return response()->json([
            'data'    => $order,
            'message' => "Item tambahan ditambahkan ke {$order->order_number}.",
        ], 201);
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

    /**
     * Riwayat order COMPLETED (pencarian struk untuk refund/retur di kasir).
     * Filter: ?q= nomor order/struk, ?limit= (default 20).
     */
    public function orderHistory(Request $request): JsonResponse
    {
        $request->validate([
            'q'     => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $orders = Order::with(['items.product', 'customer', 'cashier', 'payments.paymentMethod'])
            ->where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'COMPLETED')
            ->when($request->q, function ($q) use ($request) {
                $term = trim($request->q);
                $q->where(function ($sub) use ($term) {
                    $t = mb_strtolower($term);
                    $sub->whereRaw('LOWER(order_number) LIKE ?', ["%{$t}%"])
                        ->orWhereHas('customer', fn ($c) => $c
                            ->whereRaw('LOWER(phone) LIKE ?', ["%{$t}%"])
                            ->orWhereRaw('LOWER(name) LIKE ?', ["%{$t}%"]));
                });
            })
            ->latest('transaction_time')
            ->limit($request->integer('limit', 20))
            ->get();

        // Sisa dana yang masih boleh direfund per pembayaran, sudah dikurangi
        // retur tunai pelanggan — dipakai UI untuk mematikan tombol Refund.
        $orders->each(function (Order $order) {
            $cashReturned = (float) OrderReturn::where('original_order_id', $order->id)
                ->where('return_type', 'REFUND_CASH')
                ->sum('total_refund_amount');

            $netPaid = (float) $order->payments->sum(fn ($p) => (float) $p->amount_paid - (float) $p->change_returned);
            $remaining = max(0, $netPaid - (float) $order->payments->sum('refunded_amount') - $cashReturned);

            foreach ($order->payments as $payment) {
                $paymentNet = (float) $payment->amount_paid - (float) $payment->change_returned - (float) $payment->refunded_amount;
                $allocated  = min(max(0, $paymentNet), $remaining);

                $payment->refundable_amount = round($allocated, 2);
                $remaining = max(0, $remaining - $allocated);
            }
        });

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

        $user        = Auth::user();
        $outlet      = \App\Models\Outlet::findOrFail($order->outlet_id);
        $settingsArr = $this->calculator::settingsForOutlet($order->outlet_id);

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
        if (!$user->hasPermission('pos:void_order')) {
            if (! $this->resolveSupervisor($validated, $order->outlet_id, 'pos:void_order')) {
                return response()->json(['message' => 'Otorisasi supervisor diperlukan.'], 403);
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

    /**
     * Void item tunggal pada order berstatus OPEN.
     * Item menjadi VOIDED, total order dihitung ulang, baris KDS
     * terkait dibatalkan, dan stok direstore bila sudah dipotong
     * (stok dipotong saat pembayaran; void item order OPEN yang
     * belum dibayar tidak memengaruhi stok). Bila seluruh item
     * aktif habis dvoid, order ikut berstatus CANCELLED.
     */
    public function voidItem(Request $request, int $orderId, int $itemId): JsonResponse
    {
        $validated = $request->validate([
            'reason'             => 'required|string',
            'supervisor_user_id' => 'nullable|exists:users,id',
            'supervisor_pin'     => 'nullable|string',
        ]);

        $order = Order::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->findOrFail($orderId);

        $item = OrderItem::where('order_id', $order->id)
            ->where('status', 'ACTIVE')
            ->findOrFail($itemId);

        // Void item punya izin sendiri (pos:void_item) agar bisa dipisah dari
        // void order penuh; tanpa izin itu wajib PIN supervisor ber-izin pos:void_item.
        $user = Auth::user();
        $approverId = $user->id;
        if (!$user->hasPermission('pos:void_item')) {
            $supervisor = $this->resolveSupervisor($validated, $order->outlet_id, 'pos:void_item');
            if (! $supervisor) {
                return response()->json(['message' => 'Otorisasi supervisor diperlukan.'], 403);
            }
            $approverId = $supervisor->id;
        }

        [$order, $cancelledTickets] = DB::transaction(function () use ($order, $item, $validated, $approverId) {
            $item->update([
                'status'      => 'VOIDED',
                'void_reason' => $validated['reason'],
                'void_by'     => $approverId,
            ]);

            // Audit trail (FRD-16 core)
            ApprovalRequest::create([
                'organization_id' => $order->organization_id,
                'outlet_id'       => $order->outlet_id,
                'action_type'     => 'VOID_ORDER',
                'reference_id'    => $item->id,
                'requested_by'    => Auth::id(),
                'approved_by'     => $approverId,
                'status'          => 'APPROVED',
                'reason'          => "Void item #{$item->id}: " . $validated['reason'],
            ]);

            $remainingActive = $order->items()->where('status', 'ACTIVE')->count();

            // Semua item sudah dvoid → order ikut dibatalkan (meja & tiket bertahannya dirilis)
            if ($remainingActive === 0) {
                $order->update(['status' => 'CANCELLED']);

                $cancelledTickets = $this->kds->cancelTicketsForOrder($order);
                $this->tables->releaseByOrder($order);
            } else {
                // Hitung ulang total tagihan agar pajak/service/rounding konsisten
                $this->calculator->recalculateOrder($order);

                $cancelledTickets = $this->kds->cancelTicketLinesForItems([$item->id]);
            }

            // Stok: order OPEN yang belum dibayar memang belum dipotong,
            // jadi void item tunggal tidak meregistrasi mutasi RETURN.
            // Restore stok void item pada order COMPLETED dilalui alur
            // refund penuh (restoreForVoid) di refundPayment().

            return [$order, $cancelledTickets];
        });

        foreach ($cancelledTickets as $ticket) {
            $this->broadcast(new KdsTicketStatusChanged($ticket));
        }

        return response()->json([
            'data'    => $order->fresh(['items.modifiers']),
            'message' => "Item #{$itemId} dibatalkan. Total tagihan diperbarui.",
        ]);
    }

    public function receiptData(int $id): JsonResponse
    {
        // Struk hanya boleh diambil dari outlet aktif pemohon (bukan tenant/outlet lain)
        $order = Order::with([
            'items.product', 'items.variant', 'items.modifiers',
            'payments.paymentMethod', 'cashier', 'outlet', 'customer',
        ])->where('outlet_id', Auth::user()->current_outlet_id)->findOrFail($id);

        return response()->json(['data' => $order]);
    }

    // ─── Hold Orders ──────────────────────────────────────────────────────────

    public function holdOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'register_id'          => ['required', $this->outletExists('registers')],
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
            'payments.*.payment_method_id'      => ['required', $this->orgExists('payment_methods')],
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

            // Deduct inventory. Gudang wajib milik outlet transaksi — tidak ada
            // fallback ke gudang outlet lain.
            $warehouse = Warehouse::resolveForOutlet($order->outlet_id);

            if (! $warehouse) {
                throw ValidationException::withMessages([
                    'warehouse' => 'Outlet ini belum memiliki gudang aktif. Tambahkan gudang toko (Store Storage) untuk outlet sebelum menerima pembayaran.',
                ]);
            }

            $itemsData = $order->items->where('status', 'ACTIVE')->map(fn($item) => [
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'quantity'   => $item->quantity,
                'cost_price' => $item->cost_price,
            ])->toArray();

            $this->inventory->deductForSale($warehouse->id, $itemsData, $order->id);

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

    // ─── Refund Payment (FRD-07 + FRD-16 Core Approval) ──────────────────────

    public function refundPayment(Request $request, int $paymentId): JsonResponse
    {
        $validated = $request->validate([
            'amount'             => 'required|numeric|min:0.01',
            'reason'             => 'required|string',
            'supervisor_user_id' => 'nullable|exists:users,id',
            'supervisor_pin'     => 'nullable|string',
        ]);

        $user = Auth::user();

        $payment = Payment::whereHas('order', fn ($q) => $q->where('outlet_id', $user->current_outlet_id))
            ->findOrFail($paymentId);
        $order = $payment->order;

        if ($payment->status !== 'SUCCESS') {
            return response()->json(['message' => 'Hanya pembayaran berstatus SUCCESS yang dapat direfund.'], 422);
        }

        // Retur pelanggan ber-tipe REFUND_CASH sudah mengembalikan uang sekaligus
        // stok, jadi nominalnya ikut mengurangi sisa dana order — mencegah refund
        // ganda atas transaksi yang sama.
        $cashReturned = (float) OrderReturn::where('original_order_id', $order->id)
            ->where('return_type', 'REFUND_CASH')
            ->sum('total_refund_amount');

        $netPaidTotal  = (float) $order->payments()->sum('amount_paid') - (float) $order->payments()->sum('change_returned');
        $refundedTotal = (float) $order->payments()->sum('refunded_amount');
        $orderRemaining = $netPaidTotal - $refundedTotal - $cashReturned;

        $paymentRefundable = (float) $payment->amount_paid - (float) $payment->change_returned - (float) $payment->refunded_amount;
        $refundable = min($paymentRefundable, max(0, $orderRemaining));

        if ($refundable <= 0) {
            return response()->json([
                'message' => $cashReturned > 0
                    ? 'Dana transaksi ini sudah dikembalikan melalui retur pelanggan.'
                    : 'Tidak ada saldo refund tersisa pada pembayaran ini.',
            ], 422);
        }
        if ((float) $validated['amount'] > $refundable) {
            return response()->json([
                'message'    => 'Nominal refund melebihi sisa saldo yang dapat dikembalikan.',
                'refundable' => $refundable,
            ], 422);
        }

        // Otorisasi: kasir dengan izin pos:refund boleh langsung,
        // selain itu wajib PIN supervisor yang berwenang (anti self-approval).
        if (!$user->hasPermission('pos:refund')) {
            $supervisor = $this->resolveSupervisor($validated, $order->outlet_id, 'pos:refund');
            if (! $supervisor) {
                return response()->json(['message' => 'Otorisasi supervisor diperlukan untuk refund.'], 403);
            }
            $approverId = $supervisor->id;
        } else {
            $approverId = $user->id;
        }

        [$payment, $isFullRefund] = DB::transaction(function () use ($payment, $order, $validated, $approverId, $cashReturned) {
            $amount = round((float) $validated['amount'], 2);

            $payment->refunded_amount = (float) $payment->refunded_amount + $amount;
            $payment->refunded_at     = now();
            $payment->refund_reason   = $validated['reason'];
            $payment->refunded_by     = $approverId;

            // Seluruh nominal bersih sudah dikembalikan → status REFUNDED
            $netPaid = (float) $payment->amount_paid - (float) $payment->change_returned;
            if ((float) $payment->refunded_amount >= $netPaid) {
                $payment->status = 'REFUNDED';
            }
            $payment->save();

            // Refund tunai mengurangi kas pada shift aktif
            if ($payment->paymentMethod?->is_cash) {
                $order->shift()->decrement('expected_ending_cash', $amount);
            }

            // Audit trail (FRD-16 core)
            ApprovalRequest::create([
                'organization_id' => $order->organization_id,
                'outlet_id'       => $order->outlet_id,
                'action_type'     => 'REFUND',
                'reference_id'    => $payment->id,
                'requested_by'    => Auth::id(),
                'approved_by'     => $approverId,
                'status'          => 'APPROVED',
                'reason'          => $validated['reason'],
            ]);

            // Order dianggap lunas direfund bila tidak ada dana tersisa, yaitu
            // setelah memperhitungkan refund POS *dan* retur tunai pelanggan.
            $netPaidTotal  = (float) $order->payments()->sum('amount_paid') - (float) $order->payments()->sum('change_returned');
            $refundedTotal = (float) $order->payments()->sum('refunded_amount');
            $isFullRefund  = ($netPaidTotal - $refundedTotal - $cashReturned) <= 0.009;

            if ($isFullRefund) {
                $order->update(['status' => 'REFUNDED']);

                $warehouse = Warehouse::resolveForOutlet($order->outlet_id);

                if (! $warehouse) {
                    throw ValidationException::withMessages([
                        'warehouse' => 'Outlet ini belum memiliki gudang aktif. Stok tidak dapat dikembalikan sampai gudang toko ditambahkan.',
                    ]);
                }

                $activeItems = $order->items()->where('status', 'ACTIVE')->get();

                // Kuantitas yang sudah kembali lewat retur pelanggan tidak boleh
                // dipulihkan lagi di sini — kalau tidak stok bertambah dua kali.
                $alreadyReturned = OrderReturnItem::whereIn('original_order_item_id', $activeItems->pluck('id'))
                    ->where('condition', 'GOOD_RETURN_TO_STOCK')
                    ->selectRaw('original_order_item_id, SUM(quantity) as total_quantity')
                    ->groupBy('original_order_item_id')
                    ->pluck('total_quantity', 'original_order_item_id');

                $itemsData = $activeItems->map(function ($item) use ($alreadyReturned) {
                    return [
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'quantity'   => (float) $item->quantity - (float) ($alreadyReturned[$item->id] ?? 0),
                        'cost_price' => $item->cost_price,
                    ];
                })->filter(fn ($item) => $item['quantity'] > 0)->values()->toArray();

                $this->inventory->restoreForVoid($warehouse->id, $itemsData, $order->id);

                // F&B: pastikan meja tidak masih terikat order ini
                $this->tables->releaseByOrder($order);
            }

            return [$payment, $isFullRefund];
        });

        return response()->json([
            'data'    => $payment->fresh(),
            'message' => $isFullRefund
                ? 'Refund penuh diproses: kas dikembalikan, stok direstore, dan order berstatus REFUNDED.'
                : 'Refund parsial berhasil diproses.',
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

        $permissionMap = [
            'VOID_ORDER'      => 'pos:void_order',
            'VOID_ITEM'       => 'pos:void_item',
            'REFUND'          => 'pos:refund',
            'MANUAL_DISCOUNT' => 'pos:apply_discount',
            'CASH_OUT'        => 'shift:cash_in_out',
        ];

        $requiredPermission = $permissionMap[$validated['action_type']] ?? null;

        if (! $requiredPermission) {
            return response()->json(['message' => 'Tipe aksi tidak dikenal.'], 422);
        }

        // Supervisor wajib satu organisasi + punya akses outlet aktif + PIN cocok
        // + bukan pemohon sendiri (BRU-17).
        $supervisor = $this->resolveSupervisor([
            'supervisor_user_id' => $validated['supervisor_user_id'],
            'supervisor_pin'     => $validated['pin'],
        ], Auth::user()->current_outlet_id, $requiredPermission);

        if (! $supervisor) {
            return response()->json(['message' => 'PIN tidak valid atau supervisor tidak berwenang di outlet ini.'], 403);
        }

        return response()->json(['authorized' => true, 'supervisor' => $supervisor->only(['id', 'name'])]);
    }

    /**
     * Validasi kredensial supervisor untuk aksi sensitif (void/refund/override).
     *
     * Supervisor wajib: dikenali, satu organisasi dengan pemohon, memiliki
     * akses ke outlet transaksi, memiliki permission yang diminta, PIN cocok,
     * dan bukan pemohon sendiri (BRU-17 — tanpa self-approval).
     */
    private function resolveSupervisor(array $validated, int $outletId, string $permission): ?User
    {
        $actor = Auth::user();

        if (empty($validated['supervisor_user_id']) || empty($validated['supervisor_pin'])) {
            return null;
        }

        $supervisor = User::find($validated['supervisor_user_id']);

        if (! $supervisor
            || $supervisor->id === $actor->id
            || $supervisor->organization_id !== $actor->organization_id
            || ! $supervisor->canAccessOutlet($outletId)
            || ! $supervisor->hasPermission($permission)
            || ! $supervisor->verifyPin($validated['supervisor_pin'])
        ) {
            return null;
        }

        return $supervisor;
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
