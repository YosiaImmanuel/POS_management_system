<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftCashTransaction extends Model
{
    protected $fillable = [
        'shift_id', 'type', 'amount', 'reason', 'supervisor_approved_by',
    ];

    protected $casts = ['amount' => 'decimal:2'];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_approved_by');
    }
}
