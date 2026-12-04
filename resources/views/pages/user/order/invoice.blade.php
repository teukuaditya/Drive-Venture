<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $transaction->order_id }}</title>
    <style>
        body{font-family:Arial,sans-serif;margin:0;padding:24px;color:#111827;background:#F3F4F6}
        .invoice{max-width:800px;margin:0 auto;background:#fff;padding:32px;border:1px solid #E5E7EB;position:relative;overflow:hidden}
        .paid-stamp{position:absolute;top:112px;right:46px;padding:12px 20px 10px;border:3px solid rgba(107,114,128,.45);border-radius:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;transform:rotate(-14deg);color:rgba(75,85,99,.55);font-weight:800;text-transform:uppercase;pointer-events:none;user-select:none;background:rgba(255,255,255,.55)}
        .paid-stamp::before{content:'';position:absolute;inset:4px;border:1px solid rgba(156,163,175,.35);border-radius:9px}
        .paid-stamp__text{position:relative;z-index:1;font-size:36px;line-height:1;letter-spacing:4px}
        .paid-stamp__sub{position:relative;z-index:1;font-size:10px;letter-spacing:2px;margin-top:5px;font-weight:700;color:rgba(107,114,128,.7)}
        .paid-stamp__date{position:relative;z-index:1;font-size:10px;letter-spacing:1px;margin-top:5px;font-weight:600;color:rgba(107,114,128,.65);border-top:1px solid rgba(156,163,175,.3);padding-top:4px;width:100%;text-align:center}
        .head{display:flex;justify-content:space-between;gap:16px;border-bottom:1px solid #E5E7EB;padding-bottom:16px;margin-bottom:20px}
        h1{margin:0;font-size:28px} .muted{color:#6B7280;font-size:14px}
        table{width:100%;border-collapse:collapse;margin-top:16px}
        th,td{padding:10px 8px;border-bottom:1px solid #E5E7EB;text-align:left;font-size:14px;vertical-align:top}
        th{background:#F9FAFB} .right{text-align:right}
        .totals{margin-top:20px;margin-left:auto;max-width:320px}
        .totals div{display:flex;justify-content:space-between;padding:6px 0;font-size:14px}
        .totals .grand{font-weight:700;font-size:16px;border-top:1px solid #E5E7EB;padding-top:10px;margin-top:6px}
        .actions{margin-top:24px;display:flex;gap:10px}
        .btn{padding:10px 14px;border:1px solid #D1D5DB;background:#fff;cursor:pointer;text-decoration:none;color:#111827;font-size:14px}
        @media print{body{background:#fff;padding:0}.invoice{border:0;max-width:none}.actions{display:none}}
    </style>
</head>
<body>
<div class="invoice">
    @if($transaction->isPaid())
        <div class="paid-stamp" aria-label="Lunas">
            <span class="paid-stamp__text">LUNAS</span>
            <span class="paid-stamp__sub">PAYMENT RECEIVED</span>
            <span class="paid-stamp__date">{{ optional($transaction->paid_at ?? $transaction->transaction_time ?? $transaction->created_at)->format('d M Y') }}</span>
        </div>
    @endif
    <div class="head">
        <div>
            <h1>DRVN</h1>
            <div class="muted">Invoice Pesanan</div>
        </div>
        <div style="text-align:right">
            <div><strong>{{ $transaction->order_id }}</strong></div>
            <div class="muted">{{ optional($transaction->transaction_time ?? $transaction->created_at)->format('d M Y H:i') }}</div>
            <div class="muted">Pembayaran: {{ $transaction->paymentStatusLabel() }}</div>
            <div class="muted">Pengiriman: {{ $transaction->shippingStatusLabel() }}</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
        <div>
            <strong>Pelanggan</strong>
            <div class="muted">{{ $transaction->customer_name ?? $transaction->user->name ?? '-' }}</div>
            <div class="muted">{{ $transaction->user->email ?? '-' }}</div>
        </div>
        <div>
            <strong>Alamat Pengiriman</strong>
            <div class="muted">{{ $transaction->recipient_name ?? '-' }}</div>
            <div class="muted">{{ $transaction->recipient_phone ?? '-' }}</div>
            <div class="muted">{{ $transaction->shipping_address ?? '-' }}</div>
            <div class="muted">{{ $transaction->shipping_city ?? '-' }}</div>
            <div class="muted">{{ $transaction->courier ?? '-' }} {{ $transaction->courier_service ?? '' }}</div>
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

    <div class="totals">
        <div><span>Subtotal Item</span><span>Rp {{ number_format((int) ($transaction->subtotal_items ?? 0), 0, ',', '.') }}</span></div>
        <div><span>Ongkir</span><span>Rp {{ number_format((int) ($transaction->shipping_cost ?? 0), 0, ',', '.') }}</span></div>
        <div><span>Diskon</span><span>- Rp {{ number_format((int) ($transaction->discount ?? 0), 0, ',', '.') }}</span></div>
        <div class="grand"><span>Total</span><span>Rp {{ number_format((int) ($transaction->grand_total ?? $transaction->gross_amount), 0, ',', '.') }}</span></div>
    </div>

    <div class="actions">
        <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        <a class="btn" href="{{ route('user.order.index') }}">Kembali</a>
    </div>
</div>
</body>
</html>
