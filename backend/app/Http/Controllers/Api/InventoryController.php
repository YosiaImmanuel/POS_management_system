<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    // ─── Stocks ───────────────────────────────────────────────────────────────

    public function stocks(Request $request): JsonResponse
    {
        $stocks = Stock::with(['warehouse', 'product', 'variant'])
            ->whereHas('warehouse', fn($q) => $q->where('organization_id', Auth::user()->organization_id))
            ->when($request->warehouse_id, fn($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->low_stock, fn($q) => $q->whereRaw('quantity <= min_stock_alert'))
            ->when($request->product_id, fn($q) => $q->where('product_id', $request->product_id))
            ->paginate(100);

        return response()->json($stocks);
    }

    // ─── Stock Movements ──────────────────────────────────────────────────────

    public function movements(Request $request): JsonResponse
    {
        $movements = StockMovement::with(['warehouse', 'product', 'variant', 'creator'])
            ->whereHas('warehouse', fn($q) => $q->where('organization_id', Auth::user()->organization_id))
            ->when($request->warehouse_id, fn($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn($q) => $q->where('product_id', $request->product_id))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->latest('created_at')
            ->paginate(100);

        return response()->json($movements);
    }

    // ─── Stock Adjustments ────────────────────────────────────────────────────

    public function storeAdjustment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id'    => ['required', $this->orgExists('warehouses')],
            'product_id'      => ['required', $this->orgExists('products')],
            'variant_id'      => 'nullable|exists:product_variants,id',
            'quantity_change' => 'required|numeric|not_in:0',
            'cost_per_unit'   => 'numeric|min:0',
            'notes'           => 'required|string|max:255',
        ]);

        $movement = $this->inventoryService->mutateStock(
            warehouseId:    $validated['warehouse_id'],
            productId:      $validated['product_id'],
            variantId:      $validated['variant_id'] ?? null,
            type:           'ADJUSTMENT',
            quantityChange: $validated['quantity_change'],
            costPerUnit:    $validated['cost_per_unit'] ?? 0,
            notes:          $validated['notes'],
        );

        return response()->json(['data' => $movement], 201);
    }

    // ─── Stock Transfers ──────────────────────────────────────────────────────

    public function indexTransfers(Request $request): JsonResponse
    {
        $transfers = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'creator'])
            ->where('organization_id', Auth::user()->organization_id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(30);

        return response()->json($transfers);
    }

    public function storeTransfer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_warehouse_id'   => ['required', $this->orgExists('warehouses')],
            'to_warehouse_id'     => ['required', $this->orgExists('warehouses'), 'different:from_warehouse_id'],
            'notes'               => 'nullable|string',
            'items'               => 'required|array|min:1',
            'items.*.product_id'  => ['required', $this->orgExists('products')],
            'items.*.variant_id'  => 'nullable|exists:product_variants,id',
            'items.*.quantity_requested' => 'required|numeric|min:0.001',
        ]);

        $transfer = DB::transaction(function () use ($validated) {
            $transfer = StockTransfer::create([
                'organization_id'   => Auth::user()->organization_id,
                'transfer_number'   => 'TRF-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -5)),
                'from_warehouse_id' => $validated['from_warehouse_id'],
                'to_warehouse_id'   => $validated['to_warehouse_id'],
                'status'            => 'REQUESTED',
                'notes'             => $validated['notes'] ?? null,
                'created_by'        => Auth::id(),
            ]);

            foreach ($validated['items'] as $item) {
                StockTransferItem::create(array_merge($item, ['stock_transfer_id' => $transfer->id]));
            }

            return $transfer;
        });

        return response()->json(['data' => $transfer->load('items.product')], 201);
    }

    public function showTransfer(int $id): JsonResponse
    {
        $transfer = StockTransfer::with(['items.product', 'items.variant', 'fromWarehouse', 'toWarehouse'])
            ->where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        return response()->json(['data' => $transfer]);
    }

    public function sendTransfer(int $id): JsonResponse
    {
        $transfer = StockTransfer::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
        $result   = $this->inventoryService->processTransfer($transfer, 'send');

        return response()->json(['data' => $result, 'message' => 'Transfer dikirim.']);
    }

    public function receiveTransfer(int $id): JsonResponse
    {
        $transfer = StockTransfer::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
        $result   = $this->inventoryService->processTransfer($transfer, 'receive');

        return response()->json(['data' => $result, 'message' => 'Transfer diterima.']);
    }

    // ─── Stock Opnames ────────────────────────────────────────────────────────

    public function indexOpnames(Request $request): JsonResponse
    {
        $opnames = StockOpname::with('warehouse')
            ->whereHas('warehouse', fn($q) => $q->where('organization_id', Auth::user()->organization_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->warehouse_id, fn($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->latest()
            ->paginate(30);

        return response()->json($opnames);
    }

    public function storeOpname(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id'   => ['required', $this->orgExists('warehouses')],
            'scheduled_date' => 'required|date',
        ]);

        $opname = StockOpname::create([
            'warehouse_id'   => $validated['warehouse_id'],
            'opname_number'  => 'OPN-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -5)),
            'scheduled_date' => $validated['scheduled_date'],
            'status'         => 'DRAFT',
        ]);

        return response()->json(['data' => $opname], 201);
    }

    public function showOpname(int $id): JsonResponse
    {
        $opname = StockOpname::with(['items.product', 'items.variant', 'warehouse', 'approver'])
            ->whereHas('warehouse', fn($q) => $q->where('organization_id', Auth::user()->organization_id))
            ->findOrFail($id);

        return response()->json(['data' => $opname]);
    }

    public function updateOpnameItems(Request $request, int $id): JsonResponse
    {
        $opname = StockOpname::whereHas('warehouse', fn($q) => $q->where('organization_id', Auth::user()->organization_id))
            ->findOrFail($id);

        $validated = $request->validate([
            'items'                      => 'required|array',
            'items.*.product_id'         => ['required', $this->orgExists('products')],
            'items.*.variant_id'         => 'nullable|exists:product_variants,id',
            'items.*.physical_quantity'  => 'required|numeric|min:0',
            'items.*.reason'             => 'nullable|string',
        ]);

        DB::transaction(function () use ($opname, $validated) {
            foreach ($validated['items'] as $itemData) {
                // Pull current system stock
                $stock = Stock::where('warehouse_id', $opname->warehouse_id)
                    ->where('product_id', $itemData['product_id'])
                    ->where('variant_id', $itemData['variant_id'] ?? null)
                    ->first();

                $systemQty   = (float) ($stock?->quantity ?? 0);
                $physicalQty = (float) $itemData['physical_quantity'];

                StockOpnameItem::updateOrCreate(
                    [
                        'stock_opname_id' => $opname->id,
                        'product_id'      => $itemData['product_id'],
                        'variant_id'      => $itemData['variant_id'] ?? null,
                    ],
                    [
                        'system_quantity'     => $systemQty,
                        'physical_quantity'   => $physicalQty,
                        'difference_quantity' => $physicalQty - $systemQty,
                        'reason'             => $itemData['reason'] ?? null,
                    ]
                );
            }

            $opname->update(['status' => 'PENDING_APPROVAL']);
        });

        return response()->json(['data' => $opname->fresh('items'), 'message' => 'Opname dikirim untuk persetujuan.']);
    }

    public function approveOpname(int $id): JsonResponse
    {
        $opname = StockOpname::whereHas('warehouse', fn($q) => $q->where('organization_id', Auth::user()->organization_id))
            ->findOrFail($id);

        $this->inventoryService->applyOpname($opname);

        return response()->json(['data' => $opname->fresh(), 'message' => 'Opname disetujui dan stok diperbarui.']);
    }
}
