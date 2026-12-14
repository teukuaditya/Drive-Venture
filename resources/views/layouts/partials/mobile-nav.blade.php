<!-- Header -->
<header>
    <!-- Header Mobile -->
    <div class="wrap-header-mobile">
        @guest
            <!-- Logo moblie -->
            <a href="{{ route('user.home') }}" class="logo-mobile">
                <span style="font-size: 22px; font-weight: 800; color: #111827; letter-spacing: 1px; font-family: Poppins, sans-serif;">DRVN</span>
            </a>
            <!-- Jika user belum login -->
            <a href="{{ route('login') }}"
                class="flex-c-m stext-110 cl0 size-127 bg1 ml-2 mr-2 bor14 hov-btn5 p-lr-15 trans-04 pointer"
                style="font-size: 14px">
                {{ __('ui.sign_in') }}
            </a>
            {{-- <a href="{{ route('register') }}"
                class="flex-c-m stext-110 cl0 size-127 bg3 ml-2 bor14 hov-btn4 p-lr-15 trans-04 pointer"
                style="font-size: 14px">
                Register
            </a> --}}
        @else
            <a href="{{ route('user.home') }}" class="logo-mobile">
                <span style="font-size: 22px; font-weight: 800; color: #111827; letter-spacing: 1px; font-family: Poppins, sans-serif;">DRVN</span>
            </a>
            <!-- Icon header -->
            <div class="wrap-icon-header flex-w flex-r-m">
                <a href="{{ route('user.products.index') }}" class="icon-header-item cl2 hov-cl1 trans-04 p-r-11" aria-label="{{ __('ui.search_products') }}">
                    <i class="zmdi zmdi-search"></i>
                </a>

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

            <li class="mobile-mega {{ Route::currentRouteName() == 'user.categories.index' ? 'active-menu' : '' }}">
                <a href="#" class="mobile-mega__toggle" aria-expanded="false">
                    {{ __('ui.category') }}
                    <span class="mobile-mega__caret"><i class="zmdi zmdi-chevron-down"></i></span>
                </a>
                <ul class="sub-menu mobile-mega__list">
                    @foreach ($categories as $category)
                        @php
                            $menuProducts = $category->relationLoaded('menuProducts') ? $category->menuProducts : collect();
                        @endphp
                        <li class="mobile-mega__cat">
                            <button type="button" class="mobile-mega__cat-toggle" aria-expanded="false">
                                <span>{{ $category->category_name }}</span>
                                <i class="zmdi zmdi-chevron-down"></i>
                            </button>
                            <div class="mobile-mega__products">
                                <a href="{{ route('user.products.index', ['category' => $category->category_name]) }}" class="mobile-mega__all">{{ __('ui.view_all') }} {{ $category->category_name }}</a>
                                @forelse($menuProducts->take(6) as $mp)
                                    <a href="{{ route('user.products.show', $mp->id) }}" class="mobile-mega__product">{{ $mp->title }}</a>
                                @empty
                                    <span class="mobile-mega__empty">{{ app()->getLocale()==='en' ? 'No products yet.' : 'Belum ada produk.' }}</span>
                                @endforelse
                            </div>
                        </li>
                    @endforeach
                </ul>
            </li>

            <li class="{{ request()->routeIs('user.about.*') ? 'active-menu' : '' }}">
                <a href="{{ route('user.about.index') }}">{{ __('ui.about') }}</a>
            </li>
            <li>
                <form action="{{ route('locale.switch') }}" method="POST" data-no-loading="1" class="m-0" style="padding: 10px 20px;">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'id' ? 'en' : 'id' }}">
                    <button type="submit" style="background:none;border:1px solid #e5e7eb;border-radius:999px;padding:6px 14px;font-size:13px;font-weight:700;cursor:pointer;">
                        {{ app()->getLocale() === 'id' ? 'EN' : 'ID' }} · {{ __('ui.language') }}
                    </button>
                </form>
            </li>
        </ul>
    </div>
</header>
