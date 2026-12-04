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
        :root{--ink:#111827;--muted:#6B7280;--line:#E5E7EB;--soft:#F9FAFB;--bg:#F3F4F6;--accent:#111827}
        *{box-sizing:border-box}
        body{font-family:'Poppins',Arial,sans-serif;margin:0;padding:32px 16px;color:var(--ink);background:linear-gradient(180deg,#F8FAFC 0%,#EEF2F7 100%)}
        .invoice{max-width:860px;margin:0 auto;background:#fff;padding:40px;border:1px solid var(--line);border-radius:20px;position:relative;overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,.04)}
        .totals-wrap{position:relative;margin-top:24px;margin-left:auto;max-width:340px}
        .paid-stamp{position:absolute;top:50%;left:50%;width:132px;height:132px;margin:-66px 0 0 -66px;border:4px solid rgba(107,114,128,.4);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;transform:rotate(-16deg);color:rgba(75,85,99,.5);font-weight:800;text-transform:uppercase;pointer-events:none;user-select:none;background:rgba(255,255,255,.25);z-index:2}
        .paid-stamp::before{content:'';position:absolute;inset:7px;border:1.5px solid rgba(156,163,175,.3);border-radius:50%}
        .paid-stamp__text{position:relative;z-index:1;font-size:32px;line-height:1;letter-spacing:3px}
        .paid-stamp__sub{position:relative;z-index:1;font-size:9px;letter-spacing:2px;margin-top:4px;font-weight:700;color:rgba(107,114,128,.65)}
        .paid-stamp__date{position:relative;z-index:1;font-size:9px;letter-spacing:1px;margin-top:4px;font-weight:600;color:rgba(107,114,128,.6)}
        .head{display:flex;justify-content:space-between;gap:24px;padding-bottom:24px;margin-bottom:28px;border-bottom:1px solid var(--line)}
        .brand{display:flex;flex-direction:column;gap:6px}
        .brand h1{margin:0;font-size:30px;letter-spacing:-.02em}
        .eyebrow{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
        .muted{color:var(--muted);font-size:14px;line-height:1.6}
        .meta{text-align:right;display:flex;flex-direction:column;gap:4px}
        .meta .order-id{font-size:15px;font-weight:700;color:var(--ink)}
        .pill{display:inline-flex;align-self:flex-end;padding:6px 10px;border-radius:999px;background:var(--soft);border:1px solid var(--line);font-size:12px;font-weight:600;color:#374151;margin-top:6px}
        .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px}
        .info-card{padding:18px 20px;border:1px solid var(--line);border-radius:14px;background:#FCFCFD}
        .info-card strong{display:block;font-size:13px;letter-spacing:.02em;margin-bottom:8px;color:#374151}
        table{width:100%;border-collapse:separate;border-spacing:0;margin-top:8px;border:1px solid var(--line);border-radius:14px;overflow:hidden}
        th,td{padding:14px 16px;border-bottom:1px solid var(--line);text-align:left;font-size:14px;vertical-align:top}
        th{background:var(--soft);font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#4B5563}
        tbody tr:last-child td{border-bottom:0}
        .right{text-align:right}
        .totals{padding:18px 20px;border:1px solid var(--line);border-radius:14px;background:#FCFCFD}
        .totals div{display:flex;justify-content:space-between;gap:16px;padding:7px 0;font-size:14px;color:#374151}
        .totals .grand{font-weight:700;font-size:17px;color:var(--ink);border-top:1px solid var(--line);padding-top:12px;margin-top:6px}
        .actions{margin-top:28px;display:flex;gap:12px;flex-wrap:wrap}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:11px 18px;border-radius:10px;border:1px solid #D1D5DB;background:#fff;cursor:pointer;text-decoration:none;color:var(--ink);font-size:14px;font-weight:600;transition:.15s ease}
        .btn:hover{background:#F9FAFB}
        .btn-primary{background:var(--accent);border-color:var(--accent);color:#fff}
        .btn-primary:hover{background:#000;border-color:#000}
        @media print{body{background:#fff;padding:0}.invoice{border:0;max-width:none;border-radius:0;box-shadow:none;padding:24px}.actions{display:none}}
        @media (max-width:640px){body{padding:16px 10px}.invoice{padding:24px}.head,.info-grid{grid-template-columns:1fr;display:grid}.meta{text-align:left}.meta .pill{align-self:flex-start}.paid-stamp{top:16px;right:16px;transform:rotate(-12deg) scale(.85)}}
    </style>
</head>
<body>
<div class="invoice">
    <div class="head">
        <div class="brand">
            <div class="eyebrow">Invoice Pesanan</div>
            <h1>DRVN</h1>
            <div class="muted">Terima kasih atas pesanan Anda.</div>
        </div>
        <div class="meta">
            <div class="order-id">{{ $transaction->order_id }}</div>
            <div class="muted">{{ optional($transaction->transaction_time ?? $transaction->created_at)->format('d M Y, H:i') }}</div>
            <div class="pill">Pembayaran: {{ $transaction->paymentStatusLabel() }}</div>
            <div class="pill">Pengiriman: {{ $transaction->shippingStatusLabel() }}</div>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-card">
            <strong>Pelanggan</strong>
            <div class="muted">{{ $transaction->customer_name ?? $transaction->user->name ?? '-' }}</div>
            <div class="muted">{{ $transaction->user->email ?? '-' }}</div>
        </div>
        <div class="info-card">
            <strong>Alamat Pengiriman</strong>
            <div class="muted">{{ $transaction->recipient_name ?? '-' }}</div>
            <div class="muted">{{ $transaction->recipient_phone ?? '-' }}</div>
            <div class="muted">{{ $transaction->shipping_address ?? '-' }}</div>
            <div class="muted">{{ $transaction->shipping_city ?? '-' }}</div>
            <div class="muted">{{ strtoupper($transaction->courier ?? '-') }} {{ $transaction->courier_service ?? '' }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th>Varian</th>
                <th class="right">Harga</th>
                <th class="right">Qty</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->details as $d)
            <tr>
                <td>{{ $d->product_name ?? $d->product->title ?? 'Produk' }}</td>
                <td>{{ $d->variant ?? '-' }}</td>
                <td class="right">Rp {{ number_format((int) $d->price, 0, ',', '.') }}</td>
                <td class="right">{{ $d->quantity }}</td>
                <td class="right">Rp {{ number_format((int) ($d->subtotal ?? ($d->price * $d->quantity)), 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-wrap">
        @if($transaction->isPaid())
            <div class="paid-stamp" aria-label="Lunas">
                <span class="paid-stamp__text">LUNAS</span>
                <span class="paid-stamp__sub">PAYMENT RECEIVED</span>
                <span class="paid-stamp__date">{{ optional($transaction->paid_at ?? $transaction->transaction_time ?? $transaction->created_at)->format('d M Y') }}</span>
            </div>
        @endif
        <div class="totals">
            <div><span>Subtotal Item</span><span>Rp {{ number_format((int) ($transaction->subtotal_items ?? 0), 0, ',', '.') }}</span></div>
            <div><span>Ongkir</span><span>Rp {{ number_format((int) ($transaction->shipping_cost ?? 0), 0, ',', '.') }}</span></div>
            <div><span>Diskon</span><span>- Rp {{ number_format((int) ($transaction->discount ?? 0), 0, ',', '.') }}</span></div>
            <div class="grand"><span>Total</span><span>Rp {{ number_format((int) ($transaction->grand_total ?? $transaction->gross_amount), 0, ',', '.') }}</span></div>
        </div>
    </div>

    <div class="actions">
        <button class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        <a class="btn" href="{{ route('user.order.index') }}">Kembali ke Pesanan</a>
    </div>
</div>
</body>
</html>
