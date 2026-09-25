<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreTenantRequest;
use App\Models\Organization;
use App\Models\User;
use App\Services\TenantOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Controller panel platform SaaS: kelola daftar organisasi tenant.
 * Seluruh route di grup ini diproteksi middleware EnsurePlatformAdmin.
 */
class OrganizationController extends Controller
{
    public function __construct(private TenantOnboardingService $onboarding)
    {
    }

    /**
     * Daftar seluruh tenant (lintas organisasi).
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->input('search');

        $organizations = Organization::query()
            ->withCount(['outlets', 'users'])
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc') // tiebreaker: created_at bisa identik dalam 1 detik
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'organizations' => $organizations->map(fn (Organization $org) => [
                    'id' => $org->id,
                    'name' => $org->name,
                    'code' => $org->code,
                    'tax_id' => $org->tax_id,
                    'is_active' => $org->is_active,
                    'outlets_count' => $org->outlets_count,
                    'users_count' => $org->users_count,
                    'created_at' => $org->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    /**
     * Onboarding tenant baru: create Organization + superadmin pertama.
     * Password yang di-generate otomatis hanya ditampilkan sekali di response.
     */
    public function store(StoreTenantRequest $request): JsonResponse
    {
        $validated = $request->validated();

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
            'message' => 'Organisasi berhasil didaftarkan.',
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
                // Password hanya dikirim sekali; bila di-generate otomatis,
                // operator harus menyalinnya sebelum menutup dialog.
                'generated_password' => $result['password'],
                'password_is_generated' => ! isset($validated['admin_password']),
            ],
        ], 201);
    }

    /**
     * Detail satu tenant beserta superadmin-nya.
     */
    public function show(int $id): JsonResponse
    {
        $org = Organization::withCount(['outlets', 'users'])->findOrFail($id);

        $superadmin = User::where('organization_id', $org->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'SUPERADMIN_HQ'))
            ->orderBy('id')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'organization' => [
                    'id' => $org->id,
                    'name' => $org->name,
                    'code' => $org->code,
                    'tax_id' => $org->tax_id,
                    'is_active' => $org->is_active,
                    'outlets_count' => $org->outlets_count,
                    'users_count' => $org->users_count,
                    'created_at' => $org->created_at?->toIso8601String(),
                ],
                'superadmin' => $superadmin ? [
                    'id' => $superadmin->id,
                    'name' => $superadmin->name,
                    'email' => $superadmin->email,
                    'username' => $superadmin->username,
                ] : null,
            ],
        ]);
    }

    /**
     * Suspend / aktifkan tenant (kolom organizations.is_active).
     * Tenant yang di-suspend ditolak saat login via AuthController.
     */
    public function changeStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $org = Organization::findOrFail($id);
        $org->update(['is_active' => (bool) $validated['is_active']]);

        $action = $org->is_active ? 'diaktifkan' : 'dinonaktifkan (suspend)';

        return response()->json([
            'success' => true,
            'message' => "Organisasi {$org->name} berhasil {$action}.",
            'data' => [
                'id' => $org->id,
                'is_active' => $org->is_active,
            ],
        ]);
    }

    /**
     * Reset password superadmin pertama milik tenant.
     * Password baru di-generate dan hanya ditampilkan sekali.
     */
    public function resetSuperadminPassword(int $id): JsonResponse
    {
        $org = Organization::findOrFail($id);

        $superadmin = User::where('organization_id', $org->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'SUPERADMIN_HQ'))
            ->orderBy('id')
            ->firstOrFail();

        $newPassword = Str::password(12, symbols: false);
        $superadmin->update(['password' => $newPassword]); // di-hash otomatis oleh cast 'hashed'

        return response()->json([
            'success' => true,
            'message' => "Password superadmin {$superadmin->name} berhasil direset.",
            'data' => [
                'admin_email' => $superadmin->email,
                'generated_password' => $newPassword,
            ],
        ]);
    }
}
