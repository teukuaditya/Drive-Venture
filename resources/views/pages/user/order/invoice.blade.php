<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $transaction->order_id }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--ink:#1F2937;--muted:#6B7280;--line:#E5E7EB;--soft:#F8FAFC;--bg:#F1F5F9;--accent:#111827;--accent-soft:#EEF2FF}
        *{box-sizing:border-box}
        body{font-family:'Poppins',Arial,sans-serif;margin:0;padding:32px 16px;color:var(--ink);background:linear-gradient(180deg,#F8FAFC 0%,#EDF2F7 100%)}
        .invoice{max-width:860px;margin:0 auto;background:#fff;border:1px solid #E5E7EB;border-radius:24px;position:relative;overflow:hidden;box-shadow:0 20px 45px rgba(15,23,42,.06)}
        .invoice-top{height:6px;background:linear-gradient(90deg,#111827 0%,#4B5563 100%)}
        .invoice-body{padding:36px 40px 40px}
        .totals-wrap{position:relative;margin-top:24px;margin-left:auto;max-width:360px}
        .paid-stamp{position:absolute;top:50%;left:50%;width:132px;height:132px;margin:-66px 0 0 -66px;border:4px solid rgba(107,114,128,.4);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;transform:rotate(-16deg);color:rgba(75,85,99,.5);font-weight:800;text-transform:uppercase;pointer-events:none;user-select:none;background:rgba(255,255,255,.25);z-index:2}
        .paid-stamp::before{content:'';position:absolute;inset:7px;border:1.5px solid rgba(156,163,175,.3);border-radius:50%}
        .paid-stamp__text{position:relative;z-index:1;font-size:32px;line-height:1;letter-spacing:3px}
        .paid-stamp__sub{position:relative;z-index:1;font-size:9px;letter-spacing:2px;margin-top:4px;font-weight:700;color:rgba(107,114,128,.65)}
        .paid-stamp__date{position:relative;z-index:1;font-size:9px;letter-spacing:1px;margin-top:4px;font-weight:600;color:rgba(107,114,128,.6)}
        .head{display:flex;justify-content:space-between;gap:24px;padding-bottom:28px;margin-bottom:28px;border-bottom:1px solid var(--line)}
        .brand{display:flex;flex-direction:column;gap:4px}
        .brand h1{margin:0;font-size:34px;letter-spacing:-.03em;color:#111827}
        .eyebrow{display:inline-flex;width:fit-content;padding:5px 10px;border-radius:999px;background:#F3F4F6;color:#374151;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;margin-bottom:8px}
        .muted{color:var(--muted);font-size:13px;line-height:1.7}
        .meta{text-align:right;display:flex;flex-direction:column;gap:6px;align-items:flex-end}
        .meta .order-id{font-size:16px;font-weight:700;color:var(--ink)}
        .pill{display:inline-flex;padding:6px 12px;border-radius:999px;background:#F8FAFC;border:1px solid #E5E7EB;font-size:12px;font-weight:600;color:#374151}
        .pill.is-paid,.pill.tone-success{background:#ECFDF5;border-color:#BBF7D0;color:#166534}
        .pill.tone-warning{background:#FFFBEB;border-color:#FDE68A;color:#B45309}
        .pill.tone-danger{background:#FEF2F2;border-color:#FECACA;color:#B91C1C}
        .pill.tone-info{background:#EFF6FF;border-color:#BFDBFE;color:#1D4ED8}
        .pill.tone-primary{background:#EEF2FF;border-color:#C7D2FE;color:#4338CA}
        .pill.tone-gray{background:#F8FAFC;border-color:#E5E7EB;color:#374151}
        .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:28px}
        .info-card{padding:20px;border:1px solid var(--line);border-radius:16px;background:linear-gradient(180deg,#FFFFFF 0%,#FCFCFD 100%)}
        .info-card strong{display:block;font-size:12px;letter-spacing:.06em;text-transform:uppercase;margin-bottom:10px;color:#6B7280}
        .info-card .name{font-size:14px;font-weight:600;color:#111827;margin-bottom:4px}
        .table-wrap{display:block;width:100%;max-width:100%;overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch;border:1px solid var(--line);border-radius:16px;background:#fff;}
        .table-wrap table{width:100%;min-width:520px;border-collapse:separate;border-spacing:0;margin:0;}
        th,td{padding:14px 16px;border-bottom:1px solid var(--line);text-align:left;font-size:14px;vertical-align:middle;white-space:nowrap}
        td:first-child{white-space:normal;min-width:160px;}
        th{background:#F8FAFC;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#6B7280}
        tbody tr:last-child td{border-bottom:0}
        tbody tr:hover td{background:#FCFCFD}
        .right{text-align:right}
        .product-cell{display:flex;align-items:center;gap:12px}
        .product-thumb{width:52px;height:52px;border-radius:10px;object-fit:cover;background:#F3F4F6;border:1px solid #E5E7EB;flex-shrink:0}
        .product-name{font-weight:500;color:#111827;line-height:1.4}
        .totals{padding:20px 22px;border:1px solid var(--line);border-radius:16px;background:linear-gradient(180deg,#FFFFFF 0%,#FCFCFD 100%)}
        .totals div{display:flex;justify-content:space-between;gap:16px;padding:7px 0;font-size:14px;color:#4B5563}
        .totals .grand{font-weight:700;font-size:18px;color:#111827;border-top:1px dashed #D1D5DB;padding-top:14px;margin-top:8px}
        .totals .grand span:last-child{color:#111827}
        .actions{margin-top:30px;display:flex;gap:12px;flex-wrap:wrap}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 20px;border-radius:12px;border:1px solid #D1D5DB;background:#fff;cursor:pointer;text-decoration:none;color:var(--ink);font-size:14px;font-weight:600;transition:all .15s ease}
        .btn:hover{background:#F9FAFB;border-color:#9CA3AF}
        .btn-primary{background:#111827;border-color:#111827;color:#fff;box-shadow:0 8px 20px rgba(17,24,39,.12)}
        .btn-primary:hover{background:#000;border-color:#000}
        .footer-note{margin-top:28px;padding-top:20px;border-top:1px solid #EEF2F7;font-size:12px;color:#9CA3AF;text-align:center}
        .invoice-items-mobile{display:none;}
        .invoice-item-card{border:1px solid var(--line);border-radius:14px;padding:14px;background:#fff;margin-bottom:12px;}
        .invoice-item-card:last-child{margin-bottom:0;}
        .invoice-item-card__row{display:flex;gap:12px;align-items:flex-start;}
        .invoice-item-card__thumb{width:64px;height:64px;border-radius:10px;object-fit:cover;background:#F3F4F6;border:1px solid #E5E7EB;flex:0 0 64px;}
        .invoice-item-card__main{min-width:0;flex:1;}
        .invoice-item-card__name{font-size:14px;font-weight:700;color:#111827;line-height:1.4;margin-bottom:2px;word-break:break-word;}
        .invoice-item-card__meta{display:flex;justify-content:space-between;gap:12px;margin-top:10px;font-size:12px;color:#6B7280;flex-wrap:wrap;}
        .invoice-item-card__meta strong{color:#111827;}
        @media print{body{background:#fff;padding:0}.invoice{border:0;max-width:none;border-radius:0;box-shadow:none}.invoice-top{display:none}.invoice-body{padding:24px}.actions{display:none}.invoice-items-mobile{display:none !important}.invoice-table-desktop{display:block !important}}
        @media (max-width:640px){
            body{padding:16px 10px}
            .invoice-body{padding:20px 16px}
            .head{display:grid;grid-template-columns:1fr}
            .meta{text-align:left;align-items:flex-start}
            .info-grid{grid-template-columns:1fr}
            .paid-stamp{transform:rotate(-12deg) scale(.88)}
            .invoice-table-desktop{display:none !important;}
            .invoice-items-mobile{display:block;}
        }
</style>
</head>
<body>
<div class="invoice">
    <div class="invoice-top"></div>
    <div class="invoice-body">
    <div class="head">
        <div class="brand">
            <div class="eyebrow">Order Invoice</div>
            <h1>Drive Venture</h1>
            <div class="muted">Thank you for shopping at Drive Venture.</div>
        </div>
        <div class="meta">
            <div class="order-id">{{ $transaction->order_id }}</div>
            <div class="muted">{{ optional($transaction->transaction_time ?? $transaction->created_at)->format('d M Y, H:i') }}</div>
            <div class="pill tone-{{ $transaction->paymentStatusTone() }}">Payment: {{ $transaction->paymentStatusLabel() }}</div>
            <div class="pill tone-{{ $transaction->shippingStatusTone() }}">Shipping: {{ $transaction->shippingStatusLabel() }}</div>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-card">
            <strong>Customer</strong>
            <div class="name">{{ $transaction->customer_name ?? $transaction->user->name ?? '-' }}</div>
            <div class="muted">{{ $transaction->user->email ?? '-' }}</div>
        </div>
        <div class="info-card">
            <strong>Shipping Address</strong>
            <div class="name">{{ $transaction->recipient_name ?? '-' }}</div>
            <div class="muted">{{ $transaction->recipient_phone ?? '-' }}</div>
            <div class="muted">{{ $transaction->shipping_address ?? '-' }}</div>
            <div class="muted">{{ $transaction->shipping_city ?? '-' }}</div>
            <div class="muted">{{ strtoupper($transaction->courier ?? '-') }} {{ $transaction->courier_service ?? '' }}</div>
        </div>
    </div>

    <div class="table-wrap invoice-table-desktop">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Variant</th>
                    <th class="right">Price</th>
                    <th class="right">Qty</th>
                    <th class="right">{{ __("ui.subtotal") }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->details as $d)
                @php
                    $img = $d->product_image ?? $d->product?->primaryImagePath();
                    $imgUrl = null;
                    if (is_string($img) && trim($img) !== '') {
                        $img = ltrim(trim($img), '/');
                        $imgUrl = preg_match('/^https?:\/\//', $img) ? $img : (str_contains($img, '/') ? asset('storage/'.$img) : asset('storage/products/'.$img));
                    }
                    $imgUrl = $imgUrl ?: asset('images/product-01.jpg');
                @endphp
                <tr>
                    <td>
                        <div class="product-cell">
                            <div class="img-skel" style="width:52px;height:52px;border-radius:10px;overflow:hidden;flex-shrink:0;">
                                <img src="{{ $imgUrl }}" alt="{{ $d->product_name ?? 'Product' }}" class="product-thumb img-skel-target" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                            </div>
                            <span class="product-name">{{ $d->product_name ?? $d->product->title ?? 'Product' }}</span>
                        </div>
                    </td>
                    <td>{{ $d->variant ?? '-' }}</td>
                    <td class="right">Rp {{ number_format((int) $d->price, 0, ',', '.') }}</td>
                    <td class="right">{{ $d->quantity }}</td>
                    <td class="right">Rp {{ number_format((int) ($d->subtotal ?? ($d->price * $d->quantity)), 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="invoice-items-mobile">
        @foreach($transaction->details as $d)
            @php
                $img = $d->product_image ?? $d->product?->primaryImagePath();
                $imgUrl = null;
                if (is_string($img) && trim($img) !== '') {
                    $img = ltrim(trim($img), '/');
                    $imgUrl = preg_match('/^https?:\/\//', $img) ? $img : (str_contains($img, '/') ? asset('storage/'.$img) : asset('storage/products/'.$img));
                }
                $imgUrl = $imgUrl ?: asset('images/product-01.jpg');
                $name = $d->product_name ?? $d->product->title ?? 'Product';
                $lineTotal = (int) ($d->subtotal ?? ($d->price * $d->quantity));
            @endphp
            <div class="invoice-item-card">
                <div class="invoice-item-card__row">
                    <img src="{{ $imgUrl }}" alt="{{ $name }}" class="invoice-item-card__thumb" loading="lazy" decoding="async">
                    <div class="invoice-item-card__main">
                        <div class="invoice-item-card__name">{{ $name }}</div>
                        <div class="muted">Variant: {{ $d->variant ?? '-' }}</div>
                        <div class="invoice-item-card__meta">
                            <span>{{ $d->quantity }} x Rp {{ number_format((int) $d->price, 0, ',', '.') }}</span>
                            <strong>Rp {{ number_format($lineTotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="totals-wrap">
        @if($transaction->isPaid())
            <div class="paid-stamp" aria-label="Paid">
                <span class="paid-stamp__text">PAID</span>
                <span class="paid-stamp__sub">PAYMENT RECEIVED</span>
                <span class="paid-stamp__date">{{ optional($transaction->paid_at ?? $transaction->transaction_time ?? $transaction->created_at)->format('d M Y') }}</span>
            </div>
        @endif
        <div class="totals">
            <div><span>Subtotal Item</span><span>Rp {{ number_format((int) ($transaction->subtotal_items ?? 0), 0, ',', '.') }}</span></div>
            <div><span>Shipping</span><span>Rp {{ number_format((int) ($transaction->shipping_cost ?? 0), 0, ',', '.') }}</span></div>
            <div><span>Discount</span><span>- Rp {{ number_format((int) ($transaction->discount ?? 0), 0, ',', '.') }}</span></div>
            <div class="grand"><span>{{ __("ui.total") }}</span><span>Rp {{ number_format((int) ($transaction->grand_total ?? $transaction->gross_amount), 0, ',', '.') }}</span></div>
        </div>
    </div>

    <div class="actions">
        <button class="btn btn-primary" onclick="window.print()">Print / Save PDF</button>
        <a class="btn" href="{{ route('user.order.index') }}">{{ __('ui.back') }}</a>
    </div>
    <div class="footer-note">This invoice was automatically generated by Drive Venture.</div>
    </div>
</div>
</body>
</html>
