@extends('layouts.main')

@section('content')
<section class="bg0 p-b-60 account-page">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-4 mb-4 mb-lg-0">
                @include('layouts.partials.user-nav')
            </div>

            <div class="col-lg-8 col-md-8">
                <div class="account-card chat-card" id="chatCard" data-chat-theme="dark">
                    <div class="account-card__header chat-card__header">
                        <div class="chat-card__heading">
                            <span class="account-card__eyebrow chat-card__eyebrow">Support</span>
                            <h2 class="account-card__title chat-card__title">Customer Support</h2>
                            <p class="chat-card__desc">Tanya produk, pesanan, or kirim gambar ke admin.</p>
                        </div>
                        <div class="chat-card__status-wrap">
                            <span class="chat-status"><span class="chat-status__dot"></span>Online</span>
                        </div>
                    </div>

                    <div class="chat-messages" id="chatMessages">
                        @php $lastDate = null; @endphp
                        @forelse($messages as $m)
                            @php
                                $dateKey = $m->created_at?->format('Y-m-d');
                                $dateLabel = null;
                                if ($dateKey && $dateKey !== $lastDate) {
                                    $d = $m->created_at->copy()->startOfDay();
                                    $today = now()->startOfDay();
                                    if ($d->equalTo($today)) $dateLabel = 'Hari ini';
                                    elseif ($d->equalTo($today->copy()->subDay())) $dateLabel = 'Kemarin';
                                    else $dateLabel = $d->translatedFormat('d F Y');
                                    $lastDate = $dateKey;
                                }
                            @endphp
                            @if($dateLabel)
                                <div class="chat-date" data-date="{{ $dateKey }}"><span>{{ $dateLabel }}</span></div>
                            @endif
                            <div class="chat-msg {{ $m->is_admin ? 'is-admin' : 'is-me' }}" data-id="{{ $m->id }}" data-date="{{ $dateKey }}" data-created-at="{{ $m->created_at?->toIso8601String() }}">
                                <div class="chat-msg__bubble {{ $m->image_path && !$m->body && !$m->product ? 'is-image-only' : ($m->image_path ? 'has-image' : '') }}">
                                    @if($m->product)
                                        <x-chat.product-card :product="$m->product" />
                                    @endif
                                    @if($m->image_path)
                                        <a href="{{ $m->image_url }}" target="_blank" class="chat-msg__image-link">
                                            <img src="{{ $m->image_url }}" alt="Image" class="chat-msg__image">
                                        </a>
                                    @endif
                                    @if($m->body)
                                        <div class="chat-msg__text">{!! nl2br(e($m->body)) !!}</div>
                                    @endif
                                    @php
                                        $isMineMsg = !$m->is_admin;
                                        $isReadMsg = $isMineMsg && $conversation->admin_last_read_at && $m->created_at && $m->created_at->lte($conversation->admin_last_read_at);
                                    @endphp
                                    <div class="chat-msg__meta">
                                        {{ $m->is_admin ? 'Admin' : 'Anda' }} · {{ $m->created_at?->format('H:i') }}
                                        @if($isMineMsg)
                                            <span class="chat-ticks {{ $isReadMsg ? 'is-read' : '' }}" aria-label="{{ $isReadMsg ? 'Dibaca' : 'Terkirim' }}"><svg width="16" height="11" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="chat-empty" id="chatEmpty">
                                <i class="fas fa-comments"></i>
                                <p>{{ __('ui.no_messages') }}</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="chat-compose">
                        <div id="chatPreviewWrap" class="chat-preview" style="display:none;">
                            <img id="chatPreviewImg" src="" alt="Preview lampiran">
                            <div class="chat-preview__meta">
                                <span class="chat-preview__name" id="chatPreviewName">Gambar dipilih</span>
                                <span class="chat-preview__hint">Siap dikirim</span>
                            </div>
                            <button type="button" id="chatRemoveImage" class="chat-preview__remove" aria-label="Remove gambar">&times;</button>
                        </div>
                        <form id="chatForm" enctype="multipart/form-data" autocomplete="off">
                            @csrf
                            <input type="hidden" name="product_id" id="chatProductId" value="{{ !empty($askProduct) ? $askProduct->id : '' }}">
                            <input type="hidden" name="size" id="chatProductSize" value="{{ !empty($askSize) ? $askSize : '' }}">
                            <div class="chat-compose__row">
                                @if(!empty($askProduct))
                                    @php
                                        $askImg = is_array($askProduct->image) ? ($askProduct->image[0] ?? '') : $askProduct->image;
                                        $askUrl = route('user.products.show', $askProduct->id);
                                        $askPrefill = "Halo Admin, saya ingin bertanya tentang produk ini:\n" . $askProduct->title . (!empty($askSize) ? "\nUkuran: " . $askSize : "") . "\n" . $askUrl;
                                    @endphp
                                    <div class="chat-ask-product" id="chatAskProduct">
                                        <div class="chat-ask-product__card">
                                            <a href="{{ $askUrl }}" class="chat-ask-product__link" target="_blank">
                                                <div class="img-skel" style="width:56px;height:56px;border-radius:8px;overflow:hidden;flex-shrink:0;">
                                                    <img src="{{ $askImg ? asset('storage/products/' . $askImg) : asset('images/drvn-logo.png') }}" alt="{{ $askProduct->title }}" class="chat-ask-product__img img-skel-target" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                                                </div>
                                                <div class="chat-ask-product__body">
                                                    <div class="chat-ask-product__label"><i class="fas fa-tag"></i> Ask About Product</div>
                                                    <div class="chat-ask-product__title">{{ $askProduct->title }}</div>
                                                    <div class="chat-ask-product__price">Rp {{ number_format($askProduct->price, 0, ',', '.') }}</div>
                                                </div>
                                            </a>
                                            <button type="button" class="chat-ask-product__close" id="chatAskProductClose" aria-label="Remove">&times;</button>
                                        </div>
                                    </div>
                                @endif
                                <label for="chatImage" class="chat-compose__attach" title="Choose image" aria-label="Choose image" tabindex="0">
                                    <i class="fas fa-image"></i>
                                </label>
                            <input type="file" id="chatImage" accept="image/*" style="display:none;">
                            <button type="button" id="chatCameraBtn" class="chat-compose__attach" title="Ambil dari kamera" aria-label="Ambil dari kamera">
                                <i class="fas fa-camera"></i>
                            </button>
                            <input type="file" id="chatCamera" accept="image/*" capture="environment" style="display:none;">
                                <textarea id="chatBody" name="body" class="chat-compose__input" rows="1" placeholder="{{ __('ui.write_message') }}" maxlength="2000">{{ !empty($askPrefill) ? $askPrefill : '' }}</textarea>
                                <button type="submit" class="chat-compose__send" id="chatSendBtn">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </form>
                        <div id="webcamModal" class="webcam-modal" style="display:none;">
                            <div class="webcam-modal__dialog">
                                <div class="webcam-modal__head">
                                    <strong>Ambil Foto</strong>
                                    <button type="button" id="webcamClose" class="webcam-modal__close">&times;</button>
                                </div>
                                <div class="webcam-modal__body">
                                    <video id="webcamVideo" autoplay playsinline muted></video>
                                    <canvas id="webcamCanvas" style="display:none;"></canvas>
                                </div>
                                <div class="webcam-modal__foot">
                                    <button type="button" id="webcamCancel" class="webcam-btn webcam-btn--ghost">{{ __("ui.cancel") }}</button>
                                    <button type="button" id="webcamCapture" class="webcam-btn webcam-btn--primary"><i class="fas fa-camera"></i> Ambil Foto</button>
                                </div>
                            </div>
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
.chat-card { overflow: hidden; display:flex; flex-direction:column; }
.chat-card__header { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; }
.chat-card__desc { display:none; }
.chat-card__status-wrap { display:flex; align-items:center; gap:10px; flex-shrink:0; }
.chat-status { display:inline-flex; align-items:center; gap:8px; font-size:12px; font-weight:600; color:#166534; background:#DCFCE7; padding:7px 12px; border-radius:999px; white-space:nowrap; }
.chat-card__header { align-items:center !important; gap:12px; padding:16px 20px !important; }
.chat-card__eyebrow { display:none !important; }
.chat-card__title { margin:0 !important; font-size:20px !important; line-height:1.2; }
@media (max-width: 767.98px) {
  .chat-card__header { gap:10px; padding:14px 16px !important; }
  .chat-card__title { font-size:18px !important; }
  .chat-status { padding:5px 10px; font-size:11px; }
}
.chat-status__dot { width:8px; height:8px; border-radius:50%; background:#22C55E; box-shadow:0 0 0 4px rgba(34,197,94,.15); }
.chat-theme-toggle{border:1px solid #E5E7EB;background:#fff;color:#111827;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:6px;cursor:pointer;}
.chat-theme-toggle:hover{background:#F3F4F6;}
.chat-messages { flex:1 1 auto; height: clamp(380px, 48vh, 520px); min-height: 380px; max-height: calc(100svh - 260px); overflow-y: auto; padding: 24px; background-color:#efeae2; background-image:url("{{ asset('images/chat-doodle-light.svg') }}?v={{ file_exists(public_path('images/chat-doodle-light.svg')) ? filemtime(public_path('images/chat-doodle-light.svg')) : time() }}"); background-repeat:repeat; background-size: 600px 600px; scrollbar-width:none; -ms-overflow-style:none; }
.chat-messages::-webkit-scrollbar { display:none; }
.chat-date { display:flex; justify-content:center; margin:8px 0 14px; position:relative; }
.chat-date span { background:rgba(255,255,255,.9); color:#54656f; font-size:11px; font-weight:600; padding:5px 12px; border-radius:999px; box-shadow:0 1px 2px rgba(0,0,0,.08); }
 .chat-card[data-chat-theme="dark"] .chat-messages{background-color:#0b141a;background-image:url("{{ asset('images/chat-doodle.svg') }}?v={{ file_exists(public_path('images/chat-doodle.svg')) ? filemtime(public_path('images/chat-doodle.svg')) : time() }}");background-repeat:repeat;background-size:600px 600px;}
.chat-card[data-chat-theme="dark"] .chat-card__header{background:#111827;border-bottom-color:#1f2937;}
.chat-card[data-chat-theme="dark"] .account-card__eyebrow{color:#9CA3AF;}
.chat-card[data-chat-theme="dark"] .account-card__title{color:#F9FAFB;}
.chat-card[data-chat-theme="dark"] .chat-card__header p{color:#9CA3AF !important;}
.chat-card[data-chat-theme="dark"] .chat-status{background:rgba(34,197,94,.15);color:#86efac;}
.chat-card[data-chat-theme="dark"] .chat-theme-toggle{background:#1f2937;color:#F9FAFB;border-color:#374151;}
.chat-card[data-chat-theme="dark"] .chat-theme-toggle:hover{background:#374151;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-msg__bubble{background:#202c33;color:#e9edef;border-color:#202c33;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble{background:#005c4b;color:#e9edef;}
.chat-card[data-chat-theme="dark"] .chat-date span{background:rgba(32,44,51,.92);color:#d1d7db;}
.chat-card[data-chat-theme="dark"] .chat-compose{background:#111827;border-top-color:#1f2937;}
.chat-card[data-chat-theme="dark"] .chat-compose__input{background:#202c33 !important;color:#e9edef !important;-webkit-text-fill-color:#e9edef !important;caret-color:#e9edef;border-color:#374151 !important;}
.chat-card[data-chat-theme="dark"] .chat-compose__input::placeholder{color:#8696a0 !important;-webkit-text-fill-color:#8696a0 !important;}
.chat-card[data-chat-theme="dark"] .chat-compose__attach{background:#202c33;color:#e9edef;transition:background .2s ease,color .2s ease,transform .15s ease;}
.chat-card[data-chat-theme="dark"] .chat-compose__attach:hover,.chat-card[data-chat-theme="dark"] .chat-compose__attach:focus-visible{background:#2a3942;color:#00a884;transform:translateY(-1px);}
.chat-card[data-chat-theme="dark"] .chat-compose__attach:active{transform:translateY(0);}
.chat-card[data-chat-theme="dark"] .chat-compose__send{background:#00a884;color:#111b21;}
.chat-card[data-chat-theme="dark"] .chat-empty{color:#8696a0;}
.chat-card[data-chat-theme="dark"] .chat-empty i{color:#374151;}
.chat-card[data-chat-theme="dark"] .chat-msg__meta{color:#8696a0;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__meta{color:#86bbaf;}
.chat-msg { display:flex; margin-bottom:14px; }
.chat-msg.is-me { justify-content:flex-end; }
.chat-msg.is-admin { justify-content:flex-start; }
.chat-msg__bubble { max-width: min(78%, 560px); padding:12px 14px; border-radius:18px; box-shadow:0 2px 8px rgba(15,23,42,.04); }
.chat-msg.is-me .chat-msg__bubble { background:#111827; color:#fff; border-bottom-right-radius:6px; }
.chat-msg.is-admin .chat-msg__bubble { background:#fff; color:#111827; border:1px solid #E5E7EB; border-bottom-left-radius:6px; }
.chat-msg__text { font-size:13px; line-height:1.55; word-break:break-word; white-space:pre-wrap; }
.chat-msg__meta { margin-top:6px; font-size:10px; color:#667781; display:flex; align-items:center; gap:4px; justify-content:flex-start; }
.chat-msg.is-me .chat-msg__meta { justify-content:flex-end; }
.chat-ticks{display:inline-flex;vertical-align:middle;margin-left:4px;color:#8696a0;opacity:.9;}
.chat-ticks.is-read{color:#53bdeb;opacity:1;}
.chat-msg__image-link { display:block; margin-bottom:8px; overflow:hidden; border-radius:12px; }
.chat-msg__image { max-width:100%; max-height:260px; border-radius:12px; display:block; object-fit:cover; transition:transform .2s ease, filter .2s ease; }
.chat-msg__image-link:hover .chat-msg__image { transform:scale(1.02); filter:brightness(1.03); }
.chat-msg__bubble.is-image-only,
.chat-msg.is-me .chat-msg__bubble.is-image-only,
.chat-msg.is-admin .chat-msg__bubble.is-image-only,
.chat-card[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.is-image-only,
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-msg__bubble.is-image-only{background:transparent !important;border:none !important;box-shadow:none !important;padding:4px 0;}
.chat-msg__bubble.is-image-only .chat-msg__image-link{margin-bottom:4px;}
.chat-msg__bubble.is-image-only .chat-msg__image{max-height:320px;border-radius:14px;}
.chat-msg__bubble.is-image-only .chat-msg__meta{padding:2px 4px 0;}
.chat-card[data-chat-theme="dark"] .chat-msg__bubble.is-image-only .chat-msg__meta{color:#d1d7db;}
/* image + text: background only under text/meta */
.chat-msg__bubble.has-image{border:none !important;box-shadow:none !important;padding:0;overflow:hidden;border-radius:14px;}
.chat-msg__bubble.has-image .chat-msg__image-link{margin-bottom:0;display:block;background:transparent !important;border-radius:0;}
.chat-msg__bubble.has-image .chat-msg__image{width:100%;max-height:320px;border-radius:0;display:block;}
.chat-msg__bubble.has-image .chat-msg__text{padding:6px 10px 1px;margin:0;font-size:13px;line-height:1.4;background:transparent !important;border:none !important;}
.chat-msg__bubble.has-image .chat-msg__meta{padding:0 10px 6px;margin-top:0;font-size:10px;line-height:1.2;background:transparent !important;border:none !important;}
.chat-msg.is-admin .chat-msg__bubble.has-image{background:#fff !important;border:1px solid #E5E7EB !important;}
.chat-msg.is-admin .chat-msg__bubble.has-image .chat-msg__text{color:#111827;}
.chat-msg.is-admin .chat-msg__bubble.has-image .chat-msg__meta{color:#667781;}
.chat-msg.is-me .chat-msg__bubble.has-image{background:#111827 !important;}
.chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__text{color:#fff;}
.chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__meta{color:rgba(255,255,255,.65);}
.chat-card[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.has-image{background:#005c4b !important;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__text{color:#e9edef;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__meta{color:#86bbaf;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-msg__bubble.has-image{background:#202c33 !important;border-color:#202c33 !important;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-msg__bubble.has-image .chat-msg__text{color:#e9edef;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-msg__bubble.has-image .chat-msg__meta{color:#8696a0;}
.chat-product{display:flex;gap:10px;padding:10px;border-radius:12px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);text-decoration:none;color:inherit;margin-bottom:8px;}
.chat-msg.is-admin .chat-product{background:#f8fafc;border-color:#e5e7eb;color:#111827;}
.chat-product__img{width:64px;height:64px;border-radius:10px;object-fit:cover;background:#e5e7eb;flex:0 0 64px;}
.chat-product__body{min-width:0;flex:1;}
.chat-product__label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#a5b4fc;margin-bottom:2px;}
.chat-msg.is-admin .chat-product__label{color:#6366f1;}
.chat-product__title{font-size:13px;font-weight:600;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.chat-product__price{font-size:12px;margin-top:4px;opacity:.9;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-product{background:#111827;border-color:#374151;color:#e9edef;}
.chat-card[data-chat-theme="dark"] .chat-msg.is-admin .chat-product__label{color:#a5b4fc;}
.chat-empty { height:100%; min-height:240px; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#9CA3AF; text-align:center; }
.chat-empty i { font-size:38px; margin-bottom:12px; color:#CBD5E1; }
.chat-empty p { margin:0; font-size:14px; }
.chat-compose { padding:20px 24px; border-top:1px solid #EEF2F7; background:#fff; position:relative; }
.chat-compose__row { display:flex; align-items:flex-end; gap:10px; position:relative; }
.chat-compose__attach { width:44px; height:44px; border-radius:12px; background:#F3F4F6; color:#374151; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; margin:0; flex:0 0 44px; border:none; transition:background .2s ease,color .2s ease,transform .15s ease; }
.chat-compose__attach:hover { background:#E5E7EB; color:#111827; transform:translateY(-1px); }
.chat-compose__attach:active { transform:translateY(0); }
.webcam-modal{position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:12000;display:flex;align-items:center;justify-content:center;padding:16px;}
.webcam-modal__dialog{width:min(100%,560px);background:#111827;color:#e5e7eb;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.45);}
.webcam-modal__head{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #1f2937;}
.webcam-modal__close{background:none;border:none;color:#9ca3af;font-size:24px;line-height:1;cursor:pointer;}
.webcam-modal__body{padding:12px;background:#000;}
.webcam-modal__body video{width:100%;max-height:60vh;border-radius:10px;background:#000;display:block;}
.webcam-modal__foot{display:flex;justify-content:flex-end;gap:10px;padding:14px 16px;border-top:1px solid #1f2937;}
.webcam-btn{border-radius:10px;padding:10px 14px;font-size:13px;font-weight:600;border:1px solid transparent;cursor:pointer;}
.webcam-btn--ghost{background:#1f2937;color:#e5e7eb;border-color:#374151;}
.webcam-btn--primary{background:#00a884;color:#111b21;}
.chat-compose__input { flex:1; min-height:44px; max-height:140px; resize:none; border:1px solid #DDE5F0; border-radius:14px; padding:11px 14px; font-size:14px; outline:none; overflow-y:auto; scrollbar-width:none; -ms-overflow-style:none; }
.chat-compose__input::-webkit-scrollbar { display:none; }
.chat-compose__input:focus { border-color:#111827; box-shadow:0 0 0 3px rgba(17,24,39,.08); }
.chat-compose__send { width:44px; height:44px; border:none; border-radius:12px; background:#111827; color:#fff; display:inline-flex; align-items:center; justify-content:center; flex:0 0 44px; }
.chat-compose__send:disabled { opacity:.6; cursor:not-allowed; }
.chat-compose__attach:focus-visible, .chat-compose__send:focus-visible, .chat-compose__input:focus-visible, .chat-ask-product__close:focus-visible { outline:2px solid #6366F1; outline-offset:2px; }
.chat-preview { position:relative; display:inline-flex; align-items:center; gap:10px; margin-bottom:12px; padding:8px 36px 8px 8px; border:1px solid #E5E7EB; border-radius:12px; background:#F8FAFC; max-width:100%; }
.chat-preview img { width:64px; height:64px; object-fit:cover; border-radius:10px; border:1px solid #E5E7EB; flex:0 0 64px; }
.chat-preview__meta { min-width:0; }
.chat-preview__name { display:block; font-size:13px; font-weight:600; color:#111827; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:220px; }
.chat-preview__hint { display:block; font-size:12px; color:#6B7280; margin-top:2px; }
.chat-preview__remove { position:absolute; top:6px; right:6px; width:24px; height:24px; border:none; border-radius:50%; background:#111827; color:#fff; font-size:16px; line-height:1; cursor:pointer; }
.chat-card[data-chat-theme="dark"] .chat-preview { background:#202c33; border-color:#374151; }
.chat-card[data-chat-theme="dark"] .chat-preview__name { color:#e9edef; }
.chat-card[data-chat-theme="dark"] .chat-preview__hint { color:#8696a0; }
.chat-card[data-chat-theme="dark"] .chat-preview img { border-color:#374151; }
.chat-ask-product{display:block;padding:8px 10px;border:1px solid #DDE5F0;border-bottom:none;border-radius:14px 14px 0 0;background:#F8FAFC;position:absolute;left:108px;right:54px;bottom:calc(100% - 1px);margin:0;z-index:5;box-shadow:0 -4px 16px rgba(15,23,42,.04);}
.chat-ask-product__card{position:relative;background:#fff;border:1px solid #E5E7EB;border-radius:10px;}
.chat-ask-product__link{display:flex;gap:10px;align-items:center;min-width:0;text-decoration:none;color:inherit;padding:8px 36px 8px 8px;border-radius:10px;}
.chat-ask-product__link:hover{text-decoration:none;color:inherit;background:#F9FAFB;}
.chat-ask-product__img{width:56px;height:56px;border-radius:10px;object-fit:cover;background:#e5e7eb;flex:0 0 56px;display:block;}
.chat-ask-product__body{min-width:0;flex:1;}
.chat-ask-product__label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6366f1;margin-bottom:2px;display:flex;align-items:center;gap:4px;}
.chat-ask-product__title{font-size:13px;font-weight:600;color:#111827;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.chat-ask-product__price{font-size:12px;margin-top:4px;color:#6B7280;}
.chat-ask-product__close{position:absolute;top:6px;right:6px;border:none;background:transparent;color:#9CA3AF;font-size:20px;line-height:1;cursor:pointer;padding:2px 4px;z-index:2;}
.chat-ask-product__close:hover{color:#111827;}
.chat-compose__row:has(.chat-ask-product:not([hidden])) .chat-compose__input { border-top-left-radius:0; border-top-right-radius:0; }
.chat-card[data-chat-theme="dark"] .chat-ask-product{background:#202c33;border-color:#374151;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__card{background:#111827;border-color:#374151;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__link:hover{background:#1a2730;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__label{color:#a5b4fc;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__title{color:#e9edef;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__price{color:#8696a0;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__close{color:#8696a0;}
.chat-card[data-chat-theme="dark"] .chat-ask-product__close:hover{color:#e9edef;}
@media (max-width: 767.98px) {
    .chat-messages { padding:20px; height:52vh; min-height:340px; max-height:calc(100svh - 220px); flex:0 0 auto; }
    .chat-compose { padding:16px 20px; }
    .chat-ask-product { left:108px; right:54px; }
    .chat-msg__bubble { max-width: 88%; }
}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var messagesEl = document.getElementById('chatMessages');
    var form = document.getElementById('chatForm');
    var bodyInput = document.getElementById('chatBody');
    var imageInput = document.getElementById('chatImage');
    var cameraInput = document.getElementById('chatCamera');
    var cameraBtn = document.getElementById('chatCameraBtn');
    var webcamModal = document.getElementById('webcamModal');
    var webcamVideo = document.getElementById('webcamVideo');
    var webcamCanvas = document.getElementById('webcamCanvas');
    var webcamCapture = document.getElementById('webcamCapture');
    var webcamClose = document.getElementById('webcamClose');
    var webcamCancel = document.getElementById('webcamCancel');
    var webcamStream = null;
    var selectedImageFile = null;
    var previewWrap = document.getElementById('chatPreviewWrap');
    var previewImg = document.getElementById('chatPreviewImg');
    var removeImage = document.getElementById('chatRemoveImage');
    var askProduct = document.getElementById('chatAskProduct');
    var askProductClose = document.getElementById('chatAskProductClose');
    var sendBtn = document.getElementById('chatSendBtn');
    var fetchUrl = @json(route('user.chat.fetch'));
    var storeUrl = @json(route('user.chat.store'));
    var csrf = @json(csrf_token());
    var lastId = {{ $messages->last()?->id ?? 0 }};
    var lastDateKey = @json($messages->last()?->created_at?->format('Y-m-d'));
    var chatCard = document.getElementById('chatCard');
    if (chatCard) chatCard.setAttribute('data-chat-theme', 'dark');

    function scrollBottom() { messagesEl.scrollTop = messagesEl.scrollHeight; }
    function esc(s) { return String(s).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
    function compressImage(file, maxDim, quality){
        maxDim = maxDim || 1600; quality = quality || 0.82;
        return new Promise(function(resolve){
            if(!file || !file.type || !/^image\/(jpe?g|png|webp|heic|heif)$/i.test(file.type)) { resolve(file); return; }
            var img = new Image();
            var url = URL.createObjectURL(file);
            img.onload = function(){
                try{
                    var w = img.width, h = img.height, scale = Math.min(1, maxDim / Math.max(w,h));
                    var cw = Math.round(w * scale), ch = Math.round(h * scale);
                    var canvas = document.createElement('canvas');
                    canvas.width = cw; canvas.height = ch;
                    canvas.getContext('2d').drawImage(img, 0, 0, cw, ch);
                    canvas.toBlob(function(blob){
                        URL.revokeObjectURL(url);
                        if(!blob) { resolve(file); return; }
                        if(blob.size >= file.size && scale === 1) { resolve(file); return; }
                        var name = (file.name || 'image').replace(/\.[^.]+$/, '') + '.jpg';
                        resolve(new File([blob], name, {type:'image/jpeg', lastModified: Date.now()}));
                    }, 'image/jpeg', quality);
                }catch(e){ URL.revokeObjectURL(url); resolve(file); }
            };
            img.onerror = function(){ URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }
    function renderMessage(m) {
        var empty = document.getElementById('chatEmpty');
        if (empty) empty.remove();
        if (m.date_key && m.date_key !== lastDateKey) {
            var sep = document.createElement('div');
            sep.className = 'chat-date';
            sep.dataset.date = m.date_key;
            sep.innerHTML = '<span>'+esc(m.date_label || m.date_key)+'</span>';
            messagesEl.appendChild(sep);
            lastDateKey = m.date_key;
        }
        var wrap = document.createElement('div');
        wrap.className = 'chat-msg ' + (m.is_admin ? 'is-admin' : 'is-me');
        wrap.dataset.id = m.id;
        wrap.dataset.date = m.date_key || '';
        wrap.dataset.createdAt = m.created_at_iso || '';
        var product = '';
        if (m.product) {
            var pimg = m.product.image_url ? '<img src="'+esc(m.product.image_url)+'" alt="'+esc(m.product.title||'Products')+'" class="chat-product__img">' : '<div class="chat-product__img"></div>';
            product = '<a href="'+esc(m.product.url || '#')+'" class="chat-product" target="_blank">'+pimg+'<div class="chat-product__body"><div class="chat-product__label"><i class="fas fa-tag"></i> Products</div><div class="chat-product__title">'+esc(m.product.title||'Products')+'</div><div class="chat-product__price">'+esc(m.product.price_formatted||'')+'</div></div></a>';
        }
        var img = m.image_url ? '<a href="'+esc(m.image_url)+'" target="_blank" class="chat-msg__image-link"><img src="'+esc(m.image_url)+'" alt="Image" class="chat-msg__image"></a>' : '';
        var body = m.body ? '<div class="chat-msg__text">'+esc(m.body).replace(/\n/g,'<br>')+'</div>' : '';
        var ticks = m.is_mine ? '<span class="chat-ticks '+(m.is_read?'is-read':'')+'" aria-label="'+(m.is_read?'Dibaca':'Terkirim')+'"><svg width="16" height="11" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>' : '';
        var imageOnly = !!(m.image_url && !m.body && !m.product);
        var hasImage = !!(m.image_url && !imageOnly);
        wrap.innerHTML = '<div class="chat-msg__bubble'+(imageOnly?' is-image-only':(hasImage?' has-image':''))+'">'+product+img+body+'<div class="chat-msg__meta">'+esc(m.sender_name)+' · '+esc(m.created_at || '')+' '+ticks+'</div></div>';
        messagesEl.appendChild(wrap);
        lastId = Math.max(lastId, parseInt(m.id, 10) || 0);
    }

    var previewName = document.getElementById('chatPreviewName');
    function setSelectedImage(file){
        selectedImageFile = file || null;
        if (!file) { previewWrap.style.display = 'none'; previewImg.src = ''; if (previewName) previewName.textContent = 'Gambar dipilih'; return; }
        previewImg.src = URL.createObjectURL(file);
        if (previewName) previewName.textContent = file.name || 'Gambar dipilih';
        previewWrap.style.display = 'flex';
    }
    imageInput.addEventListener('change', function () {
        var file = imageInput.files && imageInput.files[0];
        if (file && cameraInput) cameraInput.value = '';
        setSelectedImage(file);
    });
    function stopWebcam() {
        if (webcamStream) { webcamStream.getTracks().forEach(function(t){ t.stop(); }); webcamStream = null; }
        if (webcamVideo) webcamVideo.srcObject = null;
        if (webcamModal) webcamModal.style.display = 'none';
    }
    async function openWebcam() {
        if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia) || !window.isSecureContext) {
            if (cameraInput) { cameraInput.click(); return; }
            if (imageInput) { imageInput.click(); return; }
            window.tuToast('Kamera tidak didukung', 'Browser tidak mendukung akses kamera.', 'error');
            return;
        }
        try {
            webcamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            if (webcamVideo) webcamVideo.srcObject = webcamStream;
            if (webcamModal) webcamModal.style.display = 'flex';
        } catch (err) {
            if (cameraInput) { cameraInput.click(); return; }
            window.tuToast('Kamera tidak bisa diakses', 'Pastikan izin kamera diberikan dan halaman dibuka via HTTPS.', 'error');
        }
    }
    function openCamera(){
        var isMobile = window.matchMedia('(max-width: 767.98px)').matches || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        if(isMobile && cameraInput){ cameraInput.click(); return; }
        openWebcam();
    }
    if (cameraBtn) cameraBtn.addEventListener('click', openCamera);
    if (webcamClose) webcamClose.addEventListener('click', stopWebcam);
    if (webcamCancel) webcamCancel.addEventListener('click', stopWebcam);
    if (webcamModal) webcamModal.addEventListener('click', function(e){ if (e.target === webcamModal) stopWebcam(); });
    if (webcamCapture) webcamCapture.addEventListener('click', function () {
        if (!webcamVideo || !webcamCanvas) return;
        var w = webcamVideo.videoWidth || 1280;
        var h = webcamVideo.videoHeight || 720;
        webcamCanvas.width = w; webcamCanvas.height = h;
        var ctx = webcamCanvas.getContext('2d');
        ctx.drawImage(webcamVideo, 0, 0, w, h);
        webcamCanvas.toBlob(function (blob) {
            if (!blob) return;
            var file = new File([blob], 'camera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
            if (cameraInput) cameraInput.value = '';
            if (imageInput) imageInput.value = '';
            setSelectedImage(file);
            stopWebcam();
        }, 'image/jpeg', 0.92);
    });
    if (cameraInput) cameraInput.addEventListener('change', function () {
        var file = cameraInput.files && cameraInput.files[0];
        if (file) { imageInput.value = ''; setSelectedImage(file); }
        cameraInput.value = '';
    });
    removeImage.addEventListener('click', function () {
        imageInput.value = '';
        if (cameraInput) cameraInput.value = '';
        setSelectedImage(null);
    });
    var askPrefillText = @json(!empty($askPrefill) ? $askPrefill : '');
    function dismissAskProduct(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        var card = document.getElementById('chatAskProduct');
        if (card) { card.hidden = true; card.style.display = 'none'; }
        var pid = document.getElementById('chatProductId');
        if (pid) pid.value = '';
    }
    if (askProductClose) askProductClose.addEventListener('click', dismissAskProduct);
    if (askProduct && bodyInput && bodyInput.value.trim() !== '') {
        bodyInput.style.height = 'auto';
        bodyInput.style.height = Math.min(bodyInput.scrollHeight, 140) + 'px';
        bodyInput.focus();
        bodyInput.setSelectionRange(bodyInput.value.length, bodyInput.value.length);
    }
    bodyInput.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 140) + 'px';
    });
    bodyInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        var body = bodyInput.value.trim();
        var hasImage = !!selectedImageFile;
        if (!body && !hasImage) return;
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        try {
            var fileToSend = selectedImageFile;
            if (fileToSend) fileToSend = await compressImage(fileToSend, 1600, 0.82);
            var fd = new FormData(form);
            fd.delete('image');
            if (fileToSend) fd.append('image', fileToSend);
            var r = await fetch(storeUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            var data = null;
            try { data = await r.json(); } catch(parseErr) { data = null; }
            if (!r.ok) {
                var msg = (data && (data.message || (data.errors && ((data.errors.image && data.errors.image[0]) || (data.errors.body && data.errors.body[0]))))) || ('Gagal mengirim pesan (HTTP '+r.status+')');
                throw new Error(msg);
            }
            renderMessage(data.message);
            bodyInput.value = '';
            imageInput.value = '';
            if (cameraInput) cameraInput.value = '';
            setSelectedImage(null);
            var askCard = document.getElementById('chatAskProduct');
            if (askCard) { askCard.remove(); }
            var pid = document.getElementById('chatProductId');
            if (pid) pid.value = '';
            askPrefillText = '';
            bodyInput.style.height = 'auto';
            scrollBottom();
        } catch (err) {
            var msg = err.message || 'Coba lagi.';
            if (window.tuToast) window.tuToast('Gagal mengirim pesan', msg, 'error'); else alert(msg);
        } finally {
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
            bodyInput.focus();
        }
    });

    function updateReadTicks(adminLastReadAt) {
        if (!adminLastReadAt) return;
        var readTs = Date.parse(adminLastReadAt);
        if (isNaN(readTs)) return;
        messagesEl.querySelectorAll('.chat-msg.is-me[data-created-at]').forEach(function (el) {
            var ts = Date.parse(el.getAttribute('data-created-at'));
            if (isNaN(ts)) return;
            var tick = el.querySelector('.chat-ticks');
            if (tick && ts <= readTs) tick.classList.add('is-read');
        });
    }

    function poll() {
        fetch(fetchUrl + '?after=' + lastId, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.conversation && data.conversation.admin_last_read_at) updateReadTicks(data.conversation.admin_last_read_at);
                if (data.messages && data.messages.length) {
                    var nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 120;
                    data.messages.forEach(renderMessage);
                    if (nearBottom) scrollBottom();
                }
            }).catch(function(){});
    }

    scrollBottom();
    setInterval(poll, 4000);
})();
</script>
@endpush
