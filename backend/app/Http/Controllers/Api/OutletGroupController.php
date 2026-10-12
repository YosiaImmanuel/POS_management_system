<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\OutletGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PRD-02 BR-HQ-05: Kelola kelompok outlet sebagai target distribusi konfigurasi.
 */
class OutletGroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $groups = OutletGroup::withCount('outlets')
            ->where('organization_id', $request->user()->organization_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => [$this->orgExists('outlets')],
        ]);

        $group = OutletGroup::create([
            'organization_id' => $request->user()->organization_id,
            'name' => $validated['name'],
            'code' => $validated['code'],
            'description' => $validated['description'] ?? null,
        ]);

        if (! empty($validated['outlet_ids'])) {
            $group->outlets()->sync($validated['outlet_ids']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kelompok outlet berhasil dibuat.',
            'data' => $group->load('outlets'),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $group = OutletGroup::with('outlets')
            ->where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $group,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $group = OutletGroup::where('organization_id', $request->user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'outlet_ids' => ['sometimes', 'array'],
            'outlet_ids.*' => [$this->orgExists('outlets')],
        ]);

        $group->update(collect($validated)->only(['name', 'code', 'description'])->all());

        if (array_key_exists('outlet_ids', $validated)) {
            $group->outlets()->sync($validated['outlet_ids'] ?? []);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kelompok outlet berhasil diperbarui.',
            'data' => $group->load('outlets'),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $group = OutletGroup::where('organization_id', $request->user()->organization_id)->findOrFail($id);
        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kelompok outlet berhasil dihapus.',
        ]);
    }
}
