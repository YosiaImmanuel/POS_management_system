<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptItem extends Model
{
    protected $fillable = [
        'goods_receipt_id', 'purchase_order_item_id',
        'quantity_accepted', 'quantity_rejected', 'batch_number', 'expiry_date',
    ];

    protected $casts = [
        'quantity_accepted' => 'decimal:3',
        'quantity_rejected' => 'decimal:3',
        'expiry_date'       => 'date',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }
}
