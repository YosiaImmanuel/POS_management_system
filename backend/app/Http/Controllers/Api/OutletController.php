<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigurationTemplate;
use App\Models\Device;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\OutletSetting;
use App\Models\Product;
use App\Models\Register;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// OverrideController dipakai untuk guard policy (PRD-02 BR-HQ-07/08).

class OutletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Outlet::with(['brand', 'region', 'warehouses', 'registers'])
            ->where('organization_id', $user->organization_id);

        // Role org-wide (HQ, brand, finance, auditor) melihat seluruh outlet organisasi.
        // Regional Manager melihat seluruh outlet di regionnya; role outlet-scoped
        // hanya melihat outlet yang di-assign (BR-HQ-12).
        if (! RoleScope::isOrgWide($user)) {
            if (RoleScope::isBrandScoped($user)) {
                $query->whereIn('brand_id', RoleScope::manageableBrandIds($user));
            } elseif (RoleScope::isRegionScoped($user)) {
                $query->whereIn('region_id', RoleScope::manageableRegionIds($user));
            } else {
                $query->whereIn('id', $user->outlets->pluck('id')->toArray());
            }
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
            'region_id' => ['required', $this->orgExists('regions')],
            'configuration_template_id' => ['nullable', $this->orgExists('configuration_templates')],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'size:3'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'in:DRAFT,ACTIVE,INACTIVE,SUSPENDED'],
            'operating_hours' => ['nullable', 'array'],
        ]);

        // Apply Template (PRD-02 BR-HQ-04): salin nilai config dari template
        // sebagai default outlet. Field eksplisit dari request tetap menang.
        $template = null;
        if (! empty($validated['configuration_template_id'])) {
            $template = ConfigurationTemplate::where('organization_id', $request->user()->organization_id)
                ->findOrFail($validated['configuration_template_id']);

            $cfg = $template->config ?? [];

            // Hanya field yang tidak diisi request yang diambil dari template.
            // Null dibuang agar default kolom database tetap berlaku saat
            // template hanya berisi business_type.
            foreach (['timezone', 'currency', 'tax_rate', 'service_charge_rate', 'operating_hours'] as $key) {
                if (($validated[$key] ?? null) === null) {
                    unset($validated[$key]);

                    if (($cfg[$key] ?? null) !== null) {
                        $validated[$key] = $cfg[$key];
                    }
                }
            }
        }

        $outlet = Outlet::create([
            ...$validated,
            'organization_id' => $request->user()->organization_id,
            // PRD-02: outlet baru berstatus DRAFT sampai operator mengaktifkan.
            'status' => $validated['status'] ?? 'DRAFT',
        ]);

        // Auto-provision: outlet langsung siap pakai untuk transaksi POS.
        // 1) Daftarkan seluruh produk aktif ke outlet (ikut harga master)
        // 2) Buat Register kasir pertama + Device demo terdaftar (status ACTIVE)
        $provisioning = DB::transaction(function () use ($outlet) {
            // Outlet retail tidak mewarisi seluruh katalog F&B. Produk ditautkan
            // manual lewat ketersediaan per outlet (PRD-04), sesuai konsep toko.
            $products = $outlet->business_type === 'RETAIL'
                ? collect()
                : Product::where('organization_id', $outlet->organization_id)
                    ->where('is_active', true)
                    // Katalog bersama (brand_id NULL) + katalog brand outlet ini.
                    ->where(fn ($q) => $q->whereNull('brand_id')->orWhere('brand_id', $outlet->brand_id))
                    ->get(['id']);

            foreach ($products as $product) {
                OutletProduct::firstOrCreate(
                    ['outlet_id' => $outlet->id, 'product_id' => $product->id],
                    ['is_available' => true, 'is_featured' => false]
                );
            }

            // Default kebijakan stok: transaksi ditolak bila membuat stok minus.
            OutletSetting::updateOrCreate(
                ['outlet_id' => $outlet->id, 'setting_key' => 'prevent_negative_stock'],
                ['setting_value' => ['value' => true]]
            );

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
            'data' => array_merge($outlet->load(['brand', 'region', 'configurationTemplate'])->toArray(), [
                'provisioning' => $provisioning,
                'template_applied' => $template?->code,
            ]),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $outlet = Outlet::with(['brand', 'region', 'warehouses', 'registers.devices', 'settings'])
            ->where('organization_id', $user->organization_id)
            ->findOrFail($id);

        // Jangan hanya mengandalkan daftar: akses langsung per ID juga dibatasi
        // untuk role region/outlet-scoped (BR-HQ-12).
        if ((RoleScope::isBrandScoped($user) || RoleScope::isRegionScoped($user) || RoleScope::isOutletScoped($user))
            && ! $user->canAccessOutlet($outlet->id)) {
            abort(403, 'Anda tidak berwenang melihat outlet ini.');
        }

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
            'region_id' => ['sometimes', 'required', $this->orgExists('regions')],
            'configuration_template_id' => ['nullable', $this->orgExists('configuration_templates')],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'in:DRAFT,ACTIVE,INACTIVE,SUSPENDED'],
            'operating_hours' => ['nullable', 'array'],
        ]);

        // ── PRD-02 BR-HQ-07/08: Override Policy Guard ──────────────────────────
        // Hanya SUPERADMIN_HQ (HQ) yang bebas mengubah konfigurasi terkunci.
        // User non-HQ harus lolos policy override sebelum mengubah key berikut.
        $user = $request->user();
        if (! $user->hasRole('SUPERADMIN_HQ')) {
            $guardedKeys = ['tax_rate', 'service_charge_rate', 'operating_hours'];
            foreach ($guardedKeys as $key) {
                if (array_key_exists($key, $validated)) {
                    $check = OverrideController::checkAllowed($outlet->organization_id, $key);
                    if (! $check['allowed']) {
                        return response()->json([
                            'success' => false,
                            'message' => $check['message'],
                        ], 403);
                    }
                }
            }
        }

        // Catat nilai pusat sebelum diubah (untuk log override).
        $centralBefore = [];
        if (! $user->hasRole('SUPERADMIN_HQ')) {
            foreach (['tax_rate', 'service_charge_rate'] as $key) {
                if (array_key_exists($key, $validated)) {
                    $centralBefore[$key] = $outlet->{$key};
                }
            }
        }

        $outlet->update($validated);

        // Catat override bila user non-HQ mengubah key terkait.
        if (! $user->hasRole('SUPERADMIN_HQ')) {
            foreach ($centralBefore as $key => $central) {
                OverrideController::record(
                    $outlet->organization_id,
                    $outlet->id,
                    $key,
                    $central,
                    $validated[$key],
                    $user->id,
                );
            }
            if (array_key_exists('operating_hours', $validated)) {
                OverrideController::record(
                    $outlet->organization_id,
                    $outlet->id,
                    'operating_hours',
                    null,
                    $validated['operating_hours'],
                    $user->id,
                );
            }
        }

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

        // ── PRD-02 BR-HQ-07/08: Override Policy Guard untuk settings ──────────
        $user = $request->user();
        if (! $user->hasRole('SUPERADMIN_HQ')) {
            foreach ($validated['settings'] as $item) {
                if (in_array($item['key'], ['tax_rate', 'service_charge_rate'], true)) {
                    $check = OverrideController::checkAllowed($outlet->organization_id, $item['key']);
                    if (! $check['allowed']) {
                        return response()->json([
                            'success' => false,
                            'message' => $check['message'],
                        ], 403);
                    }
                }
            }
        }

        // Catat nilai pusat sebelum diubah (untuk log override).
        $centralBefore = [];
        if (! $user->hasRole('SUPERADMIN_HQ')) {
            $existing = OutletSetting::where('outlet_id', $outlet->id)->get()->keyBy('setting_key');
            foreach ($validated['settings'] as $item) {
                if (in_array($item['key'], ['tax_rate', 'service_charge_rate'], true)) {
                    $centralBefore[$item['key']] = $existing->has($item['key'])
                        ? data_get($existing->get($item['key'])->setting_value, 'value')
                        : $outlet->{$item['key']};
                }
            }
        }

        foreach ($validated['settings'] as $item) {
            OutletSetting::updateOrCreate(
                ['outlet_id' => $outlet->id, 'setting_key' => $item['key']],
                ['setting_value' => $item['value']]
            );
        }

        if (! $user->hasRole('SUPERADMIN_HQ')) {
            foreach ($validated['settings'] as $item) {
                if (isset($centralBefore[$item['key']])) {
                    OverrideController::record(
                        $outlet->organization_id,
                        $outlet->id,
                        $item['key'],
                        $centralBefore[$item['key']],
                        data_get($item['value'], 'value', $item['value']),
                        $user->id,
                    );
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan outlet berhasil disimpan.',
            'data' => $outlet->settings()->get(),
        ]);
    }
}
