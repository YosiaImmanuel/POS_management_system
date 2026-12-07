<?php

namespace App\Models;

use App\Support\RoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'organization_id',
        'name',
        'username',
        'email',
        'phone',
        'password',
        'pin_hash',
        'status',
        'last_login_at',
        'failed_login_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
        'pin_hash',
        'remember_token',
    ];

    /**
     * pin_hash disembunyikan, jadi API hanya mengekspos status ada/tidaknya PIN.
     */
    protected $appends = ['has_pin'];

    protected function hasPin(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::get(
            fn () => ! empty($this->getRawOriginal('pin_hash')),
        );
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'failed_login_attempts' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_has_roles', 'user_id', 'role_id');
    }

    public function outletScopes(): HasMany
    {
        return $this->hasMany(UserOutletScope::class);
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'user_brand_scopes', 'user_id', 'brand_id')
            ->withTimestamps();
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class, 'user_outlet_scopes', 'user_id', 'outlet_id')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function regions(): BelongsToMany
    {
        return $this->belongsToMany(Region::class, 'user_region_scopes', 'user_id', 'region_id')
            ->withTimestamps();
    }

    public function hasRole(string|array $roles): bool
    {
        $roleNames = is_array($roles) ? $roles : [$roles];
        return $this->roles->pluck('name')->intersect($roleNames)->isNotEmpty();
    }

    public function isPlatformAdmin(): bool
    {
        return $this->hasRole('PLATFORM_ADMIN');
    }

    public function hasPermission(string $permissionName): bool
    {
        // Superadmin bypasses all permission checks
        if ($this->hasRole('SUPERADMIN_HQ')) {
            return true;
        }

        foreach ($this->roles as $role) {
            if ($role->hasPermission($permissionName)) {
                return true;
            }
        }

        return false;
    }

    public function canAccessOutlet(int $outletId): bool
    {
        $outlet = Outlet::find($outletId);

        if (! $outlet) {
            return false;
        }

        // Isolasi tenant: outlet harus selalu satu organisasi dengan user.
        // User tanpa organisasi (PLATFORM_ADMIN) boleh melihat semua outlet.
        if ($this->organization_id !== null && $outlet->organization_id !== $this->organization_id) {
            return false;
        }

        // Superadmin HQ / platform admin dapat mengakses semua outlet dalam organisasinya
        if ($this->hasRole('SUPERADMIN_HQ') || $this->isPlatformAdmin()) {
            return true;
        }

        // Role org-wide lain (Finance Head, Auditor) memantau seluruh outlet
        // organisasi — selaras dengan RoleScope::readableOutletIds(). Batas
        // tenant di atas tetap berlaku, jadi outlet organisasi lain tetap ditolak.
        if (RoleScope::isOrgWide($this)) {
            return true;
        }

        // Brand Manager berwenang pada outlet milik brand yang dikelolanya.
        if ($this->hasRole('BRAND_MANAGER')
            && $outlet->brand_id !== null
            && $this->brands->contains('id', $outlet->brand_id)) {
            return true;
        }

        // Regional Manager berwenang pada outlet di region yang dikelolanya,
        // termasuk outlet dari brand lain (region adalah dimensi organisasi).
        if ($this->hasRole('AREA_MANAGER')
            && $outlet->region_id !== null
            && $this->regions->contains('id', $outlet->region_id)) {
            return true;
        }

        return $this->outlets->contains('id', $outletId);
    }

    public function setPin(string $pin): void
    {
        $this->pin_hash = Hash::make($pin);
        $this->save();
    }

    public function verifyPin(string $pin): bool
    {
        if (empty($this->pin_hash)) {
            return false;
        }

        return Hash::check($pin, $this->pin_hash);
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE' && ($this->locked_until === null || $this->locked_until->isPast());
    }

    public function getCurrentOutletIdAttribute(): ?int
    {
        // Konteks outlet dari klien (header POS terminal / input) wajib divalidasi
        // ke hak akses user — pertahanan lapis kedua setelah CheckActiveOutlet.
        $requested = request()->hasHeader('X-Outlet-Id')
            ? (int) request()->header('X-Outlet-Id')
            : (request()->filled('outlet_id') ? (int) request()->input('outlet_id') : null);

        if ($requested !== null) {
            if (! $this->canAccessOutlet($requested)) {
                throw \Illuminate\Auth\Access\AuthorizationException::forbidden();
            }

            return $requested;
        }

        $primary = $this->outlets()->wherePivot('is_primary', true)->first();
        if ($primary) {
            return $primary->id;
        }

        $first = $this->outlets()->first();
        if ($first) {
            return $first->id;
        }

        return Outlet::where('organization_id', $this->organization_id)->value('id');
    }

    public function getCurrentOutletAttribute(): ?Outlet
    {
        $id = $this->current_outlet_id;
        return $id ? Outlet::find($id) : null;
    }
}
