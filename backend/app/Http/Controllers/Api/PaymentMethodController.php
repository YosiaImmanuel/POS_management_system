<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Kelola metode pembayaran organisasi (PRD-07).
 * Konfigurasi dilakukan oleh SUPERADMIN_HQ / FINANCE_HEAD via permission
 * `payment-method:manage` — prinsip centralized governance (PRD-02).
 *
 * Tipe metode adalah enum tertutup sesuai Payment Method State PRD-07:
 * Cash, QRIS, Card, E-wallet, Bank Transfer, Voucher, Gift Card.
 * Nama hanya label tampilan; perilaku (is_cash, trace number) diturunkan dari tipe.
 */
class PaymentMethodController extends Controller
{
    /** Perilaku default per tipe mengikuti PRD-07. */
    private const TYPE_BEHAVIOR = [
        'CASH'          => ['is_cash' => true,  'requires_trace_number' => false],
        'QRIS'          => ['is_cash' => false, 'requires_trace_number' => false],
        'CARD'          => ['is_cash' => false, 'requires_trace_number' => true],
        'EWALLET'       => ['is_cash' => false, 'requires_trace_number' => false],
        'BANK_TRANSFER' => ['is_cash' => false, 'requires_trace_number' => true],
        'VOUCHER'       => ['is_cash' => false, 'requires_trace_number' => true],
        'GIFT_CARD'     => ['is_cash' => false, 'requires_trace_number' => true],
    ];

    public function index(): JsonResponse
    {
        $methods = PaymentMethod::where('organization_id', Auth::user()->organization_id)
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'payment_methods' => $methods,
                'available_types' => collect(self::TYPE_BEHAVIOR)
                    ->map(fn (array $behavior, string $type) => [
                        'type' => $type,
                        'is_cash' => $behavior['is_cash'],
                        'requires_trace_number' => $behavior['requires_trace_number'],
                    ])
                    ->values(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $orgId = Auth::user()->organization_id;

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(self::TYPE_BEHAVIOR))],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $behavior = self::TYPE_BEHAVIOR[$validated['type']];

        // Satu tipe hanya boleh dikonfigurasi sekali per organisasi (PRD-07 enum tertutup).
        $exists = PaymentMethod::where('organization_id', $orgId)
            ->where('type', $validated['type'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => "Metode tipe {$validated['type']} sudah dikonfigurasi untuk organisasi ini.",
                'error_code' => 'PAYMENT_METHOD_TYPE_EXISTS',
            ], 422);
        }

        $method = PaymentMethod::create([
            'organization_id' => $orgId,
            'name' => $validated['name'],
            // Kode teknis dipetakan 1:1 dari tipe (CASH → CASH, dst).
            'code' => $validated['type'],
            'type' => $validated['type'],
            'is_cash' => $behavior['is_cash'],
            'requires_trace_number' => $behavior['requires_trace_number'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Metode pembayaran berhasil ditambahkan.',
            'data' => $method,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $method = PaymentMethod::where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        $validated = $request->validate([
            // Tipe tidak boleh diubah — hapus lalu buat ulang bila memang diperlukan.
            'name' => ['sometimes', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $method->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Metode pembayaran berhasil diperbarui.',
            'data' => $method->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $method = PaymentMethod::where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        $used = Payment::where('payment_method_id', $method->id)->exists();

        if ($used) {
            // Sudah pernah dipakai transaksi: jangan hapus, cukup nonaktifkan (integritas data PRD-07).
            $method->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'message' => 'Metode sudah pernah dipakai transaksi, sehingga dinonaktifkan alih-alih dihapus.',
                'data' => $method->fresh(),
                'deactivated_instead_of_deleted' => true,
            ]);
        }

        $method->delete();

        return response()->json([
            'success' => true,
            'message' => 'Metode pembayaran berhasil dihapus.',
        ]);
    }
}
