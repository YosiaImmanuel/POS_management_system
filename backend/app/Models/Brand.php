<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'code',
        'logo_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    /**
     * Tipe operasional brand, diturunkan dari outlet-nya (PRD-02 BR-HQ-04).
     * Semua outlet satu tipe → tipe itu; campuran atau belum ada outlet → HYBRID.
     */
    public function getBusinessTypeAttribute(): string
    {
        $types = $this->outlets
            ->map(fn (Outlet $outlet) => $outlet->business_type)
            ->unique();

        return $types->count() === 1 ? $types->first() : 'HYBRID';
    }
}
