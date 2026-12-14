@extends('layouts.main')

@section('content')
<section class="bg0 p-b-60 account-page">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-4 mb-4 mb-lg-0">
                @include('layouts.partials.user-nav')
            </div>

            <div class="col-lg-8 col-md-8">
                <div class="account-card">
                    <div class="account-card__header">
                        <span class="account-card__eyebrow">Purchases</span>
                        <h2 class="account-card__title">{{ __("ui.order_history") }}</h2>
                        <p style="margin:10px 0 0;color:#6B7280;font-size:14px;">Lacak status pesanan dan lanjutkan pembayaran yang tertunda.</p>
                    </div>
                    <div class="account-card__body">
                        <x-flash-alert class="stext-102 mb-4" />
                        <div class="order-filter" id="orderFilter">
                            @php $activeFilter = $filter ?? ''; @endphp
                            <a href="{{ route('user.order.index') }}" class="order-filter__btn {{ $activeFilter === '' ? 'is-active' : '' }}" data-status="">Semua</a>
                            <a href="{{ route('user.order.index', ['status' => 'pending']) }}" class="order-filter__btn {{ $activeFilter === 'pending' ? 'is-active' : '' }}" data-status="pending">Pending</a>
                            <a href="{{ route('user.order.index', ['status' => 'selesai']) }}" class="order-filter__btn {{ $activeFilter === 'selesai' ? 'is-active' : '' }}" data-status="selesai">Selesai</a>
                            <a href="{{ route('user.order.index', ['status' => 'dibatalkan']) }}" class="order-filter__btn {{ $activeFilter === 'dibatalkan' ? 'is-active' : '' }}" data-status="dibatalkan">Dibatalkan</a>
                        </div>
                        <div class="order-history-scroll">
                        <div id="orderHistoryList">
                        @forelse($transactions as $transaction)
                            @include('pages.user.order._cards', ['transactions' => [$transaction]])
                        @empty
                            <div style="text-align:center;padding:48px 16px;color:#6B7280;">
                                <div style="font-size:44px;color:#D1D5DB;margin-bottom:12px;"><i class="fas fa-receipt"></i></div>
                                <p style="font-size:16px;font-weight:600;color:#374151;margin:0 0 6px;">{{ $activeFilter ? 'Tidak ada pesanan untuk filter ini' : 'Belum ada riwayat pesanan' }}</p>
                                <p style="font-size:14px;margin:0 0 16px;">{{ $activeFilter ? 'Coba pilih status lain.' : 'Pesanan Anda akan muncul di sini setelah checkout.' }}</p>
                                @if(!$activeFilter)
                                    <a href="{{ route('user.products.index') }}" class="account-btn account-btn-primary" style="display:inline-block;padding:10px 18px;font-size:13px;">Mulai Belanja</a>
                                @endif
                            </div>
                        @endforelse
                        </div>
                        @if($transactions->hasMorePages())
                            <div class="d-flex justify-content-center mt-3" id="orderLoadMoreWrap">
                                <button type="button" id="orderLoadMoreBtn" class="account-btn account-btn-primary" style="padding:10px 18px;font-size:13px;" data-next-url="{{ $transactions->nextPageUrl() }}">Muat lebih banyak</button>
                            </div>
                        @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

    <div id="refundModal" style="display:none;position:fixed;inset:0;z-index:20050;background:rgba(15,23,42,.45);align-items:center;justify-content:center;padding:16px;">
        <div role="dialog" aria-modal="true" aria-labelledby="refundModalTitle" style="background:#fff;width:100%;max-width:520px;border-radius:16px;box-shadow:0 20px 50px rgba(15,23,42,.2);overflow:hidden;">
            <div style="padding:18px 20px;border-bottom:1px solid #EEF2F7;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                <div>
                    <div style="font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6B7280;">Refund / Retur</div>
                    <h3 id="refundModalTitle" style="margin:4px 0 0;font-size:18px;font-weight:700;color:#111827;">Ajukan Permintaan Refund</h3>
                </div>
                <button type="button" id="refundModalClose" aria-label="Tutup" style="border:none;background:transparent;font-size:24px;line-height:1;color:#6B7280;cursor:pointer;">&times;</button>
            </div>
            <form id="refundModalForm" method="POST" action="">
                @csrf
                <div style="padding:20px;">
                    <p style="margin:0 0 12px;font-size:13px;color:#6B7280;">Pesanan: <strong id="refundModalOrder" style="color:#111827;"></strong></p>
                    <label for="refundReasonInput" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:8px;">Alasan refund/retur</label>
                    <textarea id="refundReasonInput" name="reason" rows="4" required maxlength="1000" class="form-control" placeholder="Contoh: barang rusak, tidak sesuai deskripsi, dll." style="width:100%;border:1px solid #D1D5DB;border-radius:10px;padding:12px;font-size:14px;resize:vertical;"></textarea>
                    <div style="margin-top:8px;font-size:12px;color:#6B7280;">Jelaskan alasan Anda dengan jelas agar admin dapat memproses permintaan.</div>
                </div>
                <div style="padding:14px 20px;border-top:1px solid #EEF2F7;display:flex;justify-content:flex-end;gap:10px;background:#FCFDFF;">
                    <button type="button" id="refundModalCancel" class="account-btn" style="padding:10px 16px;font-size:13px;">{{ __("ui.cancel") }}</button>
                    <button type="submit" class="account-btn account-btn-primary" style="padding:10px 16px;font-size:13px;">Kirim Permintaan</button>
                </div>
            </form>
        </div>
    </div>
@endsection


@push('scripts')
{{-- Midtrans Snap SDK — hanya di halaman order (tombol Bayar Sekarang) --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
$(document).ready(function() {
    // Handler untuk tombol Continue Payment
    $(document).on('click', '.continue-payment', function() {
        var orderId = $(this).data('order-id');  // Ambil order_id dari tombol yang diklik

        // Ambil snap_token dari server untuk melanjutkan pembayaran
        $.ajax({
            url: '/user/orders/snap-token', // Endpoint untuk mendapatkan Snap Token
            type: 'GET',
            data: { order_id: orderId }, // Kirimkan order_id untuk mengambil snap_token
            success: function(response) {
                if (response.snap_token) {
                    console.log('Snap Token retrieved:', response.snap_token);

                    // Tampilkan popup pembayaran Snap
                    snap.pay(response.snap_token, {
                        onSuccess: function(result) {
                            console.log('Payment success:', result);
                            window.tuToast('Pembayaran berhasil', 'Status pesanan akan diperbarui.', 'success');

                            // Kirimkan data status pembayaran ke backend
                            $.ajax({
                                url: '/user/orders/payment-success',
                                type: 'POST',
                                data: {
                                    order_id: result.order_id,
                                    payment_type: result.payment_type,
                                    transaction_status: result.transaction_status,
                                    transaction_id: result.transaction_id,
                                    gross_amount: result.gross_amount,
                                    customer_name: "{{ auth()->user()->name }}",
                                    courier: $('#courier').val(),
                                    courier_service: $('#shipping-service option:selected').val(),
                                    _token: '{{ csrf_token() }}'
                                },
                                success: function(response) {
                                    window.location.href = "/user/orders/order-history"; // Redirect setelah pembayaran sukses
                                },
                                error: function(xhr) {
                                    window.tuToast('Gagal memperbarui status', 'Silakan coba lagi.', 'error');
                                }
                            });
                        },
                        onPending: function(result) {
                            window.tuToast('Pembayaran tertunda', 'Silakan selesaikan pembayaran Anda.', 'warning');
                        },
                        onError: function(result) {
                            window.tuToast('Pembayaran gagal', 'Silakan coba lagi.', 'error');
                        }
                    });
                } else {
                    window.tuToast('Token pembayaran tidak tersedia', 'Silakan coba lagi.', 'error');
                }
            },
            error: function(xhr) {
                console.error('Error fetching Snap token:', xhr.responseText);
                window.tuToast('Gagal memuat pembayaran', 'Silakan coba lagi.', 'error');
            }
        });
    });

    var orderList = document.getElementById('orderHistoryList');
    var loadMoreBtn = document.getElementById('orderLoadMoreBtn');
    var loadMoreWrap = document.getElementById('orderLoadMoreWrap');

    var filterWrap = document.getElementById('orderFilter');
    function setActiveFilter(status) {
        if (!filterWrap) return;
        filterWrap.querySelectorAll('.order-filter__btn').forEach(function (btn) {
            btn.classList.toggle('is-active', (btn.getAttribute('data-status') || '') === (status || ''));
        });
    }
    function ensureLoadMoreWrap(nextUrl, hasMore) {
        var wrap = document.getElementById('orderLoadMoreWrap');
        if (hasMore && nextUrl) {
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.className = 'd-flex justify-content-center mt-3';
                wrap.id = 'orderLoadMoreWrap';
                wrap.innerHTML = '<button type="button" id="orderLoadMoreBtn" class="account-btn account-btn-primary" style="padding:10px 18px;font-size:13px;">Muat lebih banyak</button>';
                orderList.parentNode.insertBefore(wrap, orderList.nextSibling);
                bindLoadMore();
            }
            var btn = document.getElementById('orderLoadMoreBtn');
            if (btn) { btn.setAttribute('data-next-url', nextUrl); btn.disabled = false; btn.innerHTML = 'Muat lebih banyak'; }
            wrap.style.display = '';
        } else if (wrap) {
            wrap.remove();
        }
    }
    function bindLoadMore() {
        var btn = document.getElementById('orderLoadMoreBtn');
        var wrap = document.getElementById('orderLoadMoreWrap');
        if (!btn || btn.__bound) return;
        btn.__bound = true;
        btn.addEventListener('click', function () {
            var nextUrl = btn.getAttribute('data-next-url');
            if (!nextUrl) return;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i>Memuat...';
            fetch(nextUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.html) {
                        var tmp = document.createElement('div');
                        tmp.innerHTML = data.html;
                        while (tmp.firstChild) orderList.appendChild(tmp.firstChild);
                    }
                    if (data.has_more && data.next_page_url) {
                        btn.setAttribute('data-next-url', data.next_page_url);
                        btn.disabled = false;
                        btn.innerHTML = 'Muat lebih banyak';
                    } else {
                        if (wrap) wrap.remove();
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    btn.innerHTML = 'Muat lebih banyak';
                    window.tuToast('Gagal memuat pesanan', 'Coba lagi.', 'error');
                });
        });
    }
    bindLoadMore();
    if (filterWrap && orderList) {
        filterWrap.addEventListener('click', function (e) {
            var btn = e.target.closest('.order-filter__btn');
            if (!btn) return;
            e.preventDefault();
            var url = btn.href;
            var status = btn.getAttribute('data-status') || '';
            orderList.style.opacity = '0.55';
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    orderList.innerHTML = data.html || '';
                    ensureLoadMoreWrap(data.next_page_url, data.has_more);
                    setActiveFilter(status);
                    window.history.pushState({ orderFilterUrl: url }, '', url);
                })
                .catch(function () { window.tuToast('Gagal memuat pesanan', 'Coba lagi.', 'error'); })
                .finally(function () { orderList.style.opacity = ''; });
        });
    }
    window.addEventListener('popstate', function (e) {
        if (e.state && e.state.orderFilterUrl) {
            window.location.href = e.state.orderFilterUrl;
        }
    });
});



    // Refund modal
    var refundModal = document.getElementById('refundModal');
    var refundForm = document.getElementById('refundModalForm');
    var refundOrder = document.getElementById('refundModalOrder');
    var refundReason = document.getElementById('refundReasonInput');
    var refundSubmitting = false;
    function openRefundModal(url, orderId) {
        if (!refundModal || !refundForm) return;
        refundSubmitting = false;
        var submitBtn = refundForm.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Kirim Permintaan'; }
        refundForm.action = url;
        refundOrder.textContent = orderId || '';
        refundReason.value = '';
        refundModal.style.display = 'flex';
        setTimeout(function(){ refundReason.focus(); }, 50);
    }
    function closeRefundModal() {
        if (refundSubmitting) return;
        if (refundModal) refundModal.style.display = 'none';
    }
    if (refundForm) {
        refundForm.addEventListener('submit', function () {
            if (refundSubmitting) return false;
            refundSubmitting = true;
            var submitBtn = refundForm.querySelector('button[type="submit"]');
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Mengirim...'; }
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.refund-request-btn');
        if (btn) {
            e.preventDefault();
            openRefundModal(btn.getAttribute('data-url'), btn.getAttribute('data-order'));
            return;
        }
        if (e.target.id === 'refundModalClose' || e.target.id === 'refundModalCancel' || e.target.id === 'refundModal') {
            closeRefundModal();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeRefundModal();
    });
</script>
@endpush

@push('styles')
<style>
  .account-page { padding-top: 24px; }
  .order-filter { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
  .order-filter__btn { display:inline-flex; align-items:center; justify-content:center; padding:8px 14px; border-radius:999px; border:1px solid #E5E7EB; background:#fff; color:#374151; font-size:13px; font-weight:600; text-decoration:none; transition:.15s; }
  .order-filter__btn:hover { background:#F9FAFB; color:#111827; text-decoration:none; }
  .order-filter__btn.is-active { background:#111827; color:#fff; border-color:#111827; }
  .order-history-scroll {
    max-height: 72vh;
    overflow-y: auto;
    padding-right: 6px;
    scroll-behavior: smooth;
  }
  .order-history-scroll::-webkit-scrollbar { width: 8px; }
  .order-history-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 999px; }
  .order-history-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
  .order-history-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  .order-card { background:#fff; border:1px solid #E5E7EB; border-radius:16px; padding:20px; margin-bottom:16px; }
  .order-card:last-child { margin-bottom:0; }
  .order-card__head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding-bottom:16px; margin-bottom:16px; border-bottom:1px solid #EEF2F7; }
  .order-status { display:inline-flex; align-items:center; padding:5px 10px; border-radius:999px; font-size:11px; font-weight:700; letter-spacing:.03em; text-transform:capitalize; }
  .order-status.is-warning { background:#FEF3C7; color:#92400E; }
  .order-status.is-success { background:#DCFCE7; color:#166534; }
  .order-status.is-danger { background:#FEE2E2; color:#991B1B; }
  .order-status.is-info { background:#E0F2FE; color:#075985; }
  .order-status.is-primary { background:#E0E7FF; color:#3730A3; }
  .order-status.is-gray { background:#F3F4F6; color:#374151; }
  .order-card__id { margin:10px 0 0; font-size:14px; font-weight:700; color:#111827; word-break:break-word; }
  .order-card__time { margin:0; font-size:12px; color:#6B7280; white-space:nowrap; }
  .order-card__items { display:flex; flex-direction:column; gap:14px; padding-bottom:16px; margin-bottom:16px; border-bottom:1px solid #EEF2F7; }
  .order-item { display:flex; gap:14px; align-items:center; }
  .order-item__img { width:76px; height:76px; object-fit:cover; border-radius:12px; background:#F3F4F6; flex:0 0 76px; }
  .order-item__info { min-width:0; flex:1; }
  .order-item__brand { margin:0; font-size:12px; font-weight:700; color:#6B7280; text-transform:uppercase; letter-spacing:.04em; }
  .order-item__title { margin:2px 0 6px; font-size:14px; color:#111827; font-weight:500; line-height:1.4; }
  .order-item__meta { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
  .order-item__price { font-size:14px; font-weight:700; color:#111827; }
  .order-item__qty { font-size:13px; color:#6B7280; }
  .order-card__foot { display:flex; align-items:center; justify-content:space-between; gap:16px; }
  .order-card__total-label { display:block; font-size:12px; color:#6B7280; margin-bottom:4px; }
  .order-card__total { margin:0; font-size:18px; font-weight:700; color:#111827; }
  .order-card__action { display:flex; align-items:center; }
  .order-action-note { font-size:13px; font-weight:600; }
  .order-action-note.is-danger { color:#DC2626; }
  .order-action-note.is-success { color:#16A34A; }
  .order-shipping { background:#F8FAFC; border:1px solid #E5E7EB; border-radius:12px; padding:14px 16px; margin-bottom:16px; }
  .order-shipping__row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:6px 0; }
  .order-shipping__row + .order-shipping__row { border-top:1px dashed #E5E7EB; }
  .order-shipping__label { font-size:13px; color:#6B7280; }
  .order-shipping__value { font-size:13px; color:#111827; font-weight:600; text-align:right; word-break:break-word; }
  @media (max-width: 575.98px) {
    .order-card__head, .order-card__foot { flex-direction:column; align-items:flex-start; }
    .order-card__time { white-space:normal; }
    .order-card__action, .order-card__action .account-btn { width:100%; }
    .order-item__img { width:64px; height:64px; flex-basis:64px; }
  }
</style>
@endpush
