<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'outlet_id',
        'register_id',
        'device_uid',
        'device_name',
        'platform',
        'app_version',
        'pairing_code',
        'pairing_code_expires_at',
        'status',
        'last_heartbeat_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'pairing_code_expires_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function peripherals(): HasMany
    {
        return $this->hasMany(DevicePeripheral::class);
    }

    public function isOnline(): bool
    {
        return $this->status === 'ACTIVE' && $this->last_heartbeat_at && $this->last_heartbeat_at->gt(now()->subMinutes(5));
    }
}
