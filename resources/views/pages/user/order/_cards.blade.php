@foreach($transactions as $transaction)
    @php
        $payTone = $transaction->paymentStatusTone();
        $payClass = 'is-' . ($payTone === 'primary' ? 'info' : $payTone);
        $payLabel = $transaction->paymentStatusLabel();
        $shipTone = $transaction->shippingStatusTone();
        $shipClass = 'is-' . ($shipTone === 'primary' ? 'info' : $shipTone);
        $shipLabel = $transaction->shippingStatusLabel();
    @endphp
    <article class="order-card">
        <div class="order-card__head">
            <div style="min-width:0;">
                <span class="order-status {{ $payClass }}">{{ $payLabel }}</span>
                <p class="order-card__id">{{ $transaction->order_id }}</p>
            </div>
            <p class="order-card__time">{{ $transaction->transaction_time }} · {{ $transaction->details->count() }} item</p>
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
                <span class="order-shipping__value">
                    @if($transaction->shipping_resi)
                        <a href="https://cekresi.com/?noresi={{ urlencode($transaction->shipping_resi) }}" target="_blank" rel="noopener" style="color:#2563EB;text-decoration:underline;">{{ $transaction->shipping_resi }} (Lacak)</a>
                    @else
                        -
                    @endif
                </span>
            </div>
        </div>

        <div class="order-card__items">
            @foreach($transaction->details as $detail)
                @php
                    $hasImg = !empty($detail->product?->image) && isset($detail->product->image[0]);
                    $imgUrl = $hasImg ? asset('storage/products/' . $detail->product->image[0]) : asset('images/product-01.jpg');
                @endphp
                <div class="order-item">
                    <div class="order-item__img img-skel">
                        <img src="{{ $imgUrl }}" alt="{{ $detail->product->title ?? 'Produk' }}" class="img-skel-target" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;border-radius:inherit;">
                    </div>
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
                <span class="order-card__total-label">{{ __("ui.total_payment") }}</span>
                <p class="order-card__total">Rp {{ number_format($transaction->gross_amount, 0, ',', '.') }}</p>
            </div>
            <div class="order-card__action" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <a href="{{ route('user.order.invoice', $transaction->order_id) }}" class="account-btn" style="padding:10px 16px;font-size:13px;text-decoration:none;">Invoice</a>
                @if($transaction->isPaid() && ($transaction->refund_status ?? 'none') === 'none')
                    <button type="button" class="account-btn refund-request-btn" style="padding:10px 16px;font-size:13px;"
                        data-url="{{ route('user.order.refund.request', $transaction->order_id) }}"
                        data-order="{{ $transaction->order_id }}">Ajukan Refund</button>
                @elseif(($transaction->refund_status ?? 'none') !== 'none')
                    <span class="order-status {{ in_array($transaction->refund_status, ['approved','refunded']) ? 'is-success' : ($transaction->refund_status === 'rejected' ? 'is-danger' : 'is-warning') }}">Refund: {{ ucfirst($transaction->refund_status) }}</span>
                @endif
                @if(strtolower((string) $transaction->transaction_status) === 'pending' && $transaction->snap_token)
                    <button class="continue-payment account-btn account-btn-primary" style="padding:10px 16px;font-size:13px;" data-order-id="{{ $transaction->order_id }}">
                        Lanjutkan Pembayaran
                    </button>
                @elseif($transaction->isTerminalPaymentFailure())
                    <span class="order-action-note is-danger">{{ $payLabel }}</span>
                @elseif($transaction->isPaid())
                    <span class="order-action-note is-success">{{ $payLabel }}</span>
                @else
                    <span class="order-status {{ $payClass }}">{{ $payLabel }}</span>
                @endif
            </div>
        </div>
    </article>
@endforeach
