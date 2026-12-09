<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    // ── Relationships ───────────────────────────────────────────────────────

    /** The user this cart row belongs to. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The product reserved in this cart row. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Most this row can ever be: the product's total available stock across all batches. */
    public function maxQuantity(): int
    {
        return $this->product ? $this->product->availableStock() : 0;
    }

    /** The row's quantity, capped at what's actually available (never below 0). */
    public function clampedQuantity(): int
    {
        return max(0, min($this->quantity, $this->maxQuantity()));
    }

    public function subtotal(): float
    {
        return round($this->product->price * $this->quantity, 2);
    }
}