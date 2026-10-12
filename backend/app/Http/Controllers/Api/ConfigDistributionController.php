<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigDistribution;
use App\Models\OutletGroup;
use App\Services\ConfigDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PRD-02 BR-HQ-06: Distribusi konfigurasi pusat ke kelompok outlet.
 * Alur: Select Config → Select Outlet Group → Review → Publish → Status per Outlet.
 */
class ConfigDistributionController extends Controller
{
    public function __construct(private ConfigDistributionService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $distributions = ConfigDistribution::with(['outletGroup', 'distributor', 'outletStatuses.outlet'])
            ->where('organization_id', $request->user()->organization_id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $distributions,
        ]);
    }

    /**
     * Publish konfigurasi ke kelompok outlet.
     * Body: {outlet_group_id, config_type: TAX_SERVICE|CATALOG, payload: {...}, notes?}
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_group_id' => ['required', $this->orgExists('outlet_groups')],
            'config_type' => ['required', 'in:TAX_SERVICE,CATALOG'],
            'payload' => ['required', 'array'],
            'notes' => ['nullable', 'string'],
        ]);

        $group = OutletGroup::where('organization_id', $request->user()->organization_id)
            ->findOrFail($validated['outlet_group_id']);

        if ($group->outlets()->count() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kelompok outlet masih kosong. Tambahkan outlet sebagai member terlebih dahulu.',
            ], 422);
        }

        $distribution = ConfigDistribution::create([
            'organization_id' => $request->user()->organization_id,
            'outlet_group_id' => $group->id,
            'config_type' => $validated['config_type'],
            'payload' => $validated['payload'],
            'status' => 'PENDING',
            'distributed_by' => $request->user()->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->service->apply($distribution);

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi berhasil didistribusikan.',
            'data' => $distribution->load(['outletGroup', 'outletStatuses.outlet']),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $distribution = ConfigDistribution::with(['outletGroup', 'distributor', 'outletStatuses.outlet'])
            ->where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $distribution,
        ]);
    }
}
