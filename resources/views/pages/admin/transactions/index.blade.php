@extends('layouts.admin')

@section('admin_title', 'Transaksi')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-receipt"></i> {{ __('ui.eyebrow_sales') }}</div>
                <h1 class="adm-page-header__title">{{ __("ui.transactions") }}</h1>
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
                    {{ __('ui.transactions') }}
                </h2>
                <span class="adm-table-card__meta" id="transactionsMeta">{{ $transactions->total() }} {{ __('ui.transactions') }}</span>
            </div>
            <div class="adm-table-card__body">
                <form id="transactionsFilterForm" class="mb-3" method="GET" action="{{ route('admin.transactions.index') }}">
                    <div class="form-row align-items-end">
                        <div class="col-md-4 mb-2">
                            <label class="small text-muted mb-1" for="txFilterQ">{{ __("ui.search") }}</label>
                            <input type="text" id="txFilterQ" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Order ID / customer / gateway ID">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small text-muted mb-1" for="txFilterPayment">{{ app()->getLocale()==='en' ? 'Payment Status' : 'Status Bayar' }}</label>
                            <select id="txFilterPayment" name="payment_status" class="form-control form-control-sm">
                                <option value="">{{ app()->getLocale()==="en" ? "All" : "Semua" }}</option>
                                @foreach($paymentStatuses ?? [] as $st)
                                    @php
                                        $stLabel = match(strtolower((string)$st)) {
                                            'settlement','capture','paid','completed','success' => app()->getLocale()==='en' ? 'Success' : 'Berhasil',
                                            'pending' => app()->getLocale()==='en' ? 'Pending' : 'Menunggu',
                                            'expire','expired' => app()->getLocale()==='en' ? 'Expired' : 'Kedaluwarsa',
                                            'cancel','cancelled' => app()->getLocale()==='en' ? 'Cancelled' : 'Dibatalkan',
                                            'deny','denied' => app()->getLocale()==='en' ? 'Denied' : 'Ditolak',
                                            'failure','failed' => app()->getLocale()==='en' ? 'Failed' : 'Gagal',
                                            default => ucfirst((string)$st),
                                        };
                                    @endphp
                                    <option value="{{ $st }}" @selected(($filters['payment_status'] ?? '') === $st)>{{ $stLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small text-muted mb-1" for="txFilterShipping">{{ __('ui.shipping') }}</label>
                            <select id="txFilterShipping" name="shipping_status" class="form-control form-control-sm">
                                <option value="">{{ app()->getLocale()==="en" ? "All" : "Semua" }}</option>
                                @foreach(\App\Models\Transaction::SHIPPING_STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['shipping_status'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2 d-flex" style="gap:6px;">
                            <a href="{{ route('admin.transactions.index') }}" class="btn btn-sm btn-outline-secondary flex-fill" id="txFilterReset">Reset</a>
                        </div>
                    </div>
                </form>
                <div id="transactionsTableWrap">
                    @include('pages.admin.transactions._table')
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="shippingModal" tabindex="-1" role="dialog" aria-labelledby="shippingModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" id="shippingForm" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title" id="shippingModalLabel">{{ __('ui.update_shipping_status') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3 text-muted" style="font-size:13px;">Order: <strong id="shippingOrderId">-</strong></p>
                    <div id="shippingPaidWarning" class="alert alert-warning py-2 px-3" style="display:none;font-size:13px;">
                        {{ app()->getLocale()==='en' ? 'Payment is not settled yet. Shipping status can only be changed after payment is successful.' : 'Pembayaran belum berhasil. Status pengiriman hanya bisa diubah setelah pembayaran berhasil.' }}
                    </div>
                    <div class="form-group">
                        <label for="shipping_status">{{ __('ui.shipping') }}</label>
                        <select name="shipping_status" id="shipping_status" class="form-control" required>
                            @foreach(\App\Models\Transaction::SHIPPING_STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="shipping_resi">Nomor Resi (opsional)</label>
                        <input type="text" name="shipping_resi" id="shipping_resi" class="form-control" maxlength="100" placeholder="{{ __('ui.enter_tracking_number') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                    <button type="submit" class="btn btn-dark" id="shippingSubmitBtn">{{ __("ui.save") }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
<style>
@media (max-width: 767.98px) {
  #transactionsFilterForm .form-control-sm,
  #transactionsFilterForm .btn-sm { min-height: 42px; font-size: 14px; }
}
</style>
@endpush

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

    var wrap = document.getElementById('transactionsTableWrap');

    function initTooltips(scope) {
        if (window.jQuery && $.fn.tooltip) { $(scope || document).find('[data-toggle="tooltip"]').tooltip(); }
    }

    function bindShippingButtons(scope) {
        (scope || document).querySelectorAll('.js-update-shipping').forEach(function (btn) {
            if (btn.dataset.bound === '1') return;
            btn.dataset.bound = '1';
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
    }

    bindShippingButtons(wrap || document);

    function loadTransactionsPage(url, push) {
        if (!wrap || !url) return;
        wrap.style.opacity = '0.55';
        wrap.style.pointerEvents = 'none';
        var meta = document.getElementById('transactionsMeta');
        if (meta) meta.textContent = 'Memuat...';
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                wrap.innerHTML = data.html || wrap.innerHTML;
                initTooltips(wrap);
                bindShippingButtons(wrap);
                var meta = document.getElementById('transactionsMeta');
                if (meta && typeof data.total !== 'undefined') meta.textContent = data.total + ' transaksi';
                if (push) window.history.pushState({ txUrl: url }, '', url);
                wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function () {
                if (window.admin && window.admin.toast) window.admin.toast('Gagal memuat halaman transaksi.', 'err');
            })
            .finally(function () { wrap.style.opacity = ''; wrap.style.pointerEvents = ''; });
    }

    if (wrap) {
        wrap.addEventListener('click', function (e) {
            var link = e.target.closest('.pagination a');
            if (!link) return;
            e.preventDefault();
            loadTransactionsPage(link.href, true);
        });
    }

    var filterForm = document.getElementById('transactionsFilterForm');
    if (filterForm) {
        var filterTimer;
        var triggerFilter = function (push) {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(function () {
                var params = new URLSearchParams(new FormData(filterForm));
                loadTransactionsPage(filterForm.action + '?' + params.toString(), push !== false);
            }, 350);
        };
        filterForm.addEventListener('submit', function (e) { e.preventDefault(); triggerFilter(true); });
        filterForm.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.addEventListener('input', function () { triggerFilter(true); });
            el.addEventListener('change', function () { triggerFilter(true); });
        });
        var resetBtn = document.getElementById('txFilterReset');
        if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
                e.preventDefault();
                filterForm.reset();
                clearTimeout(filterTimer);
                loadTransactionsPage(filterForm.action, true);
            });
        }
    }

    window.addEventListener('popstate', function (e) {
        var url = (e.state && e.state.txUrl) ? e.state.txUrl : window.location.href;
        loadTransactionsPage(url, false);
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
            else console.error(err.message || 'Gagal memperbarui status.');
        }).finally(function () {
            var isPaid = warning.style.display === 'none';
            syncShippingForm(isPaid);
        });
    });
});
</script>
@endpush
