@php($variant = $variant ?? 'desktop')

@if($variant === 'mobile')
    <div class="nav-auth-mobile" style="display:flex;align-items:center;gap:6px;margin-left:auto;margin-right:8px;flex:0 0 auto;">
        <a href="{{ route('login') }}"
            class="flex-c-m stext-110 cl0 size-127 bg1 bor14 hov-btn5 p-lr-15 trans-04 pointer nav-auth-btn nav-auth-btn--primary"
            style="font-size: 12px; height: 30px; min-width:auto; padding:0 10px;">
            {{ __('ui.sign_in') }}
        </a>
        <a href="{{ route('register') }}"
            class="flex-c-m stext-110 size-127 tu-btn-outline bor14 p-lr-15 trans-04 pointer nav-auth-btn nav-auth-btn--secondary"
            style="font-size: 12px; height: 30px; min-width:auto; padding:0 10px;">
            {{ __('ui.register') }}
        </a>
    </div>
@else
    <a href="{{ route('login') }}"
        class="flex-c-m stext-110 cl0 size-127 bg1 ml-4 bor14 hov-btn5 p-lr-15 trans-04 pointer nav-auth-btn nav-auth-btn--primary"
        style="font-size: 14px; min-width: 10%; height: 30px">
        {{ __('ui.sign_in') }}
    </a>
    <a href="{{ route('register') }}"
        class="flex-c-m stext-110 size-127 tu-btn-outline ml-2 bor14 p-lr-15 trans-04 pointer nav-auth-btn nav-auth-btn--secondary"
        style="font-size: 14px; min-width: 10%; height: 30px">
        {{ __('ui.register') }}
    </a>
@endif
