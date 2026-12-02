@extends('layouts.admin')

@section('admin_title', 'Transaksi')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-receipt"></i> Sales</div>
                <h1 class="adm-page-header__title">Transactions</h1>
                <p class="adm-page-header__sub">Pantau transaksi, pembayaran, dan status pesanan.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="adm-table-card">
            <div class="adm-table-card__header">
                <h2 class="adm-table-card__title">
                    <span class="adm-table-card__title-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                    Transaction List
                </h2>
                <span class="adm-table-card__meta">{{ $transactions->count() }} transactions</span>
            </div>
            <div class="adm-table-card__body">
                <div class="table-responsive">
                    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Order</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Kurir</th>
                                <th>Payment</th>
                                <th>Waktu</th>
                                <th>Status Bayar</th>
                                <th>Status Pengiriman</th>
                                <th data-orderable="false" data-searchable="false">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                @php
                                    $status = strtolower($transaction->transaction_status ?? '');
                                    $statusClass = match (true) {
                                        in_array($status, ['settlement', 'capture', 'paid', 'completed', 'success']) => 'adm-badge--success',
                                        $status === 'pending' => 'adm-badge--warning',
                                        in_array($status, ['expire', 'cancel', 'cancelled', 'failure', 'deny', 'denied']) => 'adm-badge--danger',
                                        default => 'adm-badge--gray',
                                    };
                                    $shipStatus = $transaction->shipping_status;
                                    $shipLabel = $transaction->shippingStatusLabel();
                                    $shipClass = match ($shipStatus) {
                                        'diproses' => 'adm-badge--info',
                                        'dikemas' => 'adm-badge--warning',
                                        'dikirim' => 'adm-badge--primary',
                                        'sampai' => 'adm-badge--success',
                                        'dibatalkan' => 'adm-badge--danger',
                                        default => $transaction->isPaid() ? 'adm-badge--info' : 'adm-badge--gray',
                                    };
                                @endphp
                                <tr>
                                    <td class="adm-num adm-id" data-order="{{ $transaction->id }}">#{{ $transaction->id }}</td>
                                    <td>
                                        <div class="adm-text-strong adm-num">{{ $transaction->order_id ?? '—' }}</div>
                                        <div class="adm-text-sm">Invoice / Order</div>
                                    </td>
                                    <td>
                                        <div class="adm-text-strong">{{ $transaction->customer_name ?? '—' }}</div>
                                    </td>
                                    <td class="adm-num adm-nowrap">Rp {{ number_format((float) ($transaction->gross_amount ?? 0), 0, ',', '.') }}</td>
                                    <td>
                                        @if($transaction->courier || $transaction->courier_service)
                                            <div class="adm-text-strong">{{ strtoupper($transaction->courier ?? '-') }}</div>
                                            <div class="adm-text-sm">{{ $transaction->courier_service ?? '—' }}</div>
                                        @else
                                            <span class="adm-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($transaction->payment_type)
                                            <span class="adm-badge adm-badge--info adm-badge--no-dot">{{ strtoupper(str_replace('_', ' ', $transaction->payment_type)) }}</span>
                                        @else
                                            <span class="adm-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="adm-nowrap adm-text-sm">{{ $transaction->transaction_time ?? '—' }}</td>
                                    <td>
                                        <span class="adm-badge {{ $statusClass }}">{{ ucfirst($status ?: 'unknown') }}</span>
                                    </td>
                                    <td class="js-shipping-cell">
                                        <span class="adm-badge {{ $shipClass }}">{{ $shipLabel }}</span>
                                        @if($transaction->shipping_resi)
                                            <div class="adm-text-sm" style="margin-top:4px;">Resi: <span class="adm-num">{{ $transaction->shipping_resi }}</span></div>
                                        @endif
                                    </td>
                                    <td class="adm-nowrap">
                                        <div class="d-flex align-items-center" style="gap:6px;">
                                            <a href="{{ route('admin.transactions.show', $transaction) }}" class="btn btn-sm btn-outline-primary" title="Lihat detail transaksi">
                                                <i class="fas fa-eye"></i> Lihat
                                            </a>
                                            @php
                                                $canUpdateShipping = $transaction->isPaid() || $transaction->shipping_status === 'dibatalkan';
                                                $updateReason = $transaction->isPaid()
                                                    ? 'Update status pengiriman'
                                                    : 'Aktif setelah pembayaran settlement. Gunakan halaman detail untuk pembatalan.';
                                            @endphp
                                            <span class="d-inline-block" @if(!$canUpdateShipping) tabindex="0" data-toggle="tooltip" title="{{ $updateReason }}" @endif>
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-dark js-update-shipping"
                                                    data-id="{{ $transaction->id }}"
                                                    data-order="{{ $transaction->order_id }}"
                                                    data-status="{{ $transaction->shipping_status ?? ($transaction->isPaid() ? 'diproses' : '') }}"
                                                    data-resi="{{ $transaction->shipping_resi ?? '' }}"
                                                    data-paid="{{ $transaction->isPaid() ? '1' : '0' }}"
                                                    data-update-url="{{ route('admin.transactions.shipping.update', $transaction) }}"
                                                    {{ !$canUpdateShipping ? 'disabled style=pointer-events:none;' : '' }}
                                                    @if($canUpdateShipping) title="{{ $updateReason }}" @endif>
                                                    <i class="fas fa-shipping-fast"></i> Update
                                                </button>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10">
                                        <div class="adm-empty">
                                            <i class="fas fa-inbox"></i>
                                            <strong>Belum ada data</strong>
                                            <p>Data transaksi akan tampil di sini begitu tersedia.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transactions->hasPages())
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>

    <div class="modal fade" id="shippingModal" tabindex="-1" role="dialog" aria-labelledby="shippingModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" id="shippingForm" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title" id="shippingModalLabel">Update Status Pengiriman</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3 text-muted" style="font-size:13px;">Order: <strong id="shippingOrderId">-</strong></p>
                    <div id="shippingPaidWarning" class="alert alert-warning py-2 px-3" style="display:none;font-size:13px;">
                        Pembayaran belum settlement. Status pengiriman hanya bisa diubah setelah pembayaran berhasil.
                    </div>
                    <div class="form-group">
                        <label for="shipping_status">Status Pengiriman</label>
                        <select name="shipping_status" id="shipping_status" class="form-control" required>
                            @foreach(\App\Models\Transaction::SHIPPING_STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="shipping_resi">Nomor Resi (opsional)</label>
                        <input type="text" name="shipping_resi" id="shipping_resi" class="form-control" maxlength="100" placeholder="Masukkan nomor resi">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark" id="shippingSubmitBtn">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.tooltip) { $('[data-toggle="tooltip"]').tooltip(); }
    var modal = $('#shippingModal');
    var form = document.getElementById('shippingForm');
    var statusSelect = document.getElementById('shipping_status');
    var resiInput = document.getElementById('shipping_resi');
    var submitBtn = document.getElementById('shippingSubmitBtn');
    var warning = document.getElementById('shippingPaidWarning');
    var activeBtn = null;

    function shipBadgeClass(status) {
        return ({diproses:'adm-badge--info', dikemas:'adm-badge--warning', dikirim:'adm-badge--primary', sampai:'adm-badge--success', dibatalkan:'adm-badge--danger'})[status] || 'adm-badge--gray';
    }
    function esc(s){ return String(s).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }

    function syncShippingForm(paid) {
        var canEdit = paid || statusSelect.value === 'dibatalkan';
        warning.style.display = paid ? 'none' : 'block';
        statusSelect.disabled = false;
        resiInput.disabled = !canEdit;
        submitBtn.disabled = !canEdit;
        Array.prototype.forEach.call(statusSelect.options, function (opt) {
            opt.disabled = !paid && opt.value !== 'dibatalkan';
        });
        if (!paid && statusSelect.value !== 'dibatalkan') {
            statusSelect.value = 'dibatalkan';
            resiInput.disabled = false;
            submitBtn.disabled = false;
        }
    }

    document.querySelectorAll('.js-update-shipping').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeBtn = btn;
            var paid = btn.getAttribute('data-paid') === '1';
            form.action = btn.getAttribute('data-update-url');
            document.getElementById('shippingOrderId').textContent = btn.getAttribute('data-order') || '-';
            statusSelect.value = btn.getAttribute('data-status') || (paid ? 'diproses' : 'dibatalkan');
            resiInput.value = btn.getAttribute('data-resi') || '';
            syncShippingForm(paid);
            modal.modal('show');
        });
    });

    statusSelect.addEventListener('change', function () {
        var isPaid = warning.style.display === 'none';
        syncShippingForm(isPaid);
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        submitBtn.disabled = true;
        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new FormData(form)
        }).then(function (r) { return r.json().then(function(d){ return {ok:r.ok,data:d}; }); })
        .then(function (res) {
            if (!res.ok) {
                var msg = res.data.message || (res.data.errors && Object.values(res.data.errors)[0][0]) || 'Gagal memperbarui status.';
                throw new Error(msg);
            }
            var d = res.data;
            if (activeBtn) {
                activeBtn.setAttribute('data-status', d.shipping_status || '');
                activeBtn.setAttribute('data-resi', d.shipping_resi || '');
                var row = activeBtn.closest('tr');
                var cell = row ? row.querySelector('.js-shipping-cell') : null;
                if (cell) {
                    var html = '<span class="adm-badge '+shipBadgeClass(d.shipping_status)+'">'+esc(d.shipping_label || d.shipping_status || '-')+'</span>';
                    if (d.shipping_resi) html += '<div class="adm-text-sm" style="margin-top:4px;">Resi: <span class="adm-num">'+esc(d.shipping_resi)+'</span></div>';
                    cell.innerHTML = html;
                }
            }
            modal.modal('hide');
            if (window.admin && window.admin.toast) window.admin.toast(d.message || 'Status pengiriman berhasil diperbarui.', 'ok');
        }).catch(function (err) {
            if (window.admin && window.admin.toast) window.admin.toast(err.message || 'Gagal memperbarui status.', 'err');
            else alert(err.message || 'Gagal memperbarui status.');
        }).finally(function () {
            var isPaid = warning.style.display === 'none';
            syncShippingForm(isPaid);
        });
    });
});
</script>
@endpush
