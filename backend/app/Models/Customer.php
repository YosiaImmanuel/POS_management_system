<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id', 'customer_code', 'name', 'phone', 'email',
        'gender', 'birth_date', 'address', 'notes', 'consent_data_privacy', 'is_active',
    ];

    protected $casts = [
        'birth_date'           => 'date',
        'consent_data_privacy' => 'boolean',
        'is_active'            => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
