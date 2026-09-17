<?php

namespace App\Http\Controllers\Api;

use App\Events\DiningTableStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Order;
use App\Services\TableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FnbController extends Controller
{
    public function __construct(
        private TableService $tables,
    ) {}

    // ─── Dining Areas ─────────────────────────────────────────────────────────

    public function indexAreas(): JsonResponse
    {
        $areas = DiningArea::where('outlet_id', Auth::user()->current_outlet_id)
            ->with('tables')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $areas]);
    }

    public function storeArea(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $area = DiningArea::create([
            'outlet_id'  => Auth::user()->current_outlet_id,
            'name'       => $validated['name'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active'  => true,
        ]);

        return response()->json(['data' => $area, 'message' => 'Area meja berhasil dibuat.'], 201);
    }

    public function updateArea(Request $request, int $id): JsonResponse
    {
        $area = DiningArea::where('outlet_id', Auth::user()->current_outlet_id)->findOrFail($id);

        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_active'  => 'nullable|boolean',
        ]);

        $area->update($validated);

        return response()->json(['data' => $area->fresh(), 'message' => 'Area meja diperbarui.']);
    }

    public function destroyArea(int $id): JsonResponse
    {
        $area = DiningArea::where('outlet_id', Auth::user()->current_outlet_id)
            ->withCount(['tables' => fn ($q) => $q->whereNotNull('current_order_id')])
            ->findOrFail($id);

        if ($area->tables_count > 0) {
            return response()->json(['message' => 'Area masih memiliki meja dengan pesanan aktif.'], 422);
        }

        $area->delete();

        return response()->json(['message' => 'Area meja dihapus.']);
    }

    // ─── Dining Tables ────────────────────────────────────────────────────────

    public function indexTables(): JsonResponse
    {
        $tables = $this->scopedTables()->with('area')->get();

        return response()->json(['data' => $tables]);
    }

    public function storeTable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dining_area_id' => 'required|integer',
            'table_number'   => 'required|string|max:20',
            'capacity'       => 'nullable|integer|min:1|max:50',
            'shape'          => 'nullable|in:SQUARE,ROUND',
            'pos_x'          => 'nullable|integer|min:0',
            'pos_y'          => 'nullable|integer|min:0',
        ]);

        $this->resolveArea($validated['dining_area_id']);

        $table = DiningTable::create([
            'dining_area_id' => $validated['dining_area_id'],
            'table_number'   => $validated['table_number'],
            'capacity'       => $validated['capacity'] ?? 2,
            'shape'          => $validated['shape'] ?? 'SQUARE',
            'pos_x'          => $validated['pos_x'] ?? 0,
            'pos_y'          => $validated['pos_y'] ?? 0,
            'status'         => 'AVAILABLE',
        ]);

        return response()->json(['data' => $table->load('area'), 'message' => 'Meja berhasil dibuat.'], 201);
    }

    public function showTable(int $id): JsonResponse
    {
        $table = $this->scopedTables()->with(['area', 'currentOrder.items.modifiers'])->findOrFail($id);

        return response()->json(['data' => $table]);
    }

    public function updateTable(Request $request, int $id): JsonResponse
    {
        $table = $this->scopedTables()->findOrFail($id);

        $validated = $request->validate([
            'dining_area_id' => 'nullable|integer',
            'table_number'   => 'nullable|string|max:20',
            'capacity'       => 'nullable|integer|min:1|max:50',
            'shape'          => 'nullable|in:SQUARE,ROUND',
            'pos_x'          => 'nullable|integer|min:0',
            'pos_y'          => 'nullable|integer|min:0',
        ]);

        if (isset($validated['dining_area_id'])) {
            $this->resolveArea($validated['dining_area_id']);
        }

        $table->update($validated);

        return response()->json(['data' => $table->fresh('area'), 'message' => 'Meja diperbarui.']);
    }

    public function destroyTable(int $id): JsonResponse
    {
        $table = $this->scopedTables()->findOrFail($id);

        if ($table->current_order_id !== null) {
            return response()->json(['message' => 'Meja masih memiliki pesanan aktif.'], 422);
        }

        $table->delete();

        return response()->json(['message' => 'Meja dihapus.']);
    }

    // ─── Floor Map & Operations ───────────────────────────────────────────────

    public function tablesStatus(): JsonResponse
    {
        $areas = DiningArea::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('is_active', true)
            ->with(['tables' => fn ($q) => $q->with(['currentOrder:id,order_number,total_amount,status,created_at'])])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $areas]);
    }

    public function updateTableStatus(Request $request, int $id): JsonResponse
    {
        $table = $this->scopedTables()->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:AVAILABLE,RESERVED,BILLING,CLEANING',
        ]);

        $table = $this->tables->setManualStatus($table, $validated['status']);

        $this->broadcast(new DiningTableStatusChanged($table->fresh(['area', 'currentOrder']));

        return response()->json(['data' => $table, 'message' => 'Status meja diperbarui.']);
    }

    public function moveTable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id'        => 'required|integer',
            'target_table_id' => 'required|integer',
        ]);

        $order = Order::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('status', 'OPEN')
            ->findOrFail($validated['order_id']);

        $target = $this->scopedTables()->findOrFail($validated['target_table_id']);

        $oldTableId = $order->dining_table_id;

        $target = $this->tables->moveOrder($order, $target);

        if ($oldTableId) {
            $old = DiningTable::with(['area', 'currentOrder'])->find($oldTableId);
            if ($old) {
                $this->broadcast(new DiningTableStatusChanged($old);
            }
        }

        $this->broadcast(new DiningTableStatusChanged($target->fresh(['area', 'currentOrder']));

        return response()->json(['data' => $order->fresh(), 'message' => "Pesanan dipindahkan ke meja {$target->table_number}."]);
    }

    public function mergeTables(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_order_id' => 'required|integer',
            'source_order_id' => 'required|integer|different:target_order_id',
        ]);

        $outletId = Auth::user()->current_outlet_id;

        $target = Order::where('outlet_id', $outletId)->where('status', 'OPEN')
            ->findOrFail($validated['target_order_id']);
        $source = Order::where('outlet_id', $outletId)->where('status', 'OPEN')
            ->findOrFail($validated['source_order_id']);

        $sourceTableId = $source->dining_table_id;

        $target = $this->tables->mergeOrders($target, $source);

        if ($sourceTableId) {
            $sourceTable = DiningTable::with(['area', 'currentOrder'])->find($sourceTableId);
            if ($sourceTable) {
                $this->broadcast(new DiningTableStatusChanged($sourceTable);
            }
        }

        if ($target->dining_table_id) {
            $targetTable = DiningTable::with(['area', 'currentOrder'])->find($target->dining_table_id);
            if ($targetTable) {
                $this->broadcast(new DiningTableStatusChanged($targetTable);
            }
        }

        return response()->json([
            'data'    => $target,
            'message' => "Order {$source->order_number} digabung ke {$target->order_number}.",
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function scopedTables()
    {
        return DiningTable::whereHas(
            'area',
            fn ($q) => $q->where('outlet_id', Auth::user()->current_outlet_id)
        );
    }

    private function resolveArea(int $areaId): DiningArea
    {
        return DiningArea::where('outlet_id', Auth::user()->current_outlet_id)->findOrFail($areaId);
    }

    /**
     * Dispatch a broadcast event; never let a websocket failure break the API.
     */
    private function broadcast(object $event): void
    {
        try {
            $event::dispatch($event);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Broadcast gagal: ' . $e->getMessage());
        }
    }
}
