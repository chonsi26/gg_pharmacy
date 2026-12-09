<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * An order sitting in "ready" status (i.e. set aside and waiting for
     * pickup) longer than this is treated as an expired reservation and
     * auto-cancelled.
     */
    public const PICKUP_EXPIRY_HOURS = 5;

    /**
     * Deduct `$quantity` units from `$product`. Draws from the active batch
     * first; when it runs out mid-order, the next best batch (best quantity +
     * safest expiry) automatically becomes the active one and supplies the
     * rest. Every batch used is recorded in order_item_stocks so cancelling
     * restores each part precisely; `$item->stock_id` keeps the first batch
     * used. Throws RuntimeException when total stock is insufficient.
     */
    public function deductStock(Product $product, int $quantity, OrderItem $item): void
    {
        DB::transaction(function () use ($product, $quantity, $item) {
            $allocations = Stock::deduct($product->id, $quantity);

            foreach ($allocations as $slice) {
                $item->allocations()->create($slice);
            }

            $item->update(['stock_id' => $allocations[0]['stock_id']]);
        });
    }

    /**
     * Add every order item's quantity back to the exact batch(es) it was
     * deducted from. If the order had emptied the batch that was active when
     * it was placed (so the next batch took over), that original batch
     * becomes the active one again; otherwise the product just keeps an
     * active batch.
     * Orders placed before allocations were recorded fall back to
     * `stock_id`. A deleted batch (stock_id nulled by nullOnDelete) is
     * skipped — there's nothing to restore it to.
     */
    public function releaseStock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order->loadMissing('items.allocations');

            // product_id => id of the batch that was active when the order was
            // placed, set only when the order emptied it (i.e. caused a rollover).
            $productIds = [];

            foreach ($order->items as $item) {
                $productIds[$item->product_id] = null;

                if ($item->allocations->isNotEmpty()) {
                    $slices = $item->allocations->sortBy('id')->values();

                    foreach ($slices as $slice) {
                        if ($slice->stock_id) {
                            Stock::whereKey($slice->stock_id)->increment('quantity', $slice->quantity);
                        }
                    }

                    // The first slice is the batch that was active at order time.
                    if ($slices->first()->depleted && $slices->first()->stock_id) {
                        $productIds[$item->product_id] = $slices->first()->stock_id;
                    }
                } elseif ($item->stock_id) {
                    Stock::whereKey($item->stock_id)->increment('quantity', $item->quantity);
                }

            }

            foreach ($productIds as $productId => $originalStockId) {
                $original = $originalStockId ? Stock::find($originalStockId) : null;

                if ($original && $original->isAvailable()) {
                    Stock::makeActive($original);   // hand the active role back
                } else {
                    Stock::ensureActiveFor($productId);
                }
            }
        });
    }

    /**
     * Find this user's (or, with no argument, everyone's) "ready" orders
     * whose ready_at has passed the pickup window, restock them, and mark
     * them cancelled with reason "Order expired". Called opportunistically
     * whenever the orders page is loaded so the status is always fresh,
     * without needing a queue worker or scheduled task running.
     *
     * App-paid orders are skipped: they're already paid for and have no
     * pickup timer (Order::hasPickupTimer()).
     */
    public function autoExpireReadyOrders(?int $userId = null): void
    {
        $cutoff = Carbon::now()->subHours(self::PICKUP_EXPIRY_HOURS);

        $query = Order::where('status', 'ready')
            ->where('payment_method', '!=', 'app')
            ->whereNotNull('ready_at')
            ->where('ready_at', '<=', $cutoff);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $query->with('items.allocations')->get()->each(function (Order $order) {
            DB::transaction(function () use ($order) {
                $this->releaseStock($order);
                $order->markCancelled('Order expired');
            });
        });
    }
}