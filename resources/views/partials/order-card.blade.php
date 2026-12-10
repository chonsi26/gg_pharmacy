{{-- One order card on My Orders. Rendered by myorder.blade.php on first load and
     by OrderController::live() for the auto-refresh. --}}
<div class="order-card" data-order-id="{{ $order->id }}" data-sig="{{ $order->liveSignature() }}" data-status="{{ $order->status }}"
     data-products="{{ mb_strtolower($order->items->map(fn ($i) => $i->product->name ?? '')->filter()->implode(' | ')) }}">
  <div class="order-card-head">
    <div>
      <div class="order-number">{{ $order->order_number }}</div>
      <div class="order-date">Placed {{ $order->created_at->format('M j, Y g:i A') }}</div>
    </div>
    <span class="status-pill status-{{ $order->status }}">{{ str_replace('_', ' ', $order->status) }}</span>
  </div>

  <div class="order-card-body">
    <div class="otable-head">
      <span class="col-product">Product</span>
      <span class="col-price">Unit Price</span>
      <span class="col-qty">Quantity</span>
      <span class="col-sub">Item Subtotal</span>
    </div>

    @foreach($order->items as $item)
      @php $product = $item->product; @endphp
      <div class="order-item-row">
        <div class="order-item-product">
          @if($product)
            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}">
          @endif
          <div class="order-item-info">
            <div class="order-item-name">{{ $product->name ?? 'Product no longer available' }}</div>
            @if($product && $product->code_name)<div class="code-name">{{ $product->code_name }}</div>@endif

            @if($item->requiresPrescription())
              @if($item->prescription_file)
                <div class="rx-uploaded"><i class="fas fa-check-circle"></i> Prescription uploaded &nbsp;·&nbsp; <a href="{{ asset($item->prescription_file) }}" target="_blank" style="text-decoration:underline;">View</a></div>
              @elseif(!$order->isTerminal())
                <div class="rx-box">
                  <div class="rx-label"><i class="fas fa-prescription"></i> Prescription required for this item</div>
                  <form action="{{ route('order.prescription.upload', $item) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="prescription" accept=".jpg,.jpeg,.png,.pdf" required>
                    <button type="submit" class="rx-upload-btn">Upload</button>
                  </form>
                </div>
              @else
                <div class="rx-box"><span style="color:var(--gray);font-size:12px;">Prescription was not uploaded before this order was closed.</span></div>
              @endif
            @endif
          </div>
        </div>
        <div class="order-item-price">₱{{ number_format($item->unit_price, 2) }}</div>
        <div class="order-item-qty">{{ $item->quantity }}</div>
        <div class="order-item-sub">₱{{ number_format($item->subtotal, 2) }}</div>
      </div>
    @endforeach
  </div>

  {{-- Payment method + proof of payment. Proof can be uploaded as soon as the
       order is placed ("pending") and while it is "confirmed". --}}
  <div class="order-pay">
    <div class="order-pay-row">
      <span class="order-pay-label">Payment:</span>
      @if($order->isOnlinePayment())
        <span class="pay-pill app"><i class="fas fa-mobile-alt"></i> App</span>
        @if($order->canUploadProofOfPayment())
          <a href="#" class="pay-accounts-link" onclick="openPaymentAccounts(); return false;">Payment Accounts</a>
        @endif
      @else
        <span class="pay-pill cash"><i class="fas fa-money-bill-wave"></i> Cash</span>
      @endif
    </div>

    @if($order->isOnlinePayment())
      @if($order->canUploadProofOfPayment())
        <div class="proof-box">
          <div class="proof-label"><i class="fas fa-receipt"></i> {{ $order->hasProofOfPayment()
                ? 'Replace your proof of payment'
                : ($order->status === 'pending' ? 'Upload your proof of payment' : 'Your order is confirmed — upload your proof of payment') }}</div>
          @if($order->hasProofOfPayment())
            <div class="proof-uploaded" style="margin-bottom:8px;"><i class="fas fa-check-circle"></i> Proof uploaded &nbsp;·&nbsp; <a href="{{ asset($order->proof_of_payment) }}" target="_blank" style="text-decoration:underline;">View</a></div>
          @endif
          <form action="{{ route('order.proof.upload', $order) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="file" name="proof_of_payment" accept=".jpg,.jpeg,.png,.pdf" required>
            <button type="submit" class="proof-upload-btn">Upload</button>
          </form>
          @if($errors->getBag('proof_' . $order->id)->has('proof_of_payment'))
            <div class="proof-error">{{ $errors->getBag('proof_' . $order->id)->first('proof_of_payment') }}</div>
          @endif
        </div>
      @elseif($order->hasProofOfPayment())
        <div class="proof-uploaded"><i class="fas fa-check-circle"></i> Proof of payment uploaded &nbsp;·&nbsp; <a href="{{ asset($order->proof_of_payment) }}" target="_blank" style="text-decoration:underline;">View</a></div>
      @elseif($order->status !== 'cancelled')
        <div class="proof-hint">No proof of payment was uploaded for this order.</div>
      @endif

      {{-- Cancelled after paying online and the pharmacy has already refunded --}}
      @if($order->status === 'cancelled' && $order->hasProofOfRefund())
        <div class="proof-uploaded"><i class="fas fa-check-circle"></i> Your refund has been sent &nbsp;·&nbsp;
          <a href="{{ asset($order->proof_of_refund) }}" target="_blank" rel="noopener" style="text-decoration:underline;">View</a>
        </div>
      @endif
    @endif
  </div>

  <div class="order-card-foot">
    <div>
      <div class="order-total">Total: ₱{{ number_format($order->total, 2) }}</div>
      @if($order->status === 'cancelled' && $order->cancellation_reason)
        <div class="cancel-reason">Reason: {{ $order->cancellation_reason }}</div>
      @endif
    </div>

    <div class="order-card-actions">
      @if($order->status === 'picked_up')
        <button type="button" class="order-receipt-btn" onclick="openReceipt({{ $order->id }})"><i class="fas fa-receipt"></i> View Receipt</button>
      @endif

      @if($order->status === 'ready')
        <a href="{{ route('order.track', $order) }}" class="order-track-btn"><i class="fas fa-map-marked-alt"></i> Track Order</a>
      @endif

      @if($order->isCancellable())
        <form action="{{ route('order.cancel', $order) }}" method="POST" onsubmit="return confirm('Cancel this order? This cannot be undone.');">
          @csrf
          @method('PUT')
          <button type="submit" class="order-cancel-btn"><i class="fas fa-times"></i> Cancel Order</button>
        </form>
      @endif
    </div>
  </div>
</div>
