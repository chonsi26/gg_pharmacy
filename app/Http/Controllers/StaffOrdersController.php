<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff "Sales Records" (orders) screen.
 *
 * This is the same page the admin sees. Every order action delegates to
 * AdminOrdersController so the staff and admin screens always share one set
 * of business rules (kiosk-style manual order entry without prescription uploads,
 * payment/change, status transitions, 5-hour pickup expiry, stock release,
 * refund proof handling)
 * and can never drift apart. Only the route/guard (auth:staff) and the view
 * (staffs.orders) differ.
 *
 * This follows the same pattern StaffController uses for the dashboard charts.
 */
class StaffOrdersController extends Controller
{
    private ?AdminOrdersController $admin = null;

    // ── Page ─────────────────────────────────────────────────────────────────

    /**
     * Sales Records page. The table itself is filled by data() via fetch(),
     * so the view only needs the site branding and the signed-in staff member
     * (sidebar chip). Expired "For Pick Up" orders are swept on page load, so
     * the first paint never shows an order already past its 5-hour window.
     */
    public function index(): View
    {
        $this->admin()->autoExpireReadyOrders();

        return view('staffs.orders', [
            'logo2'    => Setting::get('logo2'),
            'siteName' => Setting::get('site_name', 'Pharmacy'),
            'staff'    => auth('staff')->user(),
            'q'        => '',
        ]);
    }

    // ── Data feed (JSON) ─────────────────────────────────────────────────────

    /** JSON feed for the table (includes the live-update signature); also sweeps expired "For Pick Up" orders. */
    public function data(): JsonResponse
    {
        return $this->admin()->data();
    }

    /**
     * Tiny "did anything change?" probe polled every few seconds by the page.
     * The table is only reloaded (data()) when this value differs from the
     * last one seen, so new orders appear live without a page refresh.
     */
    public function signature(): JsonResponse
    {
        return $this->admin()->signature();
    }

    // ── Manual order entry ("Add Order" button) ──────────────────────────────

    /**
     * Product feed for the Add Order kiosk (searchable, paged grid of product
     * cards with price, stock and prescription flag).
     */
    public function products(): JsonResponse
    {
        return $this->admin()->products();
    }

    /**
     * Registered-customer suggestions. The kiosk modal no longer asks for a
     * customer (manual orders always go under the default walk-in account),
     * so the page doesn't call this any more; it is kept so the existing
     * staff.orders.customers route keeps working.
     */
    public function customers(Request $request): JsonResponse
    {
        return $this->admin()->customers($request);
    }

    /**
     * Record an already-finished walk-in sale as a COMPLETED cash order.
     *
     * Request: `payment` (cash received), optional `order_date`, and
     * `items[n][product_id|quantity]`. The order is recorded under the default
     * walk-in account (registered automatically on first use); stock is
     * deducted from the available batches, all in one transaction.
     *
     * Walk-in sale: prescription-only products need no upload here, because
     * the staff member checks the customer's prescription in person (same rule
     * as the admin screen, since this delegates to AdminOrdersController).
     */
    public function store(Request $request): JsonResponse
    {
        return $this->admin()->store($request);
    }

    // ── Status transitions ───────────────────────────────────────────────────

    /** Pending → Confirmed ("Approve" button). */
    public function confirm(Order $order): JsonResponse
    {
        return $this->admin()->confirm($order);
    }

    /** Confirmed → Ready / For Pick Up ("Reserve" button). Starts the 5-hour clock. */
    public function ready(Order $order): JsonResponse
    {
        return $this->admin()->ready($order);
    }

    /**
     * Ready → Picked up / Completed (receipt "Submit").
     * Cash orders send the `payment` handed over by the customer; the change
     * is derived from it. App-paid orders are recorded at the exact total.
     */
    public function complete(Request $request, Order $order): JsonResponse
    {
        return $this->admin()->complete($request, $order);
    }

    /** Cancel from any non-terminal state; restocks the reserved quantity. */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        return $this->admin()->cancel($request, $order);
    }

    /** Record a refund (proof-of-refund image) for a cancelled, paid-online order. */
    public function refund(Request $request, Order $order): JsonResponse
    {
        return $this->admin()->refund($request, $order);
    }

    /** Soft-delete a finished (completed or cancelled) order. */
    public function destroy(Order $order): JsonResponse
    {
        return $this->admin()->destroy($order);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Resolved through the container (so OrderService is injected) and reused for the request. */
    private function admin(): AdminOrdersController
    {
        return $this->admin ??= app(AdminOrdersController::class);
    }
}