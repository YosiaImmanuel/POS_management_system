<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    protected $fillable = [
        'organization_id', 'supplier_id', 'goods_receipt_id',
        'return_number', 'total_amount', 'reason', 'status',
        'created_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'approved_at'  => 'datetime',
    ];

    /** Dipakai UI untuk memutuskan tombol mana yang boleh ditekan. */
    protected $appends = ['requires_approval'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    /**
     * Retur dengan nilai di atas ambang policy wajib disetujui approver
     * (PRD-14 FR-PUR-09 + PRD-16 BRU-17).
     */
    public function requiresApproval(): bool
    {
        $threshold = (float) config('purchasing.return_approval_threshold', 1_000_000);

        return (float) $this->total_amount >= $threshold && $threshold > 0;
    }

    public function getRequiresApprovalAttribute(): bool
    {
        return $this->requiresApproval();
    }
}
