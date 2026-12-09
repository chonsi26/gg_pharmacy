<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Powers staffs/reports.blade.php (Inventory table + Sales table).
 *
 * Mirrors AdminReportsController so staff and admin see exactly the same
 * report figures. Only the guard (auth:staff), route names (staff.reports.*)
 * and the view (staffs.reports) differ.
 *
 * Inventory figures are scoped to stock batches CREATED in the selected period:
 *  - Total Stocks / Total Stock Qty     = batches created in the period / the quantity
 *                 they were received with (remaining quantity + units already ordered).
 *  - Remaining Stocks / Remaining Qty   = of those batches, the ones still sellable
 *                 (quantity > 0 and not expired) and the units left in them.
 *  - Expiring Soon / Expired            = sellable batches expiring within 30 days /
 *                 units still sitting in expired batches.
 *  - Total Stock Unit Cost              = sum(unit_cost x received quantity) of those batches.
 *  - Gross Profit                       = Sales - cost of the units sold (picked_up orders).
 *
 * Everything is computed from the live database:
 *  - Stocks Purchased (JSON key "purchases") = total NUMBER of stock records
 *                 (rows in `stocks`) of the product. With a period filter, only
 *                 records created (stocks.created_at) in the period are counted.
 *  - Total Products Orders (JSON key "unitsSold") = total NUMBER of orders containing the
 *                 product: every non-cancelled, non-deleted order (pending,
 *                 confirmed, ready, picked_up), dated by orders.created_at.
 *  - Total Purchases (JSON key "totalPurchases") = units customers purchased: the sum
 *                 of order_items.quantity of every non-cancelled, non-deleted order,
 *                 dated by orders.created_at.
 *  - Sales      = revenue (order_items.subtotal) of completed orders only
 *                 (status "picked_up"), dated by orders.picked_up_at
 *                 (falls back to updated_at).
 *  - Stock on hand (Total Stocks / Total Stock Quantity) = ALL stock batches of
 *                 the product (count / sum of stocks.quantity) right now; it is a
 *                 snapshot and is NOT affected by the period filter.
 */
class StaffReportsController extends Controller
{
    private const PERIODS = ['week', 'month', 'all'];

    // ── Page ─────────────────────────────────────────────────────────────────

    public function index(): View
    {
        $logo2    = Setting::get('logo2');
        $siteName = Setting::get('site_name', 'Pharmacy');

        return view('staffs.reports', compact('logo2', 'siteName'));
    }

    // ── JSON data (?period=week|month|all) ───────────────────────────────────

    public function data(Request $request): JsonResponse
    {
        $period = $request->query('period', 'all');
        if (! in_array($period, self::PERIODS, true)) {
            $period = 'all';
        }

        $start = $this->periodStart($period);

        $products   = $this->productRows($start);
        $brands     = $this->groupRows($products, 'brand', 'No Brand', DB::table('brands')->pluck('name')->all());
        $categories = $this->groupRows($products, 'category', 'Uncategorized', DB::table('categories')->pluck('name')->all());

        $brandRows = $brands->map(fn ($g) => [
            'brand'         => $g['name'],
            'totalProducts' => $g['totalProducts'],
            'purchases'     => $g['purchases'],
            'totalPurchases' => $g['totalPurchases'],
            'mostSold'      => $g['mostSold'],
            'sales'         => $g['sales'],
        ])->sortByDesc('sales')->values();

        $categoryRows = $categories->map(fn ($g) => [
            'category'      => $g['name'],
            'totalProducts' => $g['totalProducts'],
            'totalBrands'   => $g['totalBrands'],
            'purchases'     => $g['purchases'],
            'totalPurchases' => $g['totalPurchases'],
            'sales'         => $g['sales'],
            'mostSold'      => $g['mostSold'],
        ])->sortByDesc('sales')->values();

        return response()->json([
            'period' => $period,
            'label'  => $this->periodLabel($period, $start),
            'totals' => [
                'products'  => $products->count(),
                'purchases' => $products->sum('purchases'),
                'totalPurchases' => $products->sum('totalPurchases'),
                'unitsSold' => $products->sum('unitsSold'),
                'sales'     => round($products->sum('sales'), 2),
                'stockCost' => round($products->sum('stockCost'), 2),
                'cogs'      => round($products->sum('cogs'), 2),
                'profit'    => round($products->sum('profit'), 2),
            ],
            'products'   => $products->values(),
            'brands'     => $brandRows,
            'categories' => $categoryRows,
        ]);
    }

    // ── Aggregation ──────────────────────────────────────────────────────────

    /**
     * One row per product with inventory and sales figures.
     */
    private function productRows(?Carbon $start)
    {
        $stockStats         = $this->stockStatsByProduct($start);
        $purchaseStats      = $this->purchasesByProduct($start);
        $unitsSoldStats     = $this->ordersByProduct($start);
        $totalPurchaseStats = $this->totalPurchasesByProduct($start);
        $salesStats         = $this->salesByProduct($start);
        $costStats          = $this->costOfGoodsSoldByProduct($start);

        $empty = ['batches' => 0, 'stockQty' => 0, 'remainingBatches' => 0, 'remainingQty' => 0,
                  'expiringSoon' => 0, 'expiredQty' => 0, 'stockCost' => 0.0];

        return DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->orderBy('p.name')
            ->get(['p.id', 'p.name', 'c.name as category', 'b.name as brand'])
            ->map(function ($p) use ($stockStats, $purchaseStats, $unitsSoldStats, $totalPurchaseStats, $salesStats, $costStats, $empty) {
                $stock  = $stockStats[$p->id] ?? $empty;
                $sale   = $salesStats[$p->id] ?? null;
                $amount = round((float) ($sale->amount ?? 0), 2);
                $cogs   = round((float) ($costStats[$p->id] ?? 0), 2);

                return [
                    'id'               => $p->id,
                    'name'             => $p->name,
                    'category'         => $p->category ?: 'Uncategorized',
                    'brand'            => $p->brand ?: 'No Brand',
                    // Inventory
                    'stocks'           => $stock['batches'],
                    'remainingStocks'  => $stock['remainingBatches'],
                    'stockQty'         => $stock['stockQty'],
                    'qty'              => $stock['remainingQty'],
                    'expiringSoon'     => $stock['expiringSoon'],
                    'expiredQty'       => $stock['expiredQty'],
                    // Sales
                    'purchases'        => (int) ($purchaseStats[$p->id] ?? 0),
                    'totalPurchases'   => (int) ($totalPurchaseStats[$p->id] ?? 0),
                    'unitsSold'        => (int) ($unitsSoldStats[$p->id] ?? 0),
                    'unitsPickedUp'    => (int) ($sale->units ?? 0),
                    'stockCost'        => round($stock['stockCost'], 2),
                    'cogs'             => $cogs,
                    'sales'            => $amount,
                    'profit'           => round($amount - $cogs, 2),
                ];
            });
    }

    /**
     * Per product, over the stock batches created in the period: batch counts,
     * received / remaining quantity, expiry buckets and the cost of what was bought.
     *
     * @return array<int, array<string, int|float>>
     */
    private function stockStatsByProduct(?Carbon $start): array
    {
        $ordered = $this->orderedByStock();
        $today   = now()->startOfDay();
        $soon    = now()->addDays(30)->endOfDay();
        $out     = [];

        DB::table('stocks')
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->get(['id', 'product_id', 'quantity', 'unit_cost', 'expiry_date'])
            ->each(function ($s) use (&$out, $ordered, $today, $soon) {
                $row = $out[$s->product_id] ?? [
                    'batches' => 0, 'stockQty' => 0, 'remainingBatches' => 0, 'remainingQty' => 0,
                    'expiringSoon' => 0, 'expiredQty' => 0, 'stockCost' => 0.0,
                ];

                $qty      = max(0, (int) $s->quantity);
                $received = $qty + (int) ($ordered[$s->id] ?? 0);
                $expiry   = $s->expiry_date ? Carbon::parse($s->expiry_date) : null;
                $expired  = $expiry && $expiry->lt($today);

                $row['batches']   += 1;
                $row['stockQty']  += $received;
                $row['stockCost'] += $received * (float) $s->unit_cost;

                if ($expired) {
                    $row['expiredQty'] += $qty;
                } elseif ($qty > 0) {
                    $row['remainingBatches'] += 1;
                    $row['remainingQty']     += $qty;
                    if ($expiry && $expiry->lte($soon)) {
                        $row['expiringSoon'] += 1;
                    }
                }

                $out[$s->product_id] = $row;
            });

        return $out;
    }

    /**
     * Units ever drawn from each stock batch by live (non-cancelled, non-deleted) orders,
     * so received quantity = quantity left + units ordered. Uses the order_item_stocks
     * ledger; older order items without ledger rows fall back to order_items.stock_id.
     *
     * @return array<int, int>  stock_id => units
     */
    private function orderedByStock(): array
    {
        $ledger = DB::table('order_item_stocks as ois')
            ->join('order_items as oi', 'oi.id', '=', 'ois.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('o.deleted_at')
            ->where('o.status', '!=', 'cancelled')
            ->whereNotNull('ois.stock_id')
            ->groupBy('ois.stock_id')
            ->selectRaw('ois.stock_id as stock_id, SUM(ois.quantity) as units')
            ->pluck('units', 'stock_id');

        $legacy = $this->legacyItems()
            ->where('o.status', '!=', 'cancelled')
            ->groupBy('oi.stock_id')
            ->selectRaw('oi.stock_id as stock_id, SUM(oi.quantity) as units')
            ->pluck('units', 'stock_id');

        $out = [];
        foreach ([$ledger, $legacy] as $set) {
            foreach ($set as $stockId => $units) {
                $out[$stockId] = ($out[$stockId] ?? 0) + (int) $units;
            }
        }

        return $out;
    }

    /** Order items (live orders) that have a stock_id but no order_item_stocks ledger rows. */
    private function legacyItems()
    {
        return DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('o.deleted_at')
            ->whereNotNull('oi.stock_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('order_item_stocks as x')
                ->whereColumn('x.order_item_id', 'oi.id'));
    }

    /**
     * Cost of the units sold (picked_up orders in the period): units x the unit_cost
     * of the batch each unit came from. Used for Gross Profit.
     *
     * @return array<int, float>  product_id => cost
     */
    private function costOfGoodsSoldByProduct(?Carbon $start): array
    {
        $dated = fn ($q) => $q->when($start, fn ($q) => $q->whereRaw('COALESCE(o.picked_up_at, o.updated_at) >= ?', [$start]));

        $ledger = $dated(DB::table('order_item_stocks as ois')
            ->join('order_items as oi', 'oi.id', '=', 'ois.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('stocks as s', 's.id', '=', 'ois.stock_id')
            ->whereNull('o.deleted_at')
            ->where('o.status', 'picked_up'))
            ->groupBy('oi.product_id')
            ->selectRaw('oi.product_id as product_id, SUM(ois.quantity * s.unit_cost) as cost')
            ->pluck('cost', 'product_id');

        $legacy = $dated($this->legacyItems()
            ->join('stocks as s', 's.id', '=', 'oi.stock_id')
            ->where('o.status', 'picked_up'))
            ->groupBy('oi.product_id')
            ->selectRaw('oi.product_id as product_id, SUM(oi.quantity * s.unit_cost) as cost')
            ->pluck('cost', 'product_id');

        $out = [];
        foreach ([$ledger, $legacy] as $set) {
            foreach ($set as $productId => $cost) {
                $out[$productId] = ($out[$productId] ?? 0) + (float) $cost;
            }
        }

        return $out;
    }

    /**
     * Stocks Purchased — per product: total number of stock records in the
     * 'stocks' table (limited to records created in the period when selected).
     */
    private function purchasesByProduct(?Carbon $start)
    {
        return DB::table('stocks')
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->groupBy('product_id')
            ->selectRaw('product_id, COUNT(*) as units')
            ->pluck('units', 'product_id');
    }

    /**
     * Total Products Orders — per product: total number of orders in the 'orders' table
     * that contain the product (non-cancelled, non-deleted) created in the period.
     */
    private function ordersByProduct(?Carbon $start)
    {
        return DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('o.deleted_at')
            ->where('o.status', '!=', 'cancelled')
            ->when($start, fn ($q) => $q->where('o.created_at', '>=', $start))
            ->groupBy('oi.product_id')
            ->selectRaw('oi.product_id, COUNT(DISTINCT oi.order_id) as units')
            ->pluck('units', 'product_id');
    }

    /**
     * Total Purchases — per product: units purchased by customers, i.e. the sum of
     * order_items.quantity over the 'orders' + 'order_items' tables
     * (non-cancelled, non-deleted orders created in the period).
     */
    private function totalPurchasesByProduct(?Carbon $start)
    {
        return DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('o.deleted_at')
            ->where('o.status', '!=', 'cancelled')
            ->when($start, fn ($q) => $q->where('o.created_at', '>=', $start))
            ->groupBy('oi.product_id')
            ->selectRaw('oi.product_id, SUM(oi.quantity) as units')
            ->pluck('units', 'product_id');
    }

    /**
     * Per product: revenue from completed (picked_up) orders.
     */
    private function salesByProduct(?Carbon $start)
    {
        return DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('o.deleted_at')
            ->where('o.status', 'picked_up')
            ->when($start, fn ($q) => $q->whereRaw('COALESCE(o.picked_up_at, o.updated_at) >= ?', [$start]))
            ->groupBy('oi.product_id')
            ->selectRaw('oi.product_id, SUM(oi.quantity) as units, SUM(oi.subtotal) as amount')
            ->get()
            ->keyBy('product_id');
    }

    /**
     * Roll product rows up by brand or category. Empty brands/categories
     * (no products yet) are still listed with zeros.
     */
    private function groupRows($products, string $key, string $fallback, array $allNames)
    {
        $groups = $products->groupBy($key);

        foreach ($allNames as $name) {
            if (! $groups->has($name)) {
                $groups->put($name, collect());
            }
        }

        return $groups->map(function ($list, $name) {
            $top = $list->sortByDesc('unitsSold')->first();

            return [
                'name'          => $name,
                'totalProducts' => $list->count(),
                'totalBrands'   => $list->pluck('brand')->unique()->count(),
                'purchases'     => (int) $list->sum('purchases'),
                'totalPurchases' => (int) $list->sum('totalPurchases'),
                'sales'         => round($list->sum('sales'), 2),
                'mostSold'      => $top && $top['unitsSold'] > 0
                    ? "{$top['name']} (" . number_format($top['unitsSold']) . ($top['unitsSold'] === 1 ? ' order)' : ' orders)')
                    : '—',
            ];
        })->values();
    }

    // ── Dates ────────────────────────────────────────────────────────────────

    private function periodStart(string $period): ?Carbon
    {
        return match ($period) {
            'week'  => now()->startOfWeek(Carbon::MONDAY)->startOfDay(),
            'month' => now()->startOfMonth(),
            default => null,
        };
    }

    private function periodLabel(string $period, ?Carbon $start): string
    {
        if (! $start) {
            return 'All time';
        }

        return ($period === 'week' ? 'This week' : 'This month')
            . ' (since ' . $start->format('M j, Y') . ')';
    }
}