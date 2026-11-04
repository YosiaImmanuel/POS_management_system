<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outlet extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'brand_id',
        'region_id',
        'configuration_template_id',
        'code',
        'name',
        'address',
        'phone',
        'email',
        'timezone',
        'currency',
        'tax_rate',
        'service_charge_rate',
        'status',
        'operating_hours',
    ];

    protected function casts(): array
    {
        return [
            'tax_rate' => 'decimal:2',
            'service_charge_rate' => 'decimal:2',
            'operating_hours' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function configurationTemplate(): BelongsTo
    {
        return $this->belongsTo(ConfigurationTemplate::class);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(OutletSetting::class);
    }

    public function registers(): HasMany
    {
        return $this->hasMany(Register::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * Profil operasional outlet (PRD-02 BR-HQ-04): diwarisi dari configuration
     * template. Outlet tanpa template / tanpa key dianggap HYBRID agar outlet
     * lama tetap menampilkan seluruh modul (tidak ada regresi).
     */
    public function getBusinessTypeAttribute(): string
    {
        $config = $this->configurationTemplate?->config;
        $type = is_array($config) ? ($config['business_type'] ?? null) : null;

        return in_array($type, ['FNB', 'RETAIL', 'HYBRID'], true) ? $type : 'HYBRID';
    }
}
