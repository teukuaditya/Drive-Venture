@extends('layouts.admin')

@section('admin_title', 'Keranjang')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-shopping-cart"></i> {{ __('ui.eyebrow_operations') }}</div>
                <h1 class="adm-page-header__title">{{ __("ui.cart") }}</h1>
                <p class="adm-page-header__sub">Pantau item yang masih ada di keranjang pengguna.</p>
            </div>
        </div>

        <div class="adm-table-card">
            <div class="adm-table-card__header">
                <h2 class="adm-table-card__title">
                    <span class="adm-table-card__title-icon"><i class="fas fa-shopping-basket"></i></span>
                    Cart List
                </h2>
                <span class="adm-table-card__meta" id="cartsMeta">{{ $carts->total() }} items</span>
            </div>
            <div class="adm-table-card__body">
                <form id="cartsFilterForm" class="mb-3" method="GET" action="{{ route('admin.carts.index') }}">
                    <div class="form-row align-items-end">
                        <div class="col-md-9 mb-2">
                            <label class="small text-muted mb-1" for="cartsFilterQ">Cari</label>
                            <input type="text" id="cartsFilterQ" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Nama user / email / produk">
                        </div>
                        <div class="col-md-3 mb-2 d-flex" style="gap:6px;">
                            <a href="{{ route('admin.carts.index') }}" class="btn btn-sm btn-outline-secondary flex-fill" id="cartsFilterReset">Reset</a>
                        </div>
                    </div>
                </form>
                <div id="cartsTableWrap">
                    @include('pages.admin.carts._table')
                </div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
(function(){
    var wrap = document.getElementById('cartsTableWrap');
    function loadCarts(url, push) {
        if (!wrap || !url) return;
        wrap.style.opacity = '0.55'; wrap.style.pointerEvents = 'none';
        var meta = document.getElementById('cartsMeta'); if (meta) meta.textContent = 'Memuat...';
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function(r){ return r.json(); })
            .then(function(data){
                wrap.innerHTML = data.html || wrap.innerHTML;
                if (meta && typeof data.total !== 'undefined') meta.textContent = data.total + ' items';
                if (push) window.history.pushState({ cartsUrl: url }, '', url);
            }).catch(function(){ if(window.admin&&window.admin.toast) window.admin.toast('Gagal memuat keranjang.','err'); })
            .finally(function(){ wrap.style.opacity=''; wrap.style.pointerEvents=''; });
    }
    if (wrap) wrap.addEventListener('click', function(e){ var a=e.target.closest('.pagination a'); if(!a) return; e.preventDefault(); loadCarts(a.href,true); });
    var filterForm = document.getElementById('cartsFilterForm');
    if (filterForm) {
        var filterTimer;
        var triggerFilter = function(push){
            clearTimeout(filterTimer);
            filterTimer = setTimeout(function(){
                loadCarts(filterForm.action + '?' + new URLSearchParams(new FormData(filterForm)).toString(), push !== false);
            }, 350);
        };
        filterForm.addEventListener('submit', function(e){ e.preventDefault(); triggerFilter(true); });
        filterForm.querySelectorAll('input, select, textarea').forEach(function(el){
            el.addEventListener('input', function(){ triggerFilter(true); });
            el.addEventListener('change', function(){ triggerFilter(true); });
        });
        var reset = document.getElementById('cartsFilterReset');
        if (reset) reset.addEventListener('click', function(e){ e.preventDefault(); filterForm.reset(); clearTimeout(filterTimer); loadCarts(filterForm.action, true); });
    }
    window.addEventListener('popstate', function(e){ if (e.state && e.state.cartsUrl) loadCarts(e.state.cartsUrl, false); });
})();
</script>
@endpush
