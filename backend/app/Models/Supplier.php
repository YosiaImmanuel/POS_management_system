<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'organization_id', 'code', 'name', 'contact_person', 'phone', 'email',
        'address', 'payment_term_days', 'tax_number', 'is_active',
    ];

    protected $casts = [
        'payment_term_days' => 'integer',
        'is_active'         => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
