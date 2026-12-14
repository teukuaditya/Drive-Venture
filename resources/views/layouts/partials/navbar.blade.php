<!-- Header -->
<header class="header-v4">
    <!-- Header desktop -->
    <div class="container-menu-desktop">

        <div class="wrap-menu-desktop how-shadow1">
            <nav class="limiter-menu-desktop container">

                <!-- Logo desktop -->
                <a href="{{ route('user.home') }}" class="logo">
                    <span style="font-size: 26px; font-weight: 800; color: #111827; letter-spacing: 1px; font-family: Poppins, sans-serif;">DRVN</span>
                </a>


                <!-- Menu desktop -->
                <div class="menu-desktop">
                    <ul class="main-menu">
                        <li class="{{ Route::currentRouteName() == 'user.home' ? 'active-menu' : '' }}">
                            <a href="{{ route('user.home') }}">{{ __('ui.home') }}</a>
                        </li>

                        <li class="{{ Route::currentRouteName() == 'user.products.index' ? 'active-menu' : '' }}">
                            <a href="{{ route('user.products.index') }}">{{ __('ui.product') }}</a>
                        </li>

                        <li class="nav-mega {{ Route::currentRouteName() == 'user.categories.index' ? 'active-menu' : '' }}" id="navMegaCategory">
                            <a href="{{ route('user.categories.index') }}" class="nav-mega__trigger" aria-haspopup="true" aria-expanded="false" aria-controls="megaMenuPanel">
                                {{ __('ui.category') }}
                                <i class="zmdi zmdi-chevron-down nav-mega__caret" aria-hidden="true"></i>
                            </a>

                            <div class="mega-menu" id="megaMenuPanel" role="menu" aria-label="Kategori produk">
                                <div class="mega-menu__inner">
                                    {{-- LEFT: categories --}}
                                    <div class="mega-menu__left" aria-label="Daftar kategori">
                                        <div class="mega-menu__left-head">{{ __('ui.category') }}</div>
                                        <ul class="mega-menu__catlist">
                                            @foreach ($categories as $category)
                                                @php
                                                    $catName = $category->category_name;
                                                    $catSlug = \Illuminate\Support\Str::slug($catName);
                                                    $menuProducts = $category->relationLoaded('menuProducts') ? $category->menuProducts : collect();
                                                    $icon = 'zmdi-label';
                                                    $lower = mb_strtolower($catName);
                                                    if (str_contains($lower, 'sepatu') || str_contains($lower, 'shoe') || str_contains($lower, 'sneaker')) $icon = 'zmdi-mall';
                                                    elseif (str_contains($lower, 'baju') || str_contains($lower, 'kaos') || str_contains($lower, 'shirt') || str_contains($lower, 'hoodie') || str_contains($lower, 'jaket')) $icon = 'zmdi-store';
                                                    elseif (str_contains($lower, 'tas') || str_contains($lower, 'bag')) $icon = 'zmdi-case';
                                                    elseif (str_contains($lower, 'aksesor') || str_contains($lower, 'accessor')) $icon = 'zmdi-watch';
                                                    elseif (str_contains($lower, 'celana') || str_contains($lower, 'jeans') || str_contains($lower, 'pant')) $icon = 'zmdi-male';
                                                    elseif (str_contains($lower, 'sport') || str_contains($lower, 'olahraga')) $icon = 'zmdi-run';
                                                @endphp
                                                <li>
                                                    <button type="button"
                                                        class="mega-menu__catitem {{ $loop->first ? 'is-active' : '' }}"
                                                        data-cat-id="{{ $category->id }}"
                                                        data-cat-name="{{ e($catName) }}"
                                                        data-cat-url="{{ route('user.products.index', ['category' => $catName]) }}">
                                                        <span class="mega-menu__catitem-icon {{ !empty($category->image) ? 'img-skel' : '' }}" @if(!empty($category->image)) style="border-radius:8px;overflow:hidden;" @endif>
                                                            @if(!empty($category->image))
                                                                <img src="{{ asset('storage/categories/' . $category->image) }}" alt="{{ $catName }}" class="mega-menu__catitem-img img-skel-target" loading="lazy" decoding="async">
                                                            @else
                                                                <i class="zmdi {{ $icon }}"></i>
                                                            @endif
                                                        </span>
                                                        <span class="mega-menu__catitem-name">{{ $catName }}</span>
                                                        <i class="zmdi zmdi-chevron-right mega-menu__catitem-arrow" aria-hidden="true"></i>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    {{-- MIDDLE: products list for active category --}}
                                    <div class="mega-menu__mid">
                                        @foreach ($categories as $category)
                                            @php
                                                $catName = $category->category_name;
                                                $menuProducts = $category->relationLoaded('menuProducts') ? $category->menuProducts : collect();
                                            @endphp
                                            <div class="mega-menu__panel {{ $loop->first ? 'is-active' : '' }}" data-cat-panel="{{ $category->id }}">
                                                <div class="mega-menu__mid-head">
                                                    <div>
                                                        <div class="mega-menu__mid-eyebrow">Kategori</div>
                                                        <h3 class="mega-menu__mid-title">{{ $catName }}</h3>
                                                    </div>
                                                    <a href="{{ route('user.products.index', ['category' => $catName]) }}" class="mega-menu__shopall">
                                                        {{ __('ui.view_all') }} {{ $catName }} <i class="zmdi zmdi-arrow-right"></i>
                                                    </a>
                                                </div>

                                                @if($menuProducts->count() > 0)
                                                    <div class="mega-menu__mid-label">Produk terbaru</div>
                                                    <ul class="mega-menu__prodlist">
                                                        @foreach($menuProducts->take(6) as $mp)
                                                            <li>
                                                                <a href="{{ route('user.products.show', $mp->id) }}" class="mega-menu__prodlink">
                                                                    <span class="mega-menu__prodlink-dot"></span>
                                                                    <span class="mega-menu__prodlink-name">{{ $mp->title }}</span>
                                                                </a>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <div class="mega-menu__empty">
                                                        <i class="zmdi zmdi-shopping-basket" style="font-size:28px;color:#C7C9D1;"></i>
                                                        <p>{{ __('ui.no_products_category') }}</p>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    {{-- RIGHT: visual product cards --}}
                                    <div class="mega-menu__right">
                                        <div class="mega-menu__right-head">PRODUK POPULER</div>
                                        @foreach ($categories as $category)
                                            @php
                                                $popularProducts = $category->relationLoaded('menuPopularProducts') ? $category->menuPopularProducts : ($category->relationLoaded('menuProducts') ? $category->menuProducts : collect());
                                            @endphp
                                            <div class="mega-menu__visual {{ $loop->first ? 'is-active' : '' }}" data-cat-visual="{{ $category->id }}">
                                                @if($popularProducts->count() > 0)
                                                    <div class="mega-menu__cards">
                                                        @foreach($popularProducts->take(4) as $mp)
                                                            @php
                                                                $img = is_array($mp->image) ? ($mp->image[0] ?? null) : $mp->image;
                                                                $imgUrl = $img ? asset('storage/products/' . $img) : asset('images/drvn-logo.png');
                                                            @endphp
                                                            <a href="{{ route('user.products.show', $mp->id) }}" class="mega-menu__card">
                                                                <div class="mega-menu__card-imgwrap img-skel">
                                                                    <img src="{{ $imgUrl }}" alt="{{ $mp->title }}" loading="lazy" decoding="async" class="mega-menu__card-img img-skel-target">
                                                                </div>
                                                                <div class="mega-menu__card-body">
                                                                    <div class="mega-menu__card-name">{{ $mp->title }}</div>
                                                                    <div class="mega-menu__card-price">Rp {{ number_format($mp->price, 0, ',', '.') }}</div>
                                                                </div>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="mega-menu__visual-empty">
                                                        <div class="mega-menu__visual-empty-box">
                                                            <i class="zmdi zmdi-collection-image-o"></i>
                                                            <span>Produk akan tampil di sini</span>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </li>

                        <li class="{{ request()->routeIs('user.about.*') ? 'active-menu' : '' }}">
                            <a href="{{ route('user.about.index') }}">{{ __('ui.about') }}</a>
                        </li>


                    </ul>
                </div>

                <!-- Icon header -->
                <div class="wrap-icon-header flex-w flex-r-m">
                    <form action="{{ route('locale.switch') }}" method="POST" data-no-loading="1" class="m-0 d-inline-flex align-items-center p-l-10 p-r-10">
                        @csrf
                        <input type="hidden" name="locale" value="{{ app()->getLocale() === 'id' ? 'en' : 'id' }}">
                        <button type="submit" class="cl2 hov-cl1 trans-04" style="background:none;border:1px solid #e5e7eb;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700;line-height:1;cursor:pointer;" title="{{ app()->getLocale() === 'id' ? 'Switch to English' : 'Ganti ke Bahasa Indonesia' }}" aria-label="Switch language">
                            {{ strtoupper(app()->getLocale() === 'id' ? 'EN' : 'ID') }}
                        </button>
                    </form>
                    <a href="{{ route('user.cart.index') }}">
                        <div class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart"
                            data-notify="{{ $cartCount }}">
                            <i
                                class="zmdi zmdi-shopping-cart {{ Route::currentRouteName() == 'user.cart.index' ? 'active-icon' : '' }}"></i>
                        </div>
                    </a>

                    <a href="{{ route('user.wishlist.index') }}"
                        class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti"
                        data-notify="{{ $wishlistCount }}">
                        <i class="zmdi {{ request()->routeIs('user.wishlist.*') ? 'zmdi-favorite' : 'zmdi-favorite-outline' }} {{ request()->routeIs('user.wishlist.*') ? 'active-icon' : '' }}"></i>
                    </a>

                    {{-- <!-- Garis Pemisah -->
                    <div class="line-separator"></div> --}}

                    @guest
                    <!-- Jika user belum login -->
                    <a href="{{ route('login') }}"
                        class="flex-c-m stext-110 cl0 size-127 bg1 ml-4 bor14 hov-btn5 p-lr-15 trans-04 pointer"
                        style="font-size: 14px; min-width: 10%; height: 30px">
                        {{ __('ui.sign_in') }}
                    </a>
                    <a href="{{ route('register') }}"
                        class="flex-c-m stext-110 size-127 tu-btn-outline ml-2 bor14 p-lr-15 trans-04 pointer"
                        style="font-size: 14px; min-width: 10%; height: 30px">
                        {{ __('ui.register') }}
                    </a>
                    @else
                    <!-- Dropdown User Info (mandiri — tidak bergantung data-toggle Bootstrap/modal) -->
                    <div class="tu-dd">
                        <a class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11" href="#" id="userDropdown"
                            role="button" data-tu-dropdown aria-haspopup="true" aria-expanded="false">
                            <i class="zmdi zmdi-account"></i>
                        </a>
                        <!-- Dropdown Menu -->
                        <div class="dropdown-menu dropdown-menu-right" id="userDropdownMenu"
                            aria-labelledby="userDropdown">
                            <h6 class="dropdown-header stext-110 cl2" style="font-weight: bold; font-size: 14px">
                                {{ Auth::user()->name }}<br>
                                <small class="stext-104 cl4" style="font-size: 12px">{{ Auth::user()->email }}</small>
                            </h6>
                            <a class="dropdown-item stext-104" href="{{ route('user.profile.edit') }}">
                                <i class="fas fa-user fa-fw m-r-10 mb-2"></i>
                                {{ __('ui.my_profile') }}
                            </a>
                            <a class="dropdown-item stext-104" href="{{ route('user.address.edit') }}">
                                <i class="fas fa-map-marker-alt fa-fw m-r-10 mb-2"></i>
                                My Address
                            </a>
                            <a class="dropdown-item stext-104" href="{{ route('user.order.index') }}">
                                <i class="fas fa-shopping-bag fa-fw m-r-10"></i>
                                Order History
                            </a>

                            <!-- Menambahkan link Admin jika pengguna adalah admin -->
                            @if(Auth::user()->role == 'admin')
                            <a class="dropdown-item stext-104" href="{{ route('admin.products.index') }}">
                                <i class="fas fa-user-cog fa-fw m-r-10 mt-2"></i>
                                {{ __('ui.admin_panel') }}
                            </a>
                            @endif

                            <div class="dropdown-divider"></div>
                            <!-- Sign Out: submit POST logout-form langsung (punya @csrf) -->
                            <a class="dropdown-item" href="{{ route('logout') }}"
                                onclick="event.preventDefault(); window.confirmLogout ? window.confirmLogout('logout-form') : document.getElementById('logout-form').submit();">
                                <i class="fas fa-sign-out-alt fa-fw mr-2 text-gray-400"></i>
                                {{ __('ui.logout') }}
                            </a>
                        </div>
                    </div>
                    @endguest
                    @auth
                        @php
                            $fullname = Auth::user()->name;
                            $firstName = explode(' ',($fullname))[0];
                        @endphp
                        <span class="nav-greeting ml-2">
                            Hi {{ $firstName }},
                        </span>
                    @endauth
                </div> <!-- /wrap-icon-header -->

            </nav> <!-- /limiter-menu-desktop -->
        </div> <!-- /wrap-menu-desktop -->
    </div> <!-- /container-menu-desktop -->

    <!-- Form logout POST (punya @csrf) — dipakai oleh item "Sign Out" di dropdown -->
    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
        @csrf
    </form>

    <script src="{{ asset('js/navbar.js') }}?v={{ filemtime(public_path('js/navbar.js')) }}"></script>
</header>