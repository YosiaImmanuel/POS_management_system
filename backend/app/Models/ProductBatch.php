<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductBatch extends Model
{
    protected $fillable = [
        'warehouse_id', 'product_id', 'variant_id',
        'batch_number', 'expiry_date', 'quantity', 'cost_per_unit',
    ];

    protected $casts = [
        'expiry_date'  => 'date',
        'quantity'     => 'decimal:3',
        'cost_per_unit' => 'decimal:2',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('quantity', '>', 0);
    }

    public function scopeFefo($query)
    {
        return $query->available()->orderByRaw('expiry_date IS NULL, expiry_date ASC');
    }
}
