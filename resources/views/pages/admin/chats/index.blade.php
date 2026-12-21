@extends('layouts.admin')

@section('admin_title', 'Chat')

@section('content')
<div class="container-fluid">
    <div class="adm-page-header">
        <div>
            <div class="adm-page-header__eyebrow"><i class="fas fa-comments"></i> {{ __('ui.eyebrow_support') }}</div>
            <h1 class="adm-page-header__title">Customer Chat</h1>
            <p class="adm-page-header__sub">Balas pesan pelanggan dan kirim gambar jika diperlukan.</p>
        </div>
    </div>

    <div class="row {{ $selected ? 'has-active-chat' : 'no-active-chat' }}" id="chatLayout" data-chat-theme="dark">
        <div class="col-lg-4 mb-4 chat-list-col">
            <div class="adm-table-card chat-list-card chat-card-fixed">
                <div class="adm-table-card__header" style="border-bottom:none;padding-bottom:8px;">
                    <h2 class="adm-table-card__title"><span class="adm-table-card__title-icon"><i class="fas fa-inbox"></i></span>Percakapan</h2>
                    <span class="adm-table-card__meta">{{ $conversations->count() }}</span>
                </div>
                <div class="chat-list-search">
                    <i class="fas fa-search chat-list-search__icon"></i>
                    <input type="text" id="chatUserSearch" class="chat-list-search__input" placeholder="{{ __('ui.search_user_name') }}" autocomplete="off">
                </div>
                <div class="chat-list" id="chatList">
                    @forelse($conversations as $c)
                        <a href="{{ route('admin.chats.index', ['conversation' => $c->id]) }}"
                           data-conv-id="{{ $c->id }}"
                           class="chat-list__item {{ $selected && $selected->id === $c->id ? 'is-active' : '' }}">
                            <div class="chat-list__avatar">{{ strtoupper(substr($c->user->name ?? 'U', 0, 1)) }}</div>
                            <div class="chat-list__body">
                                <div class="chat-list__top">
                                    <strong class="chat-list__name">{{ $c->user->name ?? 'User' }}</strong>
                                    <span class="chat-list__time">{{ ($t = $c->last_message_at?->copy()->timezone(config('app.timezone'))) ? ($t->isToday() ? 'Today' : ($t->isYesterday() ? 'Yesterday' : $t->format('d/m/Y'))) : '' }}</span>
                                </div>
                                <div class="chat-list__bottom">
                                    @php
                                        $prev = $c->last_message_preview ?? __('ui.no_messages');
                                        $isPhotoPrev = in_array($prev, ['Foto', '[Gambar]']);
                                        $lastMsg = $c->latestMessage;
                                        $lastIsMine = $lastMsg ? (bool) $lastMsg->is_admin : false;
                                        $lastIsRead = $lastIsMine && $lastMsg && $c->user_last_read_at && $lastMsg->created_at && $lastMsg->created_at->lte($c->user_last_read_at);
                                    @endphp
                                    <span class="chat-list__preview">
                                        @if($lastIsMine)
                                            <span class="chat-list__tick {{ $lastIsRead ? 'is-read' : '' }}"><svg width="14" height="10" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                        @endif
                                        @if($isPhotoPrev)<i class="fas fa-camera" style="margin-right:4px;font-size:11px;flex:0 0 auto;"></i><span style="overflow:hidden;text-overflow:ellipsis;">Foto</span>@else<span style="overflow:hidden;text-overflow:ellipsis;">{{ \Illuminate\Support\Str::limit($prev, 45) }}</span>@endif
                                    </span>
                                    @if(($c->unread_count ?? 0) > 0)
                                        <span class="chat-list__badge">{{ $c->unread_count }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-muted">{{ __('ui.no_conversation') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-4 chat-panel-col">
            <div class="adm-table-card chat-panel chat-card-fixed" id="chatCard" data-chat-theme="dark">
                <div class="adm-table-card__header">
                    <div class="chat-panel__head-left">
                        <a href="{{ route('admin.chats.index') }}" class="chat-back-btn" id="chatBackBtn" aria-label="Back to conversations">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                        <h2 class="adm-table-card__title" style="margin:0;">
                            <span class="adm-table-card__title-icon"><i class="fas fa-user"></i></span>
                            <span id="chatHeaderName">{{ $selected?->user?->name ?? __('ui.select_conversation') }}</span>
                        </h2>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span class="adm-table-card__meta" id="chatHeaderEmail" @if(!$selected) style="display:none;" @endif>{{ $selected->user->email ?? '' }}</span>
                    </div>
                </div>

                <div class="chat-messages" id="chatMessages">
                    @if($selected)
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
                            <div class="chat-msg {{ $m->is_admin ? 'is-me' : 'is-user' }}" data-id="{{ $m->id }}" data-date="{{ $dateKey }}" data-created-at="{{ $m->created_at?->toIso8601String() }}">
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
                                        $isMineMsg = (bool) $m->is_admin;
                                        $isReadMsg = $isMineMsg && $selected && $selected->user_last_read_at && $m->created_at && $m->created_at->lte($selected->user_last_read_at);
                                    @endphp
                                    <div class="chat-msg__meta">
                                        {{ $m->is_admin ? 'Admin' : ($m->sender?->name ?? 'User') }} · {{ $m->created_at?->format('H:i') }}
                                        @if($isMineMsg)
                                            <span class="chat-ticks {{ $isReadMsg ? 'is-read' : '' }}" aria-label="{{ $isReadMsg ? 'Dibaca' : 'Terkirim' }}"><svg width="16" height="11" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="chat-empty" id="chatEmpty"><i class="fas fa-comments"></i><p>{{ __('ui.no_messages') }}</p></div>
                        @endforelse
                    @else
                        <div class="chat-empty"><i class="fas fa-comments"></i><p>{{ __('ui.select_conversation') }}</p></div>
                    @endif
                </div>

                @if($selected)
                <div class="chat-compose">
                    <div id="chatPreviewWrap" class="chat-preview" style="display:none;">
                        <img id="chatPreviewImg" src="" alt="Preview">
                        <button type="button" id="chatRemoveImage" class="chat-preview__remove" aria-label="Remove image">&times;</button>
                    </div>
                    <form id="chatForm" enctype="multipart/form-data" autocomplete="off">
                        @csrf
                        <div class="chat-compose__row">
                            <label for="chatImage" class="chat-compose__attach" title="{{ app()->getLocale()==='en' ? 'Choose image' : 'Choose image' }}"><i class="fas fa-image"></i></label>
                            <input type="file" id="chatImage" accept="image/*" style="display:none;">
                            <button type="button" id="chatCameraBtn" class="chat-compose__attach" title="Ambil dari kamera"><i class="fas fa-camera"></i></button>
                            <input type="file" id="chatCamera" accept="image/*" capture="environment" style="display:none;">
                            <textarea id="chatBody" name="body" class="chat-compose__input" rows="1" placeholder="Tulis balasan..." maxlength="2000"></textarea>
                            <button type="submit" class="chat-compose__send" id="chatSendBtn"><i class="fas fa-paper-plane"></i></button>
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
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.chat-panel { overflow:hidden; }
.chat-list-search{position:relative;padding:12px 14px 10px;background:#FCFDFF;}
.chat-list-search__icon{position:absolute;left:28px;top:50%;transform:translateY(-50%);color:#94A3B8;font-size:12px;pointer-events:none;}
.chat-list-search__input{width:100%;height:38px;border:1px solid #DDE3EE;border-radius:999px;padding:0 14px 0 34px;font-size:12px;color:#334155;background:#F8FAFC;outline:none;transition:border-color .18s,box-shadow .18s;}
.chat-list-search__input:focus{border-color:#818CF8;box-shadow:0 0 0 3px rgba(99,102,241,.12);background:#fff;}
#chatLayout[data-chat-theme="dark"] .chat-list-search{background:#111827;}
#chatLayout[data-chat-theme="dark"] .chat-list-search__input{background:#0B1220;border-color:#334155;color:#E5E7EB;}
#chatLayout[data-chat-theme="dark"] .chat-list-search__input::placeholder{color:#94A3B8;}
.chat-list__item.is-hidden{display:none !important;}
.chat-card-fixed{height: calc(52vh + 170px); min-height: 560px; display:flex; flex-direction:column;}
.chat-card-fixed .chat-form{margin-top:auto;}
.chat-list { flex:1 1 0; min-height:0; overflow-y:auto; scrollbar-width:none; -ms-overflow-style:none; }
.chat-list::-webkit-scrollbar { display:none; }
.chat-list__item { display:flex; gap:12px; padding:14px 18px; border-bottom:1px solid #EEF2F7; text-decoration:none !important; color:inherit; }
.chat-list__item:hover { background:#F8FAFC; }
.chat-list__item.is-active { background:#EEF2FF; }
.chat-list__avatar { width:42px; height:42px; border-radius:12px; background:#111827; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; flex:0 0 42px; }
.chat-list__body { flex:1; min-width:0; }
.chat-list__top, .chat-list__bottom { display:flex; justify-content:space-between; gap:8px; align-items:center; }
.chat-list__name { font-size:14px; color:#111827; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.chat-list__time { font-size:11px; color:#94A3B8; white-space:nowrap; }
.chat-list__preview { font-size:12px; color:#64748B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; display:flex; align-items:center; gap:4px; }
.chat-list__tick{display:inline-flex;flex:0 0 auto;color:#8696a0;}
.chat-list__tick.is-read{color:#53bdeb;}
.chat-list__badge { background:#4F46E5; color:#fff; font-size:11px; font-weight:700; min-width:20px; height:20px; padding:0 6px; border-radius:999px; display:inline-flex; align-items:center; justify-content:center; }
.chat-theme-toggle{border:1px solid #E5E7EB;background:#fff;color:#111827;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:6px;cursor:pointer;}
.chat-theme-toggle:hover{background:#F3F4F6;}
.chat-messages { flex:1 1 0; min-height:0; overflow-y:auto; padding:24px; background-color:#efeae2; background-image:url("{{ asset('images/chat-doodle-light.svg') }}?v={{ file_exists(public_path('images/chat-doodle-light.svg')) ? filemtime(public_path('images/chat-doodle-light.svg')) : time() }}"); background-repeat:repeat; background-size: 600px 600px; scrollbar-width:none; -ms-overflow-style:none; }
.chat-messages::-webkit-scrollbar { display:none; }
.chat-date { display:flex; justify-content:center; margin:10px 0 16px; position:relative; }
.chat-date span { background:rgba(255,255,255,.92); color:#54656f; font-size:12px; font-weight:600; padding:6px 12px; border-radius:999px; box-shadow:0 1px 2px rgba(0,0,0,.08); }
#chatLayout[data-chat-theme="dark"] .chat-messages{background-color:#0b141a;background-image:url("{{ asset('images/chat-doodle.svg') }}?v={{ file_exists(public_path('images/chat-doodle.svg')) ? filemtime(public_path('images/chat-doodle.svg')) : time() }}");background-repeat:repeat;background-size:600px 600px;}
#chatLayout[data-chat-theme="dark"] .adm-table-card__header{background:#111827 !important;border-bottom-color:#1f2937 !important;}
#chatLayout[data-chat-theme="dark"] .adm-table-card__title{color:#F9FAFB !important;}
#chatLayout[data-chat-theme="dark"] .adm-table-card__meta{color:#F1F5F9 !important;background:transparent !important;}
#chatLayout[data-chat-theme="dark"] .chat-theme-toggle{background:#1f2937;color:#F9FAFB;border-color:#374151;}
#chatLayout[data-chat-theme="dark"] .chat-theme-toggle:hover{background:#374151;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-user .chat-msg__bubble{background:#202c33;color:#e9edef;border-color:#202c33;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble{background:#005c4b;color:#e9edef;}
#chatLayout[data-chat-theme="dark"] .chat-date span{background:rgba(32,44,51,.92);color:#d1d7db;}
#chatLayout[data-chat-theme="dark"] .chat-compose{background:#111827 !important;border-top-color:#1f2937 !important;}
#chatLayout[data-chat-theme="dark"] .chat-compose__input,
#chatLayout[data-chat-theme="dark"] textarea.chat-compose__input{background:#202c33 !important;background-color:#202c33 !important;color:#e9edef !important;-webkit-text-fill-color:#e9edef !important;caret-color:#e9edef;border-color:#374151 !important;}
#chatLayout[data-chat-theme="dark"] .chat-compose__input::placeholder{color:#8696a0 !important;-webkit-text-fill-color:#8696a0 !important;opacity:1;}
#chatLayout[data-chat-theme="dark"] .chat-compose__input:focus{border-color:#00a884 !important;box-shadow:0 0 0 3px rgba(0,168,132,.15) !important;background:#202c33 !important;background-color:#202c33 !important;color:#e9edef !important;}
#chatLayout[data-chat-theme="dark"] .chat-compose__attach{background:#202c33;color:#e9edef;border:none;}
#chatLayout[data-chat-theme="dark"] .chat-compose__attach:hover{background:#374151;}
#chatLayout[data-chat-theme="dark"] .chat-compose__send{background:#00a884;color:#111b21;}
#chatLayout[data-chat-theme="dark"] .chat-empty{color:#8696a0;}
#chatLayout[data-chat-theme="dark"] .chat-empty i{color:#374151;}
#chatLayout[data-chat-theme="dark"] .chat-list-card,
#chatLayout[data-chat-theme="dark"] .chat-panel{background:#111827 !important;border-color:#1f2937 !important;}
#chatLayout[data-chat-theme="dark"] .chat-list{background:#111827 !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__item{background:#111827 !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__item{border-bottom-color:#1f2937 !important;color:#E5E7EB !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__item:hover{background:#1f2937 !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__item.is-active{background:#1e293b !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__name{color:#F9FAFB;}
#chatLayout[data-chat-theme="dark"] .chat-list__preview{color:#CBD5E1 !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__time{color:#E2E8F0 !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__badge{background:#6366F1;color:#fff !important;}
#chatLayout[data-chat-theme="dark"] .chat-list__avatar{background:#334155;color:#F9FAFB;}
#chatLayout[data-chat-theme="dark"] .chat-list .text-muted{color:#94A3B8 !important;}
#chatLayout[data-chat-theme="dark"] .adm-table-card__title-icon{background:#1f2937 !important;color:#E2E8F0 !important;}
#chatLayout[data-chat-theme="dark"] .adm-table-card{background:#111827 !important;}
.chat-msg { display:flex; margin-bottom:14px; }
.chat-msg.is-me { justify-content:flex-end; }
.chat-msg.is-user { justify-content:flex-start; }
.chat-msg__bubble { max-width:min(78%,560px); padding:12px 14px; border-radius:18px; box-shadow:0 2px 8px rgba(15,23,42,.04); }
.chat-msg.is-me .chat-msg__bubble { background:#111827; color:#fff; border-bottom-right-radius:6px; }
.chat-msg.is-user .chat-msg__bubble { background:#fff; color:#111827; border:1px solid #E5E7EB; border-bottom-left-radius:6px; }
.chat-msg__text { font-size:14px; line-height:1.6; word-break:break-word; }
.chat-msg__meta { margin-top:8px; font-size:11px; opacity:.72; }
.chat-msg.is-me .chat-msg__meta { text-align:right; }
.chat-ticks{display:inline-flex;vertical-align:middle;margin-left:4px;color:#8696a0;opacity:.9;}
.chat-ticks.is-read{color:#53bdeb;opacity:1;}
.chat-msg__image-link { display:block; margin-bottom:8px; overflow:hidden; border-radius:12px; }
.chat-msg__image { max-width:100%; max-height:260px; border-radius:12px; display:block; object-fit:cover; transition:transform .2s ease, filter .2s ease; }
.chat-msg__image-link:hover .chat-msg__image { transform:scale(1.02); filter:brightness(1.03); }
.chat-msg__bubble.is-image-only,
.chat-msg.is-me .chat-msg__bubble.is-image-only,
.chat-msg.is-user .chat-msg__bubble.is-image-only,
#chatLayout[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.is-image-only,
#chatLayout[data-chat-theme="dark"] .chat-msg.is-user .chat-msg__bubble.is-image-only{background:transparent !important;border:none !important;box-shadow:none !important;padding:4px 0;}
.chat-msg__bubble.is-image-only .chat-msg__image-link{margin-bottom:4px;}
.chat-msg__bubble.is-image-only .chat-msg__image{max-height:320px;border-radius:14px;}
.chat-msg__bubble.is-image-only .chat-msg__meta{padding:2px 4px 0;}
#chatLayout[data-chat-theme="dark"] .chat-msg__bubble.is-image-only .chat-msg__meta{color:#d1d7db;}
/* image + text: background only under text/meta */
.chat-msg__bubble.has-image{border:none !important;box-shadow:none !important;padding:0;overflow:hidden;border-radius:14px;}
.chat-msg__bubble.has-image .chat-msg__image-link{margin-bottom:0;display:block;background:transparent !important;border-radius:0;}
.chat-msg__bubble.has-image .chat-msg__image{width:100%;max-height:320px;border-radius:0;display:block;}
.chat-msg__bubble.has-image .chat-msg__text{padding:6px 10px 1px;margin:0;font-size:13px;line-height:1.4;background:transparent !important;border:none !important;}
.chat-msg__bubble.has-image .chat-msg__meta{padding:0 10px 6px;margin-top:0;font-size:10px;line-height:1.2;background:transparent !important;border:none !important;}
.chat-msg.is-user .chat-msg__bubble.has-image{background:#fff !important;border:1px solid #E5E7EB !important;}
.chat-msg.is-user .chat-msg__bubble.has-image .chat-msg__text{color:#111827;}
.chat-msg.is-user .chat-msg__bubble.has-image .chat-msg__meta{color:#667781;}
.chat-msg.is-me .chat-msg__bubble.has-image{background:#111827 !important;}
.chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__text{color:#fff;}
.chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__meta{color:rgba(255,255,255,.65);}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.has-image{background:#005c4b !important;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__text{color:#e9edef;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-me .chat-msg__bubble.has-image .chat-msg__meta{color:#86bbaf;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-user .chat-msg__bubble.has-image{background:#202c33 !important;border-color:#202c33 !important;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-user .chat-msg__bubble.has-image .chat-msg__text{color:#e9edef;}
#chatLayout[data-chat-theme="dark"] .chat-msg.is-user .chat-msg__bubble.has-image .chat-msg__meta{color:#8696a0;}
.chat-product{display:flex;gap:10px;padding:10px;border-radius:12px;background:#f8fafc;border:1px solid #e5e7eb;text-decoration:none;color:#111827;margin-bottom:8px;}
.chat-msg.is-me .chat-product{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.12);color:#e9edef;}
.chat-product__img{width:64px;height:64px;border-radius:10px;object-fit:cover;background:#e5e7eb;flex:0 0 64px;}
.chat-product__body{min-width:0;flex:1;}
.chat-product__label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6366f1;margin-bottom:2px;}
.chat-msg.is-me .chat-product__label{color:#a5b4fc;}
.chat-product__title{font-size:13px;font-weight:600;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.chat-product__price{font-size:12px;margin-top:4px;opacity:.9;}
.chat-empty { height:100%; min-height:240px; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#9CA3AF; text-align:center; }
.chat-empty i { font-size:38px; margin-bottom:12px; color:#CBD5E1; }
.chat-empty p { margin:0; font-size:14px; }
.chat-compose { padding:18px 24px; border-top:1px solid #EEF2F7; background:#fff; }
.chat-compose__row { display:flex; align-items:flex-end; gap:10px; }
.chat-compose__attach { width:44px; height:44px; border-radius:12px; background:#F3F4F6; color:#374151; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; margin:0; flex:0 0 44px; border:none; }
.chat-compose__attach:hover { background:#E5E7EB; }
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
.chat-preview { position:relative; display:inline-block; margin-bottom:12px; }
.chat-preview img { width:88px; height:88px; object-fit:cover; border-radius:12px; border:1px solid #E5E7EB; }
.chat-preview__remove { position:absolute; top:-8px; right:-8px; width:24px; height:24px; border:none; border-radius:50%; background:#111827; color:#fff; font-size:16px; line-height:1; cursor:pointer; }
@media (max-width: 991.98px) { .chat-card-fixed{height:auto; min-height:0;} .chat-list,.chat-messages { max-height: 45vh; height:45vh; min-height:280px; flex:none; } }

.chat-panel__head-left{display:flex;align-items:center;gap:10px;min-width:0;}
.chat-back-btn{display:none;width:36px;height:36px;border-radius:10px;border:1px solid #E5E7EB;background:#fff;color:#111827;align-items:center;justify-content:center;text-decoration:none;flex:0 0 36px;}
.chat-back-btn:hover{background:#F3F4F6;color:#111827;}
#chatLayout[data-chat-theme="dark"] .chat-back-btn{background:#1f2937;border-color:#374151;color:#F9FAFB;}
#chatLayout[data-chat-theme="dark"] .chat-back-btn:hover{background:#374151;}

@media (max-width: 991.98px) {
  html.chat-mobile-lock, body.chat-mobile-lock { overflow:hidden !important; overscroll-behavior:none; height:100%; }
  body.chat-mobile-lock .c-main { overflow:hidden; }
  .chat-back-btn{display:inline-flex;}
  #chatLayout.no-active-chat .chat-panel-col{display:none !important;}
  #chatLayout.has-active-chat .chat-list-col{display:none !important;}
  #chatLayout .chat-card-fixed{height:auto; min-height:0;}
  #chatLayout .chat-list-card.chat-card-fixed{height:auto; min-height:0;}
  #chatLayout .chat-list{height:auto !important; max-height: calc(100dvh - 260px); min-height:220px; overflow-y:auto; flex:1 1 auto;}
  #chatLayout .chat-panel.chat-card-fixed{height: calc(100dvh - 190px) !important; min-height: 320px; max-height: calc(100dvh - 190px); display:flex; flex-direction:column; overflow:hidden !important; overscroll-behavior:contain;}
  #chatLayout .chat-messages{height:auto !important; max-height:none !important; min-height:0 !important; flex:1 1 0 !important; overflow-y:auto; overscroll-behavior:contain;}
}
</style>
@endpush

@if($selected)
@push('scripts')
<script>
(function () {
    function syncChatViewport() {
        var vv = window.visualViewport;
        var h = vv ? vv.height : window.innerHeight;
        var offsetTop = vv ? vv.offsetTop : 0;
        document.documentElement.style.setProperty('--chat-vh', h + 'px');
        document.documentElement.style.setProperty('--chat-vv-top', offsetTop + 'px');
        var panel = document.getElementById('chatPanelCard');
        if (panel && window.innerWidth <= 991.98) {
            var top = panel.getBoundingClientRect().top;
            var target = Math.max(320, Math.floor(h - top - 12));
            panel.style.height = target + 'px';
            panel.style.maxHeight = target + 'px';
        }
    }
    function lockChatScroll(lock) {
        document.body.classList.toggle('chat-mobile-lock', !!lock);
        document.documentElement.classList.toggle('chat-mobile-lock', !!lock);
    }
    if (window.innerWidth <= 991.98) {
        lockChatScroll(true);
        syncChatViewport();
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', syncChatViewport);
            window.visualViewport.addEventListener('scroll', syncChatViewport);
        }
        window.addEventListener('resize', syncChatViewport);
        window.addEventListener('orientationchange', function(){ setTimeout(syncChatViewport, 150); });
        document.addEventListener('focusin', function(e){ if (e.target && (e.target.id === 'chatBody' || e.target.id === 'chatImage')) { setTimeout(syncChatViewport, 120); setTimeout(syncChatViewport, 350); } });
        document.addEventListener('focusout', function(){ setTimeout(syncChatViewport, 120); });
    }
    window.addEventListener('beforeunload', function(){ lockChatScroll(false); });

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
    var sendBtn = document.getElementById('chatSendBtn');
    var fetchUrlTpl = @json(route('admin.chats.fetch', ['conversation' => '__ID__']));
    var storeUrlTpl = @json(route('admin.chats.store', ['conversation' => '__ID__']));
    var currentConvId = {{ $selected->id ?? 'null' }};
    var fetchUrl = fetchUrlTpl.replace('__ID__', currentConvId);
    var storeUrl = storeUrlTpl.replace('__ID__', currentConvId);
    var csrf = @json(csrf_token());
    var lastId = {{ $messages->last()?->id ?? 0 }};
    var lastDateKey = @json($messages->last()?->created_at?->format('Y-m-d'));

    function scrollBottom() { messagesEl.scrollTop = messagesEl.scrollHeight; }
    function esc(s) { return String(s).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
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
        wrap.className = 'chat-msg ' + (m.is_mine ? 'is-me' : 'is-user');
        wrap.dataset.id = m.id;
        wrap.dataset.date = m.date_key || '';
        wrap.dataset.createdAt = m.created_at_iso || '';
        var product = '';
        if (m.product) {
            var pimg = m.product.image_url ? '<img src="'+esc(m.product.image_url)+'" alt="'+esc(m.product.title||'Product')+'" class="chat-product__img">' : '<div class="chat-product__img"></div>';
            product = '<a href="'+esc(m.product.url || '#')+'" class="chat-product" target="_blank">'+pimg+'<div class="chat-product__body"><div class="chat-product__label"><i class="fas fa-tag"></i> Product</div><div class="chat-product__title">'+esc(m.product.title||'Product')+'</div><div class="chat-product__price">'+esc(m.product.price_formatted||'')+'</div></div></a>';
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

    function setSelectedImage(file){
        selectedImageFile = file || null;
        if (!file) { previewWrap.style.display = 'none'; previewImg.src = ''; return; }
        previewImg.src = URL.createObjectURL(file);
        previewWrap.style.display = 'inline-block';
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
        if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
            if (cameraInput) cameraInput.click();
            return;
        }
        try {
            webcamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            if (webcamVideo) webcamVideo.srcObject = webcamStream;
            if (webcamModal) webcamModal.style.display = 'flex';
        } catch (err) {
            if (cameraInput) cameraInput.click();
        }
    }
    if (cameraBtn) cameraBtn.addEventListener('click', openWebcam);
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
        if (file) imageInput.value = '';
        setSelectedImage(file);
    });
    removeImage.addEventListener('click', function () { imageInput.value=''; if(cameraInput) cameraInput.value=''; setSelectedImage(null); });
    bodyInput.addEventListener('input', function () { this.style.height='auto'; this.style.height=Math.min(this.scrollHeight,140)+'px'; });
    bodyInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var body = bodyInput.value.trim();
        var hasImage = !!selectedImageFile;
        if (!body && !hasImage) return;
        sendBtn.disabled = true;
        var fd = new FormData(form);
        fd.delete('image');
        if (selectedImageFile) fd.append('image', selectedImageFile);
        fetch(storeUrl, { method:'POST', headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}, body:fd })
            .then(function(r){ return r.json().then(function(d){ return {ok:r.ok,data:d}; }); })
            .then(function(res){
                if(!res.ok) throw new Error(res.data.message || 'Failed to send message');
                renderMessage(res.data.message);
                form.reset(); setSelectedImage(null); bodyInput.style.height='auto'; scrollBottom();
            }).catch(function(err){ if (window.admin && window.admin.toast) window.admin.toast(err.message || 'Failed to send message', 'err'); else console.error(err); })
            .finally(function(){ sendBtn.disabled=false; bodyInput.focus(); });
    });

    function updateReadTicks(userLastReadAt) {
        if (!userLastReadAt) return;
        var readTs = Date.parse(userLastReadAt);
        if (isNaN(readTs)) return;
        messagesEl.querySelectorAll('.chat-msg.is-me[data-created-at]').forEach(function (el) {
            var ts = Date.parse(el.getAttribute('data-created-at'));
            var tick = el.querySelector('.chat-ticks');
            if (tick && !isNaN(ts) && ts <= readTs) tick.classList.add('is-read');
        });
    }

    function poll() {
        fetch(fetchUrl + '?after=' + lastId, { headers:{'Accept':'application/json'} })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data.conversation && data.conversation.user_last_read_at) updateReadTicks(data.conversation.user_last_read_at);
                if (data.messages && data.messages.length) {
                    var nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 120;
                    data.messages.forEach(renderMessage);
                    if (nearBottom) scrollBottom();
                }
            }).catch(function(){});
    }

    window.__adminChatSelectedId = currentConvId;
    function switchConversation(convId, pushState) {
        if (!convId || convId === currentConvId) return;
        currentConvId = convId;
        window.__adminChatSelectedId = convId;
        fetchUrl = fetchUrlTpl.replace('__ID__', convId);
        storeUrl = storeUrlTpl.replace('__ID__', convId);
        lastId = 0;
        lastDateKey = null;
        messagesEl.innerHTML = '<div class="chat-empty" id="chatEmpty"><i class="fas fa-spinner fa-spin"></i><p>Memuat pesan...</p></div>';
        document.querySelectorAll('#chatList .chat-list__item').forEach(function (el) {
            el.classList.toggle('is-active', String(el.dataset.convId) === String(convId));
            if (String(el.dataset.convId) === String(convId)) {
                var badge = el.querySelector('.chat-list__badge'); if (badge) badge.remove();
            }
        });
        if (pushState !== false) {
            var url = new URL(window.location.href);
            url.searchParams.set('conversation', convId);
            history.pushState({ conversation: convId }, '', url.toString());
        }
        fetch(fetchUrl + '?after=0', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                messagesEl.innerHTML = '';
                if (data.conversation) {
                    var hn = document.getElementById('chatHeaderName');
                    var he = document.getElementById('chatHeaderEmail');
                    if (hn) hn.textContent = data.conversation.name || 'User';
                    if (he) { he.textContent = data.conversation.email || ''; he.style.display = data.conversation.email ? '' : 'none'; }
                }
                if (data.messages && data.messages.length) {
                    data.messages.forEach(renderMessage);
                } else {
                    messagesEl.innerHTML = '<div class="chat-empty" id="chatEmpty"><i class="fas fa-comments"></i><p>{{ __('ui.no_messages') }}</p></div>';
                }
                if (data.conversation && data.conversation.user_last_read_at) updateReadTicks(data.conversation.user_last_read_at);
                scrollBottom();
            }).catch(function () {
                messagesEl.innerHTML = '<div class="chat-empty" id="chatEmpty"><i class="fas fa-exclamation-circle"></i><p>Failed to load messages.</p></div>';
            });
    }

    document.getElementById('chatList').addEventListener('click', function (e) {
        var item = e.target.closest('.chat-list__item');
        if (!item) return;
        var convId = item.dataset.convId;
        if (!convId) return;
        e.preventDefault();
        switchConversation(parseInt(convId, 10), true);
    });

    window.addEventListener('popstate', function (e) {
        var convId = e.state && e.state.conversation ? e.state.conversation : (new URL(window.location.href)).searchParams.get('conversation');
        if (convId) switchConversation(parseInt(convId, 10), false);
    });

    scrollBottom();
    setInterval(poll, 4000);
})();
</script>
@endpush
@endif

@push('scripts')
<script>
(function(){
  var chatLayout = document.getElementById('chatLayout');
  if (chatLayout) chatLayout.setAttribute('data-chat-theme', 'dark');
  var chatCard = document.getElementById('chatCard');
  if (chatCard) chatCard.setAttribute('data-chat-theme', 'dark');

  var listUrl = @json(route('admin.chats.list'));
  window.__adminChatSelectedId = window.__adminChatSelectedId || {{ $selected?->id ?? 'null' }};
  var listEl = document.getElementById('chatList');
  if(!listEl) return;
  function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];}); }
  function render(items){
    var selectedId = window.__adminChatSelectedId;
    if(!items.length){ listEl.innerHTML='<div class="p-4 text-center text-muted">{{ __('ui.no_conversation') }}</div>'; return; }
    listEl.innerHTML = items.map(function(c){
      var active = selectedId && parseInt(c.id,10)===parseInt(selectedId,10);
      var badge = c.unread_count>0 ? '<span class="chat-list__badge">'+esc(c.unread_count)+'</span>' : '';
      var isPhoto = c.preview === 'Foto' || c.preview === '[Gambar]';
      var tick = c.last_is_mine ? '<span class="chat-list__tick '+(c.last_is_read?'is-read':'')+'"><svg width="14" height="10" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>' : '';
      var prevHtml = isPhoto ? '<i class="fas fa-camera" style="margin-right:4px;font-size:11px;flex:0 0 auto;"></i><span style="overflow:hidden;text-overflow:ellipsis;">Foto</span>' : '<span style="overflow:hidden;text-overflow:ellipsis;">'+esc(c.preview||'')+'</span>';
      return '<a href="'+esc(c.url)+'" data-conv-id="'+esc(c.id)+'" class="chat-list__item '+(active?'is-active':'')+'">'
        +'<div class="chat-list__avatar">'+esc(c.initial)+'</div>'
        +'<div class="chat-list__body"><div class="chat-list__top"><strong class="chat-list__name">'+esc(c.name)+'</strong><span class="chat-list__time">'+esc(c.time||'')+'</span></div>'
        +'<div class="chat-list__bottom"><span class="chat-list__preview">'+tick+prevHtml+'</span>'+badge+'</div></div></a>';
    }).join('');
  }
  function poll(){
    fetch(listUrl,{headers:{'Accept':'application/json'}})
      .then(function(r){ return r.json(); })
      .then(function(d){ if(d.conversations) render(d.conversations); })
      .catch(function(){});
  }
  setInterval(poll, 5000);
})();
</script>
@endpush

@push('scripts')
<script>
(function(){
  var input = document.getElementById('chatUserSearch');
  var list = document.getElementById('chatList');
  if(!input || !list) return;
  function apply(){
    var q = (input.value || '').trim().toLowerCase();
    list.querySelectorAll('.chat-list__item').forEach(function(item){
      var nameEl = item.querySelector('.chat-list__name');
      var name = ((nameEl ? nameEl.textContent : item.textContent) || '').toLowerCase();
      item.classList.toggle('is-hidden', !!q && name.indexOf(q) === -1);
    });
    var empty = list.querySelector('.chat-list-search-empty');
    var anyVisible = !!list.querySelector('.chat-list__item:not(.is-hidden)');
    if(q && !anyVisible){
      if(!empty){ empty = document.createElement('div'); empty.className='p-4 text-center text-muted chat-list-search-empty'; empty.textContent='User tidak ditemukan.'; list.appendChild(empty); }
      empty.style.display='';
    } else if(empty){ empty.style.display='none'; }
  }
  input.addEventListener('input', apply);
  new MutationObserver(function(){ if((input.value||'').trim()) apply(); }).observe(list,{childList:true});
})();
</script>
@endpush
