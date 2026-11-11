<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    // ─── Stocks ───────────────────────────────────────────────────────────────

    public function stocks(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $stocks = Stock::with(['warehouse:id,name', 'product:id,name,sku', 'variant:id,variant_name'])
            ->whereHas('warehouse', fn ($q) => $q
                ->where('organization_id', Auth::user()->organization_id)
                ->when($outletIds !== null, fn ($w) => $w->whereIn('outlet_id', $outletIds)))
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->low_stock, fn ($q) => $q->whereRaw('quantity <= min_stock_alert'))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->when($search !== '', function ($q) use ($search) {
                $term = mb_strtolower($search);
                $q->whereHas('product', function ($p) use ($term) {
                    $p->whereRaw('LOWER(name) LIKE ?', ["%{$term}%"])
                        ->orWhereRaw('LOWER(sku) LIKE ?', ["%{$term}%"]);
                });
            })
            ->orderBy('id')
            ->paginate((int) $request->query('per_page', 50));

        return response()->json($stocks);
    }

    // ─── Stock Movements ──────────────────────────────────────────────────────

    public function movements(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $movements = StockMovement::with([
                'warehouse:id,name',
                'product:id,name,sku',
                'variant:id,variant_name',
                'creator:id,name',
            ])
            ->whereHas('warehouse', fn ($q) => $q
                ->where('organization_id', Auth::user()->organization_id)
                ->when($outletIds !== null, fn ($w) => $w->whereIn('outlet_id', $outletIds)))
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->when($request->product_id, fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($search !== '', function ($q) use ($search) {
                $term = mb_strtolower($search);
                $q->whereHas('product', function ($p) use ($term) {
                    $p->whereRaw('LOWER(name) LIKE ?', ["%{$term}%"])
                        ->orWhereRaw('LOWER(sku) LIKE ?', ["%{$term}%"]);
                });
            })
            ->latest('created_at')
            ->paginate((int) $request->query('per_page', 50));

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
            'cost_per_unit'   => 'nullable|numeric|min:0',
            'notes'           => 'required|string|max:255',
        ]);

        $this->assertWarehouseInScope((int) $validated['warehouse_id']);
        $this->assertProductInScope((int) $validated['product_id']);

        $movement = $this->inventoryService->mutateStock(
            warehouseId:    $validated['warehouse_id'],
            productId:      $validated['product_id'],
            variantId:      $validated['variant_id'] ?? null,
            type:           'ADJUSTMENT',
            quantityChange: (float) $validated['quantity_change'],
            costPerUnit:    (float) ($validated['cost_per_unit'] ?? 0),
            notes:          $validated['notes'],
        );

        return response()->json([
            'data'    => $movement,
            'message' => 'Penyesuaian stok berhasil dicatat.',
        ], 201);
    }

    // ─── Stock Transfers ──────────────────────────────────────────────────────

    public function indexTransfers(Request $request): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $transfers = StockTransfer::with([
                'fromWarehouse:id,name',
                'toWarehouse:id,name',
                'approver:id,name',
                'shipper:id,name',
            ])
            ->withCount('items')
            ->where('organization_id', Auth::user()->organization_id)
            // Transfer terlihat bila salah satu sisinya gudang dalam cakupan:
            // outlet manager tetap bisa menerima kiriman dari gudang pusat.
            ->when($outletIds !== null, fn ($q) => $q->where(fn ($t) => $t
                ->whereHas('fromWarehouse', fn ($w) => $w->whereIn('outlet_id', $outletIds))
                ->orWhereHas('toWarehouse', fn ($w) => $w->whereIn('outlet_id', $outletIds))))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate((int) $request->query('per_page', 30));

        return response()->json($transfers);
    }

    public function storeTransfer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_warehouse_id'   => ['required', $this->orgExists('warehouses')],
            'to_warehouse_id'     => ['required', $this->orgExists('warehouses'), 'different:from_warehouse_id'],
            'notes'               => 'nullable|string|max:1000',
            'items'               => 'required|array|min:1',
            'items.*.product_id'  => ['required', $this->orgExists('products')],
            'items.*.variant_id'  => 'nullable|exists:product_variants,id',
            'items.*.quantity_requested' => 'required|numeric|min:0.001',
        ]);

        $this->assertWarehouseInScope((int) $validated['from_warehouse_id']);
        $this->assertWarehouseInScope((int) $validated['to_warehouse_id']);

        foreach ($validated['items'] as $item) {
            $this->assertProductInScope((int) $item['product_id']);
        }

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
                StockTransferItem::create(array_merge($item, [
                    'stock_transfer_id' => $transfer->id,
                    'quantity_shipped'  => 0,
                    'quantity_received' => 0,
                ]));
            }

            return $transfer;
        });

        return response()->json([
            'data'    => $transfer->load('items.product'),
            'message' => 'Permintaan transfer stok berhasil dibuat dan menunggu persetujuan.',
        ], 201);
    }

    public function showTransfer(int $id): JsonResponse
    {
        $transfer = StockTransfer::with([
                'items.product:id,name,sku',
                'items.variant:id,variant_name',
                'fromWarehouse:id,name',
                'toWarehouse:id,name',
                'approver:id,name',
                'shipper:id,name',
                'receiver:id,name',
            ])
            ->where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        $this->assertTransferVisible($transfer);

        return response()->json(['data' => $transfer]);
    }

    public function approveTransfer(int $id): JsonResponse
    {
        $transfer = $this->findTransfer($id);
        $this->assertTransferVisible($transfer);

        if ($transfer->status !== 'REQUESTED') {
            throw ValidationException::withMessages([
                'status' => 'Hanya transfer berstatus REQUESTED yang dapat disetujui.',
            ]);
        }

        if (! $transfer->approved_at) {
            $transfer->update([
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        }

        return response()->json([
            'data'    => $transfer->fresh(['items.product', 'fromWarehouse', 'toWarehouse', 'approver', 'shipper']),
            'message' => 'Transfer stok disetujui.',
        ]);
    }

    public function rejectTransfer(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $transfer = $this->findTransfer($id);
        $this->assertTransferVisible($transfer);

        if ($transfer->status !== 'REQUESTED') {
            throw ValidationException::withMessages([
                'status' => 'Hanya transfer yang belum dikirim yang dapat ditolak.',
            ]);
        }

        $transfer->update([
            'status'           => 'REJECTED',
            'rejection_reason' => $validated['reason'],
        ]);

        return response()->json([
            'data'    => $transfer->fresh(),
            'message' => 'Transfer stok ditolak.',
        ]);
    }

    public function sendTransfer(int $id): JsonResponse
    {
        $transfer = $this->findTransfer($id);
        // Pengiriman dicatat oleh pengelola gudang asal.
        $this->assertWarehouseInScope((int) $transfer->from_warehouse_id);

        $result = $this->inventoryService->processTransfer($transfer, 'send');

        return response()->json([
            'data'    => $result,
            'message' => 'Pengiriman transfer berhasil dicatat.',
        ]);
    }

    public function receiveTransfer(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'items'                     => 'required|array|min:1',
            'items.*.id'                => 'required|integer',
            'items.*.quantity_received' => 'required|numeric|min:0',
            'items.*.reason'            => 'nullable|string|max:255',
            'notes'                     => 'nullable|string|max:1000',
        ]);

        $transfer = $this->findTransfer($id);
        // Penerimaan dicatat oleh pengelola gudang tujuan.
        $this->assertWarehouseInScope((int) $transfer->to_warehouse_id);

        $result = $this->inventoryService->processTransfer($transfer, 'receive', $validated);

        $message = match ($result->receiving_status) {
            'FULL'    => 'Penerimaan stok berhasil dicatat.',
            'PARTIAL' => 'Penerimaan stok sebagian berhasil dicatat.',
            default   => 'Penerimaan stok ditolak.',
        };

        return response()->json(['data' => $result, 'message' => $message]);
    }

    // ─── Stock Opnames ────────────────────────────────────────────────────────

    public function indexOpnames(Request $request): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $opnames = StockOpname::with('warehouse:id,name')
            ->withCount('items')
            ->whereHas('warehouse', fn ($q) => $q
                ->where('organization_id', Auth::user()->organization_id)
                ->when($outletIds !== null, fn ($w) => $w->whereIn('outlet_id', $outletIds)))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->warehouse_id, fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->latest()
            ->paginate((int) $request->query('per_page', 30));

        return response()->json($opnames);
    }

    public function storeOpname(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warehouse_id'   => ['required', $this->orgExists('warehouses')],
            'category_id'    => ['nullable', $this->orgExists('categories')],
            'scheduled_date' => 'required|date',
            'type'           => 'nullable|in:FULL,CYCLE',
            'product_ids'    => 'required_if:type,CYCLE|array',
            'product_ids.*'  => ['integer', $this->orgExists('products')],
        ]);

        $this->assertWarehouseInScope((int) $validated['warehouse_id']);

        foreach ($validated['product_ids'] ?? [] as $productId) {
            $this->assertProductInScope((int) $productId);
        }

        $type = $validated['type'] ?? 'FULL';

        $opname = DB::transaction(function () use ($validated, $type) {
            $opname = StockOpname::create([
                'warehouse_id'   => $validated['warehouse_id'],
                'category_id'    => $type === 'FULL' ? ($validated['category_id'] ?? null) : null,
                'opname_number'  => 'OPN-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -5)),
                'type'           => $type,
                'scheduled_date' => $validated['scheduled_date'],
                'status'         => 'DRAFT',
            ]);

            $this->seedOpnameItems(
                $opname,
                $type,
                $validated['product_ids'] ?? [],
                $validated['category_id'] ?? null,
            );

            if ($opname->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'Belum ada stok/produk yang dapat dihitung pada gudang ini.',
                ]);
            }

            return $opname;
        });

        return response()->json([
            'data'    => $opname->load('items.product'),
            'message' => 'Stock opname berhasil dibuat.',
        ], 201);
    }

    public function showOpname(int $id): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $opname = StockOpname::with([
                'items.product:id,name,sku,category_id',
                'items.variant:id,variant_name',
                'warehouse:id,name',
                'category:id,name',
                'approver:id,name',
                'counter:id,name',
            ])
            ->whereHas('warehouse', fn ($q) => $q
                ->where('organization_id', Auth::user()->organization_id)
                ->when($outletIds !== null, fn ($w) => $w->whereIn('outlet_id', $outletIds)))
            ->findOrFail($id);

        return response()->json(['data' => $opname]);
    }

    public function updateOpnameItems(Request $request, int $id): JsonResponse
    {
        $opname = $this->findOpname($id);

        if (in_array($opname->status, ['APPROVED', 'REJECTED'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Opname yang sudah selesai tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'items'                      => 'required|array|min:1',
            'items.*.product_id'         => ['required', $this->orgExists('products')],
            'items.*.variant_id'         => 'nullable|exists:product_variants,id',
            'items.*.physical_quantity'  => 'required|numeric|min:0',
            'items.*.reason'             => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($opname, $validated) {
            foreach ($validated['items'] as $itemData) {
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
                        'reason'              => $itemData['reason'] ?? null,
                    ]
                );
            }

            $opname->update([
                'status'     => 'PENDING_APPROVAL',
                'counted_by' => Auth::id(),
            ]);
        });

        return response()->json([
            'data'    => $opname->fresh(['items.product', 'items.variant']),
            'message' => 'Hasil hitung disimpan dan menunggu persetujuan.',
        ]);
    }

    public function approveOpname(int $id): JsonResponse
    {
        $opname = $this->findOpname($id);
        $this->inventoryService->applyOpname($opname);

        return response()->json([
            'data'    => $opname->fresh(),
            'message' => 'Hasil stock opname berhasil diposting.',
        ]);
    }

    public function rejectOpname(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $opname = $this->findOpname($id);

        if ($opname->status !== 'PENDING_APPROVAL') {
            throw ValidationException::withMessages([
                'status' => 'Hanya opname yang menunggu persetujuan yang dapat ditolak.',
            ]);
        }

        $opname->update([
            'status'           => 'REJECTED',
            'rejection_reason' => $validated['reason'],
        ]);

        return response()->json([
            'data'    => $opname->fresh(),
            'message' => 'Stock opname ditolak.',
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function seedOpnameItems(StockOpname $opname, string $type, array $productIds, ?int $categoryId = null): void
    {
        if ($type === 'CYCLE') {
            foreach ($productIds as $productId) {
                $stock = Stock::where('warehouse_id', $opname->warehouse_id)
                    ->where('product_id', $productId)
                    ->whereNull('variant_id')
                    ->first();

                $systemQty = (float) ($stock?->quantity ?? 0);

                StockOpnameItem::updateOrCreate(
                    [
                        'stock_opname_id' => $opname->id,
                        'product_id'      => $productId,
                        'variant_id'      => null,
                    ],
                    [
                        'system_quantity'     => $systemQty,
                        'physical_quantity'   => max(0, $systemQty),
                        'difference_quantity' => max(0, $systemQty) - $systemQty,
                    ]
                );
            }

            return;
        }

        $stocks = Stock::where('warehouse_id', $opname->warehouse_id)
            ->get()
            ->keyBy(fn (Stock $stock) => $stock->product_id . ':' . ($stock->variant_id ?? '0'));

        foreach ($stocks as $stock) {
            $this->upsertOpnameItem($opname, (int) $stock->product_id, $stock->variant_id, (float) $stock->quantity);
        }

        // Produk yang dijual di outlet ini tapi belum punya baris stok tetap ikut
        // dihitung dengan stok sistem 0, supaya full count benar-benar menyeluruh.
        foreach ($this->fullCountProducts($opname->warehouse_id) as $product) {
            // Kategori dipilih: produk di luar kategori hanya ikut bila sudah
            // punya baris stok di gudang ini (sudah dimasukkan pada loop di atas).
            if ($categoryId && (int) $product->category_id !== (int) $categoryId) {
                continue;
            }

            if ($product->variants->isNotEmpty()) {
                foreach ($product->variants as $variant) {
                    $stock = $stocks->get($product->id . ':' . $variant->id);
                    $this->upsertOpnameItem($opname, (int) $product->id, (int) $variant->id, (float) ($stock?->quantity ?? 0));
                }

                continue;
            }

            $stock = $stocks->get($product->id . ':0');
            $this->upsertOpnameItem($opname, (int) $product->id, null, (float) ($stock?->quantity ?? 0));
        }
    }

    private function upsertOpnameItem(StockOpname $opname, int $productId, ?int $variantId, float $systemQty): void
    {
        StockOpnameItem::firstOrCreate(
            [
                'stock_opname_id' => $opname->id,
                'product_id'      => $productId,
                'variant_id'      => $variantId,
            ],
            [
                'system_quantity'     => $systemQty,
                'physical_quantity'   => max(0, $systemQty),
                'difference_quantity' => max(0, $systemQty) - $systemQty,
            ]
        );
    }

    /**
     * Cakupan full count: semua produk ber-stok yang dijual di outlet gudang
     * tersebut. Gudang pusat (tanpa outlet) memakai seluruh produk organisasi.
     */
    private function fullCountProducts(int $warehouseId)
    {
        $warehouse = Warehouse::find($warehouseId);

        return Product::query()
            ->where('is_track_stock', true)
            ->where('is_active', true)
            ->when(
                $warehouse?->outlet_id,
                fn ($q) => $q->whereHas('outletProducts', fn ($op) => $op
                    ->where('outlet_id', $warehouse->outlet_id)
                    ->where('is_available', true))
            )
            ->when(
                ! $warehouse?->outlet_id,
                fn ($q) => $q->where('organization_id', Auth::user()->organization_id)
            )
            ->with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('id')
            ->get();
    }

    private function findTransfer(int $id): StockTransfer
    {
        return StockTransfer::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
    }

    private function findOpname(int $id): StockOpname
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        return StockOpname::whereHas(
            'warehouse',
            fn ($q) => $q
                ->where('organization_id', Auth::user()->organization_id)
                ->when($outletIds !== null, fn ($w) => $w->whereIn('outlet_id', $outletIds))
        )->findOrFail($id);
    }

    // ─── Scope Helpers ─────────────────────────────────────────────────────────

    /** Gudang harus berada di outlet yang boleh diakses aktor (FRD-09). */
    private function assertWarehouseInScope(int $warehouseId): void
    {
        $outletId = Warehouse::whereKey($warehouseId)->value('outlet_id');

        abort_unless(
            RoleScope::canAccessWarehouse(Auth::user(), $outletId === null ? null : (int) $outletId),
            403,
            'Gudang berada di luar cakupan akses Anda.',
        );
    }

    /**
     * Produk harus berasal dari brand yang boleh dibaca aktor (produk katalog
     * bersama, brand_id NULL, tetap boleh). Mencegah Outlet Manager mengubah
     * stok produk brand lain lewat panggilan API langsung.
     */
    private function assertProductInScope(int $productId): void
    {
        $brandIds = RoleScope::readableBrandIds(Auth::user());

        if ($brandIds === null) {
            return;
        }

        $brandId = Product::whereKey($productId)->value('brand_id');

        abort_if(
            $brandId !== null && ! in_array((int) $brandId, $brandIds, true),
            403,
            'Produk ini bukan bagian dari brand outlet Anda.',
        );
    }

    /** Transfer boleh dilihat/diproses bila salah satu gudangnya dalam cakupan. */
    private function assertTransferVisible(StockTransfer $transfer): void
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());
        if ($outletIds === null) {
            return;
        }

        $touchesScope = Warehouse::whereIn('id', [$transfer->from_warehouse_id, $transfer->to_warehouse_id])
            ->whereIn('outlet_id', $outletIds)
            ->exists();

        abort_unless($touchesScope, 403, 'Transfer berada di luar cakupan akses Anda.');
    }
}
