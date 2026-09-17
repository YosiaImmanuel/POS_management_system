<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiningTable extends Model
{
    protected $fillable = [
        'dining_area_id', 'table_number', 'capacity', 'shape',
        'pos_x', 'pos_y', 'status', 'current_order_id',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'pos_x'    => 'integer',
        'pos_y'    => 'integer',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(DiningArea::class, 'dining_area_id');
    }

    public function currentOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'current_order_id');
    }
}
