<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchasingService;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchasingController extends Controller
{
    public function __construct(
        private PurchasingService $purchasing,
    ) {}

    // ─── Suppliers ─────────────────────────────────────────────────────────────

    public function indexSuppliers(Request $request): JsonResponse
    {
        $suppliers = Supplier::where('organization_id', Auth::user()->organization_id)
            ->when($request->q, fn ($q) => $q->where(fn ($s) => $s
                ->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($request->q) . '%'])
                ->orWhereRaw('LOWER(code) LIKE ?', ['%' . mb_strtolower($request->q) . '%'])))
            ->when(isset($request->is_active), fn ($q) => $q->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $suppliers]);
    }

    public function storeSupplier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'              => 'required|string|max:50',
            'name'              => 'required|string|max:150',
            'contact_person'    => 'nullable|string|max:150',
            'phone'             => 'nullable|string|max:30',
            'email'             => 'nullable|email',
            'address'           => 'nullable|string',
            'payment_term_days' => 'nullable|integer|min:0|max:365',
            'tax_number'        => 'nullable|string|max:50',
            'is_active'         => 'nullable|boolean',
        ]);

        $exists = Supplier::where('organization_id', Auth::user()->organization_id)
            ->where('code', $validated['code'])->exists();

        if ($exists) {
            return response()->json(['message' => "Kode supplier {$validated['code']} sudah digunakan."], 422);
        }

        $supplier = Supplier::create([
            ...$validated,
            'organization_id' => Auth::user()->organization_id,
            'is_active'       => $validated['is_active'] ?? true,
        ]);

        return response()->json(['data' => $supplier, 'message' => 'Supplier berhasil dibuat.'], 201);
    }

    public function updateSupplier(Request $request, int $id): JsonResponse
    {
        $supplier = Supplier::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'code'              => 'sometimes|required|string|max:50',
            'name'              => 'sometimes|required|string|max:150',
            'contact_person'    => 'nullable|string|max:150',
            'phone'             => 'nullable|string|max:30',
            'email'             => 'nullable|email',
            'address'           => 'nullable|string',
            'payment_term_days' => 'nullable|integer|min:0|max:365',
            'tax_number'        => 'nullable|string|max:50',
            'is_active'         => 'nullable|boolean',
        ]);

        $supplier->update($validated);

        return response()->json(['data' => $supplier->fresh(), 'message' => 'Supplier diperbarui.']);
    }

    public function destroySupplier(int $id): JsonResponse
    {
        $supplier = Supplier::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        if ($supplier->purchaseOrders()->exists()) {
            return response()->json(['message' => 'Supplier masih memiliki riwayat PO. Nonaktifkan saja.'], 422);
        }

        $supplier->delete();

        return response()->json(['message' => 'Supplier dihapus.']);
    }

    // ─── Purchase Orders ───────────────────────────────────────────────────────

    public function indexOrders(Request $request): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $orders = PurchaseOrder::with(['supplier:id,name,code', 'warehouse:id,name', 'creator:id,name', 'approver:id,name'])
            ->where('organization_id', Auth::user()->organization_id)
            ->when($outletIds !== null, fn ($q) => $q->whereIn('outlet_id', $outletIds))
            ->when($request->outlet_id, fn ($q) => $q->where('outlet_id', $request->outlet_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->supplier_id, fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->latest('id')
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function storeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id'              => ['required', $this->orgExists('outlets')],
            'warehouse_id'           => ['required', $this->orgExists('warehouses')],
            'supplier_id'            => ['required', $this->orgExists('suppliers')],
            'expected_delivery_date' => 'nullable|date',
            'notes'                  => 'nullable|string',
            'items'                           => 'required|array|min:1',
            'items.*.product_id'              => ['required', $this->orgExists('products')],
            'items.*.variant_id'              => 'nullable|exists:product_variants,id',
            'items.*.quantity_ordered'        => 'required|numeric|min:0.001',
            'items.*.unit_cost'               => 'required|numeric|min:0',
        ]);

        $this->assertOutletInScope((int) $validated['outlet_id']);
        $this->assertWarehouseInScope((int) $validated['warehouse_id']);

        $outletCode = \App\Models\Outlet::where('organization_id', Auth::user()->organization_id)
            ->findOrFail($validated['outlet_id'])->code ?? 'OUT';

        $po = DB::transaction(function () use ($validated, $outletCode) {
            $subtotal = collect($validated['items'])->sum(fn ($i) => $i['quantity_ordered'] * $i['unit_cost']);

            $po = PurchaseOrder::create([
                'organization_id'        => Auth::user()->organization_id,
                'outlet_id'              => $validated['outlet_id'],
                'warehouse_id'           => $validated['warehouse_id'],
                'supplier_id'            => $validated['supplier_id'],
                'po_number'              => $this->purchasing->generatePoNumber($outletCode),
                'order_date'             => now()->toDateString(),
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'subtotal'               => round($subtotal, 2),
                'total_amount'           => round($subtotal, 2),
                'status'                 => 'DRAFT',
                'notes'                  => $validated['notes'] ?? null,
                'created_by'             => Auth::id(),
            ]);

            foreach ($validated['items'] as $item) {
                $po->items()->create([
                    'product_id'       => $item['product_id'],
                    'variant_id'       => $item['variant_id'] ?? null,
                    'quantity_ordered' => $item['quantity_ordered'],
                    'unit_cost'        => $item['unit_cost'],
                    'total_cost'       => round($item['quantity_ordered'] * $item['unit_cost'], 2),
                ]);
            }

            return $po;
        });

        return response()->json(['data' => $po->load(['items.product', 'supplier']), 'message' => "PO {$po->po_number} dibuat."], 201);
    }

    public function showOrder(int $id): JsonResponse
    {
        $this->findOrder($id);

        $po = PurchaseOrder::with([
            'items.product', 'items.variant', 'supplier', 'warehouse', 'outlet:id,name,code',
            'creator:id,name', 'approver:id,name',
            'goodsReceipts.items.purchaseOrderItem.product',
        ])
            ->where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        return response()->json(['data' => $po]);
    }

    public function submitOrder(int $id): JsonResponse
    {
        $po = $this->findOrder($id);

        return response()->json(['data' => $this->purchasing->submitForApproval($po), 'message' => 'PO diajukan untuk persetujuan.']);
    }

    public function approveOrder(int $id): JsonResponse
    {
        $po = $this->findOrder($id);

        // PRD-16 BRU-17: approver tidak boleh orang yang membuat PO.
        abort_if(
            (int) $po->created_by === (int) Auth::id(),
            403,
            'Anda tidak dapat menyetujui PO yang Anda buat sendiri.',
        );

        return response()->json(['data' => $this->purchasing->approve($po), 'message' => 'PO disetujui.']);
    }

    public function cancelOrder(int $id): JsonResponse
    {
        $po = $this->findOrder($id);

        return response()->json(['data' => $this->purchasing->cancel($po), 'message' => 'PO dibatalkan.']);
    }

    // ─── Goods Receipt ──────────────────────────────────────────────────────────

    public function storeGoodsReceipt(Request $request, int $poId): JsonResponse
    {
        $validated = $request->validate([
            'delivery_order_number'   => 'nullable|string|max:100',
            'notes'                   => 'nullable|string',
            'lines'                              => 'required|array|min:1',
            'lines.*.purchase_order_item_id'     => 'required|exists:purchase_order_items,id',
            'lines.*.quantity_accepted'          => 'required|numeric|min:0',
            'lines.*.quantity_rejected'          => 'nullable|numeric|min:0',
            'lines.*.batch_number'               => 'nullable|string|max:100',
            'lines.*.expiry_date'                => 'nullable|date',
        ]);

        $po = $this->findOrder($poId);

        // Item GR wajib berasal dari PO yang sedang diterima (bukan PO/tenant lain)
        $poItemIds = collect($validated['lines'])->pluck('purchase_order_item_id')->unique();
        $owned = \App\Models\PurchaseOrderItem::whereIn('id', $poItemIds)
            ->where('purchase_order_id', $po->id)->count();
        if ($owned !== $poItemIds->count()) {
            return response()->json(['message' => 'Item penerimaan tidak sesuai dengan PO ini.'], 422);
        }

        $receipt = $this->purchasing->processGoodsReceipt(
            $po,
            $validated['delivery_order_number'] ?? '',
            $validated['lines'],
            $validated['notes'] ?? '',
        );

        return response()->json([
            'data'    => $receipt->load(['items.purchaseOrderItem.product']),
            'message' => "Penerimaan barang {$receipt->grn_number} tercatat. Status PO: {$po->fresh()->status}.",
        ], 201);
    }

    // ─── Purchase Returns ──────────────────────────────────────────────────────

    public function indexReturns(Request $request): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());

        $returns = PurchaseReturn::with([
            'supplier:id,name,code',
            'items.product:id,name',
            'creator:id,name',
            'approver:id,name',
            'goodsReceipt:id,grn_number,delivery_order_number,warehouse_id',
            'goodsReceipt.purchaseOrder:id,po_number,outlet_id',
            'goodsReceipt.purchaseOrder.outlet:id,name',
        ])
            ->where('organization_id', Auth::user()->organization_id)
            // Retur tidak menyimpan outlet; cakupannya diturunkan dari PO asal GR.
            ->when($outletIds !== null, fn ($q) => $q->whereHas(
                'goodsReceipt.purchaseOrder',
                fn ($po) => $po->whereIn('outlet_id', $outletIds),
            ))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->get();

        // Ambang approval ikut dikirim agar UI bisa memperingatkan sebelum submit.
        return response()->json([
            'data' => $returns,
            'meta' => [
                'approval_threshold' => (float) config('purchasing.return_approval_threshold', 1_000_000),
            ],
        ]);
    }

    public function storeReturn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id'        => ['required', $this->orgExists('suppliers')],
            // FR-PUR-06: retur wajib merujuk surat jalan — dasar validasi qty diterima.
            'goods_receipt_id'   => 'required|exists:goods_receipts,id',
            'reason'             => 'nullable|string',
            'lines'                   => 'required|array|min:1',
            'lines.*.product_id'      => ['required', $this->orgExists('products')],
            'lines.*.variant_id'      => 'nullable|exists:product_variants,id',
            'lines.*.quantity'        => 'required|numeric|min:0.001',
            'lines.*.unit_cost'       => 'required|numeric|min:0',
        ]);

        $outletIds = RoleScope::readableOutletIds(Auth::user());

        // goods_receipt_id (tanpa kolom organization_id) wajib milik PO organisasi ini
        $receipt = \App\Models\GoodsReceipt::with('purchaseOrder:id,organization_id,outlet_id')
            ->where('id', $validated['goods_receipt_id'])
            ->whereHas('purchaseOrder', fn ($po) => $po->where('organization_id', Auth::user()->organization_id))
            ->first();

        if (! $receipt) {
            return response()->json(['message' => 'Surat jalan tidak valid.'], 422);
        }

        abort_if(
            $outletIds !== null && ! in_array((int) $receipt->purchaseOrder->outlet_id, $outletIds, true),
            403,
            'Surat jalan berada di luar cakupan akses Anda.',
        );

        $return = $this->purchasing->createPurchaseReturn(
            Auth::user()->organization_id,
            $validated['supplier_id'],
            $validated['goods_receipt_id'],
            $validated['lines'],
            $validated['reason'] ?? '',
        );

        return response()->json(['data' => $return, 'message' => "Retur {$return->return_number} dibuat."], 201);
    }

    public function updateReturnStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:SHIPPED,REFUNDED,REJECTED',
        ]);

        $return = PurchaseReturn::with('goodsReceipt.purchaseOrder:id,outlet_id')
            ->where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        $outletIds = RoleScope::readableOutletIds(Auth::user());
        if ($outletIds !== null) {
            $outletId = $return->goodsReceipt?->purchaseOrder?->outlet_id;

            abort_unless(
                $outletId !== null && in_array((int) $outletId, $outletIds, true),
                403,
                'Retur berada di luar cakupan akses Anda.',
            );
        }

        // Transisi status + approval (bila nilai retur melewati ambang policy)
        // + pemulihan stok saat retur ditolak pemasok.
        $return = $this->purchasing->updateReturnStatus($return, $validated['status'], Auth::user());

        return response()->json(['data' => $return, 'message' => "Status retur: {$return->status}."]);
    }

    // ─── Scope Helpers ─────────────────────────────────────────────────────────

    /**
     * Daftar surat jalan (goods receipt) yang bisa dijadikan dasar retur —
     * FR-PUR-06 mewajibkan retur merujuk purchase/receiving.
     */
    public function indexGoodsReceipts(Request $request): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());
        $orgId     = Auth::user()->organization_id;

        $receipts = GoodsReceipt::with([
            'purchaseOrder:id,po_number,supplier_id,outlet_id,warehouse_id',
            'purchaseOrder.supplier:id,name,code',
            'purchaseOrder.outlet:id,name',
            'warehouse:id,name',
        ])
            ->where('status', 'ACCEPTED')
            ->whereHas('purchaseOrder', function ($po) use ($orgId, $outletIds) {
                $po->where('organization_id', $orgId);

                if ($outletIds !== null) {
                    $po->whereIn('outlet_id', $outletIds);
                }
            })
            ->when($request->q, fn ($q) => $q->where(fn ($s) => $s
                ->whereRaw('LOWER(grn_number) LIKE ?', ['%' . mb_strtolower($request->q) . '%'])
                ->orWhereRaw('LOWER(delivery_order_number) LIKE ?', ['%' . mb_strtolower($request->q) . '%'])))
            ->latest('id')
            ->get();

        return response()->json(['data' => $receipts]);
    }

    /**
     * Rincian surat jalan beserta sisa kuantitas yang masih boleh diretur.
     * Sisa = diterima − yang sudah diretur (retur REJECTED dibebaskan lagi).
     */
    public function returnableLines(int $id): JsonResponse
    {
        $outletIds = RoleScope::readableOutletIds(Auth::user());
        $orgId     = Auth::user()->organization_id;

        $receipt = GoodsReceipt::with([
            'purchaseOrder:id,po_number,supplier_id,outlet_id',
            'purchaseOrder.supplier:id,name,code',
            'warehouse:id,name',
            'items.purchaseOrderItem.product:id,name,sku,unit',
            'items.purchaseOrderItem.variant:id,name',
        ])
            ->where('status', 'ACCEPTED')
            ->whereHas('purchaseOrder', function ($po) use ($orgId, $outletIds) {
                $po->where('organization_id', $orgId);

                if ($outletIds !== null) {
                    $po->whereIn('outlet_id', $outletIds);
                }
            })
            ->findOrFail($id);

        $returned = PurchaseReturnItem::whereHas('purchaseReturn', fn ($q) => $q
            ->where('goods_receipt_id', $receipt->id)
            ->where('status', '!=', 'REJECTED'))
            ->selectRaw('product_id, variant_id, SUM(quantity) as total_quantity')
            ->groupBy('product_id', 'variant_id')
            ->get()
            ->keyBy(fn ($row) => $row->product_id . ':' . ($row->variant_id ?? 0));

        $lines = $receipt->items
            ->groupBy(fn ($item) => $item->purchaseOrderItem->product_id
                . ':' . ($item->purchaseOrderItem->variant_id ?? 0))
            ->map(function ($rows) use ($returned) {
                $poItem = $rows->first()->purchaseOrderItem;
                $key    = $poItem->product_id . ':' . ($poItem->variant_id ?? 0);

                $accepted  = (float) $rows->sum('quantity_accepted');
                $returnedQty = (float) ($returned[$key]->total_quantity ?? 0);

                return [
                    'product_id'          => $poItem->product_id,
                    'variant_id'          => $poItem->variant_id,
                    'product_name'        => $poItem->product?->name,
                    'variant_name'        => $poItem->variant?->name,
                    'unit'                => $poItem->product?->unit,
                    'quantity_accepted'   => $accepted,
                    'quantity_returned'   => $returnedQty,
                    'quantity_returnable' => max(0, $accepted - $returnedQty),
                    'unit_cost'           => (float) $poItem->unit_cost,
                ];
            })
            ->values();

        return response()->json([
            'data' => [
                'goods_receipt' => [
                    'id'                    => $receipt->id,
                    'grn_number'            => $receipt->grn_number,
                    'delivery_order_number' => $receipt->delivery_order_number,
                    'received_date'         => $receipt->received_date?->toDateString(),
                    'warehouse'             => $receipt->warehouse?->name,
                    'po_number'             => $receipt->purchaseOrder?->po_number,
                    'supplier'              => $receipt->purchaseOrder?->supplier,
                ],
                'lines' => $lines,
            ],
        ]);
    }

    /** PO harus berada di outlet yang boleh diakses aktor (PRD-14 FR-PUR-10). */
    private function findOrder(int $id): PurchaseOrder
    {
        $po = PurchaseOrder::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        $this->assertOutletInScope((int) $po->outlet_id);

        return $po;
    }

    private function assertOutletInScope(int $outletId): void
    {
        $ids = RoleScope::readableOutletIds(Auth::user());

        abort_if(
            $ids !== null && ! in_array($outletId, $ids, true),
            403,
            'Outlet berada di luar cakupan akses Anda.',
        );
    }

    private function assertWarehouseInScope(int $warehouseId): void
    {
        $outletId = Warehouse::whereKey($warehouseId)->value('outlet_id');

        abort_unless(
            RoleScope::canAccessWarehouse(Auth::user(), $outletId === null ? null : (int) $outletId),
            403,
            'Gudang berada di luar cakupan akses Anda.',
        );
    }
}
