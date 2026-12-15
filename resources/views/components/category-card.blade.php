{{--
    x-category-card — kartu kategori.
    Kelas block1/block1-txt/block1-name/block1-txt-child2/block1-link dipertahankan
    agar kompatibel dengan CSS lama, dengan override khusus halaman kategori.
--}}
@props(['category', 'position' => 0, 'showCount' => true])

@php
    $productCount = (int) ($category->products_count ?? 0);
@endphp

<div class="block1 wrap-pic-w cat-card">
    <img class="fade-img cat-card__img"
         src="{{ asset('storage/categories/' . $category->image) }}"
         alt="{{ $category->category_name }}"
         loading="lazy">

    <a href="{{ route('user.products.index', ['category' => $category->category_name]) }}"
       class="block1-txt ab-t-l s-full flex-col-l-sb p-lr-38 p-tb-34 trans-03 respon3 cat-card__overlay"
       aria-label="Lihat produk kategori {{ $category->category_name }}">
        <div class="block1-txt-child1 flex-col-l cat-card__text">
            <span class="block1-name ltext-102 trans-04 p-b-8 cat-card__name">
                {{ $category->category_name }}
            </span>
        </div>

        <div class="block1-txt-child2 p-b-4 trans-05">
            <div class="block1-link stext-101 cl0 trans-09">
                Explore<span class="cat-arrow" aria-hidden="true">&rarr;</span>
            </div>
        </div>
    </a>

    @if($showCount)
        <div class="cat-meta" aria-hidden="true">
            <span class="cat-meta__count">{{ $productCount }} Product</span>
        </div>
    @endif
</div>
