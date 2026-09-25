<?php

namespace App\Models;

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

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class, 'user_outlet_scopes', 'user_id', 'outlet_id')
            ->withPivot('is_primary')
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
        // Superadmin HQ can access all outlets
        if ($this->hasRole('SUPERADMIN_HQ')) {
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
        if (request()->hasHeader('X-Outlet-Id')) {
            return (int) request()->header('X-Outlet-Id');
        }
        if (request()->filled('outlet_id')) {
            return (int) request()->input('outlet_id');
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
