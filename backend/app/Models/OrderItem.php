<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'quantity',
        'unit_price', 'total_price', 'cost_price', 'cost_resolved', 'discount_amount',
        'notes', 'status', 'void_reason', 'void_by',
    ];

    protected $casts = [
        'unit_price'      => 'decimal:2',
        'total_price'     => 'decimal:2',
        'cost_price'      => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(OrderItemModifier::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'void_by');
    }
}
