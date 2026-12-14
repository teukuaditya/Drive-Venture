<!-- Modern Developer Admin Sidebar -->
<aside class="adm-modern-sidebar" id="adminSidebar" aria-label="Sidebar Navigation">

    <!-- Brand Header -->
    <a href="{{ route('admin.dashboard.index') }}" class="d-flex align-items-center gap-3 px-4 py-4 text-decoration-none">
        <div class="d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; border-radius: 14px;">
            <img src="{{ asset('images/drvn-logo.png') }}" alt="DRVN Logo" style="width: 100%; height: 100%; object-fit: contain;">
        </div>
        <div>
            <div class="font-clash" style="font-weight: 800; font-size: 1.2rem; letter-spacing: -0.03em; line-height: 1; color: #F8FAFC;">
                DRVN<span style="color: #818CF8;">.</span><span style="background: linear-gradient(135deg, #A5B4FC 0%, #6366F1 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">STORE</span>
            </div>
            <div class="font-mono-code" style="font-size: 0.62rem; font-weight: 600; letter-spacing: 0.18em; text-transform: uppercase; color: #64748B; margin-top: 4px;">
                {{ __('ui.admin_panel') }}
            </div>
        </div>
    </a>

    <!-- Navigation List -->
    <nav class="d-flex flex-column py-3 flex-grow-1 adm-nav-scroll" style="overflow-y: auto; scrollbar-width:none; -ms-overflow-style:none;">

        <!-- Section: Menu Utama -->
        <div class="adm-nav-heading">{{ __('ui.menu_main') }}</div>

        <a href="{{ route('admin.dashboard.index') }}" class="adm-nav-link {{ Request::is('admin/dashboard') ? 'active' : '' }}">
            <iconify-icon icon="lucide:layout-dashboard"></iconify-icon>
            <span>{{ __('ui.dashboard') }}</span>
        </a>

        <a href="{{ route('admin.categories.index') }}" class="adm-nav-link {{ Request::is('admin/categories*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:layers"></iconify-icon>
            <span>{{ __('ui.category') }}</span>
        </a>

        <a href="{{ route('admin.products.index') }}" class="adm-nav-link {{ Request::is('admin/products*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:package"></iconify-icon>
            <span>{{ __('ui.product') }}</span>
        </a>

        <a href="{{ route('admin.coupons.index') }}" class="adm-nav-link {{ Request::is('admin/coupons*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:ticket-percent"></iconify-icon>
            <span>{{ __('ui.coupon') }}</span>
        </a>

        <!-- Section: Transaksi -->
        <div class="adm-nav-heading mt-2">{{ __('ui.menu_transaction') }}</div>

        <a href="{{ route('admin.transactions.index') }}" class="adm-nav-link {{ Request::is('admin/transactions') || Request::is('admin/transactions/*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:receipt"></iconify-icon>
            <span>{{ __('ui.transaction') }}</span>
        </a>

        <!-- Section: Pengguna -->
        <div class="adm-nav-heading mt-2">{{ __('ui.menu_user') }}</div>

        <a href="{{ route('admin.users.index') }}" class="adm-nav-link {{ Request::is('admin/users*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:users"></iconify-icon>
            <span>{{ __('ui.user') }}</span>
        </a>

        <a href="{{ route('admin.carts.index') }}" class="adm-nav-link {{ Request::is('admin/carts*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:shopping-cart"></iconify-icon>
            <span>{{ __('ui.cart') }}</span>
        </a>

        <a href="{{ route('admin.reviews.index') }}" class="adm-nav-link {{ Request::is('admin/reviews*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:star"></iconify-icon>
            <span>{{ __('ui.reviews') }}</span>
        </a>

        <a href="{{ route('admin.chats.index') }}" class="adm-nav-link {{ Request::is('admin/chats*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:messages-square"></iconify-icon>
            <span>{{ __('ui.chat') }}</span>
        </a>

        <div class="adm-nav-heading mt-2">{{ __('ui.menu_system') }}</div>

        <a href="{{ route('admin.settings.index') }}" class="adm-nav-link {{ Request::is('admin/settings*') ? 'active' : '' }}">
            <iconify-icon icon="lucide:settings"></iconify-icon>
            <span>{{ __('ui.settings') }}</span>
        </a>

    </nav>

    <!-- Sidebar Info Widget -->
    <div class="p-3 mx-3 mb-3" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 1rem;">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="font-mono-code" style="font-size: 0.65rem; color: #64748B; font-weight: 600;">INFO</span>
            <span class="d-flex align-items-center gap-1 font-mono-code" style="font-size: 0.65rem; color: #10B981; font-weight: 600;">
                <span style="width:6px;height:6px;border-radius:50%;background:#10B981;display:inline-block;"></span>
                Online
            </span>
        </div>
        <div class="font-mono-code" id="admSidebarClock" style="font-size: 0.78rem; color: #E2E8F0; font-weight: 600; letter-spacing: 0.02em;">--:--</div>
        <div id="admSidebarDate" style="font-size: 0.68rem; color: #94A3B8; margin-top: 2px;">{{ __('ui.loading_date') }}</div>
    </div>
    <script>
    (function(){
        function pad(n){ return n < 10 ? '0'+n : n; }
        function update(){
            var now = new Date();
            var clock = document.getElementById('admSidebarClock');
            var dateEl = document.getElementById('admSidebarDate');
            if(clock) clock.textContent = pad(now.getHours()) + ':' + pad(now.getMinutes());
            if(dateEl) dateEl.textContent = now.toLocaleDateString('{{ app()->getLocale() === 'en' ? 'en-US' : 'id-ID' }}', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
        }
        update();
        setInterval(update, 30000);
    })();
    </script>

</aside>
<style>.adm-nav-scroll::-webkit-scrollbar{display:none;}</style>
