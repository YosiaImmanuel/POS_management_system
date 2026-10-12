<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\Region;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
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
        $brands = Brand::where('organization_id', $request->user()->organization_id)->get();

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

    // Warehouses
    public function getWarehouses(Request $request): JsonResponse
    {
        $warehouses = Warehouse::with(['outlet'])
            ->where('organization_id', $request->user()->organization_id)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $warehouses,
        ]);
    }

    public function storeWarehouse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['nullable', $this->orgExists('outlets')],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:STORE_STORAGE,CENTRAL_WAREHOUSE,CENTRAL_KITCHEN'],
        ]);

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
}
