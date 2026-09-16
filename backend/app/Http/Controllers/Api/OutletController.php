<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\OutletSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            'brand_id' => ['required', 'exists:brands,id'],
            'region_id' => ['nullable', 'exists:regions,id'],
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

        return response()->json([
            'success' => true,
            'message' => 'Outlet berhasil dibuat.',
            'data' => $outlet->load(['brand', 'region']),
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
            'brand_id' => ['sometimes', 'required', 'exists:brands,id'],
            'region_id' => ['nullable', 'exists:regions,id'],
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
