<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    /** Enum tertutup sesuai PRD-07 (Payment Method State, BR-POS-16 s.d. BR-POS-20). */
    public const TYPES = [
        'CASH',
        'QRIS',
        'CARD',
        'EWALLET',
        'BANK_TRANSFER',
        'VOUCHER',
        'GIFT_CARD',
    ];

    protected $fillable = [
        'organization_id', 'name', 'code', 'type', 'is_cash', 'requires_trace_number', 'is_active',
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
