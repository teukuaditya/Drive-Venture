@extends('layouts.main') <!-- Sesuaikan with layout Anda -->

@section('content')
    <!-- breadcrumb -->
    <div class="container">
        <div class="bread-crumb flex-w p-l-25 p-r-15 p-t-30 p-lr-0-lg">
            <a href="{{ route('user.products.index') }}" class="stext-109 cl8 hov-cl1 trans-04">
                Product
                <i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
            </a>

            <span class="stext-109 cl4">
                Add To Cart
            </span>
        </div>
    </div>
    <!-- Product Detail -->
    <section class="sec-product-detail bg0 p-t-65 p-b-60">
        <div class="container">
            <div class="row">
                <!-- Product Image Section -->
                <div class="col-md-6 col-lg-7 p-b-30">
                    <div class="p-l-25 p-r-30 p-lr-0-lg">
                        <div class="wrap-slick3 flex-sb flex-w">
                            <div class="wrap-slick3-dots"></div>
                            <div class="wrap-slick3-arrows flex-sb-m flex-w"></div>

                            <div class="slick3 gallery-lb">
                                @foreach ($product->image as $image)
                                    <div class="item-slick3" data-thumb="{{ asset('storage/products/' . $image) }}">
                                        <div class="wrap-pic-w pos-relative img-skel">
                                            <img src="{{ asset('storage/products/' . $image) }}"
                                                alt="{{ $product->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" class="img-skel-target">
                                            <a class="flex-c-m size-108 how-pos1 bor0 fs-16 cl10 bg0 hov-btn3 trans-04"
                                                href="{{ asset('storage/products/' . $image) }}">
                                                <i class="fa fa-expand"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product Info Section -->
                <div class="col-md-6 col-lg-5 p-b-30">
                    <div class="p-r-50 p-t-5 p-lr-0-lg">
                        <!-- Brand -->
                        <span class="mtext-105 cl2 js-name-detail p-b-14">
                            {{ $product->brand }}
                        </span>

                        <h4 class="stext-102 cl3">
                            {{ $product->title }}
                        </h4>

                        <span class="mtext-106 cl2">
                            Rp {{ number_format($product->price, 0, ',', '.') }}
                        </span>

                        <form action="{{ route('user.cart.add', $product->id) }}" method="POST" id="cart-form">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            @php
                                $sizeType = $product->sizeType();
                                $sizeRows = $product->sizeStockRows();
                                $hasSizes = $product->hasSizeOptions();
                            @endphp
                            <!-- Size Selection -->
                            @if($hasSizes)
                            <div class="p-t-33" id="size-selection">
                                <div class="flex-w flex-r-m p-b-10">
                                    <div class="size-203 flex-c-m respon6">
                                        Size
                                    </div>
                                    <div class="size-204 respon6-next">
                                        <input type="hidden" name="size" id="size" value="">
                                        <div class="pdp-size-options" id="pdpSizeOptions" style="display:flex;flex-wrap:wrap;gap:10px;">
                                            @foreach($sizeRows as $row)
                                                @if(!is_null($row['size']) && $row['size'] !== '')
                                                    @php $oos = ((int)$row['stock'] <= 0); @endphp
                                                    <button type="button"
                                                        class="pdp-size-btn {{ $oos ? 'is-oos' : '' }}"
                                                        data-size="{{ $row['size'] }}"
                                                        data-stock="{{ (int)$row['stock'] }}"
                                                        {{ $oos ? 'disabled' : '' }}
                                                        style="min-width:52px;height:40px;padding:0 14px;border-radius:10px;border:1px solid #D1D5DB;background:#fff;color:#111827;font-weight:600;font-size:13px;position:relative;transition:all .15s ease;{{ $oos ? 'opacity:.45;cursor:not-allowed;background:#F9FAFB;color:#9CA3AF;text-decoration:line-through;' : '' }}">
                                                        {{ $row['size'] }}
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                        <div id="sizeError" style="display:none;color:#DC2626;font-size:12px;margin-top:8px;">Please select a size first.</div>
                                    </div>
                                </div>
                            </div>
                            @else
                                <input type="hidden" name="size" id="size" value="">
                            @endif
                            <!-- Stock Display -->
                            <div class="flex-w flex-r-m p-b-10 product-stock-row" style="align-items:flex-start;row-gap:4px;">
                                <div class="size-203 flex-c-m respon6 product-stock-label" style="justify-content:flex-start;">
                                    Stock
                                </div>
                                <div class="size-204 respon6-next product-stock-value">
                                    <div class="stock-display" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;min-width:0;">
                                        @php $initialStock = $hasSizes ? 0 : (int) $product->stock; @endphp
                                        <span id="stock" data-stock="{{ $initialStock }}" data-total-stock="{{ (int) $product->stock }}" style="{{ $initialStock > 0 ? 'font-weight:600;color:#16A34A;' : 'font-weight:600;color:#6B7280;' }}">
                                            @if($hasSizes)
                                                Select a size to see stock
                                            @elseif((int)$product->stock <= 0)
                                                Out of stock
                                            @else
                                                {{ $product->stock }} available
                                            @endif
                                        </span>
                                        @if(!$hasSizes && (int)$product->stock <= 0)
                                            <span class="badge" style="background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;padding:6px 12px;border-radius:999px;font-size:12px;font-weight:700;">{{ __("ui.out_of_stock") }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <!-- Quantity and Add to Cart -->
                            <div class="flex-w flex-r-m p-b-10">
                                <div class="size-204 flex-w flex-m respon6-next" style="column-gap:12px;">
                                    @if((int) $product->stock <= 0)
                                        <button type="button" class="flex-c-m stext-101 cl0 size-101 bor1 p-lr-15 trans-04 mt-2" disabled style="background:#E5E7EB;color:#6B7280;border-color:#E5E7EB;cursor:not-allowed;gap:8px;">
                                            <i class="zmdi zmdi-close-circle"></i> Out of Stock
                                        </button>
                                    @else
                                        <div class="d-flex align-items-center">
                                            <!-- Quantity input -->
                                            <div class="wrap-num-product flex-w m-r-20 m-tb-10">
                                                <div class="btn-num-product-down cl8 hov-btn3 trans-04 flex-c-m">
                                                    <i class="fs-16 zmdi zmdi-minus"></i>
                                                </div>

                                                <input class="mtext-104 cl3 txt-center num-product" type="number"
                                                    name="quantity" id="quantity" value="1" min="1">

                                                <div class="btn-num-product-up cl8 hov-btn3 trans-04 flex-c-m">
                                                    <i class="fs-16 zmdi zmdi-plus"></i>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Add to Cart Button -->
                                        <button type="submit"
                                            class="flex-c-m stext-101 cl0 size-101 bg1 bor1 hov-btn1 p-lr-15 trans-04 mt-2" style="gap:8px;">
                                            <i class="zmdi zmdi-shopping-cart"></i> Add to Cart
                                        </button>
                                    @endif
                        </form>
                        <a href="{{ auth()->check() ? route('user.chat.index', ['product_id' => $product->id]) : route('login') }}"
                            class="flex-c-m stext-101 size-101 bor1 p-lr-15 trans-04 mt-2 pdp-ask-btn"
                            style="gap:8px;text-decoration:none;min-width:160px;">
                            <i class="zmdi zmdi-comments" style="font-size:18px;"></i> Ask About Product
                        </a>
                    </div>
                </div>
            </div>
            <!-- Product Description Box (Placed after Add to Cart button) -->
            <div class="bor10 p-t-20 p-b-20 p-l-20 p-r-20 bg-light mt-2">
                <h5 class="mtext-101 cl2 p-b-10 bor12">{{ __("ui.description") }}</h5>
                <p class="stext-107 cl6 mt-2">
                    {!! nl2br(e($product->description)) !!}
                </p>
            </div>

        </div>
        </div>
        </div>

        {{-- ===================== REVIEWS ===================== --}}
        <div class="row p-t-30 justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="pdp-reviews bor10 p-t-25 p-b-25 p-l-20 p-r-20 bg-white">
                    <div class="row">
                        {{-- Ringkasan rating --}}
                        <div class="col-md-4 col-lg-3 p-r-20 p-r-0-lg">
                            <div class="pdp-rsummary bg0 p-all-20 bor10">
                                <div class="pdp-rsummary__avg mtext-106 cl2">
                                    {{ $rating['avg'] !== null ? number_format($rating['avg'], 1) : '–' }}
                                    <small class="cl6 stext-103">/ 5</small>
                                </div>
                                <div class="pdp-stars">
                                    @php $avg = $rating['avg'] !== null ? round($rating['avg'] * 2) / 2 : 0; @endphp
                                    @for ($i = 1; $i <= 5; $i++)
                                        @php
                                            $starClass = $avg >= $i ? ' pdp-star--on' : ($avg >= $i - 0.5 ? ' pdp-star--half' : '');
                                        @endphp
                                        <i class="fa fa-star{{ $starClass }}"></i>
                                    @endfor
                                </div>
                                <p class="stext-107 cl6 p-t-8">
                                    {{ $rating['count'] }} {{ Str::plural('review', $rating['count']) }}
                                </p>
                            </div>
                        </div>

                        {{-- Register review --}}
                        <div class="col-md-8 col-lg-9">
                            <h5 class="mtext-101 cl2 p-b-15">Reviews Pembeli</h5>

                            {{-- Filter reviews --}}
                            <div class="pdp-rfilters flex-w p-b-20" id="reviewFilters">
                                <button type="button" class="pdp-rfilter is-active" data-filter="all">All <span class="pdp-rfilter__count">({{ $reviewCounts['all'] ?? 0 }})</span></button>
                                @for ($s = 5; $s >= 1; $s--)
                                    <button type="button" class="pdp-rfilter" data-filter="star-{{ $s }}">{{ $s }} Stars <span class="pdp-rfilter__count">({{ $reviewCounts[(string)$s] ?? 0 }})</span></button>
                                @endfor
                                <button type="button" class="pdp-rfilter" data-filter="with_comment">Dengan Komentar <span class="pdp-rfilter__count">({{ $reviewCounts['with_comment'] ?? 0 }})</span></button>
                                <button type="button" class="pdp-rfilter" data-filter="with_media">Dengan Media <span class="pdp-rfilter__count">({{ $reviewCounts['with_media'] ?? 0 }})</span></button>
                            </div>

                            <div id="reviewList">
                            @forelse ($product->reviews->sortByDesc('created_at') as $rv)
                                @php
                                    $hasComment = filled(trim((string) $rv->comment));
                                    $rvImages = is_array($rv->images) ? $rv->images : [];
                                    $hasMedia = count($rvImages) > 0;
                                @endphp
                                <div class="pdp-review bor8 p-all-15 mb-3" data-rating="{{ $rv->rating }}" data-has-comment="{{ $hasComment ? '1' : '0' }}" data-has-media="{{ $hasMedia ? '1' : '0' }}">
                                    <div class="pdp-widgets flex-w flex-sb-m">
                                        <div>
                                            <strong class="stext-107 cl2">{{ $rv->user->name ?? 'Pembeli' }}</strong>
                                            <span class="stext-107 cl6 p-l-10">{{ $rv->created_at->translatedFormat('d M Y') }}</span>
                                        </div>
                                        <div class="pdp-stars pdp-stars--sm">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <i class="fa fa-star{{ $i <= $rv->rating ? ' pdp-star--on' : '' }}"></i>
                                            @endfor
                                        </div>
                                    </div>
                                    <p class="stext-107 cl6 p-t-10">{{ $rv->comment }}</p>

                                    @if ($hasMedia)
                                        <div class="pdp-review-media flex-w p-t-10">
                                            @foreach ($rvImages as $img)
                                                <a href="{{ asset('storage/reviews/' . $img) }}" class="pdp-review-media__item js-review-preview" data-src="{{ asset('storage/reviews/' . $img) }}">
                                                    <img src="{{ asset('storage/reviews/' . $img) }}" alt="Foto reviews" loading="lazy">
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if (!empty($rv->admin_reply))
                                        <div class="pdp-admin-reply m-t-12">
                                            <div class="pdp-admin-reply__head">
                                                <i class="fa fa-store"></i>
                                                <strong>Balasan Admin</strong>
                                                @if ($rv->replied_at)
                                                    <span class="pdp-admin-reply__time">{{ $rv->replied_at->translatedFormat('d M Y, H:i') }}</span>
                                                @endif
                                            </div>
                                            <div class="pdp-admin-reply__body">{{ $rv->admin_reply }}</div>
                                        </div>
                                    @endif

                                    @if (auth()->check() && auth()->user()->role === 'admin')
                                        <div class="m-t-10">
                                            <button type="button" class="btn btn-link btn-sm pl-0 js-admin-reply-toggle" data-target="adminReplyForm-{{ $rv->id }}" style="color:#6366f1;font-weight:600;text-decoration:none;">
                                                <i class="fa fa-reply"></i> {{ !empty($rv->admin_reply) ? 'Edit Balasan' : 'Balas' }}
                                            </button>
                                            <div id="adminReplyForm-{{ $rv->id }}" class="pdp-admin-reply-form" style="display:none;margin-top:8px;">
                                                <form action="{{ route('admin.reviews.reply', $rv->id) }}" method="POST">
                                                    @csrf
                                                    <textarea name="admin_reply" rows="3" class="w-full stext-107 cl6 bor8 p-all-12 pdp-textarea" placeholder="Tulis balasan admin..." style="font-size:13px;">{{ $rv->admin_reply }}</textarea>
                                                    <div class="flex-w m-t-8" style="gap:8px;">
                                                        <button type="submit" class="flex-c-m stext-101 cl0 bg1 bor1 hov-btn1 p-lr-15" style="height:36px;border-radius:8px;font-size:12px;">Save Balasan</button>
                                                        <button type="button" class="flex-c-m stext-101 cl2 bg0 bor1 p-lr-15 js-admin-reply-cancel" data-target="adminReplyForm-{{ $rv->id }}" style="height:36px;border-radius:8px;font-size:12px;border:1px solid #d1d5db;background:#fff;color:#374151;">{{ __("ui.cancel") }}</button>
                                                    </div>
                                                    <div class="stext-107 cl6" style="font-size:11px;margin-top:6px;">Kosongkan dan simpan for menghapus balasan.</div>
                                                </form>
                                            </div>
                                        </div>
                                    @endif

                                    @if (auth()->check() && auth()->id() === $rv->user_id)
                                        <div class="p-t-10">
                                            <small class="stext-101 cl6">
                                                <button type="button" class="btn btn-link btn-sm pl-0 js-edit-review">Edit review saya</button>
                                                <form action="{{ route('user.reviews.destroy', $rv->id) }}" method="POST" class="d-inline" data-confirm="Remove review Anda?" data-confirm-title="Remove Review">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-link btn-sm text-danger">{{ __("ui.delete") }}</button>
                                                </form>
                                            </small>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center" style="padding:28px 12px;color:#6B7280;" id="reviewEmptyDefault">
                                    <div style="font-size:36px;color:#D1D5DB;margin-bottom:10px;"><i class="far fa-star"></i></div>
                                    <p style="font-size:15px;font-weight:600;color:#374151;margin:0 0 4px;">{{ __('ui.no_reviews') }}</p>
                                    <p style="font-size:13px;margin:0;">Jadilah yang pertama memberi reviews for produk ini.</p>
                                </div>
                            @endforelse
                            </div>
                            <div id="reviewLoadMoreWrap" class="text-center p-t-10 p-b-10" style="display:none;">
                                <button type="button" id="reviewLoadMoreBtn" class="flex-c-m stext-101 cl2 size-101 bg0 bor1 hov-btn1 p-lr-15 trans-04" style="height:42px;border:1px solid #d1d5db;border-radius:10px;background:#fff;color:#374151;margin:0 auto;min-width:180px;">
                                    Muat lebih banyak
                                </button>
                            </div>
                            <div id="reviewFilterEmpty" style="display:none;text-align:center;padding:24px 12px;color:#6B7280;">
                                <div style="font-size:32px;color:#D1D5DB;margin-bottom:8px;"><i class="far fa-comment-dots"></i></div>
                                <p style="font-size:14px;font-weight:600;color:#374151;margin:0 0 4px;">{{ __('ui.no_reviews_filter') }}</p>
                                <p style="font-size:13px;margin:0;">Coba ubah filter reviews.</p>
                            </div>

                            {{-- Form review (auth) --}}
                            @if (auth()->check() && !empty($canReview))
                                @php
                                    $reviewFormHasErrors = $errors->has('rating') || $errors->has('comment') || $errors->has('images') || $errors->has('images.*') || $errors->has('remove_images') || $errors->has('remove_images.*');
                                @endphp
                                @if ($myReview)
                                    {{-- Edit review as popup modal --}}
                                    <div class="modal fade" id="reviewEditModal" tabindex="-1" role="dialog" aria-labelledby="reviewEditModalLabel" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered" role="document">
                                            <div class="modal-content" style="border-radius:14px;border:0;overflow:hidden;">
                                                <div class="modal-header" style="border-bottom:1px solid #eef2f7;">
                                                    <h5 class="modal-title stext-108 cl2" id="reviewEditModalLabel" style="font-weight:600;">Perbarui Review</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body p-all-20">
                                                    <div id="reviewForm">
                                                        <form action="{{ route('user.reviews.store', $product->id) }}" method="POST" enctype="multipart/form-data">
                                                            @csrf
                                                            @if ($reviewFormHasErrors)
                                                                <div class="alert alert-danger py-2 px-3 small">Periksa kembali input review Anda.</div>
                                                            @endif

                                                            <div class="flex-w mb-2">
                                                                <label class="stext-107 cl2 p-r-12">Rating:</label>
                                                                <div id="starPick" class="pdp-stars pdp-stars--pick">
                                                                    @for ($i = 1; $i <= 5; $i++)
                                                                        <i class="fa fa-star {{ $i <= $myReview->rating ? 'pdp-star--on' : '' }}" data-value="{{ $i }}"></i>
                                                                    @endfor
                                                                </div>
                                                                <input type="hidden" name="rating" id="ratingInput" value="{{ $myReview->rating }}" required>
                                                                <span class="pdp-rating-text stext-107 cl6" style="margin-left:4px;font-size:13px;"></span>
                                                            </div>

                                                            <textarea name="comment" class="w-full stext-107 cl6 bor8 p-all-15 pdp-textarea" rows="4" required placeholder="Bagaimana kualitas produknya?">{{ old('comment', $myReview->comment) }}</textarea>
                                                            @error('comment') <div class="stext-107 cl-g small m-t-5">{{ $message }}</div> @enderror

                                                            @if (!empty($myReview->images))
                                                                <div class="p-t-10" id="existingReviewImagesWrap">
                                                                    <div class="stext-107 cl2 m-b-6">Foto Anda:</div>
                                                                    <div class="pdp-review-media flex-w" id="existingReviewImages">
                                                                        @foreach ($myReview->images as $img)
                                                                            <div class="pdp-review-media__item pdp-review-media__item--editable">
                                                                                <img src="{{ asset('storage/reviews/' . $img) }}" alt="Foto reviews">
                                                                                <label class="pdp-review-media__remove" title="Remove foto">
                                                                                    <input type="checkbox" name="remove_images[]" value="{{ $img }}">
                                                                                    <span>&times;</span>
                                                                                </label>
                                                                            </div>
                                                                        @endforeach
                                                                    </div>
                                                                    <div class="stext-107 cl6" style="font-size:12px;margin-top:4px;">Centang &times; for menghapus foto.</div>
                                                                </div>
                                                            @endif

                                                            <div class="p-t-10">
                                                                <label class="stext-107 cl2 m-b-6" style="display:block;">{{ app()->getLocale()==='en' ? 'Add Photos (max 5, optional)' : 'Add Foto (maks 5, opsional)' }}</label>
                                                                <div class="pdp-upload">
                                                                    <input type="file" name="images[]" id="reviewImages" class="pdp-upload__input" accept="image/jpeg,image/png,image/jpg,image/webp" multiple>
                                                                    <label for="reviewImages" class="pdp-upload__btn">
                                                                        <i class="fa fa-camera" aria-hidden="true"></i>
                                                                        <span>Select Foto</span>
                                                                    </label>
                                                                    <span class="pdp-upload__hint" id="reviewImagesHint">JPG, PNG, WEBP · maks 2MB/foto</span>
                                                                </div>
                                                                @error('images') <div class="stext-107 cl-g small m-t-5">{{ $message }}</div> @enderror
                                                                @error('images.*') <div class="stext-107 cl-g small m-t-5">{{ $message }}</div> @enderror
                                                                <div id="reviewImagePreview" class="pdp-review-media flex-w p-t-8"></div>
                                                            </div>

                                                            <div class="flex-w p-t-15" style="gap:10px;justify-content:flex-end;">
                                                                <button type="button" class="flex-c-m stext-101 cl2 size-105 bg0 bor1 p-lr-15" data-dismiss="modal" style="border:1px solid #d1d5db;background:#fff;color:#374151;border-radius:10px;height:42px;">{{ __("ui.cancel") }}</button>
                                                                <button type="submit" class="flex-c-m stext-101 cl0 size-105 bg1 bor1 hov-btn1 p-lr-15" style="border-radius:10px;height:42px;">Perbarui Review</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    {{-- New review inline --}}
                                    <div class="pdp-form bor8 p-all-20 mt-3" id="reviewForm">
                                        <h6 class="stext-108 cl2 m-b-10">Tulis review Anda</h6>
                                        <form action="{{ route('user.reviews.store', $product->id) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @if (session('success'))
                                                <div class="alert alert-success py-2 px-3 small">{{ session('success') }}</div>
                                            @endif
                                            @if (session('info'))
                                                <div class="alert alert-info py-2 px-3 small">{{ session('info') }}</div>
                                            @endif

                                            <div class="flex-w mb-2">
                                                <label class="stext-107 cl2 p-r-12">Rating:</label>
                                                <div id="starPick" class="pdp-stars pdp-stars--pick">
                                                    @for ($i = 1; $i <= 5; $i++)
                                                        <i class="fa fa-star {{ $i <= 5 ? 'pdp-star--on' : '' }}" data-value="{{ $i }}"></i>
                                                    @endfor
                                                </div>
                                                <input type="hidden" name="rating" id="ratingInput" value="{{ old('rating', 5) }}" required>
                                                <span class="pdp-rating-text stext-107 cl6" style="margin-left:4px;font-size:13px;"></span>
                                            </div>

                                            <textarea name="comment" class="w-full stext-107 cl6 bor8 p-all-15 pdp-textarea" rows="3" required placeholder="Bagaimana kualitas produknya?">{{ old('comment') }}</textarea>
                                            @error('comment') <div class="stext-107 cl-g small m-t-5">{{ $message }}</div> @enderror

                                            <div class="p-t-10">
                                                <label class="stext-107 cl2 m-b-6" style="display:block;">{{ app()->getLocale()==='en' ? 'Add Photos (max 5, optional)' : 'Add Foto (maks 5, opsional)' }}</label>
                                                <div class="pdp-upload">
                                                    <input type="file" name="images[]" id="reviewImages" class="pdp-upload__input" accept="image/jpeg,image/png,image/jpg,image/webp" multiple>
                                                    <label for="reviewImages" class="pdp-upload__btn">
                                                        <i class="fa fa-camera" aria-hidden="true"></i>
                                                        <span>Select Foto</span>
                                                    </label>
                                                    <span class="pdp-upload__hint" id="reviewImagesHint">JPG, PNG, WEBP · maks 2MB/foto</span>
                                                </div>
                                                @error('images') <div class="stext-107 cl-g small m-t-5">{{ $message }}</div> @enderror
                                                @error('images.*') <div class="stext-107 cl-g small m-t-5">{{ $message }}</div> @enderror
                                                <div id="reviewImagePreview" class="pdp-review-media flex-w p-t-8"></div>
                                            </div>

                                            <button type="submit" class="flex-c-m stext-101 cl0 size-105 bg1 bor1 hov-btn1 p-lr-15 m-t-10">Send Review</button>
                                        </form>
                                    </div>
                                @endif
                            @elseif (auth()->check())
                                <div class="bor8 p-all-15 mt-3 stext-107 cl6" style="background:#FFF7ED;border:1px solid #FED7AA;color:#9A3412;">
                                    <i class="fa fa-shopping-bag" style="margin-right:6px;"></i>
                                    Anda hanya dapat memberi reviews setelah membeli produk ini.
                                </div>
                            @else
                                <div class="bor8 bg-light p-all-15 mt-3 stext-107 cl6">
                                    <a href="{{ route('login') }}" class="stext-107 cl2">{{ __("ui.sign_in") }}</a>
                                    for menulis review.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </section>

@endsection


@push('styles')
<style>
    /* ==== Review (scoped ke elemen .pdp-*) ==== */
    .pdp-stars .fa-star { color: #d8d8dc; margin-right: 3px; transition: color .15s; }
    .pdp-stars .pdp-star--on { color: #f8b64b; }
    .pdp-stars .pdp-star--half {
        background: linear-gradient(90deg, #f8b64b 50%, #d8d8dc 50%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        color: transparent;
    }

    .pdp-rsummary__avg { font-size: 34px; line-height: 1; }

    .pdp-review { background: #fafafb; }
    .pdp-stars--sm .fa-star { font-size: 12px; }

    .pdp-stars--pick .fa-star { cursor: pointer; font-size: 22px; margin-right: 6px; }
    .pdp-textarea { resize: vertical; }
    .pdp-ask-btn { background:#fff !important; color:#16a34a !important; border:1.5px solid #16a34a !important; border-radius:23px !important; }
    .pdp-ask-btn:hover { background:#16a34a !important; color:#fff !important; }
    @media (max-width: 575.98px) { .pdp-ask-btn { margin-left:0 !important; width:100%; } }

    /* Hover preview bintang di form */
    .pdp-stars--pick .fa-star:hover { color: #f8b64b; }
    a.text-primary { text-decoration: none; }

    /* Review filters */
    .pdp-rfilters { gap: 8px; }
    .pdp-rfilter {
        border: 1px solid #e5e7eb; background: #fff; color: #374151;
        border-radius: 20px; padding: 6px 14px; font-size: 13px; line-height: 1.2;
        cursor: pointer; transition: all .15s ease; display: inline-flex; align-items: center; gap: 6px;
    }
    .pdp-rfilter:hover { border-color: #ee4d2d; color: #ee4d2d; }
    .pdp-rfilter.is-active { border-color: #ee4d2d; color: #ee4d2d; background: #fff5f5; font-weight: 600; }
    .pdp-rfilter__count { font-size: 12px; color: inherit; opacity: .85; }

    /* Review media */
    .pdp-review-media { gap: 8px; }
    .pdp-review-media__item {
        width: 72px; height: 72px; border-radius: 6px; overflow: hidden;
        border: 1px solid #e5e7eb; display: inline-block; position: relative; background: #f3f4f6;
    }
    .pdp-review-media__item img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .pdp-review-media__item--editable .pdp-review-media__remove {
        position: absolute; top: 2px; right: 2px; width: 22px; height: 22px;
        background: rgba(0,0,0,.55); color: #fff; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px; line-height: 1;
    }
    .pdp-review-media__item--editable .pdp-review-media__remove input { display: none; }
    .pdp-review-media__item--editable .pdp-review-media__remove input:checked + span { color: #ff6b6b; }
    .pdp-review-media__item--editable:has(input:checked) { outline: 2px solid #ef4444; opacity: .55; }

    /* Admin reply */
    .pdp-admin-reply { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; }
    .pdp-admin-reply__head { display:flex; align-items:center; gap:8px; font-size:12px; color:#334155; margin-bottom:6px; flex-wrap:wrap; }
    .pdp-admin-reply__head i { color:#6366f1; }
    .pdp-admin-reply__time { color:#94a3b8; font-weight:400; margin-left:auto; font-size:11px; }
    .pdp-admin-reply__body { font-size:13px; color:#475569; line-height:1.55; white-space:pre-wrap; }

    /* Review edit modal fix */
    #reviewEditModal { z-index: 11000 !important; }

    /* Modern upload */
    .pdp-upload { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pdp-upload__input { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
    .pdp-upload__btn {
        display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px;
        border-radius: 10px; border: 1px dashed #cbd5e1; background: #f8fafc; color: #334155;
        font-size: 13px; font-weight: 600; cursor: pointer; transition: all .18s ease; margin: 0;
    }
    .pdp-upload__btn:hover { border-color: #ee4d2d; color: #ee4d2d; background: #fff5f5; }
    .pdp-upload__btn i { font-size: 14px; }
    .pdp-upload__hint { font-size: 12px; color: #64748b; }
</style>
@endpush

@push('styles')
    {{-- select2 hanya di halaman ini --}}
    <link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">
@endpush

{{-- Review Image Preview Modal --}}
<div class="modal fade" id="reviewImagePreviewModal" tabindex="-1" role="dialog" aria-hidden="true" style="z-index:1065;">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document" style="z-index:1066;">
        <div class="modal-content" style="background:transparent;border:0;box-shadow:none;">
            <div class="modal-body p-0 text-center position-relative">
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup" style="position:absolute;top:-12px;right:-8px;z-index:2;width:38px;height:38px;border-radius:50%;background:#fff;opacity:1;font-size:28px;line-height:34px;box-shadow:0 4px 16px rgba(0,0,0,.2);"><span aria-hidden="true">&times;</span></button>
                <img id="reviewImagePreviewModalImg" src="" alt="Preview reviews" style="max-width:100%;max-height:80vh;border-radius:12px;box-shadow:0 12px 40px rgba(0,0,0,.35);background:#111;">
            </div>
        </div>
    </div>
</div>

@push('scripts')
    {{-- slick3 galeri gambar produk (plugin dibutuhkan hanya di halaman ini) --}}
    <script src="{{ asset('vendor/slick/slick.min.js') }}"></script>
    <script src="{{ asset('js/slick-custom.js') }}"></script>
    {{-- select2: lib + init (dipindah dari layout agar tidak loading semua page) --}}
    <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
    <script>
        $(".js-select2").each(function() {
            $(this).select2({
                minimumResultsForSearch: 20,
                dropdownParent: $(this).next('.dropDownSelect2')
            });
        });
    </script>
    <script>
        // Update the size input when the user selects a size and blur the select
        function updateSize() {
            const size = document.getElementById('size').value;
            document.getElementById('selected-size').value = size;

            // Menutup dropdown setelah kehilangan fokus
            document.getElementById('size').blur();
        }

        // Update the quantity input when the user changes the quantity manually
        function updateQuantity() {
            const quantity = document.getElementById('quantity').value;
            // No need for a hidden field, since the quantity is now directly part of the form
        }

        // Function to increase quantity
        function increaseQuantity() {
            let quantityInput = document.getElementById('quantity');
            let currentQuantity = parseInt(quantityInput.value);

            // Get stock from the element with ID 'stock'
            let stock = parseInt(document.getElementById('stock').innerText);

            // Increase quantity if still within stock limit
            if (currentQuantity < stock) {
                quantityInput.value = currentQuantity + 0; // Increase quantity by 1
            } else {
                alert(
                    'Quantity cannot exceed available stock.'
                ); // Only show alert when stock limit is reached
            }

            updateQuantity(); // Update quantity display or perform other logic
        }

        // Function to decrease quantity
        function decreaseQuantity() {
            let quantityInput = document.getElementById('quantity');
            let currentQuantity = parseInt(quantityInput.value);

            // Pastikan kuantitas tidak kurang dari 1
            if (currentQuantity > 1) {
                quantityInput.value = currentQuantity - 0; // Decrease quantity by 1
            } else {
                alert('Kuantitas tidak bisa kurang dari 1.'); // Tidak bisa kurang dari 1
            }

            updateQuantity(); // Update quantity display or perform other logic
        }

        /* ===================== PICK RATING BINTANG ===================== */
        document.addEventListener('DOMContentLoaded', function () {
            var labels = {1:'Sangat buruk',2:'Buruk',3:'Cukup',4:'Baik',5:'Sangat baik'};
            document.querySelectorAll('#starPick').forEach(function (pick) {
                var form = pick.closest('form');
                var input = form ? form.querySelector('input[name="rating"]') : document.getElementById('ratingInput');
                var label = form ? form.querySelector('.pdp-rating-text') : null;
                if (!pick || !input) return;
                var stars = pick.querySelectorAll('.fa-star');
                var selected = parseInt(input.value) || 0;
                function paint(count) {
                    stars.forEach(function (s, idx) { s.classList.toggle('pdp-star--on', idx < count); });
                    if (label) label.textContent = count ? (labels[count] || '') : '';
                }
                paint(selected);
                stars.forEach(function (star) {
                    star.addEventListener('mouseenter', function () { paint(parseInt(star.dataset.value)); });
                    star.addEventListener('mouseleave', function () { paint(selected); });
                    star.addEventListener('click', function () {
                        selected = parseInt(star.dataset.value);
                        input.value = selected;
                        paint(selected);
                    });
                });
            });

            var editBtns = document.querySelectorAll('.js-edit-review');
            editBtns.forEach(function (editBtn) {
                editBtn.addEventListener('click', function () {
                    var modal = $('#reviewEditModal');
                    if (modal.length) {
                        modal.modal('show');
                        return;
                    }
                    var form = document.getElementById('reviewForm');
                    var existingWrap = document.getElementById('existingReviewImagesWrap');
                    if (form) form.style.display = '';
                    if (existingWrap) existingWrap.style.display = '';
                    if (form) {
                        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        var ta = form.querySelector('textarea');
                        if (ta) ta.focus();
                    }
                });
            });

            var reviewModal = $('#reviewEditModal');
            if (reviewModal.length) {
                if (reviewModal.parent().get(0) !== document.body) {
                    reviewModal.appendTo('body');
                }
                reviewModal.on('shown.bs.modal', function () {
                    var ta = reviewModal.find('textarea[name="comment"]').get(0);
                    if (ta) ta.focus();
                });
                reviewModal.on('hidden.bs.modal', function () {
                    var imgPreview = document.getElementById('reviewImagePreview');
                    var imgInput = document.getElementById('reviewImages');
                    var imgHint = document.getElementById('reviewImagesHint');
                    if (imgPreview) imgPreview.innerHTML = '';
                    if (imgInput) imgInput.value = '';
                    if (imgHint) imgHint.textContent = 'JPG, PNG, WEBP · maks 2MB/foto';
                });
                @if (!empty($myReview) && !empty($reviewFormHasErrors ?? false))
                reviewModal.modal('show');
                @endif
            }

            // Review filters + load more dipindah ke script standalone di bawah agar tetap jalan walau DOMContentLoaded sudah lewat.

            // Review image preview (upload form)
            var imgInput = document.getElementById('reviewImages');
            var imgPreview = document.getElementById('reviewImagePreview');
            var imgHint = document.getElementById('reviewImagesHint');
            if (imgInput && imgPreview) {
                imgInput.addEventListener('change', function () {
                    imgPreview.innerHTML = '';
                    var files = Array.prototype.slice.call(imgInput.files || []).slice(0, 5);
                    if (imgHint) imgHint.textContent = files.length ? files.length + ' foto dipilih' : 'JPG, PNG, WEBP · maks 2MB/foto';
                    files.forEach(function (file) {
                        if (!file.type.match(/^image\//)) return;
                        var reader = new FileReader();
                        reader.onload = function (e) {
                            var wrap = document.createElement('div');
                            wrap.className = 'pdp-review-media__item';
                            var img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = 'Preview';
                            wrap.appendChild(img);
                            imgPreview.appendChild(wrap);
                        };
                        reader.readAsDataURL(file);
                    });
                });
            }

            // Review image lightbox (storefront)
            var reviewImagePreviewModal = $('#reviewImagePreviewModal');
            if (reviewImagePreviewModal.length && reviewImagePreviewModal.parent()[0] !== document.body) {
                reviewImagePreviewModal.appendTo('body');
            }
            $(document).on('click', '.js-review-preview', function (e) {
                e.preventDefault();
                var src = $(this).data('src') || $(this).attr('href');
                if (!src) return;
                $('#reviewImagePreviewModalImg').attr('src', src);
                reviewImagePreviewModal.modal('show');
            });
            reviewImagePreviewModal.on('shown.bs.modal', function () {
                $('.modal-backdrop').last().css('z-index', 1060);
            });
            reviewImagePreviewModal.on('hidden.bs.modal', function () {
                $('#reviewImagePreviewModalImg').attr('src', '');
                if ($('.modal.show').length === 0) {
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open').css('padding-right', '');
                }
            });

            // Safety: bersihkan orphan backdrop/modal-open
            $(document).on('hidden.bs.modal', '.modal', function () {
                if ($('.modal.show').length === 0) {
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open').css('padding-right', '');
                }
            });

            // Admin inline reply toggle
            document.querySelectorAll('.js-admin-reply-toggle').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var id = btn.getAttribute('data-target');
                    var el = id ? document.getElementById(id) : null;
                    if (!el) return;
                    var open = el.style.display !== 'none';
                    el.style.display = open ? 'none' : 'block';
                    if (!open) {
                        var ta = el.querySelector('textarea');
                        if (ta) ta.focus();
                    }
                });
            });
            document.querySelectorAll('.js-admin-reply-cancel').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var id = btn.getAttribute('data-target');
                    var el = id ? document.getElementById(id) : null;
                    if (el) el.style.display = 'none';
                });
            });
        });
    </script>
    <script>
    (function(){
        function initReviewLoadMore(){
            var filterWrap = document.getElementById('reviewFilters');
            var reviewList = document.getElementById('reviewList');
            var filterEmpty = document.getElementById('reviewFilterEmpty');
            var loadMoreWrap = document.getElementById('reviewLoadMoreWrap');
            var loadMoreBtn = document.getElementById('reviewLoadMoreBtn');
            if (!filterWrap || !reviewList) return;
            var filterBtns = filterWrap.querySelectorAll('.pdp-rfilter');
            var reviewItems = Array.prototype.slice.call(reviewList.querySelectorAll('.pdp-review'));
            var activeFilter = 'all';
            var reviewVisible = 5;
            var reviewStep = 5;
            function matchesFilter(item, f) {
                var rating = parseInt(item.getAttribute('data-rating') || '0', 10);
                var hasComment = item.getAttribute('data-has-comment') === '1';
                var hasMedia = item.getAttribute('data-has-media') === '1';
                return f === 'all'
                    || (f === 'star-5' && rating === 5)
                    || (f === 'star-4' && rating === 4)
                    || (f === 'star-3' && rating === 3)
                    || (f === 'star-2' && rating === 2)
                    || (f === 'star-1' && rating === 1)
                    || (f === 'with_comment' && hasComment)
                    || (f === 'with_media' && hasMedia);
            }
            function applyReviewView() {
                var matched = 0, shown = 0;
                reviewItems.forEach(function (item) {
                    var ok = matchesFilter(item, activeFilter);
                    if (!ok) { item.style.display = 'none'; return; }
                    matched++;
                    item.style.display = shown < reviewVisible ? '' : 'none';
                    if (shown < reviewVisible) shown++;
                });
                if (filterEmpty) filterEmpty.style.display = matched === 0 && reviewItems.length > 0 ? '' : 'none';
                if (loadMoreWrap) loadMoreWrap.style.display = matched > reviewVisible ? '' : 'none';
            }
            filterBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
                    btn.classList.add('is-active');
                    activeFilter = btn.getAttribute('data-filter') || 'all';
                    reviewVisible = 5;
                    applyReviewView();
                });
            });
            if (loadMoreBtn) loadMoreBtn.addEventListener('click', function () { reviewVisible += reviewStep; applyReviewView(); });
            applyReviewView();
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initReviewLoadMore);
        else initReviewLoadMore();
    })();
    </script>
    <script>
    (function(){
        var hasSizes = {{ $product->hasSizeOptions() ? 'true' : 'false' }};
        var selectedStock = {{ $product->hasSizeOptions() ? 0 : (int)$product->stock }};
        var sizeInput = document.getElementById('size');
        var stockEl = document.getElementById('stock');
        var sizeError = document.getElementById('sizeError');
        var cartForm = document.getElementById('cart-form');
        var qtyInput = document.getElementById('quantity');

        function setStockDisplay(stock, label){
            if(!stockEl) return;
            stockEl.dataset.stock = String(stock);
            stockEl.textContent = label;
            stockEl.style.fontWeight = '600';
            stockEl.style.color = stock > 0 ? '#16A34A' : '#DC2626';
        }

        function syncQtyMax(){
            if(!qtyInput) return;
            var max = parseInt(stockEl ? stockEl.dataset.stock : selectedStock, 10) || 0;
            if(max <= 0){ qtyInput.value = 1; return; }
            if(parseInt(qtyInput.value || '1',10) > max) qtyInput.value = max;
            if(parseInt(qtyInput.value || '1',10) < 1) qtyInput.value = 1;
            qtyInput.max = String(max);
        }

        document.querySelectorAll('.pdp-size-btn').forEach(function(btn){
            btn.addEventListener('click', function(){
                if(btn.disabled) return;
                document.querySelectorAll('.pdp-size-btn').forEach(function(b){
                    b.style.borderColor = '#D1D5DB';
                    b.style.background = b.disabled ? '#F9FAFB' : '#fff';
                    b.style.color = b.disabled ? '#9CA3AF' : '#111827';
                    b.style.boxShadow = 'none';
                });
                btn.style.borderColor = '#4F46E5';
                btn.style.background = '#EEF2FF';
                btn.style.color = '#3730A3';
                btn.style.boxShadow = '0 0 0 2px rgba(79,70,229,.12)';
                var sz = btn.getAttribute('data-size') || '';
                var st = parseInt(btn.getAttribute('data-stock') || '0', 10) || 0;
                if(sizeInput) sizeInput.value = sz;
                selectedStock = st;
                if(sizeError) sizeError.style.display = 'none';
                setStockDisplay(st, st > 0 ? (st + ' available for size ' + sz) : ('Size ' + sz + ' is out of stock'));
                syncQtyMax();
                // update chat link
                var chat = document.querySelector('.pdp-ask-btn');
                if(chat){
                    try {
                        var url = new URL(chat.href, window.location.origin);
                        if(sz) url.searchParams.set('size', sz); else url.searchParams.delete('size');
                        chat.href = url.toString();
                    } catch(e) {}
                }
            });
        });

        if(cartForm){
            cartForm.addEventListener('submit', function(e){
                if(hasSizes && (!sizeInput || !sizeInput.value)){
                    e.preventDefault();
                    if(sizeError) sizeError.style.display = 'block';
                    var box = document.getElementById('pdpSizeOptions');
                    if(box) box.scrollIntoView({behavior:'smooth', block:'center'});
                    return;
                }
                var st = parseInt(stockEl ? stockEl.dataset.stock : selectedStock, 10) || 0;
                var q = parseInt(qtyInput ? qtyInput.value : '1', 10) || 1;
                if(st <= 0){
                    e.preventDefault();
                    alert('Stock produk habis.');
                    return;
                }
                if(q > st){
                    e.preventDefault();
                    alert('Quantity exceeds available stock (' + st + ').');
                    if(qtyInput) qtyInput.value = st;
                }
            });
        }

        // Quantity controls (replace theme handlers to respect stock max)
        function bindQtyControls(){
            if(!cartForm || !qtyInput) return;
            var $form = jQuery(cartForm);
            $form.find('.btn-num-product-up').off('click').on('click', function(e){
                e.preventDefault();
                e.stopImmediatePropagation();
                var max = parseInt(stockEl ? stockEl.dataset.stock : selectedStock, 10) || 0;
                var v = parseInt(qtyInput.value || '1', 10) || 1;
                if (max <= 0) { qtyInput.value = 1; return; }
                if (v >= max) { qtyInput.value = String(max); return; }
                qtyInput.value = String(v + 1);
            });
            $form.find('.btn-num-product-down').off('click').on('click', function(e){
                e.preventDefault();
                e.stopImmediatePropagation();
                var v = parseInt(qtyInput.value || '1', 10) || 1;
                if (v > 1) qtyInput.value = String(v - 1);
            });
            jQuery(qtyInput).off('change input').on('change input', syncQtyMax);
        }
        jQuery(function(){
            bindQtyControls();
            // run again shortly in case theme binds after
            setTimeout(bindQtyControls, 50);
        });
    })();
    </script>
    <script>
    (function(){
        var links = document.querySelectorAll('.gallery-lb .how-pos1');
        if(!links.length) return;
        var overlay = document.createElement('div');
        overlay.className = 'pdp-lightbox';
        overlay.innerHTML = '<button type="button" class="pdp-lightbox__close" aria-label="Tutup">&times;</button><img class="pdp-lightbox__img" src="" alt="Product image">';
        document.body.appendChild(overlay);
        var img = overlay.querySelector('.pdp-lightbox__img');
        var closeBtn = overlay.querySelector('.pdp-lightbox__close');
        function closeLb(){ overlay.classList.remove('is-open'); img.src=''; document.body.style.overflow=''; }
        function openLb(src){ img.src = src; overlay.classList.add('is-open'); document.body.style.overflow='hidden'; }
        links.forEach(function(a){
            a.addEventListener('click', function(e){ e.preventDefault(); openLb(a.getAttribute('href')); });
        });
        closeBtn.addEventListener('click', closeLb);
        overlay.addEventListener('click', function(e){ if(e.target === overlay) closeLb(); });
        document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closeLb(); });
    })();
    </script>
@endpush

@push('styles')
<style>
  .pdp-lightbox{display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.88);align-items:center;justify-content:center;padding:24px;}
  .pdp-lightbox.is-open{display:flex;}
  .pdp-lightbox__img{max-width:min(96vw,1100px);max-height:88vh;object-fit:contain;border-radius:8px;box-shadow:0 10px 40px rgba(0,0,0,.35);}
  .pdp-lightbox__close{position:absolute;top:16px;right:18px;width:44px;height:44px;border-radius:999px;border:1px solid rgba(255,255,255,.25);background:rgba(17,24,39,.72);color:#fff;font-size:28px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;z-index:2;}
  .pdp-lightbox__close:hover{background:rgba(255,255,255,.18);}
  .sec-product-detail .wrap-pic-w {
    position: relative;
    aspect-ratio: 1 / 1;
    overflow: hidden;
    background: #F7F7F7;
    border-radius: 4px;
  }
  .sec-product-detail .wrap-pic-w > img {
    position: absolute !important;
    inset: 0;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    object-position: center;
    display: block;
  }
  .sec-product-detail .wrap-pic-w > a.how-pos1 {
    z-index: 2;
  }
  .sec-product-detail .item-slick3,
  .sec-product-detail .slick3 .slick-slide,
  .sec-product-detail .slick3 .slick-track {
    height: auto;
  }
  .sec-product-detail .wrap-slick3-dots .slick3-dot-overlay {
    background-size: cover !important;
    background-position: center !important;
  }
  .sec-product-detail .slick3-dots li {
    aspect-ratio: 3 / 4;
    overflow: hidden;
    background: #F7F7F7;
  }
  .sec-product-detail .slick3-dots li img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block;
  }
  .sec-product-detail .slick3-dots .slick3-dot-overlay {
    width: 100%;
    height: 100%;
  }
  @media (max-width: 991.98px) {
    .sec-product-detail .p-l-25.p-r-30.p-lr-0-lg,
    .sec-product-detail .p-r-50.p-t-5.p-lr-0-lg { padding-left: 0 !important; padding-right: 0 !important; }
  }
  @media (max-width: 767.98px) {
    .sec-product-detail { padding-top: 30px; padding-bottom: 40px; }
    .sec-product-detail .slick3 { max-width: 100%; }
    .sec-product-detail .size-204, .sec-product-detail .size-204.respon6-next { width: 100%; }
    .sec-product-detail .flex-w.flex-r-m.p-b-10 { align-items: flex-start; }
    .sec-product-detail .btn-addcart-detail, .sec-product-detail .flex-c-m.stext-101 { width: 100%; }
    .sec-product-detail .product-stock-label { width: auto !important; min-width: 0; margin-bottom: 0; }
    .sec-product-detail .product-stock-value { width: auto !important; flex: 0 1 auto; }
    .sec-product-detail .product-stock-value .stock-display { justify-content: flex-start; text-align: left; }
    .sec-product-detail .product-stock-row { gap: 10px !important; justify-content: flex-start; align-items: center !important; flex-wrap: nowrap !important; }
  }
  @media (hover: none) {
    .sec-product-detail .btn-num-product-up.hov-btn3:hover,
    .sec-product-detail .btn-num-product-down.hov-btn3:hover {
      background-color: transparent !important;
      border-color: transparent !important;
      color: #666 !important;
    }
    .sec-product-detail .btn-num-product-up.hov-btn3:hover i,
    .sec-product-detail .btn-num-product-down.hov-btn3:hover i { color: #666 !important; }
    .sec-product-detail .btn-num-product-up.hov-btn3:active,
    .sec-product-detail .btn-num-product-down.hov-btn3:active {
      background-color: #f2f2f2 !important;
      color: #333 !important;
    }
  }
</style>
@endpush
