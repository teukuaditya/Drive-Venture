@foreach($transactions as $transaction)
    @php
        $status = $transaction->transaction_status ?? 'pending';
        $statusClass = match($status) {
            'settlement', 'capture' => 'is-success',
            'pending' => 'is-warning',
            'expire', 'failed', 'cancel', 'deny' => 'is-danger',
            default => 'is-info',
        };
        $shipStatus = $transaction->shipping_status;
        $shipLabel = $transaction->shippingStatusLabel();
        $shipClass = match ($shipStatus) {
            'diproses' => 'is-info',
            'dikemas' => 'is-warning',
            'dikirim' => 'is-info',
            'sampai' => 'is-success',
            'dibatalkan' => 'is-danger',
            default => $transaction->isPaid() ? 'is-info' : 'is-warning',
        };
    @endphp
    <article class="order-card">
        <div class="order-card__head">
            <div style="min-width:0;">
                <span class="order-status {{ $statusClass }}">{{ ucfirst($status) }}</span>
                <p class="order-card__id">{{ $transaction->order_id }}</p>
            </div>
            <p class="order-card__time">{{ $transaction->transaction_time }}</p>
        </div>

        <div class="order-shipping">
            <div class="order-shipping__row">
                <span class="order-shipping__label">Status Pengiriman</span>
                <span class="order-status {{ $shipClass }}">{{ $shipLabel }}</span>
            </div>
            <div class="order-shipping__row">
                <span class="order-shipping__label">Kurir</span>
                <span class="order-shipping__value">{{ strtoupper($transaction->courier ?? '-') }}{{ $transaction->courier_service ? ' - '.$transaction->courier_service : '' }}</span>
            </div>
            <div class="order-shipping__row">
                <span class="order-shipping__label">No. Resi</span>
                <span class="order-shipping__value">{{ $transaction->shipping_resi ?: '-' }}</span>
            </div>
        </div>

        <div class="order-card__items">
            @foreach($transaction->details as $detail)
                @php
                    $hasImg = !empty($detail->product?->image) && isset($detail->product->image[0]);
                    $imgUrl = $hasImg ? asset('storage/products/' . $detail->product->image[0]) : asset('images/product-01.jpg');
                @endphp
                <div class="order-item">
                    <img src="{{ $imgUrl }}" alt="{{ $detail->product->title ?? 'Product' }}" class="order-item__img">
                    <div class="order-item__info">
                        @if(!empty($detail->product->brand))
                            <p class="order-item__brand">{{ $detail->product->brand }}</p>
                        @endif
                        <p class="order-item__title">{{ $detail->product->title ?? 'Item' }}</p>
                        <div class="order-item__meta">
                            <span class="order-item__price">Rp {{ number_format($detail->price, 0, ',', '.') }}</span>
                            <span class="order-item__qty">x{{ $detail->quantity }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="order-card__foot">
            <div>
                <span class="order-card__total-label">Total Pembayaran</span>
                <p class="order-card__total">Rp {{ number_format($transaction->gross_amount, 0, ',', '.') }}</p>
            </div>
            <div class="order-card__action">
                @if(($transaction->transaction_status ?? 'pending') == 'pending' && $transaction->snap_token)
                    <button class="continue-payment account-btn account-btn-primary" style="padding:10px 16px;font-size:13px;" data-order-id="{{ $transaction->order_id }}">
                        Continue Payment
                    </button>
                @elseif(in_array($transaction->transaction_status ?? 'pending', ['expire', 'failed']))
                    <span class="order-action-note is-danger">Payment Failed or Expired</span>
                @else
                    <span class="order-action-note is-success">Payment Completed</span>
                @endif
            </div>
        </div>
    </article>
@endforeach
