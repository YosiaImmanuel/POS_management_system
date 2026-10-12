<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConfigDistribution extends Model
{
    protected $fillable = [
        'organization_id',
        'outlet_group_id',
        'config_type',
        'payload',
        'status',
        'distributed_by',
        'distributed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'distributed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function outletGroup(): BelongsTo
    {
        return $this->belongsTo(OutletGroup::class);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }

    public function outletStatuses(): HasMany
    {
        return $this->hasMany(ConfigDistributionOutlet::class, 'config_distribution_id');
    }
}
