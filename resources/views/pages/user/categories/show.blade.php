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

                <!-- Tombol Filter dan Search -->
                <div class="flex-w flex-c-m m-tb-10">
                <form action="{{ route('products.search') }}" method="GET" class="flex-w m-tb-4">
                    <input
                        class="plh3 stext-106 cl6 size-105 bor4 p-l-20 p-r-20 m-r-8"
                        type="text"
                        name="query"
                        placeholder="Search products..."
                        value="{{ request('query') }}"
                        autocomplete="off">
                    <button class="flex-c-m stext-106 cl6 size-105 bor4 hov-btn3 trans-04" type="submit">
                        <i class="icon-search cl2 m-r-6 fs-15 trans-04 zmdi zmdi-search"></i>
                        Search
                    </button>
                </form>
            </div>
            </div>

            <!-- Produk -->
            <div class="row isotope-grid">
                @foreach ($products as $product)
                    <div
                        class="col-sm-6 col-md-3 p-b-35 isotope-item {{ strtolower($product->category->category_name) }}">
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
</style>
@endpush

@push('scripts')
{{-- isotope filter grid kategori (plugin dibutuhkan hanya di halaman ini) --}}
<script src="{{ asset('vendor/isotope/isotope.pkgd.min.js') }}"></script>
@endpush
