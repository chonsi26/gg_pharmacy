<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One slice of an order item's quantity, and the stock batch it was taken
 * from. An order for 12 units when the active batch only had 10 produces two
 * rows (10 from the active batch, 2 from the batch that took over).
 */
class OrderItemStock extends Model
{
    protected $fillable = ['order_item_id', 'stock_id', 'quantity', 'depleted'];

    protected $casts = ['quantity' => 'integer', 'depleted' => 'boolean'];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}