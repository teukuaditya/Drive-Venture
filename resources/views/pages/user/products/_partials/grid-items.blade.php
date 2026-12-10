{{-- Partial: daftar item kartu produk (4 produk ke kanan pada md/laptop/desktop) --}}
@forelse ($products as $product)
@php
    $img = is_array($product->image) ? ($product->image[0] ?? '') : $product->image;
    $catName = optional($product->category)->category_name ?? '';
    $isWished = in_array($product->id, $wishlistedIds ?? []);
    $isOutOfStock = (int) ($product->stock ?? 0) <= 0;
@endphp
<div class="col-6 col-sm-6 col-md-3 p-b-35 product-grid-item grid-enter isotope-item {{ strtolower($catName) }}"
    style="animation-delay:{{ $loop->index * 30 }}ms">
    <div class="block2 home-product-card">
        <div class="block2-pic hov-img0 home-prod-pic img-skel" style="border-radius:14px; overflow:hidden; background:#f3f4f6; aspect-ratio:1/1;">
            <a href="{{ route('user.products.show', $product->id) }}" style="display:block;height:100%;">
                <img src="{{ asset('storage/products/' . $img) }}" alt="{{ $product->title }}" loading="lazy" decoding="async" class="home-prod-img" style="width:100%;height:100%;object-fit:cover;"
                     onload="this.closest('.img-skel')?.classList.add('is-loaded')" onerror="this.closest('.img-skel')?.classList.add('is-loaded')">
            </a>
            @if(!empty($cardBadge) && !$isOutOfStock)
                <span style="position:absolute;top:12px;left:12px;z-index:3;background:#111827;color:#fff;font-size:11px;font-weight:700;padding:5px 10px;border-radius:999px;letter-spacing:.02em;">{{ $cardBadge }}</span>
            @endif
            @if($isOutOfStock)
                <span style="position:absolute;top:12px;left:12px;z-index:3;background:#DC2626;color:#fff;font-size:11px;font-weight:700;padding:5px 10px;border-radius:999px;letter-spacing:.02em;">Out of Stock</span>
            @endif

            <div class="home-prod-actions" aria-label="Aksi cepat">
                @auth
                    <button type="button"
                        class="home-prod-action-btn js-wishlist-toggle {{ $isWished ? 'is-wishlisted' : '' }}"
                        data-url="{{ route('user.wishlist.toggle', $product->id) }}"
                        data-wishlisted="{{ $isWished ? '1' : '0' }}"
                        title="{{ $isWished ? 'Hapus dari Wishlist' : 'Tambah ke Wishlist' }}"
                        aria-label="{{ $isWished ? 'Hapus' : 'Simpan' }} {{ $product->title }} dari wishlist"
                        aria-pressed="{{ $isWished ? 'true' : 'false' }}">
                        <i class="zmdi {{ $isWished ? 'zmdi-favorite' : 'zmdi-favorite-outline' }}"></i>
                    </button>
                @else
                    <a href="{{ route('login') }}" class="home-prod-action-btn" title="Login untuk Wishlist" aria-label="Login untuk menyimpan {{ $product->title }}">
                        <i class="zmdi zmdi-favorite-outline"></i>
                    </a>
                @endauth
                @auth
                    @if($isOutOfStock)
                        <button type="button" class="home-prod-action-btn" title="Stok Habis" aria-label="{{ $product->title }} stok habis"
                            onclick="window.tuToast ? window.tuToast('Produk ini sedang habis stok', 'err') : alert('Produk ini sedang habis stok');"
                            style="opacity:.55;cursor:not-allowed;">
                            <i class="zmdi zmdi-shopping-cart"></i>
                        </button>
                    @else
                        <form action="{{ route('user.cart.add', $product->id) }}" method="POST" class="m-0">
                            @csrf
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="home-prod-action-btn" title="Tambah ke Keranjang" aria-label="Tambah {{ $product->title }} ke keranjang">
                                <i class="zmdi zmdi-shopping-cart"></i>
                            </button>
                        </form>
                    @endif
                @else
                    @if($isOutOfStock)
                        <button type="button" class="home-prod-action-btn" title="Stok Habis" aria-label="{{ $product->title }} stok habis"
                            onclick="window.tuToast ? window.tuToast('Produk ini sedang habis stok', 'err') : alert('Produk ini sedang habis stok');"
                            style="opacity:.55;cursor:not-allowed;">
                            <i class="zmdi zmdi-shopping-cart"></i>
                        </button>
                    @else
                        <a href="{{ route('user.products.show', $product->id) }}" class="home-prod-action-btn" title="Lihat Detail" aria-label="Lihat {{ $product->title }}">
                            <i class="zmdi zmdi-shopping-cart"></i>
                        </a>
                    @endif
                @endauth
            </div>

            <a href="{{ route('user.products.show', $product->id) }}" class="block2-btn flex-c-m stext-103 cl2 size-102 bg0 bor2 hov-btn1 p-lr-15 trans-04 home-prod-quickview">
                Lihat Detail
            </a>
        </div>

        <div class="block2-txt flex-w flex-t p-t-14">
            <div class="block2-txt-child1 flex-col-l">
                @if($catName)
                    <span class="stext-106 cl6 trans-04 m-b-3 home-prod-cat">{{ strtoupper($catName) }}</span>
                @endif

                <a href="{{ route('user.products.show', $product->id) }}" class="stext-104 cl4 hov-cl1 trans-04 js-name-b2 home-prod-title" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.4em;margin-bottom:2px;">
                    {{ $product->title }}
                </a>

                @php $pAvgRating = (float) ($product->reviews_avg_rating ?? 0); @endphp
                <div class="d-flex align-items-center" style="gap:3px;margin-bottom:4px;margin-top:-2px;">
                    <i class="fa fa-star" style="font-size:11px;color:{{ $pAvgRating > 0 ? '#F8B64B' : '#D8D8DC' }};"></i>
                    <span style="font-size:11px;color:#6B7280;">{{ $pAvgRating > 0 ? number_format($pAvgRating, 1) : '0.0' }}</span>
                </div>

                <div class="d-flex align-items-center justify-content-between" style="gap:8px;width:100%;">
                    <a href="{{ route('user.products.show', $product->id) }}" class="stext-105 cl5 hov-cl1 trans-04 home-prod-price" style="font-weight:700; color:#111827;">
                        Rp {{ number_format($product->price, 0, ',', '.') }}
                    </a>
                    <span class="stext-106 cl6" style="font-size:12px;white-space:nowrap;text-align:right;">{{ (int) ($product->sold_count ?? 0) }} terjual</span>
                </div>
            </div>
        </div>
    </div>
</div>
@empty
<div class="col-12 py-5 text-center empty-products-state">
    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 72px; height: 72px; background: #F1F5F9; color: #94A3B8;">
        <i class="zmdi zmdi-search" style="font-size: 32px;"></i>
    </div>
    <h4 class="mtext-109 cl2 mb-2 font-weight-bold">Produk Tidak Ditemukan</h4>
    <p class="stext-102 cl6 mb-4">
        Tidak ada produk yang cocok dengan kata kunci atau filter saat ini.
    </p>
    <button type="button" class="btn btn-primary px-4 py-2 font-weight-bold btn-reset-search" style="border-radius: 12px; background: #6366F1; border-color: #4F46E5;">
        Tampilkan Semua Produk
    </button>
</div>
@endforelse

<script>
  (function () {
    function markLoaded() {
      document.querySelectorAll('.img-skel img').forEach(function (img) {
        if (img.complete) { var wrap = img.closest('.img-skel'); if (wrap) wrap.classList.add('is-loaded'); }
      });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', markLoaded);
    else markLoaded();
    window.addEventListener('load', markLoaded);
  })();
</script>
