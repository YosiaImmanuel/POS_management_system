<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'organization_id', 'outlet_id', 'register_id', 'shift_id', 'customer_id',
        'order_number', 'idempotency_key', 'order_type', 'table_identifier',
        'dining_table_id',
        'subtotal', 'discount_amount', 'tax_amount', 'service_charge_amount',
        'rounding_amount', 'total_amount', 'status', 'notes', 'cashier_id',
        'transaction_time',
    ];

    protected $casts = [
        'subtotal'              => 'decimal:2',
        'discount_amount'       => 'decimal:2',
        'tax_amount'            => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'rounding_amount'       => 'decimal:2',
        'total_amount'          => 'decimal:2',
        // Tanpa cast ini transaction_time terbaca sebagai string mentah dari DB
        // sehingga perhitungan batas retur (diffInDays) gagal.
        'transaction_time'      => 'datetime',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function kdsTickets(): HasMany
    {
        return $this->hasMany(KdsTicket::class);
    }
}
