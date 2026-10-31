<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;

        $query = User::with(['roles', 'outlets'])
            ->where('organization_id', $orgId);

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
        $orgId = $request->user()->organization_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'pin' => ['nullable', 'string', 'size:6'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => [$this->roleExists()],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => [$this->orgExists('outlets')],
            'primary_outlet_id' => ['nullable', $this->orgExists('outlets')],
        ]);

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

        return response()->json([
            'success' => true,
            'message' => 'Pengguna berhasil dibuat.',
            'data' => $user->load(['roles', 'outlets']),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = User::with(['roles', 'outlets'])
            ->where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6'],
            'pin' => ['nullable', 'string', 'size:6'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'role_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'role_ids.*' => [$this->roleExists()],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => [$this->orgExists('outlets')],
            'primary_outlet_id' => ['nullable', $this->orgExists('outlets')],
        ]);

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

        return response()->json([
            'success' => true,
            'message' => 'Pengguna berhasil diperbarui.',
            'data' => $user->load(['roles', 'outlets']),
        ]);
    }

    public function changeStatus(Request $request, int $id): JsonResponse
    {
        $user = User::where('organization_id', $request->user()->organization_id)->findOrFail($id);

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
