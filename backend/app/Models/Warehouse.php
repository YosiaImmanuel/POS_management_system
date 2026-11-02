<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'outlet_id',
        'code',
        'name',
        'type',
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

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /**
     * Gudang operasional sebuah outlet. Tidak ada fallback ke gudang lain:
     * bila outlet belum punya gudang, pemanggil wajib menolak transaksi.
     */
    public static function resolveForOutlet(int $outletId): ?self
    {
        return static::where('outlet_id', $outletId)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }
}
