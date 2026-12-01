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
            <div class="row isotope-grid no-isotope-init">
                @foreach ($products as $product)
                    <div
                        class="col-6 col-sm-6 col-md-3 p-b-35 isotope-item {{ strtolower($product->category->category_name) }}">
                        <!-- Block2 -->
                        <div class="block2">
                            <div class="block2-pic hov-img0">
                                <a href="{{ route('user.products.show', $product->id) }}">
                                    <img src="{{ asset('storage/products/' . (is_array($product->image) ? $product->image[0] : $product->image)) }}"
                                        alt="{{ $product->title }}">
                                </a>

                                <a href="{{ route('user.products.show', $product->id) }}"
                                    class="block2-btn flex-c-m stext-103 cl2 size-102 bg0 bor2 hov-btn1 p-lr-15 trans-04">
                                    Add To Cart
                                </a>
                            </div>

                            <div class="block2-txt flex-w flex-t p-t-14">
                                <div class="block2-txt-child1 flex-col-l">
                                    <a href="{{ route('user.products.show', $product->id) }}"
                                        class="stext-106 cl5 hov-cl1 trans-04" style="font-weight: bold;">
                                        {{ $product->brand }}
                                    </a>

                                    <a href="{{ route('user.products.show', $product->id) }}"
                                        class="stext-104 cl4 hov-cl1 trans-04 js-name-b2 p-b-6">
                                        {{ $product->title }}
                                    </a>

                                    @php $pAvgRating = (float) ($product->reviews_avg_rating ?? 0); @endphp
                                    <div class="d-flex align-items-center" style="gap:3px;margin-bottom:6px;">
                                        <i class="fa fa-star" style="font-size:11px;color:{{ $pAvgRating > 0 ? '#F8B64B' : '#D8D8DC' }};"></i>
                                        <span style="font-size:11px;color:#6B7280;">{{ $pAvgRating > 0 ? number_format($pAvgRating, 1) : '0.0' }}</span>
                                    </div>

                                    <a href="{{ route('user.products.show', $product->id) }}"
                                        class="stext-105 cl3 hov-cl1 trans-04">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('styles')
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
{{-- isotope filter grid kategori (plugin dibutuhkan hanya di halaman ini) --}}
<script src="{{ asset('vendor/isotope/isotope.pkgd.min.js') }}"></script>
<script>
(function(){
    // Cegah Isotope init pada grid kategori: tombol kategori adalah link navigasi,
    // jadi filter in-place tidak dibutuhkan. Mencegah flicker 4-kolom -> reflow.
    if (window.jQuery && jQuery.fn && jQuery.fn.isotope) {
        var origIsotope = jQuery.fn.isotope;
        jQuery.fn.isotope = function(){
            var $el = this;
            try {
                if ($el && $el.hasClass && $el.hasClass('no-isotope-init')) return $el;
                if ($el && $el.filter && $el.filter('.no-isotope-init').length === $el.length) return $el;
            } catch(e){}
            return origIsotope.apply(this, arguments);
        };
    }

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

    // Fallback: jika sudah ter-init, hancurkan dan reset inline style.
    window.addEventListener('load', function(){
        setTimeout(function(){
            if (window.jQuery) {
                var $g = jQuery('.no-isotope-init');
                if ($g.length && $g.data('isotope')) { $g.isotope('destroy'); }
                $g.css({ height: '', position: '' });
                $g.children('.isotope-item').css({ position: '', left: '', top: '' });
            }
        }, 50);
    });
})();
</script>
@endpush
