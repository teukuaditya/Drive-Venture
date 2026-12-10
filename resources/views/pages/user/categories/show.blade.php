@extends('layouts.main')

@section('content')
    <!-- breadcrumb -->
    <div class="container showCategory-hero">
        <div class="bread-crumb flex-w p-r-15 p-t-30 p-lr-0-lg">
            <a href="{{ route('user.categories.index') }}" class="stext-109 cl8 hov-cl1 trans-04">
                Category
                <i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
            </a>

            <span class="stext-109 cl4">
                Show Product
            </span>
        </div>
    </div>
    <div class="bg0 m-t-23 p-b-140">
        <div class="container">
            <div class="flex-w flex-sb-m p-b-52">
                <!-- Tombol Filter Kategori -->
                <div class="flex-w flex-l-m filter-tope-group m-tb-10">
                    @foreach ($categories as $category)
                        <a href="{{ route('user.categories.products', $category->id) }}">
                            <button
                                class="stext-106 cl6 hov1 bor3 trans-04 m-r-32 m-tb-5
                            {{ request()->route('id') == $category->id ? 'how-active1' : '' }}">
                                {{ $category->category_name }}
                            </button>
                        </a>
                    @endforeach
                </div>

                <!-- Search Box (sama seperti halaman Produk) -->
                <div class="flex-w flex-c-m m-tb-10 position-relative">
                    <form action="{{ route('user.products.index') }}" method="GET" class="flex-w m-tb-4 position-relative" id="productSearchForm">
                        <div class="position-relative d-flex align-items-center">
                            <input
                                class="plh3 stext-106 cl6 size-105 bor4 p-l-20 p-r-40"
                                type="text"
                                id="liveSearchInput"
                                name="query"
                                placeholder="Cari produk..."
                                value="{{ request('query') }}"
                                autocomplete="off"
                                style="border-radius: 999px; height: 44px; width: 280px; transition: all 0.25s ease;">

                            <button type="button"
                                    id="btnClearSearch"
                                    class="position-absolute {{ request('query') ? '' : 'd-none' }}"
                                    style="right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94A3B8; font-size: 16px; cursor: pointer; padding: 2px 6px;"
                                    title="Hapus pencarian">
                                <i class="zmdi zmdi-close"></i>
                            </button>
                        </div>

                        <button class="flex-c-m stext-106 cl0 size-105 bor4 trans-04 m-l-8"
                                type="submit"
                                id="btnSearchSubmit"
                                style="border-radius: 999px; height: 44px; padding: 0 20px; background-color: #111827; color: #FFFFFF; font-weight: 600; border: none; box-shadow: 0 4px 14px rgba(17,24,39,0.18);">
                            <i class="icon-search cl0 m-r-6 fs-15 zmdi zmdi-search"></i>
                            Cari
                        </button>
                    </form>
                </div>
            </div>

            <!-- Produk -->
            <div class="row product-item-grid product-grid-transition" id="productGrid">
                @include('pages.user.products._partials.grid-items', ['products' => $products, 'wishlistedIds' => $wishlistedIds ?? []])
            </div>
        </div>
    </div>
@endsection

@push('styles')
@include('pages.user.products._partials.card-styles')
<style>
  .showCategory-hero {
    margin-top: 24px;
  }
  #liveSearchInput:focus {
    border-color: #111827 !important;
    box-shadow: 0 0 0 3px rgba(17,24,39,.08) !important;
    outline: none;
  }
  @media (max-width: 575.98px) {
    #liveSearchInput { width: 100% !important; min-width: 0; }
    #productSearchForm { width: 100%; }
    #productSearchForm > .position-relative { width: 100%; flex: 1; }
  }
</style>
@endpush

@push('scripts')
<script>
(function(){
    var input = document.getElementById('liveSearchInput');
    var btnClear = document.getElementById('btnClearSearch');
    if (input && btnClear) {
        function toggleClear(){ btnClear.classList.toggle('d-none', input.value.trim().length === 0); }
        input.addEventListener('input', toggleClear);
        btnClear.addEventListener('click', function(){
            input.value = '';
            toggleClear();
            input.focus();
        });
    }

    if (window.jQuery) {
        window.jQuery(document).on('click', '.js-wishlist-toggle', function (e) {
            e.preventDefault();
            var $btn = window.jQuery(this);
            if ($btn.data('loading')) return;
            $btn.data('loading', true);
            window.jQuery.ajax({
                url: $btn.data('url'),
                method: 'POST',
                data: { _token: window.jQuery('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    var wished = !!res.wishlisted;
                    $btn.toggleClass('is-wishlisted', wished);
                    $btn.attr('data-wishlisted', wished ? '1' : '0');
                    $btn.attr('aria-pressed', wished ? 'true' : 'false');
                    $btn.attr('title', wished ? 'Hapus dari Wishlist' : 'Tambah ke Wishlist');
                    $btn.find('i').attr('class', 'zmdi ' + (wished ? 'zmdi-favorite' : 'zmdi-favorite-outline'));
                    window.jQuery('a.icon-header-noti[href*="wishlist"]').each(function () {
                        var n = parseInt(window.jQuery(this).attr('data-notify') || '0', 10) || 0;
                        window.jQuery(this).attr('data-notify', Math.max(0, n + (wished ? 1 : -1)));
                    });
                },
                complete: function () { $btn.data('loading', false); }
            });
        });
    }
})();
</script>
@endpush
