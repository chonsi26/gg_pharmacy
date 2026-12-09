<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'supplier',
        'quantity',
        'unit_cost',
        'manufacturing_date',
        'expiry_date',
        'is_active',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_cost' => 'decimal:2',
        'manufacturing_date' => 'date',
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Automatically include the computed `status` in array/JSON output
     * (used by the stocks table + products modal on the frontend).
     */
    protected $appends = ['status'];

    /**
     * The single, human-facing status for this stock batch. Priority order
     * (most urgent first): Expired > Out of Stock > Active > Inactive. This
     * keeps every batch in exactly one bucket, matching the stocks page
     * filter options (Active, Inactive, Out of Stock, Expired, All Stocks).
     */
    public function getStatusAttribute(): string
    {
        if ($this->expiry_date && $this->expiry_date->lt(now())) {
            return 'Expired';
        }

        if ($this->quantity <= 0) {
            return 'Out of Stock';
        }

        return $this->is_active ? 'Active' : 'Inactive';
    }

    /**
     * A human-friendly, stable batch number derived from the primary key
     * (e.g. "STK-00042"). Generated on the fly rather than stored, so it
     * always matches the real database id.
     */
    public function stockNo(): string
    {
        return 'STK-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Whether this stock is currently a usable, ongoing "active" batch —
     * i.e. it is flagged active, still has quantity, and has not expired.
     * Used to enforce the "only one ongoing active batch per product" rule.
     */
    public function isOngoingActive(): bool
    {
        return $this->is_active
            && $this->quantity > 0
            && (! $this->expiry_date || $this->expiry_date->gte(now()));
    }

    /**
     * The product this stock entry belongs to.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope: stock items that have already expired.
     */
    public function scopeExpired($query)
    {
        return $query->whereNotNull('expiry_date')->where('expiry_date', '<', now());
    }

    /**
     * Scope: stock items expiring within the given number of days (default 30).
     */
    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [now(), now()->addDays($days)]);
    }

    /**
     * Scope: batches a customer can actually buy from — has quantity and has
     * not expired. The is_active flag is deliberately NOT part of this: the
     * active batch is just the one being drawn down right now, and every other
     * available batch is queued behind it. Single source of truth for
     * storefront availability (Product::availableStock(), withAvailableStock()).
     */
    public function scopeSellable($query)
    {
        return $query->where('quantity', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', now());
            });
    }

    /** Scope: the one ongoing active batch (flagged active, has quantity, not expired). */
    public function scopeOngoingActive($query)
    {
        return $query->sellable()->where('is_active', true);
    }

    /** Whether this batch still has quantity and has not expired (active flag ignored). */
    public function isAvailable(): bool
    {
        return $this->quantity > 0
            && (! $this->expiry_date || $this->expiry_date->gte(now()));
    }

    // ── Automatic active-batch rotation ─────────────────────────────────────

    /**
     * Picks the best batch out of a set of available ones: the one with the
     * best quantity AND the safest (furthest) expiry. Each batch gets a rank
     * for quantity (more is better) and a rank for expiry (later is better,
     * no expiry date is best); the lowest combined rank wins. Ties go to the
     * safer expiry, then the larger quantity, then the older batch.
     *
     * @param  Collection<int, Stock>  $batches
     */
    public static function pickBest(Collection $batches): ?Stock
    {
        if ($batches->count() <= 1) {
            return $batches->first();
        }

        $expiryKey = fn (Stock $s): int => $s->expiry_date ? $s->expiry_date->getTimestamp() : PHP_INT_MAX;

        $qtyRank = $batches->pluck('quantity')->unique()->sortDesc()->values()->flip();
        $expRank = $batches->map($expiryKey)->unique()->sortDesc()->values()->flip();

        return $batches->sort(function (Stock $a, Stock $b) use ($qtyRank, $expRank, $expiryKey) {
            $scoreA = $qtyRank[$a->quantity] + $expRank[$expiryKey($a)];
            $scoreB = $qtyRank[$b->quantity] + $expRank[$expiryKey($b)];

            return [$scoreA, -$expiryKey($a), -$a->quantity, $a->id]
               <=> [$scoreB, -$expiryKey($b), -$b->quantity, $b->id];
        })->first();
    }

    /**
     * Makes sure the product has exactly one ongoing active batch and returns
     * it (null when nothing is available at all).
     *
     *  - If a batch is already active, has quantity and is unexpired, it stays.
     *  - If the active batch ran out / expired (or none was ever active), the
     *    best remaining available batch is promoted (see pickBest()).
     *  - Every other batch of the product is flagged inactive.
     */
    public static function ensureActiveFor(int $productId): ?Stock
    {
        return DB::transaction(function () use ($productId) {
            $batches   = static::where('product_id', $productId)->lockForUpdate()->get();
            $available = $batches->filter(fn (Stock $s) => $s->isAvailable());

            $activeAvailable = $available->where('is_active', true);
            $chosen = $activeAvailable->isNotEmpty()
                ? static::pickBest($activeAvailable)
                : static::pickBest($available);

            if (! $chosen) {
                return null;
            }

            $staleIds = $batches->where('is_active', true)->pluck('id')->reject(fn ($id) => $id === $chosen->id);

            if ($staleIds->isNotEmpty()) {
                static::whereIn('id', $staleIds)->update(['is_active' => false]);
            }

            if (! $chosen->is_active) {
                $chosen->update(['is_active' => true]);
            }

            return $chosen;
        });
    }

    /**
     * Forces a specific batch to be the product's one active batch (every
     * other batch of the product is flagged inactive).
     */
    public static function makeActive(Stock $stock): Stock
    {
        return DB::transaction(function () use ($stock) {
            static::where('product_id', $stock->product_id)
                ->where('id', '!=', $stock->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            if (! $stock->is_active) {
                $stock->update(['is_active' => true]);
            }

            return $stock;
        });
    }

    /**
     * Takes $quantity units of a product, drawing from the active batch first
     * and rolling over to the next best batch whenever the active one runs
     * out — mid-order included. Whenever a batch is emptied, the next
     * available batch automatically becomes the active one.
     *
     * Must run inside the caller's order transaction so a failure rolls the
     * deductions back too.
     *
     * @return list<array{stock_id:int, quantity:int, depleted:bool}>  one entry per batch drawn
     *         from, in draw order; `depleted` is true when this order emptied that batch
     * @throws RuntimeException when the product doesn't have that much available
     */
    public static function deduct(int $productId, int $quantity): array
    {
        return DB::transaction(function () use ($productId, $quantity) {
            $total = (int) static::where('product_id', $productId)->sellable()->lockForUpdate()->get()->sum('quantity');

            if ($total < $quantity) {
                throw new RuntimeException("Only {$total} left in stock.");
            }

            $remaining   = $quantity;
            $allocations = [];

            while ($remaining > 0) {
                $active = static::ensureActiveFor($productId);

                if (! $active) {
                    throw new RuntimeException('Not enough stock available.');
                }

                $take = min($remaining, $active->quantity);
                $active->decrement('quantity', $take);

                $allocations[] = [
                    'stock_id' => $active->id,
                    'quantity' => $take,
                    'depleted' => $active->quantity <= 0,
                ];
                $remaining -= $take;
            }

            // If the last batch was emptied exactly, line up the next one now.
            static::ensureActiveFor($productId);

            return $allocations;
        });
    }

    /**
     * Scope: only stock with quantity remaining.
     */
    public function scopeInStock($query)
    {
        return $query->where('quantity', '>', 0);
    }
}