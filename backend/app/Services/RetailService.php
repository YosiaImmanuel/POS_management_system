<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductSerial;
use App\Models\Shift;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RetailService
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    // ─── Scale Barcode Parser (EAN-13 timbangan) ────────────────────────────────

    /**
     * Parse barcode timbangan EAN-13 format 20XXXXXWWWWWC.
     * 20 = prefix barang timbang, XXXXX = kode item (5 digit), WWWWW = berat gram (5 digit), C = check digit.
     * Kembalikan null bila bukan barcode timbangan.
     *
     * @return array{item_code: string, weight_kg: float}|null
     */
    public static function parseScaleBarcode(string $barcode): ?array
    {
        $barcode = trim($barcode);

        if (strlen($barcode) !== 13 || !ctype_digit($barcode) || !str_starts_with($barcode, '20')) {
            return null;
        }

        $itemCode = substr($barcode, 2, 5);
        $weightGram = (int) substr($barcode, 7, 5);

        return [
            'item_code' => $itemCode,
            'weight_kg' => $weightGram / 1000,
        ];
    }

    /**
     * Resolve barcode (biasa atau timbangan) menjadi [product, quantity].
     * Produk timbangan dicocokkan dari kolom barcode yang berisi kode item 5 digit.
     */
    public function resolveBarcode(string $barcode): array
    {
        $scale = self::parseScaleBarcode($barcode);

        if ($scale) {
            $product = Product::where('barcode', $scale['item_code'])
                ->orWhere('barcode', 'like', "%{$scale['item_code']}")
                ->first();

            if ($product) {
                return ['product' => $product, 'quantity' => max(0.001, $scale['weight_kg'])];
            }
        }

        $product = Product::where('barcode', $barcode)->first();

        return ['product' => $product, 'quantity' => 1];
    }

    // ─── Retur Pelanggan ────────────────────────────────────────────────────────

    /**
     * Verifikasi keabsahan struk untuk retur:
     * - struk milik outlet retur (bukan outlet lain dalam organisasi)
     * - order COMPLETED
     * - tanggal transaksi dalam batas retur hari
     * - daftar item beserta sisa kuantitas yang dapat diretur
     */
    public function lookupReceipt(string $orderNumber, int $outletId): array
    {
        $order = Order::with(['items.product', 'items.variant', 'customer', 'payments'])
            ->where('outlet_id', $outletId)
            ->where('order_number', $orderNumber)
            ->where('status', 'COMPLETED')
            ->first();

        if (!$order) {
            throw ValidationException::withMessages([
                'order_number' => 'Struk tidak ditemukan di outlet ini atau bukan transaksi lunas.',
            ]);
        }

        $returnWindowDays = $this->returnWindowDays($order->organization_id);
        $transactionDate  = $order->transaction_time ?? $order->created_at;

        if ($transactionDate->diffInDays(now()) > $returnWindowDays) {
            throw ValidationException::withMessages([
                'order_number' => "Batas retur {$returnWindowDays} hari sudah terlewat (transaksi {$transactionDate->format('d M Y')}).",
            ]);
        }

        $items = $order->items->map(function (OrderItem $item) {
            $returned = (float) OrderReturnItem::where('original_order_item_id', $item->id)->sum('quantity');

            return [
                'order_item_id'     => $item->id,
                'product_id'        => $item->product_id,
                'variant_id'        => $item->variant_id,
                'product_name'      => $item->product?->name,
                'variant_name'      => $item->variant?->variant_name,
                'quantity_sold'     => (float) $item->quantity,
                'unit_price'        => (float) $item->unit_price,
                'quantity_returnable' => max(0, (float) $item->quantity - $returned),
            ];
        })->filter(fn ($i) => $i['quantity_returnable'] > 0)->values();

        return [
            'order' => [
                'id'            => $order->id,
                'order_number'  => $order->order_number,
                'outlet_id'     => $order->outlet_id,
                'customer'      => $order->customer?->only(['id', 'name', 'phone']),
                'transaction_time' => $transactionDate->toIso8601String(),
            ],
            'return_window_days' => $returnWindowDays,
            'items'              => $items,
        ];
    }

    /**
     * Proses retur / tukar barang:
     * - REFUND_CASH  : kas shift outlet retur berkurang + stok kembali (bila kondisi GOOD)
     * - EXCHANGE     : stok item retur kembali, tidak ada pengembalian dana
     * - REFUND_VOUCHER : hanya pencatatan (voucher engine ada di Fase 3)
     *
     * Retur lintas outlet: stok masuk ke outlet tempat retur dilakukan.
     *
     * @param array $lines Setiap baris: [original_order_item_id, quantity, condition]
     */
    public function createReturn(
        string $orderNumber,
        int $returnOutletId,
        string $returnType,
        array $lines,
        string $reason = '',
        ?int $supervisorId = null
    ): OrderReturn {
        if (!in_array($returnType, ['REFUND_CASH', 'REFUND_VOUCHER', 'EXCHANGE'])) {
            throw ValidationException::withMessages(['return_type' => 'Tipe retur tidak valid.']);
        }

        // Struk harus milik outlet retur: mencegah retur lintas outlet yang akan
        // memulihkan stok ke gudang yang salah.
        $order = Order::with('items')->where('order_number', $orderNumber)
            ->where('outlet_id', $returnOutletId)
            ->where('status', 'COMPLETED')
            ->first();

        if (! $order) {
            throw ValidationException::withMessages([
                'receipt_no' => 'Struk tidak ditemukan di outlet ini atau bukan transaksi lunas.',
            ]);
        }

        $outlet = \App\Models\Outlet::findOrFail($returnOutletId);

        // Dana yang masih boleh dikembalikan lewat retur: pembayaran bersih
        // dikurangi refund POS dan retur tunai sebelumnya. Mencegah kas keluar
        // dua kali untuk transaksi yang sama (refund dulu, lalu retur).
        $netPaid = (float) $order->payments()->sum('amount_paid') - (float) $order->payments()->sum('change_returned');
        $cashRefundedViaPos = (float) $order->payments()->sum('refunded_amount');
        $cashReturnedBefore = (float) OrderReturn::where('original_order_id', $order->id)
            ->where('return_type', 'REFUND_CASH')
            ->sum('total_refund_amount');
        $remainingCash = max(0, $netPaid - $cashRefundedViaPos - $cashReturnedBefore);

        return DB::transaction(function () use ($order, $outlet, $returnOutletId, $returnType, $lines, $reason, $supervisorId, $remainingCash) {
            $orderItemIds = collect($lines)->pluck('original_order_item_id');
            $orderItems   = OrderItem::whereIn('id', $orderItemIds)->where('order_id', $order->id)->get()->keyBy('id');

            if ($orderItems->isEmpty()) {
                throw ValidationException::withMessages(['lines' => 'Item retur tidak sesuai dengan struk.']);
            }

            $return = OrderReturn::create([
                'organization_id'   => $order->organization_id,
                'original_order_id' => $order->id,
                'return_number'     => $this->generateReturnNumber(),
                'outlet_id'         => $returnOutletId,
                'customer_id'       => $order->customer_id,
                'return_type'       => $returnType,
                'total_refund_amount' => 0,
                'reason'            => $reason ?: null,
                'approved_by'       => $supervisorId,
                'created_by'        => Auth::id(),
            ]);

            $warehouse = Warehouse::resolveForOutlet($returnOutletId);
            $needsRestock = collect($lines)
                ->contains(fn ($line) => ($line['condition'] ?? 'GOOD_RETURN_TO_STOCK') === 'GOOD_RETURN_TO_STOCK');

            if (! $warehouse && $needsRestock) {
                throw ValidationException::withMessages([
                    'warehouse' => 'Outlet ini belum memiliki gudang aktif. Retur barang layak jual tidak dapat memulihkan stok.',
                ]);
            }

            $totalRefund = 0;

            foreach ($lines as $line) {
                $item = $orderItems->get($line['original_order_item_id']);
                if (!$item) {
                    continue;
                }

                $qty = (float) $line['quantity'];
                if ($qty <= 0) {
                    continue;
                }

                $alreadyReturned = (float) OrderReturnItem::where('original_order_item_id', $item->id)->sum('quantity');
                $returnable = (float) $item->quantity - $alreadyReturned;

                if ($qty - $returnable > 0.0001) {
                    throw ValidationException::withMessages([
                        'lines' => "Item #{$item->id} hanya dapat diretur {$returnable} lagi.",
                    ]);
                }

                $condition = $line['condition'] ?? 'GOOD_RETURN_TO_STOCK';

                $return->items()->create([
                    'original_order_item_id' => $item->id,
                    'product_id'             => $item->product_id,
                    'variant_id'             => $item->variant_id,
                    'quantity'               => $qty,
                    'refund_price'           => (float) $item->unit_price,
                    'condition'              => $condition,
                ]);

                $totalRefund += $qty * (float) $item->unit_price;

                // Stok kembali ke outlet retur (bila barang masih layak jual)
                if ($warehouse && $condition === 'GOOD_RETURN_TO_STOCK') {
                    $this->inventory->mutateStock(
                        warehouseId:    $warehouse->id,
                        productId:      $item->product_id,
                        variantId:      $item->variant_id,
                        type:           'RETURN',
                        quantityChange: $qty,
                        costPerUnit:    (float) ($item->cost_price ?? 0),
                        notes:          "Retur {$return->return_number} (struk {$order->order_number})",
                        referenceType:  'App\\Models\\OrderReturn',
                        referenceId:    $return->id,
                    );

                    // Serial: kembalikan status jadi RETURNED bila produk berserial
                    ProductSerial::where('order_item_id', $item->id)
                        ->update(['status' => 'RETURNED']);
                }
            }

            if ($returnType === 'REFUND_CASH' && $totalRefund - $remainingCash > 0.009) {
                throw ValidationException::withMessages([
                    'lines' => 'Nilai retur melebihi dana yang belum dikembalikan (sisa: '
                        . number_format($remainingCash, 0, ',', '.') . ').',
                ]);
            }

            $return->update(['total_refund_amount' => round($totalRefund, 2)]);

            // REFUND_CASH: kas shift outlet retur berkurang
            if ($returnType === 'REFUND_CASH' && $totalRefund > 0) {
                $shift = Shift::where('outlet_id', $returnOutletId)->where('status', 'OPEN')->latest('id')->first();
                $shift?->decrement('expected_ending_cash', round($totalRefund, 2));
            }

            // Audit trail (FRD-16 core)
            ApprovalRequest::create([
                'organization_id' => $order->organization_id,
                'outlet_id'       => $returnOutletId,
                'action_type'     => 'REFUND',
                'reference_id'    => $return->id,
                'requested_by'    => Auth::id(),
                'approved_by'     => $supervisorId ?? Auth::id(),
                'status'          => 'APPROVED',
                'reason'          => "Retur {$return->return_number} ({$returnType}): " . ($reason ?: '-'),
            ]);

            return $return->fresh(['items.product', 'originalOrder', 'outlet']);
        });
    }

    private function generateReturnNumber(): string
    {
        $date   = now()->format('Ymd');
        $prefix = "RET-{$date}";

        $latest = OrderReturn::where('return_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('return_number');

        $sequence = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Batas retur hari dari setting outlet pertama organisasi (default 7 hari).
     */
    private function returnWindowDays(int $organizationId): int
    {
        $outletIds = \App\Models\Outlet::where('organization_id', $organizationId)->pluck('id');
        $setting   = \App\Models\OutletSetting::whereIn('outlet_id', $outletIds)
            ->where('setting_key', 'return_window_days')
            ->first();

        return max(1, (int) data_get($setting?->setting_value, 'value', 7));
    }

    // ─── Serial Number ──────────────────────────────────────────────────────────

    /**
     * Verifikasi keaslian/status serial saat penjualan barang elektronik.
     */
    public function verifySerial(string $serialNumber): array
    {
        // whereHas('warehouse') memberlakukan OrganizationScope pada Warehouse,
        // sehingga serial milik organisasi lain dianggap tidak terdaftar.
        $serial = ProductSerial::with(['product', 'warehouse'])
            ->where('serial_number', $serialNumber)
            ->whereHas('warehouse')
            ->first();

        if (!$serial) {
            return ['valid' => false, 'message' => 'Serial number tidak terdaftar.'];
        }

        return [
            'valid'    => true,
            'serial'   => $serial,
            'status'   => $serial->status,
            'in_stock' => $serial->status === 'IN_STOCK',
            'message'  => $serial->status === 'IN_STOCK'
                ? 'Serial valid dan tersedia di gudang.'
                : "Serial berstatus {$serial->status}.",
        ];
    }
}
