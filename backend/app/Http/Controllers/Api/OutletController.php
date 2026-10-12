<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\OutletSetting;
use App\Models\Product;
use App\Models\Register;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OutletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Outlet::with(['brand', 'region', 'warehouses', 'registers'])
            ->where('organization_id', $user->organization_id);

        // Jika bukan superadmin, batasi outlet sesuai assigned scopes
        if (! $user->hasRole('SUPERADMIN_HQ')) {
            $allowedOutletIds = $user->outlets->pluck('id')->toArray();
            $query->whereIn('id', $allowedOutletIds);
        }

        if ($request->has('brand_id')) {
            $query->where('brand_id', $request->input('brand_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $outlets = $query->get();

        return response()->json([
            'success' => true,
            'data' => $outlets,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brand_id' => ['required', $this->orgExists('brands')],
            'region_id' => ['nullable', $this->orgExists('regions')],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'size:3'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'operating_hours' => ['nullable', 'array'],
        ]);

        $outlet = Outlet::create([
            ...$validated,
            'organization_id' => $request->user()->organization_id,
        ]);

        // Auto-provision: outlet langsung siap pakai untuk transaksi POS.
        // 1) Daftarkan seluruh produk aktif ke outlet (ikut harga master)
        // 2) Buat Register kasir pertama + Device demo terdaftar (status ACTIVE)
        $provisioning = DB::transaction(function () use ($outlet) {
            $products = Product::where('organization_id', $outlet->organization_id)
                ->where('is_active', true)
                ->get(['id']);

            foreach ($products as $product) {
                OutletProduct::firstOrCreate(
                    ['outlet_id' => $outlet->id, 'product_id' => $product->id],
                    ['is_available' => true, 'is_featured' => false]
                );
            }

            $register = Register::firstOrCreate(
                ['outlet_id' => $outlet->id, 'register_number' => 'REG-01'],
                ['name' => 'Kasir Utama 1', 'is_active' => true]
            );

            $device = Device::firstOrCreate(
                ['device_uid' => 'DEV-' . strtoupper($outlet->code) . '-001'],
                [
                    'outlet_id'           => $outlet->id,
                    'register_id'         => $register->id,
                    'device_name'         => 'Terminal POS ' . $outlet->name,
                    'platform'            => 'WEB',
                    'app_version'         => '1.0.0',
                    'status'              => 'ACTIVE',
                    'last_heartbeat_at'   => now(),
                    'ip_address'          => '127.0.0.1',
                ]
            );

            return ['products_registered' => $products->count(), 'register' => $register, 'device_uid' => $device->device_uid];
        });

        return response()->json([
            'success' => true,
            'message' => 'Outlet berhasil dibuat.',
            'data' => array_merge($outlet->load(['brand', 'region'])->toArray(), [
                'provisioning' => $provisioning,
            ]),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $outlet = Outlet::with(['brand', 'region', 'warehouses', 'registers.devices', 'settings'])
            ->where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $outlet,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $outlet = Outlet::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'brand_id' => ['sometimes', 'required', $this->orgExists('brands')],
            'region_id' => ['nullable', $this->orgExists('regions')],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'operating_hours' => ['nullable', 'array'],
        ]);

        $outlet->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Outlet berhasil diperbarui.',
            'data' => $outlet->load(['brand', 'region']),
        ]);
    }

    public function updateSettings(Request $request, int $id): JsonResponse
    {
        $outlet = Outlet::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.key' => ['required', 'string'],
            'settings.*.value' => ['required'],
        ]);

        foreach ($validated['settings'] as $item) {
            OutletSetting::updateOrCreate(
                ['outlet_id' => $outlet->id, 'setting_key' => $item['key']],
                ['setting_value' => $item['value']]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan outlet berhasil disimpan.',
            'data' => $outlet->settings()->get(),
        ]);
    }
}
