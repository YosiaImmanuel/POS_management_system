<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\PosLoginRequest;
use App\Http\Requests\Auth\VerifySupervisorRequest;
use App\Models\Device;
use App\Models\Outlet;
use App\Models\User;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Login via email atau username (Backoffice Web).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = $request->input('identifier');
        $password = $request->input('password');

        $user = User::with(['roles.permissions', 'outlets.configurationTemplate', 'organization', 'brands', 'regions'])
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Identifier atau password yang Anda masukkan tidak valid.',
            ], 401);
        }

        // Cek akun terkunci
        if ($user->locked_until && $user->locked_until->isFuture()) {
            $remainingMinutes = ceil(now()->diffInMinutes($user->locked_until));
            return response()->json([
                'success' => false,
                'message' => "Akun Anda sementara terkunci karena terlalu banyak percobaan gagal. Silakan coba lagi dalam {$remainingMinutes} menit.",
            ], 423);
        }

        // Verifikasi password
        if (! Hash::check($password, $user->password)) {
            $user->increment('failed_login_attempts');
            if ($user->failed_login_attempts >= 5) {
                $user->update(['locked_until' => now()->addMinutes(15)]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Identifier atau password yang Anda masukkan tidak valid.',
            ], 401);
        }

        // Cek status aktif akun
        if (! $user->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan atau ditangguhkan. Silakan hubungi administrator.',
            ], 403);
        }

        // Tenant yang di-suspend oleh platform tidak boleh login (kecuali platform admin sendiri)
        if ($user->organization && ! $user->organization->is_active && ! $user->isPlatformAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Organisasi Anda sedang dinonaktifkan. Silakan hubungi penyedia layanan.',
                'error_code' => 'ORGANIZATION_SUSPENDED',
            ], 403);
        }

        // Reset kegagalan & catat waktu login
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);

        $token = $user->createToken('web-backoffice')->plainTextToken;

        // Ambil daftar permission unik
        $permissions = $user->hasRole('SUPERADMIN_HQ')
            ? ['*']
            : $user->roles->flatMap->permissions->pluck('name')->unique()->values()->toArray();

        // Tentukan primary / default outlet
        $primaryOutlet = $user->outlets->firstWhere('pivot.is_primary', true) ?? $user->outlets->first();

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    // [FIX] Frontend perlu tahu apakah akun memakai PIN.
                    'has_pin' => (bool) $user->pin_hash,
                    'organization' => $user->organization ? [
                        'id' => $user->organization->id,
                        'name' => $user->organization->name,
                        'code' => $user->organization->code,
                    ] : null,
                    'roles' => $user->roles->pluck('name'),
                    'permissions' => $permissions,
                    // Tipe operasional untuk gating menu. User tanpa outlet aktif
                    // (Brand Manager) memakai tipe brand-nya, bukan HYBRID.
                    'business_type' => $this->resolveBusinessType($user, $primaryOutlet),
                    // Brand yang menjadi tanggung jawab user (BRAND_MANAGER).
                    'brands' => $user->brands->map(fn ($b) => [
                        'id' => $b->id,
                        'name' => $b->name,
                        'code' => $b->code,
                        // Tipe turunan dari outlet brand (dipakai form produk).
                        'business_type' => $b->business_type,
                    ])->values(),
                    // Region yang menjadi tanggung jawab user (AREA_MANAGER, BR-HQ-12).
                    'regions' => $user->regions->map(fn ($r) => [
                        'id' => $r->id,
                        'name' => $r->name,
                        'code' => $r->code,
                    ])->values(),
                    'active_outlet' => $primaryOutlet ? [
                        'id' => $primaryOutlet->id,
                        'name' => $primaryOutlet->name,
                        'code' => $primaryOutlet->code,
                        'timezone' => $primaryOutlet->timezone,
                        'currency' => $primaryOutlet->currency,
                        // PRD-02 BR-HQ-04: profil operasional diwarisi dari template.
                        'business_type' => $primaryOutlet->business_type,
                    ] : null,
                    'available_outlets' => $user->outlets->map(fn ($o) => [
                        'id' => $o->id,
                        'name' => $o->name,
                        'code' => $o->code,
                    ]),
                ],
            ],
        ]);
    }

    /**
     * Tipe operasional yang dipakai frontend untuk menampilkan menu.
     * Outlet aktif menang; Brand Manager memakai tipe brand-nya; selain itu HYBRID.
     */
    private function resolveBusinessType(User $user, ?Outlet $primaryOutlet): string
    {
        if ($primaryOutlet) {
            return $primaryOutlet->business_type;
        }

        if (RoleScope::isBrandScoped($user)) {
            $types = Outlet::where('organization_id', $user->organization_id)
                ->whereIn('brand_id', $user->brands->pluck('id'))
                ->get()
                ->map(fn (Outlet $outlet) => $outlet->business_type)
                ->unique();

            if ($types->count() === 1) {
                return $types->first();
            }
        }

        return 'HYBRID';
    }

    /**
     * Login cepat kasir via PIN perangkat (POS Terminal).
     */
    public function posLogin(PosLoginRequest $request): JsonResponse
    {
        $deviceUid = $request->input('device_uid');
        $pin = $request->input('pin');

        $device = Device::with(['outlet.configurationTemplate', 'register'])
            ->where('device_uid', $deviceUid)
            ->first();

        if (! $device || $device->status !== 'ACTIVE') {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat POS belum terdaftar atau statusnya tidak aktif.',
                'error_code' => 'DEVICE_NOT_ACTIVE',
            ], 403);
        }

        // Cari seluruh user aktif di outlet perangkat tersebut (atau Superadmin)
        $users = User::with(['roles.permissions', 'outlets'])
            ->where('status', 'ACTIVE')
            ->whereNotNull('pin_hash')
            ->get();

        $authenticatedUser = null;
        foreach ($users as $user) {
            if ($user->canAccessOutlet($device->outlet_id) && $user->verifyPin($pin)) {
                $authenticatedUser = $user;
                break;
            }
        }

        if (! $authenticatedUser) {
            return response()->json([
                'success' => false,
                'message' => 'PIN kasir tidak valid atau tidak memiliki hak akses di outlet ini.',
            ], 401);
        }

        $authenticatedUser->update(['last_login_at' => now()]);
        $device->update(['last_heartbeat_at' => now()]);

        $token = $authenticatedUser->createToken('pos-terminal')->plainTextToken;

        $permissions = $authenticatedUser->hasRole('SUPERADMIN_HQ')
            ? ['*']
            : $authenticatedUser->roles->flatMap->permissions->pluck('name')->unique()->values()->toArray();

        return response()->json([
            'success' => true,
            'message' => 'Login kasir berhasil.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $authenticatedUser->id,
                    'name' => $authenticatedUser->name,
                    'roles' => $authenticatedUser->roles->pluck('name'),
                    'permissions' => $permissions,
                ],
                'terminal' => [
                    'device_uid' => $device->device_uid,
                    'device_name' => $device->device_name,
                    'outlet' => [
                        'id' => $device->outlet->id,
                        'name' => $device->outlet->name,
                        'code' => $device->outlet->code,
                        'timezone' => $device->outlet->timezone,
                        'currency' => $device->outlet->currency,
                        'tax_rate' => $device->outlet->tax_rate,
                        'service_charge_rate' => $device->outlet->service_charge_rate,
                        'business_type' => $device->outlet->business_type,
                    ],
                    'register' => $device->register ? [
                        'id' => $device->register->id,
                        'register_number' => $device->register->register_number,
                        'name' => $device->register->name,
                    ] : null,
                ],
            ],
        ]);
    }

    /**
     * Layered Authentication / Otorisasi Supervisor di Kasir (PIN Override).
     */
    public function verifySupervisor(VerifySupervisorRequest $request): JsonResponse
    {
        $pin = $request->input('pin');
        $actor = $request->user();
        // Konteks outlet selalu ada (header POS / outlet aktif user) — tanpa outlet
        // context, otorisasi supervisor tidak boleh dianggap sah.
        $outletId = $request->input('outlet_id')
            ?? $request->header('X-Outlet-ID')
            ?? $actor->current_outlet_id;

        // Kandidat supervisor hanya dari organisasi yang sama dengan pemohon
        // agar PIN supervisor tenant lain tidak dapat dipakai (BRU-12).
        $candidates = User::with(['roles.permissions', 'outlets'])
            ->where('status', 'ACTIVE')
            ->whereNotNull('pin_hash')
            ->when(
                $actor->organization_id !== null,
                fn ($q) => $q->where('organization_id', $actor->organization_id),
                fn ($q) => $q->whereNull('organization_id')
            )
            ->get();

        $supervisor = null;
        foreach ($candidates as $user) {
            if ($user->hasPermission('auth:supervisor_override') && $user->verifyPin($pin)) {
                if ($outletId === null || $user->canAccessOutlet((int) $outletId)) {
                    $supervisor = $user;
                    break;
                }
            }
        }

        if (! $supervisor) {
            return response()->json([
                'success' => false,
                'message' => 'PIN supervisor tidak valid atau tidak memiliki wewenang otorisasi di outlet ini.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Otorisasi supervisor berhasil.',
            'data' => [
                'supervisor_id' => $supervisor->id,
                'supervisor_name' => $supervisor->name,
                'authorized_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * Verifikasi PIN akun aktif saat login berlapis.
     */
    public function verifyPin(Request $request): JsonResponse
    {
        $request->validate([
            'pin' => 'required|string|size:6',
        ]);

        $user = $request->user();
        if (! $user || ! $user->verifyPin($request->input('pin'))) {
            return response()->json([
                'success' => false,
                'message' => 'PIN keamanan tidak sesuai.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi PIN berhasil.',
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'verified_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * Dapatkan data sesi pengguna saat ini.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'outlets.configurationTemplate', 'organization', 'brands', 'regions']);

        $permissions = $user->hasRole('SUPERADMIN_HQ')
            ? ['*']
            : $user->roles->flatMap->permissions->pluck('name')->unique()->values()->toArray();

        $primaryOutlet = $user->outlets->firstWhere('pivot.is_primary', true) ?? $user->outlets->first();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    // [FIX] Frontend perlu tahu apakah akun memakai PIN.
                    'has_pin' => (bool) $user->pin_hash,
                    'organization' => $user->organization,
                    'roles' => $user->roles->pluck('name'),
                    'permissions' => $permissions,
                    'business_type' => $this->resolveBusinessType($user, $primaryOutlet),
                    'brands' => $user->brands->map(fn ($b) => [
                        'id' => $b->id,
                        'name' => $b->name,
                        'code' => $b->code,
                        // Tipe turunan dari outlet brand (dipakai form produk).
                        'business_type' => $b->business_type,
                    ])->values(),
                    // Region yang menjadi tanggung jawab user (AREA_MANAGER, BR-HQ-12).
                    'regions' => $user->regions->map(fn ($r) => [
                        'id' => $r->id,
                        'name' => $r->name,
                        'code' => $r->code,
                    ])->values(),
                    'active_outlet' => $primaryOutlet?->append('business_type'),
                    'available_outlets' => $user->outlets,
                ],
            ],
        ]);
    }

    /**
     * Beralih outlet aktif (untuk user multi-outlet).
     */
    public function switchOutlet(Request $request): JsonResponse
    {
        $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
        ]);

        $user = $request->user();
        $outletId = (int) $request->input('outlet_id');

        if (! $user->canAccessOutlet($outletId)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke outlet ini.',
            ], 403);
        }

        $outlet = Outlet::with(['brand', 'region', 'warehouses'])->findOrFail($outletId);

        return response()->json([
            'success' => true,
            'message' => 'Outlet aktif berhasil diubah.',
            'data' => [
                'active_outlet' => $outlet,
            ],
        ]);
    }

    /**
     * Logout & cabut access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Anda berhasil logout.',
        ]);
    }
}
