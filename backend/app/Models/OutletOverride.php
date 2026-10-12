<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutletOverride extends Model
{
    protected $fillable = [
        'organization_id',
        'outlet_id',
        'config_key',
        'central_value',
        'override_value',
        'overridden_by',
        'status',
        'reverted_by',
        'reverted_at',
    ];

    protected function casts(): array
    {
        return [
            'reverted_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function overriddenByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function revertedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reverted_by');
    }
}
