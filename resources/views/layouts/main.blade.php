<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Drive Venture</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#111827">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Drive Venture">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192.png') }}">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ !empty($company['favicon']) ? asset('storage/'.$company['favicon']) : asset('images/drvn-logo.png') }}" />

    <!-- Google Fonts: Poppins (global) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Vendor CSS -->
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    {{-- FA lokal (5 Free, satu-satunya) — CDN FA6-beta dihapus: kelas fa/fa4 + fas semuanya didukung --}}
    <link rel="stylesheet" href="{{ asset('libs/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/iconic/css/material-design-iconic-font.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/linearicons-v1.0.0/icon-font.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/animate/animate.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/css-hamburgers/hamburgers.min.css') }}">

    {{-- CSS plugin berat dimuat kondisional via @push('styles') di view terkait:
         select2 (checkout, detail produk), jquery-ui (address) --}}
    <link rel="stylesheet" href="{{ asset('vendor/slick/slick.css') }}">

    <!-- App CSS -->
    <link rel="stylesheet" href="{{ asset('css/util.css') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/mega-menu.css') }}?v={{ @filemtime(public_path('css/mega-menu.css')) ?: time() }}">

    <!-- Theme upgrade (design system global) -->
    <link rel="stylesheet" href="{{ asset('css/theme-upgrade.css') }}?v={{ filemtime(public_path('css/theme-upgrade.css')) }}">

    <!-- Navbar floating glassmorphism (mudah dicabut: hapus baris ini) -->
    <link rel="stylesheet" href="{{ asset('css/navbar-floating.css') }}?v={{ filemtime(public_path('css/navbar-floating.css')) }}">


    <!-- Slot CSS per-halaman (harus setelah style global agar bisa override) -->
    @stack('styles')

    {{-- Midtrans Snap tidak lagi dipuat global — hanya di page yang
         membutuhkan (checkout, order) via @push('scripts'). --}}
</head>

<body class="@yield('body-class')">

    <!-- Main Content -->
    <div id="content">
        {{-- Header --}}
        @unless(View::hasSection('hide-header'))
        @include('layouts.partials.navbar')
        @endunless

        <main>
            @yield('content')
        </main>

        {{-- Footer --}}
        @unless(View::hasSection('hide-footer'))
        @include('layouts.partials.footer')
        @endunless
    </div>
    <!-- End of Main Content -->

    <!--===============================================================================================-->
    <script src="{{ asset('vendor/jquery/jquery-3.2.1.min.js') }}"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
    </script>
    <!--===============================================================================================-->

    <!--===============================================================================================-->
    <script src="{{ asset('vendor/bootstrap/js/popper.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
    <!--===============================================================================================-->
    {{-- select2 pindah kondisional: @push('scripts') di checkout & detail produk --}}
    <!--===============================================================================================-->
    {{-- daterangepicker/moment, parallax100, MagnificPopup, perfect-scrollbar, sweetalert
        DIHAPUS — tidak ada satu view yang memakai plugin tersebut --}}
    {{-- slick & isotope pindah kondisional: hanya halaman yang benar2 memakainya
        (slick: detail produk; isotope: filter/search & halaman kategori) --}}
    <!--===============================================================================================-->
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/main.js') }}"></script>
    <script src="{{ asset('js/mega-menu.js') }}?v={{ @filemtime(public_path('js/mega-menu.js')) ?: time() }}"></script>
    <script>
        /* SweetAlert2 toast + confirm helpers */
        var _swalToast = (window.Swal ? Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            showCloseButton: true
        }) : null);

        window.tuToast = function (title, msg, icon) {
            var icons = { err: 'error', error: 'error', success: 'success', ok: 'success', warning: 'warning', warn: 'warning', info: 'info' };
            if (!icon && icons[msg]) { icon = icons[msg]; msg = ''; }
            icon = icons[icon] || icon || 'success';
            var text = [title, msg].filter(Boolean).join(' — ');
            if (_swalToast) {
                _swalToast.fire({ icon: icon, title: text });
                return;
            }
            var el = document.createElement('div');
            el.className = 'tu-toast tu-toast--' + icon;
            el.innerHTML = '<strong></strong><span></span>';
            el.children[0].textContent = title || '';
            el.children[1].textContent = msg || '';
            document.body.appendChild(el);
            setTimeout(function () {
                el.style.opacity = '0';
                setTimeout(function () { el.remove(); }, 350);
            }, 2600);
        };

        // Override native alert -> SweetAlert2
        window.alert = function (msg) {
            if (window.Swal) {
                Swal.fire({
                    text: String(msg == null ? '' : msg),
                    icon: 'info',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#111827'
                });
            }
        };

        function closeOpenMenus() {
            document.querySelectorAll('.tu-dd .dropdown-menu.show, .dropdown-menu.show').forEach(function (el) {
                el.classList.remove('show');
            });
            document.querySelectorAll('[data-tu-dropdown][aria-expanded="true"]').forEach(function (el) {
                el.setAttribute('aria-expanded', 'false');
            });
            // tutup panel mobile menu jika terbuka
            document.querySelectorAll('.menu-mobile.show-menu-mobile, .js-panel-cart.show-header-cart').forEach(function (el) {
                el.classList.remove('show-menu-mobile', 'show-header-cart');
            });
            // tutup chat widget jika terbuka
            document.querySelectorAll('.drvn-cw.is-open #drvnCwClose, .drvn-acw.is-open #drvnAcwClose').forEach(function (btn) {
                btn.click();
            });
        }
        window.closeOpenMenus = closeOpenMenus;
        document.addEventListener('DOMContentLoaded', function () {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                var _swalFire = window.Swal.fire.bind(window.Swal);
                window.Swal.fire = function () {
                    var opts = arguments[0];
                    var isToast = opts && typeof opts === 'object' && opts.toast;
                    if (!isToast) closeOpenMenus();
                    return _swalFire.apply(this, arguments);
                };
            }
        });

        window.swalConfirm = function (opts) {
            opts = opts || {};
            closeOpenMenus();
            if (!window.Swal) return Promise.resolve(confirm(opts.text || 'Yakin?'));
            return Swal.fire({
                title: opts.title || 'Konfirmasi',
                text: opts.text || '',
                icon: opts.icon || 'warning',
                showCancelButton: true,
                confirmButtonText: opts.confirmText || 'Ya, lanjutkan',
                cancelButtonText: opts.cancelText || 'Cancel',
                reverseButtons: true,
                focusCancel: true,
                buttonsStyling: false,
                customClass: {
                    popup: 'rounded-4',
                    confirmButton: 'btn btn-dark px-4 py-2 mx-1',
                    cancelButton: 'btn btn-outline-secondary px-4 py-2 mx-1'
                }
            }).then(function (r) { return r.isConfirmed; });
        };

        window.confirmLogout = function (formId) {
            var id = formId || 'logout-form';
            var form = document.getElementById(id);
            if (!form) return;
            // tutup dropdown/profile menu yang masih terbuka agar tidak menumpuk with modal
            document.querySelectorAll('.tu-dd .dropdown-menu.show, .dropdown-menu.show').forEach(function (el) {
                el.classList.remove('show');
            });
            document.querySelectorAll('[data-tu-dropdown][aria-expanded="true"]').forEach(function (el) {
                el.setAttribute('aria-expanded', 'false');
            });
            window.swalConfirm({
                title: 'Sign Out',
                text: 'Apakah kamu yakin ingin keluar dari akun ini?',
                icon: 'question',
                confirmText: 'Ya, keluar',
                cancelText: 'Cancel'
            }).then(function (ok) {
                if (ok) form.submit();
            });
        };

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.dataset || !form.dataset.confirm) return;
            if (form.dataset.confirmed === '1') { form.dataset.confirmed = '0'; return; }
            e.preventDefault();
            window.swalConfirm({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                text: form.dataset.confirm,
                icon: 'warning',
                confirmText: form.dataset.confirmBtn || 'Ya, hapus'
            }).then(function (ok) {
                if (ok) { form.dataset.confirmed = '1'; form.submit(); }
            });
        });

        $('.js-addwish-b2, .js-addwish-detail').on('click', function (e) {
            e.preventDefault();
        });

        $('.js-addwish-b2').each(function () {
            var nameProduct = $(this).parent().parent().find('.js-name-b2').html();
            $(this).on('click', function () {
                window.tuToast(nameProduct, "is added to wishlist !");
                $(this).addClass('js-addedwish-b2');
                $(this).off('click');
            });
        });

        $('.js-addwish-detail').each(function () {
            var nameProduct = $(this).parent().parent().parent().find('.js-name-detail').html();
            $(this).on('click', function () {
                window.tuToast(nameProduct, "is added to wishlist !");
                $(this).addClass('js-addedwish-detail');
                $(this).off('click');
            });
        });
    </script>
    <script src="{{ asset('js/image-skeleton.js') }}?v={{ filemtime(public_path('js/image-skeleton.js')) }}" defer></script>
    {{-- JS/CSS per-halaman dimuat lewat slot ini --}}
    @stack('scripts')

    @unless(request()->routeIs('user.chat.*', 'login', 'register', 'password.*'))
        @if(auth()->check() && auth()->user()->role === 'admin')
            @include('layouts.partials.chat-widget-admin')
        @else
            @include('layouts.partials.chat-widget')
        @endif
    @endunless

    @auth
    <style>
    .wa-popups{position:fixed;top:20px;right:20px;z-index:12000;display:flex;flex-direction:column;gap:10px;width:min(360px,calc(100vw - 24px));}
    .wa-popup{background:#fff;border:1px solid #e5e7eb;border-left:4px solid #25D366;border-radius:14px;box-shadow:0 12px 30px rgba(15,23,42,.18);padding:14px 14px 12px;cursor:pointer;animation:waPop .2s ease-out;}
    .wa-popup__head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px;}
    .wa-popup__title{font-size:13px;font-weight:700;color:#111827;line-height:1.3;}
    .wa-popup__time{font-size:11px;color:#6b7280;white-space:nowrap;}
    .wa-popup__msg{font-size:13px;color:#374151;line-height:1.45;word-break:break-word;white-space:pre-line;}
    .wa-popup__close{border:none;background:transparent;color:#9ca3af;font-size:18px;line-height:1;padding:0 0 0 8px;cursor:pointer;}
    @keyframes waPop{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}
    @media (max-width:575.98px){.wa-popups{left:12px;right:12px;top:12px;width:auto;}}
    </style>
    <div class="wa-popups" id="waPopups"></div>
    <script>
    (function(){
        var url = @json(route('user.notifications.popup'));
        var box = document.getElementById('waPopups');
        if(!box) return;
        function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});}
        function show(n){
            var el = document.createElement('div');
            el.className = 'wa-popup';
            el.innerHTML = '<div class="wa-popup__head"><div class="wa-popup__title">'+esc(n.title||'Notifikasi')+'</div><div style="display:flex;align-items:center;"><span class="wa-popup__time">'+esc(n.time||'')+'</span><button type="button" class="wa-popup__close" aria-label="Close">&times;</button></div></div>'
                + '<div class="wa-popup__msg">'+esc(n.message||'')+'</div>';
            el.addEventListener('click', function(e){
                if(e.target.closest('.wa-popup__close')){ el.remove(); return; }
                if(n.url) window.location.href = n.url;
            });
            box.appendChild(el);
            setTimeout(function(){ if(el.parentNode) el.remove(); }, 7000);
        }
        function poll(){
            fetch(url, {headers:{'Accept':'application/json'}})
                .then(function(r){return r.json();})
                .then(function(d){ (d.notifications||[]).slice().reverse().forEach(show); })
                .catch(function(){});
        }
        setInterval(poll, 5000);
        setTimeout(poll, 1500);
    })();
    </script>
    @endauth

    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }
    </script>

</body>

</html>