<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'payment_method_id', 'payment_reference_no',
        'amount_paid', 'change_returned', 'status', 'card_last_four',
        'approval_code', 'paid_at', 'cashier_id',
        'refunded_amount', 'refunded_at', 'refund_reason', 'refunded_by',
    ];

    protected $casts = [
        'amount_paid'      => 'decimal:2',
        'change_returned'  => 'decimal:2',
        'refunded_amount'  => 'decimal:2',
        'paid_at'          => 'datetime',
        'refunded_at'      => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }
}
