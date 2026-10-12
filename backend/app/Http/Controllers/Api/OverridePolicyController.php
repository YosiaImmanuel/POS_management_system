<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OutletOverridePolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PRD-02 BR-HQ-07: HQ menetapkan area konfigurasi mana yang boleh
 * di-override oleh outlet.
 *
 * config_key yang didukung: tax_rate, service_charge_rate, operating_hours, custom_price.
 */
class OverridePolicyController extends Controller
{
    /** Daftar config_key yang bisa di-override (sesuai PRD-02). */
    public const ALLOWED_KEYS = ['tax_rate', 'service_charge_rate', 'operating_hours', 'custom_price'];

    public function index(Request $request): JsonResponse
    {
        $orgId = $request->user()->organization_id;

        $policies = OutletOverridePolicy::where('organization_id', $orgId)->get();

        // Gabungkan dengan daftar key yang belum punya baris (default: tidak diizinkan).
        $data = collect(self::ALLOWED_KEYS)->map(function ($key) use ($policies) {
            $policy = $policies->firstWhere('config_key', $key);

            return [
                'config_key' => $key,
                'is_allowed' => $policy?->is_allowed ?? false,
                'updated_at' => $policy?->updated_at?->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /** Upsert policy (HQ menentukan apakah key boleh di-override). */
    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'config_key' => ['required', 'in:' . implode(',', self::ALLOWED_KEYS)],
            'is_allowed' => ['required', 'boolean'],
        ]);

        $policy = OutletOverridePolicy::updateOrCreate(
            [
                'organization_id' => $request->user()->organization_id,
                'config_key' => $validated['config_key'],
            ],
            [
                'is_allowed' => $validated['is_allowed'],
                'updated_by' => $request->user()->id,
            ]
        );

        $action = $policy->is_allowed ? 'diizinkan' : 'dilarang';

        return response()->json([
            'success' => true,
            'message' => "Override untuk \"{$validated['config_key']}\" {$action}.",
            'data' => $policy,
        ]);
    }
}
