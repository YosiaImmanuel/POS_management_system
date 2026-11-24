<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $orgId = $actor->organization_id;

        $query = User::with(['roles', 'outlets', 'brands', 'regions'])
            ->where('organization_id', $orgId);

        // Outlet Manager hanya melihat staf pada outlet miliknya (BR-HQ-12).
        if (RoleScope::isOutletScoped($actor)) {
            $outletIds = $actor->outlets->pluck('id');
            $query->whereHas('outlets', fn ($q) => $q->whereIn('outlets.id', $outletIds));
        }

        // Regional Manager hanya melihat staf pada outlet di regionnya.
        if (RoleScope::isRegionScoped($actor)) {
            $outletIds = RoleScope::manageableOutletIds($actor);
            $query->whereHas('outlets', fn ($q) => $q->whereIn('outlets.id', $outletIds));
        }

        if ($request->has('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('name', $request->input('role')));
        }

        if ($request->has('outlet_id')) {
            $query->whereHas('outlets', fn ($q) => $q->where('outlets.id', $request->input('outlet_id')));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $users = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();
        $orgId = $actor->organization_id;

        // Guard: role, outlet, dan brand yang boleh diberikan mengikuti kewenangan aktor.
        $assignableRoleIds = RoleScope::assignableRoleIds($actor);
        $manageableOutletIds = RoleScope::manageableOutletIds($actor);
        $manageableBrandIds = RoleScope::manageableBrandIds($actor);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'pin' => ['nullable', 'string', 'size:6'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', Rule::in($assignableRoleIds)],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => ['integer', Rule::in($manageableOutletIds)],
            'primary_outlet_id' => ['nullable', 'integer', Rule::in($manageableOutletIds)],
            'brand_ids' => ['nullable', 'array'],
            'brand_ids.*' => ['integer', Rule::in($manageableBrandIds)],
            'region_ids' => ['nullable', 'array'],
            'region_ids.*' => ['integer', Rule::in(RoleScope::manageableRegionIds($actor))],
        ]);

        $this->assertBrandManagerHasBrand($validated['role_ids'], $validated['brand_ids'] ?? []);
        $this->assertAreaManagerHasRegion($validated['role_ids'], $validated['region_ids'] ?? []);
        $this->assertOutletBoundRoleHasOutlet($validated['role_ids'], $validated['outlet_ids'] ?? []);

        $user = User::create([
            'organization_id' => $orgId,
            'name' => $validated['name'],
            'username' => $validated['username'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'pin_hash' => ! empty($validated['pin']) ? Hash::make($validated['pin']) : null,
            'status' => 'ACTIVE',
        ]);

        $user->roles()->sync($validated['role_ids']);

        if (! empty($validated['outlet_ids'])) {
            $syncData = [];
            foreach ($validated['outlet_ids'] as $oId) {
                $syncData[$oId] = ['is_primary' => (isset($validated['primary_outlet_id']) && $validated['primary_outlet_id'] == $oId)];
            }
            $user->outlets()->sync($syncData);
        }

        if (! empty($validated['brand_ids'])) {
            $user->brands()->sync($validated['brand_ids']);
        }

        if (! empty($validated['region_ids'])) {
            $user->regions()->sync($validated['region_ids']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengguna berhasil dibuat.',
            'data' => $user->load(['roles', 'outlets', 'brands', 'regions']),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();

        $user = User::with(['roles', 'outlets', 'brands', 'regions'])
            ->where('organization_id', $actor->organization_id)
            ->findOrFail($id);

        // Outlet Manager tidak boleh membuka staf di luar outletnya.
        if (RoleScope::isOutletScoped($actor)
            && $user->outlets->pluck('id')->intersect($actor->outlets->pluck('id'))->isEmpty()) {
            abort(403, 'Anda tidak berwenang melihat pengguna ini.');
        }

        // Regional Manager tidak boleh membuka staf di luar regionnya.
        if (RoleScope::isRegionScoped($actor)
            && $user->outlets->pluck('id')->intersect(RoleScope::manageableOutletIds($actor))->isEmpty()) {
            abort(403, 'Anda tidak berwenang melihat pengguna ini.');
        }

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $user = User::where('organization_id', $actor->organization_id)->findOrFail($id);

        // Guard: tidak boleh mengubah user dengan role/outlet di luar kewenangan.
        abort_unless(RoleScope::canManageUser($actor, $user), 403, 'Anda tidak berwenang mengubah pengguna ini.');

        $assignableRoleIds = RoleScope::assignableRoleIds($actor);
        $manageableOutletIds = RoleScope::manageableOutletIds($actor);
        $manageableBrandIds = RoleScope::manageableBrandIds($actor);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6'],
            'pin' => ['nullable', 'string', 'size:6'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'role_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'role_ids.*' => ['integer', Rule::in($assignableRoleIds)],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => ['integer', Rule::in($manageableOutletIds)],
            'primary_outlet_id' => ['nullable', 'integer', Rule::in($manageableOutletIds)],
            'brand_ids' => ['nullable', 'array'],
            'brand_ids.*' => ['integer', Rule::in($manageableBrandIds)],
            'region_ids' => ['nullable', 'array'],
            'region_ids.*' => ['integer', Rule::in(RoleScope::manageableRegionIds($actor))],
        ]);

        $this->assertBrandManagerHasBrand(
            $validated['role_ids'] ?? $user->roles->pluck('id')->all(),
            $validated['brand_ids'] ?? $user->brands->pluck('id')->all(),
        );
        $this->assertAreaManagerHasRegion(
            $validated['role_ids'] ?? $user->roles->pluck('id')->all(),
            $validated['region_ids'] ?? $user->regions->pluck('id')->all(),
        );
        $this->assertOutletBoundRoleHasOutlet(
            $validated['role_ids'] ?? $user->roles->pluck('id')->all(),
            $validated['outlet_ids'] ?? $user->outlets->pluck('id')->all(),
        );

        $updateData = [
            'name' => $validated['name'] ?? $user->name,
            'username' => $validated['username'] ?? $user->username,
            'email' => $validated['email'] ?? $user->email,
            'phone' => $validated['phone'] ?? $user->phone,
            'status' => $validated['status'] ?? $user->status,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        // Gunakan array_key_exists agar pin kosong (dikonversi menjadi null)
        // tetap dianggap permintaan menghapus PIN, bukan diabaikan.
        if (array_key_exists('pin', $validated)) {
            $updateData['pin_hash'] = ! empty($validated['pin']) ? Hash::make($validated['pin']) : null;
        }

        $user->update($updateData);

        if (isset($validated['role_ids'])) {
            $user->roles()->sync($validated['role_ids']);
        }

        if (isset($validated['outlet_ids'])) {
            $syncData = [];
            foreach ($validated['outlet_ids'] as $oId) {
                $syncData[$oId] = ['is_primary' => (isset($validated['primary_outlet_id']) && $validated['primary_outlet_id'] == $oId)];
            }
            $user->outlets()->sync($syncData);
        }

        if (isset($validated['brand_ids'])) {
            $user->brands()->sync($validated['brand_ids']);
        }

        if (isset($validated['region_ids'])) {
            $user->regions()->sync($validated['region_ids']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengguna berhasil diperbarui.',
            'data' => $user->load(['roles', 'outlets', 'brands', 'regions']),
        ]);
    }

    /**
     * Role yang terikat outlet (CASHIER, STORE_MANAGER, KITCHEN_STAFF, WAITER, KDS_DISPLAY)
     * wajib di-assign ke minimal satu outlet agar staf bisa beroperasi di cabang yang benar.
     */
    private function assertOutletBoundRoleHasOutlet(array $roleIds, array $outletIds): void
    {
        $outletBoundNames = ['CASHIER', 'STORE_MANAGER', 'KITCHEN_STAFF', 'WAITER', 'KDS_DISPLAY'];
        $rolesAssigned    = Role::whereIn('id', $roleIds)->pluck('name')->all();
        $hasOutletRole    = ! empty(array_intersect($rolesAssigned, $outletBoundNames));

        if ($hasOutletRole && empty($outletIds)) {
            throw ValidationException::withMessages([
                'outlet_ids' => 'Role ini wajib di-assign ke minimal 1 cabang/outlet.',
            ]);
        }
    }

    /**
     * Brand Manager tanpa brand tidak bisa mengelola katalog apa pun —
     * tolak sebelum akun dibuat agar tidak menghasilkan akun "kosong".
     */
    private function assertBrandManagerHasBrand(array $roleIds, array $brandIds): void
    {
        $brandManagerId = Role::where('name', 'BRAND_MANAGER')->value('id');

        if ($brandManagerId && in_array($brandManagerId, $roleIds, true) && $brandIds === []) {
            throw ValidationException::withMessages([
                'brand_ids' => 'Brand Manager wajib di-assign minimal satu brand.',
            ]);
        }
    }

    /**
     * Regional Manager tanpa region tidak punya cakupan apa pun — tolak agar
     * tidak tercipta akun yang tidak bisa mengelola siapa pun.
     */
    private function assertAreaManagerHasRegion(array $roleIds, array $regionIds): void
    {
        $areaManagerId = Role::where('name', 'AREA_MANAGER')->value('id');

        if ($areaManagerId && in_array($areaManagerId, $roleIds, true) && $regionIds === []) {
            throw ValidationException::withMessages([
                'region_ids' => 'Regional Manager wajib di-assign minimal satu region.',
            ]);
        }
    }

    public function changeStatus(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $user = User::where('organization_id', $actor->organization_id)->findOrFail($id);

        // Guard yang sama seperti update — mencegah menonaktifkan user berwenang lebih tinggi.
        abort_unless(RoleScope::canManageUser($actor, $user), 403, 'Anda tidak berwenang mengubah status pengguna ini.');

        $validated = $request->validate([
            'status' => ['required', 'in:ACTIVE,INACTIVE,SUSPENDED'],
        ]);

        $user->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => "Status akun berhasil diubah menjadi {$validated['status']}.",
            'data' => $user,
        ]);
    }
}
