<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'sku', 'barcode', 'variant_name',
        'cost_adjustment', 'price_adjustment', 'is_active',
    ];

    protected $casts = [
        'cost_adjustment'  => 'decimal:2',
        'price_adjustment' => 'decimal:2',
        'is_active'        => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
