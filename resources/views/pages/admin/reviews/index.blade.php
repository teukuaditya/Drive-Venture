@extends('layouts.admin')

@section('title', 'DRVN | Reviews')

@push('styles')
<style>
    .adm-rv-stars { color:#f59e0b; font-size:.85rem; letter-spacing:1px; white-space:nowrap; }
    .adm-rv-stars .off { color:#d1d5db; }
    .adm-rv-comment { max-width: 320px; white-space: normal; font-size: .8rem; color:#475569; line-height:1.45; }
    .adm-rv-media { display:flex; gap:6px; flex-wrap:wrap; }
    .adm-rv-media img { width:44px; height:44px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0; }
    .adm-rv-reply { max-width: 260px; white-space: normal; font-size: .78rem; color:#334155; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px; line-height:1.45; }
    .adm-rv-reply__meta { font-size:.7rem; color:#64748b; margin-top:4px; }
    .adm-rv-reply--empty { color:#94a3b8; font-size:.78rem; font-style:italic; }
    body.adm-dark .adm-rv-comment { color:#cbd5e1; }
    body.adm-dark .adm-rv-reply { background:#1e293b; border-color:#334155; color:#e2e8f0; }
    body.adm-dark .adm-rv-reply__meta { color:#94a3b8; }
    body.adm-dark .adm-rv-media img { border-color:#334155; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="adm-page-header">
        <div>
            <div class="adm-page-header__eyebrow"><i class="fas fa-star"></i> {{ __('ui.eyebrow_review_management') }}</div>
            <h1 class="adm-page-header__title">{{ __("ui.reviews") }}</h1>
            <p class="adm-page-header__sub">Kelola ulasan pembeli dan balasan admin.</p>
        </div>
    </div>

    <div class="adm-table-card">
    <div class="adm-table-card__header">
        <div class="adm-table-card__title">
            <div class="adm-table-card__title-icon"><i class="fas fa-star"></i></div>
            <div>
                <div>Daftar Ulasan</div>
                <div class="adm-table-card__subtitle" id="reviewsMeta">{{ $reviews->total() }} ulasan</div>
            </div>
        </div>
    </div>
    <div class="adm-table-card__body">
        <form id="reviewsFilterForm" class="mb-3" method="GET" action="{{ route('admin.reviews.index') }}">
            <div class="form-row align-items-end">
                <div class="col-md-6 mb-2">
                    <label class="small text-muted mb-1" for="reviewsFilterQ">Cari</label>
                    <input type="text" id="reviewsFilterQ" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Produk / pembeli / komentar">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small text-muted mb-1" for="reviewsFilterRating">Rating</label>
                    <select id="reviewsFilterRating" name="rating" class="form-control form-control-sm">
                        <option value="">Semua</option>
                        @for($r=5;$r>=1;$r--)
                            <option value="{{ $r }}" @selected(($filters['rating'] ?? '') == (string)$r)>{{ $r }} Bintang</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-3 mb-2 d-flex" style="gap:6px;">
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm btn-outline-secondary flex-fill" id="reviewsFilterReset">Reset</a>
                </div>
            </div>
        </form>
        <div id="reviewsTableWrap">
            @include('pages.admin.reviews._table')
        </div>
    </div>
</div>

{{-- Reply Modal --}}
<div class="modal fade" id="reviewReplyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius:14px;overflow:hidden;">
            <div class="modal-header">
                <h5 class="modal-title">Balas Ulasan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <form id="reviewReplyForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-2" style="font-size:.82rem;color:#64748b;">
                        <div><strong>Produk:</strong> <span id="replyProduct"></span></div>
                        <div><strong>Pembeli:</strong> <span id="replyCustomer"></span></div>
                    </div>
                    <label class="font-weight-600" style="font-size:.82rem;">Balasan Admin</label>
                    <textarea name="admin_reply" id="replyText" class="form-control" rows="4" maxlength="1000" placeholder="Tulis balasan untuk ulasan ini..."></textarea>
                    <div style="font-size:.72rem;color:#94a3b8;margin-top:4px;">Kosongkan dan simpan untuk menghapus balasan.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Image Preview Modal --}}
<div class="modal fade" id="reviewImageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content" style="background:transparent;border:0;box-shadow:none;">
            <div class="modal-body p-0 text-center position-relative">
                <button type="button" class="btn btn-light" data-dismiss="modal" aria-label="Tutup" style="position:absolute;top:-14px;right:-14px;z-index:2;width:38px;height:38px;border-radius:50%;padding:0;font-size:22px;line-height:1;box-shadow:0 4px 16px rgba(0,0,0,.2);">&times;</button>
                <img id="reviewImageModalImg" src="" alt="Preview ulasan" style="max-width:100%;max-height:80vh;border-radius:12px;box-shadow:0 12px 40px rgba(0,0,0,.35);background:#0f172a;">
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var modal = $('#reviewReplyModal');
    var form = $('#reviewReplyForm');
    var actionTpl = @json(route('admin.reviews.reply', ['review' => '__ID__']));
    var wrap = document.getElementById('reviewsTableWrap');

    $(document).on('click', '.js-reply-review', function () {
        var btn = $(this);
        form.attr('action', actionTpl.replace('__ID__', btn.data('id')));
        $('#replyText').val(btn.data('reply') || '');
        $('#replyCustomer').text(btn.data('customer') || '-');
        $('#replyProduct').text(btn.data('product') || '-');
        modal.modal('show');
    });

    $(document).on('click', '.js-rv-preview', function (e) {
        e.preventDefault();
        var src = $(this).data('src') || $(this).attr('href');
        if (!src) return;
        $('#reviewImageModalImg').attr('src', src);
        $('#reviewImageModal').modal('show');
    });
    $('#reviewImageModal').on('hidden.bs.modal', function () {
        $('#reviewImageModalImg').attr('src', '');
    });

    function loadReviews(url, push) {
        if (!wrap || !url) return;
        wrap.style.opacity = '0.55'; wrap.style.pointerEvents = 'none';
        var meta = document.getElementById('reviewsMeta'); if (meta) meta.textContent = 'Memuat...';
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r){ return r.json(); })
            .then(function(data){
                wrap.innerHTML = data.html || wrap.innerHTML;
                if (meta && typeof data.total !== 'undefined') meta.textContent = data.total + ' ulasan';
                if (push) window.history.pushState({ reviewsUrl: url }, '', url);
            }).catch(function(){ if(window.admin&&window.admin.toast) window.admin.toast('Gagal memuat ulasan.','err'); })
            .finally(function(){ wrap.style.opacity=''; wrap.style.pointerEvents=''; });
    }
    if (wrap) wrap.addEventListener('click', function(e){ var a=e.target.closest('.pagination a'); if(!a) return; e.preventDefault(); loadReviews(a.href,true); });
    var filterForm = document.getElementById('reviewsFilterForm');
    if (filterForm) {
        var filterTimer;
        var triggerFilter = function(push){
            clearTimeout(filterTimer);
            filterTimer = setTimeout(function(){
                loadReviews(filterForm.action + '?' + new URLSearchParams(new FormData(filterForm)).toString(), push !== false);
            }, 350);
        };
        filterForm.addEventListener('submit', function(e){ e.preventDefault(); triggerFilter(true); });
        filterForm.querySelectorAll('input, select, textarea').forEach(function(el){
            el.addEventListener('input', function(){ triggerFilter(true); });
            el.addEventListener('change', function(){ triggerFilter(true); });
        });
        var reset = document.getElementById('reviewsFilterReset');
        if (reset) reset.addEventListener('click', function(e){ e.preventDefault(); filterForm.reset(); clearTimeout(filterTimer); loadReviews(filterForm.action, true); });
    }
    window.addEventListener('popstate', function(e){ if (e.state && e.state.reviewsUrl) loadReviews(e.state.reviewsUrl, false); });
});
</script>
@endpush
