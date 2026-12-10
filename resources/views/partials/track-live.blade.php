{{-- Dynamic parts of the Track Order page. Rendered once on page load and again by
     OrderController::trackLive() whenever the order changes. $part is 'top' or 'body'. --}}
@php
  $stepIndex = ['pending' => 0, 'confirmed' => 1, 'ready' => 2, 'picked_up' => 3][$order->status] ?? 0;
  $isDone    = $order->status === 'picked_up';
  $placeName = $settings['site_name'] ?? 'GG Pharmacy';
  $address   = collect([$settings['address_line1'] ?? null, $settings['address_line2'] ?? null, $settings['address_line3'] ?? null])->filter()->implode(', ');

  $statusLabel = [
    'pending'   => 'Waiting for confirmation',
    'confirmed' => 'Preparing your order',
    'ready'     => 'Ready for pickup',
    'picked_up' => 'Picked up',
  ][$order->status] ?? 'Processing';

  // label, icon, timestamp reached
  $steps = [
    ['Order placed',     'fa-clipboard-check', $order->created_at],
    ['Confirmed',        'fa-circle-check',    $order->confirmed_at],
    ['Ready for pickup', 'fa-box-open',        $order->ready_at],
    ['Picked up',        'fa-bag-shopping',    $order->picked_up_at],
  ];

  // Reached events only, newest first.
  $events = [];
  if ($order->picked_up_at) {
    $events[] = ['Order picked up', 'You collected your order. Thank you for shopping with us!', $order->picked_up_at];
  }
  if ($order->ready_at) {
    $events[] = ['Ready for pickup', 'Your items are set aside at the pharmacy counter. Give your order number to the pharmacist when you arrive.', $order->ready_at];
  }
  if ($order->confirmed_at) {
    $events[] = ['Order confirmed', 'The pharmacy confirmed your reservation and is preparing your items.', $order->confirmed_at];
  }
  $events[] = ['Order placed', 'We received your order and sent it to the pharmacy for confirmation.', $order->created_at];
@endphp

@if($part === 'top')
<div class="t-card">
  <div class="t-topbar">
    <a href="{{ route('order.myorders') }}" class="back-link"><i class="fas fa-chevron-left"></i> BACK</a>
    <div class="t-topbar-right">
      <span class="oid">Order ID. {{ $order->order_number }}</span>
      <span class="sep"></span>
      <span class="st {{ $isDone ? 'done' : '' }}">{{ $statusLabel }}</span>
    </div>
  </div>
</div>
@else
{{-- STATUS + PROGRESS --}}
<div class="t-card">
  <div class="t-status {{ $isDone ? 'is-done' : '' }}">
    <div>
      @if($isDone)
        <h1>Order picked up</h1>
        <p>This order was collected on {{ $order->picked_up_at?->format('M j, Y g:i A') }}.</p>
      @elseif($order->status === 'ready')
        <h1>Your order is ready for pickup</h1>
        <p>Head to {{ $placeName }} and show your order number at the counter.</p>
      @elseif($order->status === 'confirmed')
        <h1>The pharmacy is preparing your order</h1>
        <p>We'll let you know as soon as it's ready for pickup.</p>
      @else
        <h1>Waiting for pharmacy confirmation</h1>
        <p>Your reservation has been sent. This usually doesn't take long.</p>
      @endif
    </div>
    @if($order->status === 'ready' && $pickupDeadline)
      <div class="t-countdown" id="pickupCountdown" data-deadline="{{ $pickupDeadline->toIso8601String() }}">
        <i class="fas fa-hourglass-half"></i>
        <span id="pickupCountdownText">Pick up before {{ $pickupDeadline->format('g:i A, M j') }}</span>
      </div>
    @endif
  </div>

  <div class="t-steps">
    @foreach($steps as $i => $step)
      @php
        $reached = $isDone || $i <= $stepIndex;
        $current = !$isDone && $i === $stepIndex;
      @endphp
      <div class="t-step {{ $reached ? 'reached' : '' }} {{ $current ? 'current' : '' }}">
        <div class="t-step-icon"><i class="fas {{ $step[1] }}"></i></div>
        <div class="t-step-label">{{ $step[0] }}</div>
        <div class="t-step-time">{{ $step[2] ? $step[2]->format('g:i A, M j') : '' }}</div>
      </div>
    @endforeach
  </div>
  <div class="t-stripe"></div>
</div>

{{-- DETAILS + TIMELINE --}}
<div class="t-card">
  <div class="t-detail">
    <aside class="t-detail-side">
      <div class="t-side-title">Order details</div>
      <div class="t-kv"><span>Order number</span><span>{{ $order->order_number }}</span></div>
      <div class="t-kv"><span>Placed</span><span>{{ $order->created_at->format('M j, Y g:i A') }}</span></div>
      <div class="t-kv"><span>Payment</span><span>{{ $order->isOnlinePayment() ? 'App' : 'Cash on pickup' }}</span></div>

      <div class="t-side-block">
        <div class="t-side-title">Pickup address</div>
        <div class="t-side-line" style="font-weight:700;color:var(--text);"><i class="fas fa-store"></i> {{ $placeName }}</div>
        @if($address)
          <div class="t-side-line"><i class="fas fa-map-marker-alt"></i> {{ $address }}</div>
        @endif
        @if(!empty($settings['working_hours']))
          <div class="t-side-line"><i class="fas fa-clock"></i> {{ $settings['working_hours'] }}</div>
        @endif
        @if(!empty($settings['phone']))
          <div class="t-side-line"><i class="fas fa-phone-alt"></i> {{ $settings['phone'] }}</div>
        @endif
      </div>

      @if($order->status === 'ready')
        <div class="t-reminder">
          <i class="fas fa-circle-info"></i>
          <div>
            Bring a valid ID and your order number <strong>{{ $order->order_number }}</strong>.
            @if($order->isOnlinePayment())
              Your payment is made through the app, so there's nothing to pay at the counter.
            @else
              You'll pay <strong>₱{{ number_format($order->total, 2) }}</strong> in cash at the counter.
            @endif
          </div>
        </div>
      @endif
    </aside>

    <ul class="t-timeline">
      @foreach($events as $i => $event)
        <li class="t-event {{ $i === 0 ? 'latest' : '' }}">
          <div class="t-event-time">
            <strong>{{ $event[2]->format('g:i A') }}</strong>
            {{ $event[2]->format('M j, Y') }}
          </div>
          <div class="t-event-dot"><span>@if($i === 0)<i class="fas fa-check"></i>@endif</span></div>
          <div>
            <div class="t-event-title">{{ $event[0] }}</div>
            <div class="t-event-text">{{ $event[1] }}</div>
          </div>
        </li>
      @endforeach
    </ul>
  </div>
</div>

{{-- ITEMS --}}
<div class="t-card">
  <div class="t-card-title">Items in this order</div>
  @foreach($order->items as $item)
    @php $product = $item->product; @endphp
    <div class="t-item">
      @if($product)
        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}">
      @endif
      <div class="t-item-name">
        {{ $product->name ?? 'Product no longer available' }}
        @if($product && $product->code_name)<div class="code-name">{{ $product->code_name }}</div>@endif
      </div>
      <div class="t-item-qty">× {{ $item->quantity }}</div>
    </div>
  @endforeach
  <div class="t-totals">
    <div class="t-total-row grand"><span class="lbl">Order total</span><span class="val">₱{{ number_format($order->total, 2) }}</span></div>
    <div class="t-total-row"><span class="lbl">Payment method</span><span class="val">{{ $order->isOnlinePayment() ? 'App' : 'Cash on pickup' }}</span></div>
  </div>
</div>
@endif
