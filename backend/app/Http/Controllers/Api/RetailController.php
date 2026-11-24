<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductSerial;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\RetailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RetailController extends Controller
{
    public function __construct(
        private RetailService $retail,
    ) {}

    // ─── Returns (kasir) ───────────────────────────────────────────────────────

    public function lookupReceipt(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receipt_no' => 'required|string',
        ]);

        $result = $this->retail->lookupReceipt(trim($validated['receipt_no']), Auth::user()->current_outlet_id);

        return response()->json(['data' => $result]);
    }

    public function storeReturn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receipt_no'      => 'required|string',
            'return_type'     => 'required|in:REFUND_CASH,REFUND_VOUCHER,EXCHANGE',
            'reason'          => 'nullable|string',
            'supervisor_user_id' => 'nullable|exists:users,id',
            'lines'                        => 'required|array|min:1',
            'lines.*.original_order_item_id' => 'required|exists:order_items,id',
            'lines.*.quantity'               => 'required|numeric|min:0.001',
            'lines.*.condition'              => 'nullable|in:GOOD_RETURN_TO_STOCK,DAMAGED_WASTE',
        ]);

        // Item struk & supervisor wajib dalam satu organisasi + outlet aktif
        $actor = Auth::user();
        $itemIds = collect($validated['lines'])->pluck('original_order_item_id')->unique();
        $owned = \App\Models\OrderItem::whereIn('id', $itemIds)->whereHas('order')->count();
        if ($owned !== $itemIds->count()) {
            return response()->json(['message' => 'Item retur tidak sesuai dengan struk.'], 422);
        }

        if (! empty($validated['supervisor_user_id'])) {
            $supervisor = \App\Models\User::find($validated['supervisor_user_id']);
            if (! $supervisor
                || $supervisor->organization_id !== $actor->organization_id
                || ! $supervisor->canAccessOutlet($actor->current_outlet_id)
            ) {
                return response()->json(['message' => 'Supervisor tidak berwenang di outlet ini.'], 403);
            }
        }

        $return = $this->retail->createReturn(
            trim($validated['receipt_no']),
            Auth::user()->current_outlet_id,
            $validated['return_type'],
            $validated['lines'],
            $validated['reason'] ?? '',
            $validated['supervisor_user_id'] ?? null,
        );

        return response()->json([
            'data'    => $return,
            'message' => "Retur {$return->return_number} diproses" . (
                $return->return_type === 'REFUND_CASH'
                    ? " — refund tunai Rp " . number_format((float) $return->total_refund_amount, 0, ',', '.')
                    : '.'
            ),
        ], 201);
    }

    public function indexReturns(): JsonResponse
    {
        $returns = \App\Models\OrderReturn::with(['items.product:id,name', 'originalOrder:id,order_number', 'outlet:id,name'])
            ->where('outlet_id', Auth::user()->current_outlet_id)
            ->latest('id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $returns]);
    }

    // ─── Multi-outlet stock lookup (kasir retail) ──────────────────────────────

    public function multiOutletStock(int $productId): JsonResponse
    {
        $organizationId = Auth::user()->organization_id;

        $stocks = Stock::with(['warehouse.outlet:id,name,code'])
            ->where('product_id', $productId)
            ->whereHas('warehouse', fn ($q) => $q->where('organization_id', $organizationId))
            ->get()
            ->groupBy(fn ($s) => $s->warehouse->outlet?->id)
            ->map(fn ($group) => [
                'outlet'    => $group->first()->warehouse->outlet?->only(['id', 'name', 'code']),
                'warehouse' => $group->first()->warehouse->only(['id', 'name']),
                'quantity'  => (float) $group->sum('quantity'),
            ])
            ->filter(fn ($row) => $row['outlet'] !== null)
            ->values();

        return response()->json(['data' => $stocks]);
    }

    // ─── Batches & expiry (backoffice) ─────────────────────────────────────────

    public function indexBatches(Request $request): JsonResponse
    {
        $organizationId = Auth::user()->organization_id;
        $withinDays     = (int) $request->query('within_days', 0);

        $scoped = fn () => ProductBatch::where('quantity', '>', 0)
            ->whereHas('warehouse', fn ($q) => $q->where('organization_id', $organizationId));

        $batches = $scoped()
            ->with(['product:id,name,sku', 'warehouse:id,name,outlet_id'])
            ->when($withinDays > 0, fn ($q) => $q->whereNotNull('expiry_date')
                ->whereBetween('expiry_date', [now()->startOfDay(), now()->addDays($withinDays)->endOfDay()]))
            ->orderByRaw('expiry_date IS NULL, expiry_date ASC')
            ->get();

        // Batch kedaluwarsa sengaja tidak pernah masuk rentang "hari ini ke depan",
        // sehingga dihitung terpisah agar tetap terlihat pada kartu ringkasan.
        $expired = $scoped()
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->get(['quantity', 'cost_per_unit']);

        $expiring7 = $scoped()
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->count();

        $value = fn ($rows) => round($rows->sum(
            fn ($row) => (float) $row->quantity * (float) $row->cost_per_unit,
        ), 2);

        return response()->json([
            'data' => $batches,
            'meta' => [
                'within_days'     => $withinDays,
                'total_batches'   => $batches->count(),
                'total_value'     => $value($batches),
                'expired_batches' => $expired->count(),
                'expired_value'   => $value($expired),
                'expiring_7_days' => $expiring7,
            ],
        ]);
    }

    // ─── Serials ───────────────────────────────────────────────────────────────

    public function verifySerial(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'serial_number' => 'required|string|max:100',
        ]);

        return response()->json(['data' => $this->retail->verifySerial(trim($validated['serial_number']))]);
    }

    public function storeSerials(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id'      => ['required', $this->orgExists('warehouses')],
            'product_id'        => ['required', $this->orgExists('products')],
            'serial_numbers'    => 'required|array|min:1',
            'serial_numbers.*'  => 'required|string|max:100',
        ]);

        $warehouse = Warehouse::where('organization_id', Auth::user()->organization_id)
            ->findOrFail($validated['warehouse_id']);

        $created = 0;
        $duplicates = [];

        foreach (array_unique($validated['serial_numbers']) as $sn) {
            $exists = ProductSerial::where('serial_number', $sn)->exists();
            if ($exists) {
                $duplicates[] = $sn;
                continue;
            }

            ProductSerial::create([
                'warehouse_id'  => $warehouse->id,
                'product_id'    => $validated['product_id'],
                'serial_number' => $sn,
                'status'        => 'IN_STOCK',
            ]);
            $created++;
        }

        return response()->json([
            'data'    => ['created' => $created, 'duplicates' => $duplicates],
            'message' => "{$created} serial terdaftar." . (count($duplicates) ? ' Duplikat dilewati: ' . implode(', ', $duplicates) : ''),
        ], 201);
    }
}
