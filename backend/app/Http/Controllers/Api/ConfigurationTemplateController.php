<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigurationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PRD-02 BR-HQ-04: Outlet Configuration Template.
 * CRUD template konfigurasi (pajak, service charge, timezone, currency,
 * operating_hours) yang di-apply saat membuat outlet baru.
 */
class ConfigurationTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $templates = ConfigurationTemplate::where('organization_id', $request->user()->organization_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $templates,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'config' => ['nullable', 'array'],
            'config.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'config.service_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'config.timezone' => ['nullable', 'string', 'max:50'],
            'config.currency' => ['nullable', 'string', 'size:3'],
            'config.business_type' => ['nullable', 'in:FNB,RETAIL,HYBRID'],
            'config.operating_hours' => ['nullable', 'array'],
        ]);

        $template = ConfigurationTemplate::create([
            ...$validated,
            'organization_id' => $request->user()->organization_id,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Template konfigurasi berhasil dibuat.',
            'data' => $template,
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $template = ConfigurationTemplate::where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $template,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $template = ConfigurationTemplate::where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'config' => ['nullable', 'array'],
            'config.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'config.service_charge_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'config.timezone' => ['nullable', 'string', 'max:50'],
            'config.currency' => ['nullable', 'string', 'size:3'],
            'config.business_type' => ['nullable', 'in:FNB,RETAIL,HYBRID'],
            'config.operating_hours' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $template->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Template konfigurasi berhasil diperbarui.',
            'data' => $template,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $template = ConfigurationTemplate::where('organization_id', $request->user()->organization_id)
            ->findOrFail($id);

        // Nonaktifkan alih-alih hapus bila sudah dipakai outlet.
        $inUse = \App\Models\Outlet::where('configuration_template_id', $template->id)->exists();
        if ($inUse) {
            $template->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'message' => 'Template masih dipakai outlet dan dinonaktifkan (bukan dihapus).',
                'data' => $template,
            ]);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Template konfigurasi berhasil dihapus.',
        ]);
    }
}
