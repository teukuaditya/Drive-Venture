<!-- Header -->
<header class="header-v4">
    <!-- Header desktop -->
    <div class="container-menu-desktop">

        <div class="wrap-menu-desktop how-shadow1">
            <nav class="limiter-menu-desktop container">

                <!-- Logo desktop -->
                <a href="{{ route('user.home') }}" class="logo">
                    <img src="{{ asset('images/drvn-logo-navbar.png') }}" alt="DRVN" style="height: 42px; width: auto; display: block;">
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

                            <div class="mega-menu" id="megaMenuPanel" role="menu" aria-label="Product categories">
                                <div class="mega-menu__inner">
                                    {{-- LEFT: categories --}}
                                    <div class="mega-menu__left" aria-label="Category list">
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
                                                    <div class="mega-menu__mid-label">Latest products</div>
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
                                                            <span>Products will appear here</span>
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
                    @include('layouts.partials.navbar-auth-guest', ['variant' => 'desktop'])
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

<!-- ===================== MOBILE HEADER ===================== -->
<!-- Satu file dengan desktop header supaya tidak drift (guest/auth/menu). -->
<header>
    <!-- Header Mobile -->
    <div class="wrap-header-mobile">
        @guest
            <!-- Logo moblie -->
            <a href="{{ route('user.home') }}" class="logo-mobile">
                <img src="{{ asset('images/drvn-logo-navbar.png') }}" alt="DRVN" style="height: 34px; width: auto; display: block;">
            </a>

            <!-- Auth buttons (guest) -->
            @include('layouts.partials.navbar-auth-guest', ['variant' => 'mobile'])
        @else
            <a href="{{ route('user.home') }}" class="logo-mobile">
                <img src="{{ asset('images/drvn-logo-navbar.png') }}" alt="DRVN" style="height: 34px; width: auto; display: block;">
            </a>
            <!-- Icon header -->
            <div class="wrap-icon-header flex-w flex-r-m">

                <a href="{{ route('user.cart.index') }}">
                    <div class="icon-header-item cl2 hov-cl1 trans-04 p-l-11 p-r-11 icon-header-noti js-show-cart"
                        data-notify="{{ $cartCount }}">
                        <i class="zmdi zmdi-shopping-cart"></i>
                    </div>
                </a>

                <a href="{{ route('user.wishlist.index') }}" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-r-11 p-l-10 icon-header-noti"
                    data-notify="{{ $wishlistCount }}">
                    <i class="zmdi {{ request()->routeIs('user.wishlist.*') ? 'zmdi-favorite' : 'zmdi-favorite-outline' }}"></i>
                </a>
                <!-- Dropdown User Info -->
                <div class="tu-dd">
                    <a class="icon-header-item cl2 hov-cl1 trans-04 p-l-11 p-r-11" href="#" id="userDropdownM"
                        role="button" data-tu-dropdown aria-haspopup="true" aria-expanded="false">
                        <i class="zmdi zmdi-account"></i>
                    </a>
                    <!-- Dropdown Menu -->
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdownM">
                        <h6 class="dropdown-header stext-110 cl2" style="font-weight: bold; font-size: 14px">
                            {{ Auth::user()->name }}<br>
                            <small class="stext-104 cl4" style="font-size: 12px">{{ Auth::user()->email }}</small>
                        </h6>
                        <a class="dropdown-item stext-104" href="{{ route('user.profile.edit') }}">
                            <i class="fas fa-user fa-fw mr-2 mb-2"></i>
                            {{ __('ui.my_profile') }}
                        </a>
                        <a class="dropdown-item stext-104" href="{{ route('user.address.edit') }}">
                            <i class="fas fa-map-marker-alt fa-fw m-r-10 mb-2"></i>
                            {{ __('ui.my_address') }}
                        </a>
                        <a class="dropdown-item stext-104" href="{{ route('user.order.index') }}">
                            <i class="fas fa-shopping-bag fa-fw mr-2"></i>
                            {{ __('ui.order_history') }}
                        </a>
                        <!-- Menambahkan link Admin jika pengguna adalah admin -->
                        @if (Auth::user()->role == 'admin')
                            <a class="dropdown-item stext-104" href="{{ route('admin.products.index') }}">
                                <i class="fas fa-user-cog fa-fw m-r-10 mt-2"></i>
                                {{ __('ui.admin_panel') }}
                            </a>
                        @endif
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ route('logout') }}"
                            onclick="event.preventDefault();
       window.confirmLogout ? window.confirmLogout('logout-form-m') : document.getElementById('logout-form-m').submit();">
                            <i class="fas fa-sign-out-alt fa-fw mr-2 text-gray-400"></i>
                            {{ __('ui.logout') }}
                        </a>
                        <form id="logout-form-m" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </div>
                </div>
            </div>
            @endguest
            <!-- Button show menu -->
            <div class="btn-show-menu-mobile hamburger hamburger--squeeze">
                <span class="hamburger-box">
                    <span class="hamburger-inner"></span>
                </span>
            </div>
        </div>


    <!-- Menu Mobile -->
    <div class="menu-mobile">

        <ul class="main-menu-m">
            <li class="{{ Route::currentRouteName() == 'user.home' ? 'active-menu' : '' }}">
                <a href="{{ route('user.home') }}">{{ __('ui.home') }}</a>
            </li>

            <li class="{{ Route::currentRouteName() == 'user.products.index' ? 'active-menu' : '' }}">
                <a href="{{ route('user.products.index') }}">{{ __('ui.product') }}</a>
            </li>

            <li class="{{ Route::currentRouteName() == 'user.categories.index' ? 'active-menu' : '' }}">
                <a href="{{ route('user.categories.index') }}">{{ __('ui.category') }}</a>
            </li>

            <li class="{{ request()->routeIs('user.about.*') ? 'active-menu' : '' }}">
                <a href="{{ route('user.about.index') }}">{{ __('ui.about') }}</a>
            </li>
        </ul>
    </div>
</header>
