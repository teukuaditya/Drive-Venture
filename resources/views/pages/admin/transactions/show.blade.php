@extends('layouts.admin')

@section('admin_title', 'Detail Transaksi')

@push('styles')
<style>
    .adm-detail-grid { display:grid; grid-template-columns:repeat(12,minmax(0,1fr)); gap:16px; }
    .adm-detail-card { background:#fff; border:1px solid rgba(226,232,240,.8); border-radius:16px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .adm-detail-card__head { padding:16px 18px; border-bottom:1px solid rgba(226,232,240,.8); display:flex; align-items:center; justify-content:space-between; gap:12px; }
    .adm-detail-card__title { margin:0; font-size:.9rem; font-weight:700; color:#0f172a; display:flex; align-items:center; gap:8px; }
    .adm-detail-card__body { padding:18px; }
    .adm-kv { display:grid; grid-template-columns:160px minmax(0,1fr); gap:8px 14px; font-size:.84rem; }
    .adm-kv__k { color:#64748b; font-weight:600; }
    .adm-kv__v { color:#0f172a; font-weight:500; word-break:break-word; }
    .adm-mono { font-family:"JetBrains Mono",monospace; }
    .adm-summary-row { display:flex; justify-content:space-between; gap:16px; padding:8px 0; font-size:.86rem; color:#334155; }
    .adm-summary-row + .adm-summary-row { border-top:1px dashed #e2e8f0; }
    .adm-summary-row.total { border-top:1px solid #cbd5e1; margin-top:4px; padding-top:12px; font-weight:800; color:#0f172a; font-size:.95rem; }
    .adm-summary-row .val { font-weight:700; font-family:"JetBrains Mono",monospace; }
    .adm-timeline { list-style:none; margin:0; padding:0; }
    .adm-timeline li { position:relative; padding-left:22px; padding-bottom:16px; }
    .adm-timeline li:last-child { padding-bottom:0; }
    .adm-timeline li::before { content:''; position:absolute; left:5px; top:7px; bottom:-7px; width:2px; background:#e2e8f0; }
    .adm-timeline li:last-child::before { display:none; }
    .adm-timeline__dot { position:absolute; left:0; top:4px; width:12px; height:12px; border-radius:50%; background:#6366f1; box-shadow:0 0 0 3px rgba(99,102,241,.15); }
    .adm-timeline__dot.is-created { background:#6366f1; box-shadow:0 0 0 3px rgba(99,102,241,.15); }
    .adm-timeline__dot.is-pending { background:#f59e0b; box-shadow:0 0 0 3px rgba(245,158,11,.15); }
    .adm-timeline__dot.is-settlement, .adm-timeline__dot.is-capture, .adm-timeline__dot.is-paid, .adm-timeline__dot.is-sampai { background:#10b981; box-shadow:0 0 0 3px rgba(16,185,129,.15); }
    .adm-timeline__dot.is-expire, .adm-timeline__dot.is-cancel, .adm-timeline__dot.is-failure, .adm-timeline__dot.is-deny, .adm-timeline__dot.is-dibatalkan { background:#ef4444; box-shadow:0 0 0 3px rgba(239,68,68,.15); }
    .adm-timeline__dot.is-diproses { background:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.15); }
    .adm-timeline__dot.is-dikemas { background:#8b5cf6; box-shadow:0 0 0 3px rgba(139,92,246,.15); }
    .adm-timeline__dot.is-dikirim { background:#06b6d4; box-shadow:0 0 0 3px rgba(6,182,212,.15); }
    .adm-timeline__title { font-size:.83rem; font-weight:700; color:#0f172a; }
    .adm-timeline__meta { font-size:.75rem; color:#64748b; margin-top:2px; }
    .adm-item-img { width:52px; height:52px; object-fit:cover; border-radius:10px; border:1px solid #e2e8f0; background:#f8fafc; }
    .adm-item-name { font-weight:700; color:#0f172a; }
    .adm-muted { color:#64748b; }
    body.adm-dark .adm-detail-card { background:#0f172a; border-color:rgba(51,65,85,.8); }
    body.adm-dark .adm-detail-card__head { border-color:rgba(51,65,85,.8); }
    body.adm-dark .adm-detail-card__title, body.adm-dark .adm-kv__v, body.adm-dark .adm-summary-row.total, body.adm-dark .adm-timeline__title, body.adm-dark .adm-item-name { color:#f1f5f9; }
    body.adm-dark .adm-kv__k, body.adm-dark .adm-muted, body.adm-dark .adm-timeline__meta { color:#94a3b8; }
    body.adm-dark .adm-summary-row { color:#cbd5e1; }
    body.adm-dark .adm-summary-row + .adm-summary-row { border-color:#334155; }
    body.adm-dark .adm-summary-row.total { border-color:#475569; }
    body.adm-dark .adm-timeline li::before { background:#334155; }
    body.adm-dark .adm-item-img { border-color:#334155; background:#1e293b; }
    body.adm-dark .adm-detail-card .table { color:#e2e8f0; }
    body.adm-dark .adm-detail-card .table thead th { background:#1e293b; color:#cbd5e1; border-color:#334155; }
    body.adm-dark .adm-detail-card .table td, body.adm-dark .adm-detail-card .table th { border-color:#334155; }
    body.adm-dark .adm-detail-card .table tbody tr { background:transparent; }
    body.adm-dark .adm-detail-card .table tbody tr:hover { background:rgba(51,65,85,.35); }
    body.adm-dark .adm-detail-card .form-control { background:#1e293b; border-color:#334155; color:#f1f5f9; }
    body.adm-dark .adm-detail-card .form-control:focus { background:#0f172a; border-color:#6366f1; color:#f1f5f9; }
    body.adm-dark .adm-detail-card .alert-warning { background:rgba(245,158,11,.12); border-color:rgba(245,158,11,.25); color:#fcd34d; }
    body.adm-dark .adm-detail-card .alert-danger { background:rgba(239,68,68,.12); border-color:rgba(239,68,68,.25); color:#fca5a5; }
    body.adm-dark .adm-detail-card .alert-success { background:rgba(16,185,129,.12); border-color:rgba(16,185,129,.25); color:#6ee7b7; }
    @media (max-width: 991px) { .adm-detail-grid > div { grid-column: span 12 !important; } }
</style>
@endpush

@section('content')
@php
    $payClass = 'adm-badge--' . $transaction->paymentStatusTone();
    $payLabel = $transaction->paymentStatusLabel();
    $shipClass = 'adm-badge--' . $transaction->shippingStatusTone();
    $shipLabel = $transaction->shippingStatusLabel();
    $imgUrl = function ($img) {
        if (! $img) return null;
        if (is_string($img) && preg_match('/^https?:\/\//', $img)) return $img;
        $img = ltrim((string) $img, '/');
        if (str_starts_with($img, 'storage/')) return asset($img);
        if (str_contains($img, '/')) return asset('storage/' . $img);
        return asset('storage/products/' . $img);
    };
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
@endphp
<div class="container-fluid">
    <div class="adm-page-header">
        <div>
            <div class="adm-page-header__eyebrow"><i class="fas fa-receipt"></i> {{ __('ui.eyebrow_sales_transaction') }}</div>
            <h1 class="adm-page-header__title adm-mono">{{ $transaction->order_id }}</h1>
            <p class="adm-page-header__sub">
                Dibuat {{ optional($transaction->created_at)->format('d M Y, H:i') }} · ID #{{ $transaction->id }}
            </p>
        </div>
        <div class="d-flex align-items-center" style="gap:8px;flex-wrap:wrap;">
            <span class="adm-badge {{ $payClass }}">{{ $payLabel }}</span>
            <span class="adm-badge {{ $shipClass }}">{{ $shipLabel }}</span>
            <a href="{{ route('admin.transactions.index') }}" class="adm-btn adm-btn-ghost"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 pl-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var msg = @json(session('success'));
                if (window.admin && window.admin.toast) { window.admin.toast(msg, 'ok'); }
                else { alert(msg); }
            });
        </script>
    @endif

    <div class="adm-detail-grid">
        <div style="grid-column:span 7;">
            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-user"></i> Customer & Pengiriman</h2>
                </div>
                <div class="adm-detail-card__body">
                    <div class="adm-kv">
                        <div class="adm-kv__k">{{ __("ui.customer") }}</div>
                        <div class="adm-kv__v">{{ $transaction->customer_name ?: ($transaction->user->name ?? '-') }}</div>
                        <div class="adm-kv__k">Kontak User</div>
                        <div class="adm-kv__v">{{ $transaction->user->email ?? '-' }}{{ $transaction->user?->phone ? ' · ' . $transaction->user->phone : '' }}</div>
                        <div class="adm-kv__k">Penerima</div>
                        <div class="adm-kv__v">
                            @if($transaction->recipient_name || $transaction->shipping_address)
                                {{ $transaction->recipient_name ?: '-' }}{{ $transaction->recipient_phone ? ' · ' . $transaction->recipient_phone : '' }}
                            @else
                                <span class="adm-muted">Alamat tidak tersimpan (transaksi sebelum pembaruan)</span>
                            @endif
                        </div>
                        <div class="adm-kv__k">Alamat</div>
                        <div class="adm-kv__v">
                            @if($transaction->shipping_address)
                                {{ $transaction->shipping_address }}<br>
                                <span class="adm-muted">{{ collect([$transaction->shipping_city, $transaction->shipping_province, $transaction->shipping_postal_code])->filter()->implode(', ') ?: '-' }}</span>
                            @else
                                <span class="adm-muted">Alamat tidak tersimpan (transaksi sebelum pembaruan)</span>
                            @endif
                        </div>
                        <div class="adm-kv__k">Kurir / Layanan</div>
                        <div class="adm-kv__v">{{ $transaction->courier ?? '-' }} {{ $transaction->courier_service ?? '' }}</div>
                        <div class="adm-kv__k">No. Resi</div>
                        <div class="adm-kv__v adm-mono">{{ $transaction->shipping_resi ?: '-' }}</div>
                    </div>
                </div>
            </div>

            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-box"></i> Item Pesanan</h2>
                    <span class="adm-muted" style="font-size:.78rem;">{{ $transaction->details->count() }} item</span>
                </div>
                <div class="adm-detail-card__body p-0">
                    <div class="table-responsive">
                        <table class="table adm-table mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __("ui.product") }}</th>
                                    <th>Varian</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Harga Satuan</th>
                                    <th class="text-right">{{ __("ui.subtotal") }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transaction->details as $detail)
                                    @php
                                        $name = $detail->product_name ?: ($detail->product?->title ?? 'Produk dihapus');
                                        $rawImg = $detail->product_image ?: $detail->product?->image;
                                        if (is_array($rawImg)) { $rawImg = $rawImg[0] ?? null; }
                                        if (is_string($rawImg) && str_starts_with($rawImg, '[')) {
                                            $decoded = json_decode($rawImg, true);
                                            if (is_array($decoded)) { $rawImg = $decoded[0] ?? null; }
                                        }
                                        $img = $imgUrl($rawImg);
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center" style="gap:10px;">
                                                @if($img)
                                                    <div class="img-skel" style="width:46px;height:46px;border-radius:10px;overflow:hidden;flex-shrink:0;">
                                                        <img src="{{ $img }}" class="adm-item-img img-skel-target" alt="{{ $name }}" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                                                    </div>
                                                @else
                                                    <div class="adm-item-img d-flex align-items-center justify-content-center adm-muted"><i class="fas fa-image"></i></div>
                                                @endif
                                                <div>
                                                    <div class="adm-item-name">{{ $name }}</div>
                                                    <div class="adm-muted" style="font-size:.74rem;">Product ID: {{ $detail->product_id ?? '-' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $detail->variant ?: '-' }}</td>
                                        <td class="text-right adm-mono">{{ $detail->quantity }}</td>
                                        <td class="text-right adm-mono">{{ $rp($detail->price) }}</td>
                                        <td class="text-right adm-mono" style="font-weight:700;">{{ $rp($detail->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-history"></i> Timeline Status</h2>
                </div>
                <div class="adm-detail-card__body">
                    <ul class="adm-timeline">
                        <li>
                            <span class="adm-timeline__dot is-created"></span>
                            <div class="adm-timeline__title">Pesanan dibuat</div>
                            <div class="adm-timeline__meta">{{ optional($transaction->created_at)->format('d M Y, H:i:s') ?: '-' }}</div>
                        </li>
                        @forelse($transaction->statusLogs as $log)
                            @php
                                $dotStatus = strtolower((string) ($log->new_status ?? $log->type ?? ''));
                                $isPayment = $log->type === 'payment';
                                $newLabel = $isPayment
                                    ? (match(strtolower((string)$log->new_status)) {
                                        'settlement','capture','paid','completed','success' => 'Berhasil',
                                        'pending' => 'Pending',
                                        'expire','expired' => 'Kedaluwarsa',
                                        'cancel','cancelled' => 'Dibatalkan',
                                        'deny','denied' => 'Ditolak',
                                        'failure','failed' => 'Gagal',
                                        default => ucfirst((string)$log->new_status ?: '-'),
                                    })
                                    : ( \App\Models\Transaction::SHIPPING_STATUSES[$log->new_status] ?? ucfirst((string)$log->new_status ?: '-') );
                                $tone = match(strtolower((string)$log->new_status)) {
                                    'settlement','capture','paid','completed','success','sampai' => 'success',
                                    'pending','dikemas' => 'warning',
                                    'expire','expired','cancel','cancelled','deny','denied','failure','failed','dibatalkan' => 'danger',
                                    'dikirim' => 'primary',
                                    'diproses' => 'info',
                                    default => 'gray',
                                };
                            @endphp
                            <li>
                                <span class="adm-timeline__dot is-{{ preg_replace('/[^a-z0-9_-]/', '', $dotStatus) }}"></span>
                                <div class="adm-timeline__title" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <span>{{ $isPayment ? 'Pembayaran' : 'Pengiriman' }}</span>
                                    <span class="adm-badge adm-badge--{{ $tone }}">{{ $newLabel }}</span>
                                </div>
                                <div class="adm-timeline__meta">
                                    @php
                                        $actor = $log->actor ?: 'system';
                                        if (is_string($actor) && str_starts_with($actor, 'admin:')) {
                                            $adminId = (int) substr($actor, strlen('admin:'));
                                            $actor = 'admin ' . ($adminNames[$adminId] ?? ('#' . $adminId));
                                        }
                                    @endphp
                                    {{ optional($log->created_at)->format('d M Y, H:i:s') }} · {{ $actor }}
                                    @if($log->old_status)
                                        <div style="margin-top:2px;">Dari: <span class="adm-mono">{{ $log->old_status }}</span></div>
                                    @endif
                                    @if($log->note)
                                        <div>{{ $log->note }}</div>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li>
                                <span class="adm-timeline__dot"></span>
                                <div class="adm-timeline__title">{{ __('ui.no_status_history') }}</div>
                                <div class="adm-timeline__meta">Log akan muncul saat status berubah.</div>
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div style="grid-column:span 5;">
            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-calculator"></i> Ringkasan Biaya</h2>
                </div>
                <div class="adm-detail-card__body">
                    <div class="adm-summary-row"><span>Subtotal item</span><span class="val">{{ $rp($storedSubtotal) }}</span></div>
                    <div class="adm-summary-row"><span>Ongkir</span><span class="val">{{ $rp($shippingCost) }}</span></div>
                    <div class="adm-summary-row"><span>{{ __("ui.discount") }}</span><span class="val">-{{ $rp($discount) }}</span></div>
                    <div class="adm-summary-row"><span>Biaya layanan</span><span class="val">{{ $rp($serviceFee) }}</span></div>
                    <div class="adm-summary-row total"><span>Grand total</span><span class="val">{{ $rp($grandTotal) }}</span></div>
                    @if($transaction->is_cost_estimated)
                        <div class="alert alert-warning py-2 px-3 mt-3 mb-0" style="font-size:.78rem;">
                            Rincian biaya diperkirakan (data lama).
                        </div>
                    @endif
                    @if($isMismatch)
                        <div class="alert alert-danger py-2 px-3 mt-2 mb-0" style="font-size:.78rem;">
                            Peringatan: jumlah komponen ({{ $rp($computedTotal) }}) tidak sama dengan grand total ({{ $rp($grandTotal) }}). Selisih {{ $rp(abs($computedTotal - $grandTotal)) }}.
                        </div>
                    @endif
                </div>
            </div>

            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-credit-card"></i> Pembayaran</h2>
                </div>
                <div class="adm-detail-card__body">
                    <div class="adm-kv">
                        <div class="adm-kv__k">Metode</div>
                        <div class="adm-kv__v">{{ strtoupper($transaction->payment_type ?? '-') }}</div>
                        <div class="adm-kv__k">{{ __("ui.status") }}</div>
                        <div class="adm-kv__v"><span class="adm-badge {{ $payClass }}">{{ $payLabel }}</span></div>
                        <div class="adm-kv__k">Waktu bayar</div>
                        <div class="adm-kv__v">{{ optional($transaction->paid_at)->format('d M Y, H:i') ?: '-' }}</div>
                        <div class="adm-kv__k">Waktu transaksi</div>
                        <div class="adm-kv__v">{{ optional($transaction->transaction_time)->format('d M Y, H:i') ?: '-' }}</div>
                        <div class="adm-kv__k">ID Gateway</div>
                        <div class="adm-kv__v adm-mono" style="font-size:.78rem;">{{ $gatewayId ?: '-' }}</div>
                    </div>
                </div>
            </div>

            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-shipping-fast"></i> {{ __('ui.update_shipping') }}</h2>
                </div>
                <div class="adm-detail-card__body">
                    @if(!$transaction->isPaid())
                        <div class="alert alert-warning py-2 px-3" style="font-size:.78rem;">
                            Pembayaran belum settlement. Status pengiriman hanya bisa diubah menjadi <strong>Dibatalkan</strong> sebelum pembayaran berhasil.
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.transactions.shipping.update', $transaction) }}" id="shippingStatusForm">
                        @csrf
                        @method('PATCH')
                        <div class="form-group">
                            <label for="shipping_status" style="font-size:.8rem;font-weight:700;">Status Pengiriman</label>
                            <select name="shipping_status" id="shipping_status" class="form-control" required>
                                @foreach(\App\Models\Transaction::SHIPPING_STATUSES as $value => $label)
                                    @php $canSelect = $transaction->isPaid() || $value === 'dibatalkan'; @endphp
                                    <option value="{{ $value }}" {{ $transaction->shipping_status === $value ? 'selected' : '' }} {{ !$canSelect ? 'disabled' : '' }}>
                                        {{ $label }}{{ !$canSelect ? ' (butuh settlement)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="shipping_resi" style="font-size:.8rem;font-weight:700;">Nomor Resi (opsional)</label>
                            <input type="text" name="shipping_resi" id="shipping_resi" class="form-control adm-mono" maxlength="100" value="{{ old('shipping_resi', $transaction->shipping_resi) }}" placeholder="Masukkan nomor resi">
                        </div>
                        <button type="submit" class="adm-btn adm-btn-primary" id="shippingStatusSubmit"><i class="fas fa-save"></i> {{ __('ui.save') }}</button>
                    </form>
                </div>
            </div>

            <div class="adm-detail-card mb-4">
                <div class="adm-detail-card__head">
                    <h2 class="adm-detail-card__title"><i class="fas fa-undo"></i> Refund / Retur</h2>
                </div>
                <div class="adm-detail-card__body">
                    <div class="adm-kv" style="margin-bottom:12px;">
                        <div class="adm-kv__k">Status Refund</div>
                        <div class="adm-kv__v">{{ ucfirst($transaction->refund_status ?? 'none') }}</div>
                        <div class="adm-kv__k">Alasan</div>
                        <div class="adm-kv__v">{{ $transaction->refund_reason ?: '-' }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.transactions.refund.update', $transaction) }}">
                        @csrf
                        @method('PATCH')
                        <div class="form-group">
                            <label for="refund_status_select" style="font-size:.8rem;font-weight:700;">Ubah Status Refund</label>
                            <select name="refund_status" id="refund_status_select" class="form-control" required>
                                @foreach(['none','requested','approved','rejected','refunded'] as $rs)
                                    <option value="{{ $rs }}" {{ ($transaction->refund_status ?? 'none') === $rs ? 'selected' : '' }}>{{ ucfirst($rs) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="adm-btn adm-btn-primary"><i class="fas fa-save"></i> {{ __('ui.save') }}</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('shippingStatusForm');
    var btn = document.getElementById('shippingStatusSubmit');
    if (!form || !btn) return;
    form.addEventListener('submit', function (e) {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        var doSubmit = function () {
            form.dataset.confirmed = '1';
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            form.submit();
        };
        if (window.admin && window.admin.confirm) {
            window.admin.confirm({
                title: 'Perbarui Status Pengiriman',
                text: 'Simpan perubahan status/resi untuk transaksi ini?',
                icon: 'question',
                confirmText: 'Ya, simpan',
                cancelText: 'Batal'
            }).then(function (ok) { if (ok) doSubmit(); });
        } else {
            if (confirm('Simpan perubahan status pengiriman?')) doSubmit();
        }
    });
});
</script>
@endpush
