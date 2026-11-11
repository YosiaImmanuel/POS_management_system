<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\Region;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\TenantOnboardingService;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    public function __construct(private TenantOnboardingService $onboarding)
    {
    }

    /**
     * Create organisasi baru (fitur tambahan, di luar PRD-02).
     * Hanya SUPERADMIN_HQ (guard permission org:create) — route diproteksi CheckUserPermission.
     * Pakai TenantOnboardingService yang sama dengan panel platform agar konsisten.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/',
                Rule::unique('organizations', 'code'),
            ],
            'tax_id' => ['nullable', 'string', 'max:100'],

            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')],
            'admin_password' => ['nullable', Password::min(8)],
            'admin_pin' => ['nullable', 'digits:6'],
        ], [
            'code.regex' => 'Kode organisasi hanya boleh huruf kapital dan angka (contoh: GEN).',
            'code.unique' => 'Kode organisasi sudah dipakai.',
            'admin_email.unique' => 'Email sudah terdaftar sebagai pengguna.',
            'admin_pin.digits' => 'PIN harus tepat 6 digit angka.',
        ]);

        $result = $this->onboarding->onboardTenant(
            orgData: [
                'name' => $validated['name'],
                'code' => $validated['code'],
                'tax_id' => $validated['tax_id'] ?? null,
            ],
            adminData: [
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'username' => $validated['admin_username'] ?? null,
                'password' => $validated['admin_password'] ?? null,
                'pin' => $validated['admin_pin'] ?? null,
            ],
        );

        return response()->json([
            'success' => true,
            'message' => 'Organisasi baru berhasil dibuat.',
            'data' => [
                'organization' => [
                    'id' => $result['organization']->id,
                    'name' => $result['organization']->name,
                    'code' => $result['organization']->code,
                    'is_active' => $result['organization']->is_active,
                ],
                'admin' => [
                    'id' => $result['user']->id,
                    'name' => $result['user']->name,
                    'email' => $result['user']->email,
                    'username' => $result['user']->username,
                ],
                'generated_password' => $result['password'],
                'password_is_generated' => ! isset($validated['admin_password']),
            ],
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $org = Organization::with(['brands', 'regions', 'outlets.warehouses'])->findOrFail($orgId);

        return response()->json([
            'success' => true,
            'data' => $org,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;
        $org = Organization::findOrFail($orgId);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
        ]);

        $org->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil organisasi berhasil diperbarui.',
            'data' => $org,
        ]);
    }

    // Brands
    public function getBrands(Request $request): JsonResponse
    {
        $brands = Brand::with(['outlets.configurationTemplate'])
            ->where('organization_id', $request->user()->organization_id)
            ->get()
            ->each->append('business_type');

        return response()->json([
            'success' => true,
            'data' => $brands,
        ]);
    }

    public function storeBrand(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'logo_url' => ['nullable', 'string', 'url'],
        ]);

        $brand = Brand::create([
            ...$validated,
            'organization_id' => $request->user()->organization_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Brand berhasil ditambahkan.',
            'data' => $brand,
        ], 201);
    }

    public function updateBrand(Request $request, int $id): JsonResponse
    {
        $brand = Brand::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'logo_url' => ['nullable', 'string', 'url'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $brand->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Brand berhasil diperbarui.',
            'data' => $brand,
        ]);
    }

    public function destroyBrand(Request $request, int $id): JsonResponse
    {
        $brand = Brand::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        if ($brand->outlets()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Brand masih memiliki outlet dan tidak dapat dihapus. Nonaktifkan saja.',
            ], 422);
        }

        $brand->delete();

        return response()->json([
            'success' => true,
            'message' => 'Brand berhasil dihapus.',
        ]);
    }

    // Regions
    public function getRegions(Request $request): JsonResponse
    {
        $regions = Region::where('organization_id', $request->user()->organization_id)->get();

        return response()->json([
            'success' => true,
            'data' => $regions,
        ]);
    }

    public function storeRegion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
        ]);

        $region = Region::create([
            ...$validated,
            'organization_id' => $request->user()->organization_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Region berhasil ditambahkan.',
            'data' => $region,
        ], 201);
    }

    public function updateRegion(Request $request, int $id): JsonResponse
    {
        $region = Region::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
        ]);

        $region->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Region berhasil diperbarui.',
            'data' => $region,
        ]);
    }

    public function destroyRegion(Request $request, int $id): JsonResponse
    {
        $region = Region::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        if ($region->outlets()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Region masih memiliki outlet dan tidak dapat dihapus.',
            ], 422);
        }

        $region->delete();

        return response()->json([
            'success' => true,
            'message' => 'Region berhasil dihapus.',
        ]);
    }

    // Warehouses
    public function getWarehouses(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Warehouse::with(['outlet'])
            ->where('organization_id', $user->organization_id);

        // Role ter-scope (Outlet/Brand/Regional Manager) hanya melihat gudang outlet
        // dalam cakupannya; role org-wide (HQ, finance, auditor) melihat seluruhnya.
        $outletIds = RoleScope::readableOutletIds($user);
        if ($outletIds !== null) {
            $query->whereIn('outlet_id', $outletIds);
        }

        $warehouses = $query->get();

        return response()->json([
            'success' => true,
            'data' => $warehouses,
        ]);
    }

    /**
     * Gudang pusat / central kitchen hanya untuk HQ; outlet manager hanya boleh
     * mengelola gudang toko yang terikat outletnya sendiri (BR-HQ-12).
     */
    private function guardWarehousePlacement(User $actor, ?int $outletId, string $type): void
    {
        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return;
        }

        if ($outletId === null) {
            throw ValidationException::withMessages([
                'outlet_id' => 'Gudang pusat hanya dapat dikelola HQ.',
            ]);
        }

        if ($type !== 'STORE_STORAGE') {
            throw ValidationException::withMessages([
                'type' => 'Outlet hanya dapat mengelola gudang toko (Store Storage).',
            ]);
        }
    }

    public function storeWarehouse(Request $request): JsonResponse
    {
        $actor = $request->user();

        $validated = $request->validate([
            'outlet_id' => ['nullable', 'integer', Rule::in(RoleScope::manageableOutletIds($actor))],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:STORE_STORAGE,CENTRAL_WAREHOUSE,CENTRAL_KITCHEN'],
        ]);

        $this->guardWarehousePlacement($actor, $validated['outlet_id'] ?? null, $validated['type']);

        $warehouse = Warehouse::create([
            ...$validated,
            'organization_id' => $request->user()->organization_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Gudang berhasil ditambahkan.',
            'data' => $warehouse,
        ], 201);
    }

    public function updateWarehouse(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $warehouse = Warehouse::where('organization_id', $actor->organization_id)->findOrFail($id);

        abort_unless(
            RoleScope::canManageWarehouse($actor, $warehouse->outlet_id),
            403,
            'Anda tidak berwenang mengelola gudang ini.'
        );

        $validated = $request->validate([
            'outlet_id' => ['nullable', 'integer', Rule::in(RoleScope::manageableOutletIds($actor))],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'in:STORE_STORAGE,CENTRAL_WAREHOUSE,CENTRAL_KITCHEN'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->guardWarehousePlacement(
            $actor,
            array_key_exists('outlet_id', $validated) ? $validated['outlet_id'] : $warehouse->outlet_id,
            $validated['type'] ?? $warehouse->type,
        );

        $warehouse->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Gudang berhasil diperbarui.',
            'data' => $warehouse,
        ]);
    }

    public function destroyWarehouse(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $warehouse = Warehouse::where('organization_id', $actor->organization_id)->findOrFail($id);

        abort_unless(
            RoleScope::canManageWarehouse($actor, $warehouse->outlet_id),
            403,
            'Anda tidak berwenang menghapus gudang ini.'
        );

        if ($warehouse->is_active && $warehouse->outlet_id) {
            return response()->json([
                'success' => false,
                'message' => 'Gudang masih terkait outlet aktif. Nonaktifkan dulu atau lepas dari outlet sebelum menghapus.',
            ], 422);
        }

        $warehouse->delete();

        return response()->json([
            'success' => true,
            'message' => 'Gudang berhasil dihapus.',
        ]);
    }
}
