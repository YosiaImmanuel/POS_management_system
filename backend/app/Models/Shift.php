<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $fillable = [
        'outlet_id', 'register_id', 'user_id', 'opened_at', 'closed_at',
        'starting_cash', 'expected_ending_cash', 'actual_ending_cash',
        'difference_amount', 'difference_reason', 'status',
    ];

    protected $casts = [
        'opened_at'            => 'datetime',
        'closed_at'            => 'datetime',
        'starting_cash'        => 'decimal:2',
        'expected_ending_cash' => 'decimal:2',
        'actual_ending_cash'   => 'decimal:2',
        'difference_amount'    => 'decimal:2',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashTransactions(): HasMany
    {
        return $this->hasMany(ShiftCashTransaction::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
