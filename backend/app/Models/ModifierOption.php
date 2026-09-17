<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModifierOption extends Model
{
    protected $fillable = [
        'modifier_group_id', 'name', 'additional_price',
        'additional_cost', 'is_default', 'is_active',
    ];

    protected $casts = [
        'additional_price' => 'decimal:2',
        'additional_cost'  => 'decimal:2',
        'is_default'       => 'boolean',
        'is_active'        => 'boolean',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ModifierGroup::class, 'modifier_group_id');
    }
}
