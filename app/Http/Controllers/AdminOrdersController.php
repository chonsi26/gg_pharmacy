<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SmsService;
use App\Support\ResetsAutoIncrement;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminOrdersController extends Controller
{
    /** How long a "ready" (For Pick Up) order is held before it expires. */
    public const PICKUP_WINDOW_HOURS = 5;

    /** Cancellation reason recorded on orders that were never picked up in time. */
    public const EXPIRED_REASON = 'Order expired';

    /**
     * Manual (walk-in) orders are always recorded under this account. It is
     * registered automatically on the first manual order, already phone
     * verified, with the default password below.
     */
    public const DEFAULT_CUSTOMER_PHONE    = '09171589782';
    public const DEFAULT_CUSTOMER_PASSWORD = 'admin123';

    /**
     * Maps DB statuses to the keys the orders.blade.php UI uses.
     * ready → "approved" (the "For Pick Up" tab), picked_up → "completed".
     */
    private const UI_STATUS = [
        'pending'   => 'pending',
        'confirmed' => 'confirmed',
        'ready'     => 'approved',
        'picked_up' => 'completed',
        'cancelled' => 'cancelled',
    ];

    public function __construct(private readonly OrderService $orderService)
    {
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Data feed for the Sales Records page
    // ─────────────────────────────────────────────────────────────────────

    /**
     * JSON feed consumed by orders.blade.php. Every call first sweeps
     * expired pickups, so the table never shows a stale "For Pick Up" order
     * that has already run past its 5-hour window.
     */
    public function data(): JsonResponse
    {
        $expired = $this->autoExpireReadyOrders();

        // Taken BEFORE the orders are read: if an order arrives while this
        // request runs, the next signature poll sees a different value and
        // reloads, so nothing can slip through the gap.
        $signature = $this->ordersSignature();

        $orders = Order::with([
                'user' => fn ($q) => $q->withTrashed(),
                'items.product',
            ])
            ->latest()
            ->get()
            ->map(fn (Order $order) => $this->transform($order))
            ->values();

        return response()->json([
            'orders'        => $orders,
            'expired_count' => $expired,
            'signature'     => $signature,
        ]);
    }

    /**
     * Tiny "did anything change?" probe, polled every few seconds by
     * orders.blade.php. One aggregate query, no models and no relations, so
     * it is cheap enough to run often; the page only downloads the full
     * order list (data()) when this value differs from the last one it saw.
     *
     * It changes when an order is placed (count / max id), updated by the
     * customer or staff, e.g. status change, proof or prescription upload
     * (max updated_at), deleted, or the table is reset (count).
     */
    public function signature(): JsonResponse
    {
        return response()->json(['signature' => $this->ordersSignature()]);
    }

    private function ordersSignature(): string
    {
        $row = Order::query()
            ->selectRaw('COUNT(*) as total, MAX(id) as last_id, MAX(updated_at) as last_update')
            ->first();

        return md5($row->total . '|' . $row->last_id . '|' . $row->last_update);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Manual order entry ("Add Order" button)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Product feed for the Add Order kiosk: every active product that has
     * sellable stock, with its image. Stock is eager-loaded in the same query
     * (withAvailableStock) so there is no per-product query.
     */
    public function products(): JsonResponse
    {
        $products = Product::active()
            ->hasAvailableStock()
            ->withAvailableStock()
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id'                   => $p->id,
                'name'                 => $p->name,
                'generic'              => $p->generic_name,
                'code'                 => $p->code_name,
                'image'                => $this->imageUrl($p->image),
                'price'                => $p->price,
                'stock'                => $p->availableStock(),
                'requiresPrescription' => (bool) $p->requires_prescription,
            ])
            ->values();

        return response()->json(['products' => $products]);
    }

    /**
     * Customer suggestions for the Add Order modal: active registered users
     * whose FIRST NAME starts with the typed text (max 8). The password is
     * never sent — it is hashed, and the modal only shows a masked value.
     */
    public function customers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['customers' => []]);
        }

        $customers = User::where('is_active', true)
            ->where('first_name', 'like', addcslashes($q, '\\%_') . '%')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(8)
            ->get()
            ->map(fn (User $u) => [
                'id'             => $u->id,
                'first_name'     => $u->first_name,
                'last_name'      => $u->last_name,
                'full_name'      => $u->full_name,
                // Walk-in placeholder emails are internal, so show them as empty.
                'email'          => str_ends_with((string) $u->email, '@walkin.local') ? '' : (string) $u->email,
                'contact_number' => $u->contact_number,
                'address'        => $u->address,
                'photo'          => $this->imageUrl($u->profile_picture),
            ])
            ->values();

        return response()->json(['customers' => $customers]);
    }

    /**
     * Record an already-finished walk-in sale as a COMPLETED, cash order.
     *
     * There is no customer or payment-method input: the order is always cash
     * and always recorded under the default walk-in account
     * (DEFAULT_CUSTOMER_PHONE), which is registered automatically the first
     * time it is needed. Each item's quantity is deducted from the available
     * stock batches, all in one transaction, so a stock problem leaves no
     * half-created order or customer behind.
     *
     * Walk-in sale: prescription-only products need no upload here, because
     * the admin checks the customer's prescription in person.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payment'                   => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'order_date'                => ['nullable', 'date', 'before_or_equal:now'],
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.product_id'        => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity'          => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'payment.required'            => 'Please enter the payment amount received.',
            'payment.numeric'             => 'Enter a valid payment amount.',
            'payment.min'                 => 'Enter a valid payment amount.',
            'items.required'              => 'Add at least one product.',
            'items.*.product_id.distinct' => 'The same product is listed more than once.',
            '*.image'                     => 'Uploaded files must be images.',
            '*.max'                       => 'Uploaded images may not be larger than 5 MB.',
        ]);

        $when = ! empty($data['order_date']) ? Carbon::parse($data['order_date']) : now();

        $order = DB::transaction(function () use ($request, $data, $when) {
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $lines    = [];
            $subtotal = 0.0;

            // 1) Validate everything (stock) before touching any data.
            foreach (array_values($data['items']) as $i => $line) {
                $product = $products[$line['product_id']];
                $qty     = (int) $line['quantity'];

                // The line may span several batches: the total across all of them
                // must cover it, and deductStock() rolls over between batches.
                if ($product->availableStock() < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough available stock for \"{$product->name}\" (requested {$qty}, only {$product->availableStock()} left).",
                    ]);
                }

                $lineSubtotal = round($product->price * $qty, 2);
                $subtotal    += $lineSubtotal;

                $lines[] = compact('i', 'product', 'qty', 'lineSubtotal');
            }

            // Cash: the money received must cover the total.
            $payment = round((float) $data['payment'], 2);

            if ($payment < round($subtotal, 2)) {
                throw ValidationException::withMessages(['payment' => 'The payment is less than the order total.']);
            }

            // 2) Customer (default walk-in account) + order.
            $customer = $this->resolveDefaultCustomer();

            $order = new Order([
                'user_id'        => $customer->id,
                'order_number'   => Order::generateOrderNumber(),
                'status'         => 'picked_up',
                'subtotal'       => round($subtotal, 2),
                'total'          => round($subtotal, 2),
                'payment'        => $payment,
                'payment_method' => 'cash',
                'confirmed_at'   => $when,
                'ready_at'       => $when,
                'picked_up_at'   => $when,
            ]);
            $order->created_at = $when;
            $order->save();

            foreach ($lines as $l) {
                $item = OrderItem::create([
                    'order_id'          => $order->id,
                    'product_id'        => $l['product']->id,
                    'quantity'          => $l['qty'],
                    'unit_price'        => $l['product']->price,
                    'unit_old_price'    => $l['product']->old_price,
                    'subtotal'          => $l['lineSubtotal'],
                ]);

                try {
                    $this->orderService->deductStock($l['product'], $l['qty'], $item);
                } catch (\RuntimeException $e) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough available stock for \"{$l['product']->name}\". " . $e->getMessage(),
                    ]);
                }
            }

            return $order;
        });

        // The quoted order number is picked up by LogAdminActivity as the log label.
        return $this->ok("Order \"{$order->order_number}\" recorded as completed.", $order);
    }

    /**
     * Stores an upload on the public disk and returns the public-relative
     * path ("storage/…") so asset() can serve it — same convention as
     * proof_of_refund. Returns null when nothing was uploaded.
     */
    private function storePublic($file, string $dir): ?string
    {
        return $file ? 'storage/' . $file->store($dir, 'public') : null;
    }

    /**
     * The default walk-in customer every manual order is recorded under.
     *
     * Found by its phone number (DEFAULT_CUSTOMER_PHONE). When it is not
     * registered yet it is created right now — password "admin123" (hashed by
     * the User cast) and the phone already verified, so it never goes through
     * OTP. An existing account is reused untouched.
     */
    private function resolveDefaultCustomer(): User
    {
        $find = fn () => User::withTrashed()->where('contact_number', self::DEFAULT_CUSTOMER_PHONE)->first();

        $user = $find();

        if (! $user) {
            try {
                $user = new User([
                    'first_name'     => 'Walk-in',
                    'last_name'      => 'Customer',
                    // users.email is optional; the placeholder marks it as internal
                    // (the admin screens show @walkin.local emails as empty).
                    'email'          => 'walkin-' . Str::lower(Str::random(12)) . '@walkin.local',
                    'contact_number' => self::DEFAULT_CUSTOMER_PHONE,
                    'password'       => self::DEFAULT_CUSTOMER_PASSWORD,
                    'is_active'      => true,
                ]);
                // Not mass-assignable on User, so set it directly: already verified.
                $user->phone_verified_at = now();
                $user->save();
            } catch (QueryException $e) {
                // Two first orders raced and the other one registered it first.
                $user = $find() ?? throw $e;
            }
        }

        if ($user->trashed() || ! $user->is_active) {
            throw ValidationException::withMessages([
                'items' => 'The default walk-in account (' . self::DEFAULT_CUSTOMER_PHONE . ') is deactivated or deleted. Reactivate it to record manual orders.',
            ]);
        }

        return $user;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Auto-expiry (5-hour pickup window)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Cancels every order that has been "ready" for pickup for 5 hours or
     * more, with the cancellation reason "Order expired", and returns the
     * reserved stock to its batch.
     *
     * Safe to call repeatedly / from several places (page loads, the JS
     * poller, the scheduler): each order is re-checked under a row lock
     * inside its own transaction, so it can't be cancelled or restocked
     * twice, and an order picked up a moment earlier is left alone.
     *
     * @return int number of orders that were expired by this call
     */
    public function autoExpireReadyOrders(): int
    {
        $cutoff = now()->subHours(self::PICKUP_WINDOW_HOURS);

        // App-paid orders have no pickup timer, so only cash orders expire.
        $candidateIds = Order::where('status', 'ready')
            ->where('payment_method', '!=', 'app')
            ->whereNotNull('ready_at')
            ->where('ready_at', '<=', $cutoff)
            ->pluck('id');

        $expired = 0;

        foreach ($candidateIds as $id) {
            DB::transaction(function () use ($id, $cutoff, &$expired) {
                $order = Order::lockForUpdate()->find($id);

                // Re-check now that we hold the lock.
                if (
                    ! $order
                    || $order->status !== 'ready'
                    || ! $order->hasPickupTimer()
                    || $order->ready_at === null
                    || $order->ready_at->gt($cutoff)
                ) {
                    return;
                }

                $this->orderService->releaseStock($order);
                $order->markCancelled(self::EXPIRED_REASON);

                $expired++;
            });
        }

        return $expired;
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Status transitions
    // ─────────────────────────────────────────────────────────────────────

    /** Pending → Confirmed ("Approve" button). */
    public function confirm(Order $order): JsonResponse
    {
        if ($order->status !== 'pending') {
            return $this->fail('Only pending orders can be approved.');
        }

        $order->markConfirmed();

        return $this->ok("Order {$order->order_number} confirmed.", $order);
    }

    /** Confirmed → Ready / For Pick Up ("Reserve" button). Starts the 5-hour clock (cash orders only). */
    public function ready(Order $order): JsonResponse
    {
        if ($order->status !== 'confirmed') {
            return $this->fail('Only confirmed orders can be reserved for pick up.');
        }

        if ($order->isOnlinePayment() && ! $order->hasProofOfPayment()) {
            return $this->fail('The customer has not uploaded proof of payment yet.');
        }

        $order->markReady();

        $this->notifyReadyForPickup($order);

        return $this->ok("Order {$order->order_number} is now ready for pick up.", $order);
    }

    /**
     * Texts the customer that their order is ready for pick up. Sent only
     * after the status change is saved, and never allowed to break it: an
     * SMS problem is logged, but the order stays "ready".
     *
     * The idempotency key is built from the order, so a double click or a
     * retry can never send the customer the same text twice.
     */
    private function notifyReadyForPickup(Order $order): void
    {
        $customer = $order->user; // null when the account was deleted: nobody to text

        if (! $customer) {
            return;
        }

        $message = "Hi {$customer->first_name}, your order {$order->order_number} is ready for pick up.";

        $message .= $order->hasPickupTimer()
            ? ' Please pick it up within ' . self::PICKUP_WINDOW_HOURS . ' hours or it will be cancelled.'
            : ' It is already paid and will be held for you.';

        try {
            SmsService::send(
                $customer,
                $message,
                'Order Update',
                // Includes ready_at: order IDs restart at 1 after "Reset orders", so the ID alone
                // would reuse an old key and Relay would silently skip the new SMS.
                "order-{$order->id}-ready-" . ($order->ready_at?->timestamp ?? now()->timestamp)
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Ready → Picked up / Completed (receipt "Submit").
     *
     * Cash orders must send the `payment` the customer handed over, and it
     * must cover the total. App-paid orders were already paid online, so
     * their payment is recorded as the exact total (no change).
     */
    public function complete(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'payment' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'payment.numeric' => 'Enter a valid payment amount.',
            'payment.min'     => 'Enter a valid payment amount.',
            'payment.max'     => 'The payment amount is too large.',
        ]);

        // Sweep first: an order past its window must not be completable.
        $this->autoExpireReadyOrders();
        $order->refresh();

        if ($order->status === 'cancelled' && $order->cancellation_reason === self::EXPIRED_REASON) {
            return $this->fail('This order has expired and was cancelled.');
        }

        if ($order->status !== 'ready') {
            return $this->fail('Only orders that are ready for pick up can be completed.');
        }

        if ($order->isOnlinePayment()) {
            $payment = (float) $order->total;
        } else {
            if (! $request->filled('payment')) {
                return $this->fail('Enter the payment amount received from the customer.');
            }

            $payment = round((float) $request->input('payment'), 2);

            if ($payment < (float) $order->total) {
                return $this->fail('The payment is less than the order total.');
            }
        }

        $order->markPickedUp($payment);

        return $this->ok("Order {$order->order_number} completed.", $order);
    }

    /** Cancel from any non-terminal state; restocks the reserved quantity. */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = trim($validated['reason'] ?? '') ?: 'Cancelled by pharmacy';

        $cancelled = DB::transaction(function () use ($order, $reason) {
            $locked = Order::lockForUpdate()->find($order->id);

            if (! $locked || $locked->isTerminal()) {
                return false;
            }

            $this->orderService->releaseStock($locked);
            $locked->markCancelled($reason);

            return true;
        });

        if (! $cancelled) {
            return $this->fail('This order can no longer be cancelled.');
        }

        return $this->ok("Order {$order->order_number} cancelled — {$reason}.", $order->refresh());
    }

    /**
     * Record a refund for a cancelled order the customer already paid for
     * online. Requires an uploaded proof-of-refund image and can only be done
     * once per order.
     */
    public function refund(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'proof_of_refund' => ['required', 'image', 'max:5120'], // 5 MB
        ], [
            'proof_of_refund.required' => 'Please upload a proof of refund.',
            'proof_of_refund.image'    => 'The proof of refund must be an image.',
            'proof_of_refund.max'      => 'The proof of refund may not be larger than 5 MB.',
        ]);

        if (! $order->needsRefund()) {
            return $this->fail('Only cancelled orders that were paid online can be refunded.');
        }

        if ($order->hasProofOfRefund()) {
            return $this->fail('This order has already been refunded.');
        }

        $path = $request->file('proof_of_refund')->store('refund-proofs', 'public');

        // Stored as a public-relative URL path so asset() can serve it,
        // matching how proof_of_payment is exposed in transform().
        $order->update(['proof_of_refund' => 'storage/' . $path]);

        return $this->ok("Refund recorded for order {$order->order_number}.", $order);
    }

    /** Soft-delete a finished (completed or cancelled) order. */
    public function destroy(Order $order): JsonResponse
    {
        if (! $order->isTerminal()) {
            return $this->fail('Only completed or cancelled orders can be deleted.');
        }

        $order->delete();

        return $this->ok("Order {$order->order_number} deleted.");
    }

    /**
     * Reset: permanently delete every row in `order_items` and `orders`
     * (including soft-deleted orders). Only database rows are removed —
     * uploaded files (payment proofs, prescriptions, refund proofs) stay
     * on disk. Order items go first, then the orders, in one transaction.
     */
    public function reset(): JsonResponse
    {
        [$orders, $items] = DB::transaction(function () {
            $items  = OrderItem::query()->delete();
            $orders = Order::withTrashed()->forceDelete(); // bypass SoftDeletes: real DELETE

            return [$orders, $items];
        });

        // Next order / order item starts again at id 1.
        ResetsAutoIncrement::run(['order_items', 'orders']);

        return $this->ok("Orders reset — {$orders} order(s) and {$items} order item(s) deleted.");
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Helpers
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Turns a stored image value into a browsable URL. Handles full URLs,
     * paths already relative to /public ("storage/…", "images/…"), and bare
     * paths that live on the public disk ("products/abc.jpg").
     */
    private function imageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (preg_match('#^(https?:)?//|^data:#i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (file_exists(public_path($path))) {
            return asset($path);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        // Unknown location: fall back to the path as given.
        return asset($path);
    }

    /** Shapes an Order into the object orders.blade.php's JS expects. */
    private function transform(Order $order): array
    {
        // No due date for app-paid orders: they have no pickup timer.
        $dueAt = $order->status === 'ready' && $order->ready_at && $order->hasPickupTimer()
            ? $order->ready_at->copy()->addHours(self::PICKUP_WINDOW_HOURS)
            : null;

        return [
            'dbId'         => $order->id,
            'id'           => $order->order_number,
            'customer'     => $order->user?->full_name ?? 'Deleted user',
            'customerPhoto'=> $this->imageUrl($order->user?->profile_picture),
            'customerPhone'=> $order->user?->contact_number,
            // Walk-in sales are recorded under the default account; their
            // prescriptions are checked in person, so none are ever attached.
            'isWalkIn'     => $order->user?->contact_number === self::DEFAULT_CUSTOMER_PHONE,
            'date'         => $order->created_at->format('M j · g:i A'),
            'payment'      => $order->isOnlinePayment() ? 'online' : 'cash',
            'status'       => self::UI_STATUS[$order->status] ?? $order->status,
            'total'        => $order->total,
            'paymentAmount'=> $order->payment,
            'change'       => $order->change(),
            'paidOnline'   => $order->isOnlinePayment() && $order->hasProofOfPayment(),
            'proofImage'   => $order->hasProofOfPayment() ? asset($order->proof_of_payment) : null,
            'cancelReason' => $order->cancellation_reason,
            'refunded'     => $order->needsRefund() && $order->hasProofOfRefund(),
            'refundProof'  => $order->hasProofOfRefund() ? asset($order->proof_of_refund) : null,
            'dueDate'      => $dueAt?->format('M j · g:i A'),
            'dueAt'        => $dueAt?->toIso8601String(),
            'items'        => $order->items->map(fn ($item) => [
                'name'                 => $item->product?->name ?? 'Removed product',
                'image'                => $this->imageUrl($item->product?->image),
                'qty'                  => $item->quantity,
                'price'                => $item->unit_price,
                'requiresPrescription' => $item->requiresPrescription(),
                'prescriptionImage'    => $item->prescription_file ? asset($item->prescription_file) : null,
            ])->values(),
        ];
    }

    private function ok(string $message, ?Order $order = null): JsonResponse
    {
        return response()->json([
            'status'  => 'ok',
            'message' => $message,
            'order'   => $order ? $this->transform($order->load(['user' => fn ($q) => $q->withTrashed(), 'items.product'])) : null,
        ]);
    }

    private function fail(string $message, int $code = 422): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $code);
    }
}