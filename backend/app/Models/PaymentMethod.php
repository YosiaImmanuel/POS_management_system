<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    protected $fillable = [
        'organization_id', 'name', 'code', 'is_cash', 'requires_trace_number', 'is_active',
    ];

    protected $casts = [
        'is_cash'              => 'boolean',
        'requires_trace_number' => 'boolean',
        'is_active'            => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
