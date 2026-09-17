<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenStation extends Model
{
    protected $fillable = [
        'outlet_id', 'name', 'printer_ip', 'is_kds_enabled',
    ];

    protected $casts = ['is_kds_enabled' => 'boolean'];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_kitchen_stations');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(KdsTicket::class);
    }
}
