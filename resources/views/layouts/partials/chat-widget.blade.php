{{-- Floating Chat Widget (DRVN.STORE) --}}
<div id="drvnChatWidget" class="drvn-cw" aria-live="polite">
    <button type="button" class="drvn-cw__fab" id="drvnCwFab" aria-label="Buka chat" aria-haspopup="dialog" aria-expanded="false">
        <span class="drvn-cw__fab-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        </span>
        <span class="drvn-cw__fab-text">Chat</span>
        <span class="drvn-cw__badge" id="drvnCwBadge" style="display:none;">0</span>
    </button>

    <div class="drvn-cw__panel" id="drvnCwPanel" role="dialog" aria-label="Chat with penjual" aria-modal="false" aria-hidden="true">
        <div class="drvn-cw__header">
            <div class="drvn-cw__header-info">
                <div class="drvn-cw__avatar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
                <div>
                    <div class="drvn-cw__title">Chat</div>
                    <div class="drvn-cw__subtitle">DRVN.STORE Support</div>
                </div>
            </div>
            <div class="drvn-cw__header-actions">
                <button type="button" class="drvn-cw__icon-btn" id="drvnCwClose" aria-label="Tutup chat">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        <div class="drvn-cw__body" id="drvnCwBody">
            @auth
                <div class="drvn-cw__messages" id="drvnCwMessages" aria-live="polite">
                    <div class="drvn-cw__empty" id="drvnCwEmpty">
                        <div class="drvn-cw__empty-icon">💬</div>
                        <div class="drvn-cw__empty-title">{{ __('ui.no_messages') }}</div>
                        <div class="drvn-cw__empty-text">{{ __('ui.start_chat') }}</div>
                    </div>
                </div>
                <div class="drvn-cw__preview" id="drvnCwPreview" style="display:none;">
                    <img id="drvnCwPreviewImg" src="" alt="Preview">
                    <button type="button" id="drvnCwPreviewRemove" class="drvn-cw__preview-remove" aria-label="Remove image">&times;</button>
                </div>
                <form class="drvn-cw__compose" id="drvnCwForm" autocomplete="off">
                    <label class="drvn-cw__attach" for="drvnCwImage" title="Lampirkan gambar">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </label>
                    <input type="file" id="drvnCwImage" accept="image/*" hidden>
                    <input type="file" id="drvnCwCameraCapture" accept="image/*" capture="environment" hidden>
                    <button type="button" class="drvn-cw__attach" id="drvnCwCameraBtn" title="Ambil foto">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    </button>
                    <textarea id="drvnCwInput" class="drvn-cw__input" rows="1" placeholder="Tulis pesan..." maxlength="2000" aria-label="Tulis pesan"></textarea>
                    <button type="submit" class="drvn-cw__send" id="drvnCwSend" aria-label="Send message" disabled>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                </form>
                <div id="drvnCwWebcam" class="drvn-cw__webcam" style="display:none;">
                    <div class="drvn-cw__webcam-dialog">
                        <div class="drvn-cw__webcam-head"><strong>Ambil Foto</strong><button type="button" id="drvnCwWebcamClose" class="drvn-cw__webcam-x">&times;</button></div>
                        <div class="drvn-cw__webcam-body"><video id="drvnCwWebcamVideo" autoplay playsinline muted></video><canvas id="drvnCwWebcamCanvas" style="display:none;"></canvas></div>
                        <div class="drvn-cw__webcam-foot">
                            <button type="button" id="drvnCwWebcamCancel" class="drvn-cw__webcam-btn drvn-cw__webcam-btn--ghost">Cancel</button>
                            <button type="button" id="drvnCwWebcamCapture" class="drvn-cw__webcam-btn drvn-cw__webcam-btn--primary">Ambil Foto</button>
                        </div>
                    </div>
                </div>
            @else
                <div class="drvn-cw__guest">
                    <div class="drvn-cw__empty-icon">🔒</div>
                    <div class="drvn-cw__empty-title">Login for mulai chat</div>
                    <div class="drvn-cw__empty-text">Sign in to your account agar bisa mengirim pesan ke admin DRVN.STORE.</div>
                    <a href="{{ route('login') }}" class="drvn-cw__login-btn">Login</a>
                </div>
            @endauth
        </div>
    </div>
</div>

<style>
.drvn-cw{--cw-bg:#111827;--cw-msg-bg:#0b141a;--cw-border:#1f2937;--cw-text:#e9edef;--cw-muted:#8696a0;--cw-me:#005c4b;--cw-other:#202c33;--cw-accent:#00a884;position:fixed;right:20px;bottom:calc(16px + env(safe-area-inset-bottom,0px));z-index:1150;font-family:'Poppins',sans-serif;}
.drvn-cw__fab{position:relative;display:inline-flex;align-items:center;gap:10px;padding:13px 20px;border:1px solid rgba(255,255,255,.18);border-radius:999px;background:linear-gradient(135deg,#6366F1 0%,#7C3AED 50%,#8B5CF6 100%);color:#fff;font-size:14px;font-weight:600;letter-spacing:.01em;cursor:pointer;box-shadow:0 12px 28px rgba(99,102,241,.4),0 2px 6px rgba(0,0,0,.08),inset 0 1px 0 rgba(255,255,255,.2);transition:transform .25s cubic-bezier(.4,0,.2,1),box-shadow .25s ease,opacity .22s ease,visibility .22s ease;transform-origin:bottom right;overflow:visible;isolation:isolate;}
.drvn-cw__fab::before{content:'';position:absolute;inset:-3px;border-radius:999px;background:linear-gradient(135deg,rgba(99,102,241,.35),rgba(139,92,246,.35));z-index:-1;opacity:0;transition:opacity .25s ease;filter:blur(8px);}
.drvn-cw__fab::after{content:'';position:absolute;top:1px;left:14px;right:14px;height:40%;border-radius:999px;background:linear-gradient(180deg,rgba(255,255,255,.22),rgba(255,255,255,0));pointer-events:none;}
.drvn-cw__fab:hover{transform:translateY(-3px) scale(1.02);box-shadow:0 18px 36px rgba(99,102,241,.48),0 4px 10px rgba(0,0,0,.1),inset 0 1px 0 rgba(255,255,255,.25);}
.drvn-cw__fab:hover::before{opacity:1;}
.drvn-cw__fab:active{transform:translateY(-1px) scale(.99);}
.drvn-cw__fab:focus-visible,.drvn-cw__icon-btn:focus-visible,.drvn-cw__send:focus-visible,.drvn-cw__attach:focus-visible,.drvn-cw__input:focus-visible,.drvn-cw__login-btn:focus-visible{outline:2px solid #818CF8;outline-offset:3px;}
.drvn-cw__fab-icon{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.14);}
.drvn-cw__fab-text{position:relative;}
.drvn-cw__badge{position:absolute;top:-5px;right:-2px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#EF4444;color:#fff;font-size:11px;font-weight:700;line-height:20px;text-align:center;box-shadow:0 0 0 3px #fff,0 4px 10px rgba(239,68,68,.4);}
@keyframes drvn-cw-pulse{0%,100%{box-shadow:0 12px 28px rgba(99,102,241,.4),0 2px 6px rgba(0,0,0,.08),inset 0 1px 0 rgba(255,255,255,.2);}50%{box-shadow:0 14px 34px rgba(99,102,241,.55),0 0 0 6px rgba(99,102,241,.12),inset 0 1px 0 rgba(255,255,255,.2);}}
.drvn-cw__fab.has-unread{animation:drvn-cw-pulse 2.2s ease-in-out infinite;}
.drvn-cw:not(.is-ready) .drvn-cw__panel,.drvn-cw:not(.is-ready) .drvn-cw__fab{transition:none !important;}
.drvn-cw__panel{position:absolute;right:0;bottom:calc(-8px - env(safe-area-inset-bottom,0px));width:min(380px,calc(100vw - 24px));height:min(600px,calc(100vh - 32px));background:var(--cw-bg);border:1px solid var(--cw-border);border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.45);display:flex;flex-direction:column;overflow:hidden;opacity:0;transform:translateY(24px) scale(.18);transform-origin:bottom right;pointer-events:none;transition:opacity .28s cubic-bezier(.4,0,.2,1),transform .32s cubic-bezier(.34,1.2,.64,1);}
.drvn-cw.is-open .drvn-cw__panel{opacity:1;transform:translateY(0) scale(1);pointer-events:auto;}
.drvn-cw.is-open .drvn-cw__fab{opacity:0;visibility:hidden;transform:scale(.8);pointer-events:none;}
.drvn-cw__header{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#111827;color:#F9FAFB;border-bottom:1px solid #1f2937;}
.drvn-cw__header-info{display:flex;align-items:center;gap:10px;}
.drvn-cw__avatar{width:36px;height:36px;border-radius:50%;background:#202c33;color:#00a884;display:flex;align-items:center;justify-content:center;}
.drvn-cw__title{font-size:14px;font-weight:700;line-height:1.2;color:#F9FAFB;}
.drvn-cw__subtitle{font-size:11px;color:#9CA3AF;}
.drvn-cw__header-actions{display:flex;gap:4px;}
.drvn-cw__icon-btn{width:32px;height:32px;border:none;border-radius:8px;background:#1f2937;color:#e5e7eb;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;}
.drvn-cw__icon-btn:hover{background:#374151;}
.drvn-cw__body{flex:1;display:flex;flex-direction:column;min-height:0;background:var(--cw-bg);}
.drvn-cw__messages{flex:1;overflow-y:auto;padding:14px;background-color:#0b141a;background-image:url("{{ asset('images/chat-doodle.svg') }}?v={{ file_exists(public_path('images/chat-doodle.svg')) ? filemtime(public_path('images/chat-doodle.svg')) : time() }}");background-repeat:repeat;background-size:600px 600px;scrollbar-width:none;-ms-overflow-style:none;}
.drvn-cw__messages::-webkit-scrollbar{display:none;}
.drvn-cw__empty,.drvn-cw__guest{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:24px;color:#8696a0;background:#0b141a;}
.drvn-cw__empty-icon{font-size:34px;margin-bottom:10px;line-height:1;}
.drvn-cw__empty-title{font-size:14px;font-weight:600;color:#e9edef;margin-bottom:4px;}
.drvn-cw__empty-text{font-size:12px;line-height:1.5;max-width:240px;color:#8696a0;}
.drvn-cw__login-btn{margin-top:14px;display:inline-flex;align-items:center;justify-content:center;padding:10px 18px;border-radius:10px;background:#00a884;color:#111b21;text-decoration:none;font-size:13px;font-weight:600;}
.drvn-cw__msg{display:flex;margin-bottom:10px;}
.drvn-cw__msg.is-me{justify-content:flex-end;}
.drvn-cw__msg.is-admin{justify-content:flex-start;}
.drvn-cw__bubble{max-width:82%;padding:9px 11px;border-radius:14px;font-size:13px;line-height:1.45;box-shadow:0 1px 2px rgba(0,0,0,.2);word-wrap:break-word;}
.drvn-cw__msg.is-me .drvn-cw__bubble{background:#005c4b;color:#e9edef;border-bottom-right-radius:4px;}
.drvn-cw__msg.is-admin .drvn-cw__bubble{background:#202c33;color:#e9edef;border-bottom-left-radius:4px;}
.drvn-cw__bubble.is-image-only{background:transparent !important;box-shadow:none !important;padding:0;}
.drvn-cw__bubble.is-image-only .drvn-cw__img{border-radius:14px;}
.drvn-cw__bubble.is-image-only .drvn-cw__meta{padding:2px 4px 0;}
.drvn-cw__bubble.has-image{box-shadow:none !important;padding:0;overflow:hidden;border-radius:14px;}
.drvn-cw__bubble.has-image .drvn-cw__img{width:100%;max-height:260px;border-radius:0;display:block;margin-bottom:0;}
.drvn-cw__bubble.has-image .drvn-cw__text{padding:6px 10px 1px;margin:0;font-size:13px;line-height:1.4;background:transparent !important;}
.drvn-cw__bubble.has-image .drvn-cw__meta{padding:0 10px 6px;margin-top:0;font-size:10px;line-height:1.2;background:transparent !important;}
.drvn-cw__msg.is-me .drvn-cw__bubble.has-image{background:#005c4b !important;}
.drvn-cw__msg.is-me .drvn-cw__bubble.has-image .drvn-cw__text{color:#e9edef;}
.drvn-cw__msg.is-me .drvn-cw__bubble.has-image .drvn-cw__meta{color:#86bbaf;}
.drvn-cw__msg.is-admin .drvn-cw__bubble.has-image{background:#202c33 !important;}
.drvn-cw__msg.is-admin .drvn-cw__bubble.has-image .drvn-cw__text{color:#e9edef;}
.drvn-cw__msg.is-admin .drvn-cw__bubble.has-image .drvn-cw__meta{color:#8696a0;}
.drvn-cw__text{white-space:pre-wrap;}
.drvn-cw__img{display:block;max-width:220px;width:100%;border-radius:10px;margin-bottom:6px;}
.drvn-cw__product{display:flex;gap:8px;padding:8px;border-radius:10px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);text-decoration:none;color:inherit;margin-bottom:6px;}
.drvn-cw__product-img{width:52px;height:52px;border-radius:8px;object-fit:cover;background:#374151;flex:0 0 52px;}
.drvn-cw__product-body{min-width:0;flex:1;}
.drvn-cw__product-label{font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#a5b4fc;margin-bottom:2px;}
.drvn-cw__product-title{font-size:12px;font-weight:600;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.drvn-cw__product-price{font-size:11px;margin-top:2px;opacity:.9;}
.drvn-cw__meta{font-size:10px;margin-top:4px;opacity:.75;text-align:right;color:#d1d7db;}
.drvn-cw__ticks{display:inline-flex;vertical-align:middle;margin-left:3px;color:#8696a0;}
.drvn-cw__ticks.is-read{color:#53bdeb;}
.drvn-cw__date{display:flex;justify-content:center;margin:8px 0 12px;}
.drvn-cw__date span{font-size:11px;font-weight:600;color:#d1d7db;background:rgba(32,44,51,.92);padding:4px 10px;border-radius:999px;box-shadow:0 1px 2px rgba(0,0,0,.2);}
.drvn-cw__preview{padding:10px 14px 0;background:#111827;border-top:1px solid #1f2937;position:relative;width:fit-content;max-width:100%;}
.drvn-cw__preview img{width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #374151;display:block;}
.drvn-cw__preview-remove{position:absolute;top:4px;right:8px;width:22px;height:22px;border:none;border-radius:50%;background:rgba(0,0,0,.55);color:#fff;cursor:pointer;line-height:1;}
.drvn-cw__compose{display:flex;align-items:flex-end;gap:8px;padding:12px 14px;background:#111827;border-top:1px solid #1f2937;}
.drvn-cw__attach{width:38px;height:38px;border-radius:10px;border:none;background:#202c33;color:#e9edef;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:0 0 38px;margin:0;transition:background .2s ease,color .2s ease,transform .15s ease;}
.drvn-cw__attach:hover,.drvn-cw__attach:focus-visible{background:#2a3942;color:#00a884;transform:translateY(-1px);}
.drvn-cw__attach:active{transform:translateY(0);}
.drvn-cw__compose textarea.drvn-cw__input,
.drvn-cw__input{flex:1;min-height:38px;max-height:96px;resize:none;border:1px solid #374151 !important;border-radius:10px;padding:9px 12px;font-size:13px;line-height:1.4;color:#e9edef !important;background:#202c33 !important;background-color:#202c33 !important;-webkit-text-fill-color:#e9edef !important;caret-color:#e9edef;outline:none;scrollbar-width:none;}
.drvn-cw__input::-webkit-scrollbar{display:none;}
.drvn-cw__compose textarea.drvn-cw__input::placeholder,
.drvn-cw__input::placeholder{color:#8696a0 !important;-webkit-text-fill-color:#8696a0 !important;opacity:1;}
.drvn-cw__compose textarea.drvn-cw__input:focus,
.drvn-cw__input:focus{border-color:#00a884 !important;box-shadow:0 0 0 3px rgba(0,168,132,.15) !important;background:#202c33 !important;background-color:#202c33 !important;color:#e9edef !important;-webkit-text-fill-color:#e9edef !important;}
.drvn-cw__send{width:38px;height:38px;border:none;border-radius:10px;background:#00a884;color:#111b21;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:0 0 38px;}
.drvn-cw__send:disabled{opacity:.5;cursor:not-allowed;}
.drvn-cw__webcam{position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:12000;display:flex;align-items:center;justify-content:center;padding:16px;}
.drvn-cw__webcam-dialog{width:min(100%,520px);background:#111827;color:#e5e7eb;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.45);}
.drvn-cw__webcam-head{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #1f2937;}
.drvn-cw__webcam-x{background:none;border:none;color:#9ca3af;font-size:24px;line-height:1;cursor:pointer;}
.drvn-cw__webcam-body{padding:12px;background:#000;}
.drvn-cw__webcam-body video{width:100%;max-height:60vh;border-radius:10px;background:#000;display:block;}
.drvn-cw__webcam-foot{display:flex;justify-content:flex-end;gap:10px;padding:14px 16px;border-top:1px solid #1f2937;}
.drvn-cw__webcam-btn{border-radius:10px;padding:10px 14px;font-size:13px;font-weight:600;border:1px solid transparent;cursor:pointer;}
.drvn-cw__webcam-btn--ghost{background:#1f2937;color:#e5e7eb;border-color:#374151;}
.drvn-cw__webcam-btn--primary{background:#00a884;color:#111b21;}
@media (max-width: 767.98px){
  .drvn-cw{right:14px;bottom:calc(14px + env(safe-area-inset-bottom,0px));}
  .drvn-cw__fab{width:54px;height:54px;padding:0;border-radius:50%;justify-content:center;}
  .drvn-cw__fab-text{display:none;}
  .drvn-cw__panel{position:fixed;top:var(--cw-vt,0px);left:0;right:0;bottom:var(--cw-vb,0px);width:100%;height:auto;max-height:none;border-radius:0;border:none;transform:translateY(16px);transform-origin:bottom center;overscroll-behavior:contain;background:#0b141a;}
  .drvn-cw.is-open .drvn-cw__panel{transform:translateY(0);}
  .drvn-cw.is-open .drvn-cw__fab{display:none;}
  .drvn-cw__header{padding-top:calc(14px + env(safe-area-inset-top,0px));}
  .drvn-cw__compose{padding-bottom:max(12px, env(safe-area-inset-bottom,0px));}
}
</style>

<script>
(function(){
  var widget = document.getElementById('drvnChatWidget');
  if (!widget) return;
  requestAnimationFrame(function(){ requestAnimationFrame(function(){ widget.classList.add('is-ready'); }); });
  var fab = document.getElementById('drvnCwFab');
  var panel = document.getElementById('drvnCwPanel');
  var closeBtn = document.getElementById('drvnCwClose');
  var badge = document.getElementById('drvnCwBadge');
  var messagesEl = document.getElementById('drvnCwMessages');
  var form = document.getElementById('drvnCwForm');
  var input = document.getElementById('drvnCwInput');
  var sendBtn = document.getElementById('drvnCwSend');
  var imageInput = document.getElementById('drvnCwImage');
  var cameraCapture = document.getElementById('drvnCwCameraCapture');
  var cameraBtn = document.getElementById('drvnCwCameraBtn');
  var webcamModal = document.getElementById('drvnCwWebcam');
  var webcamVideo = document.getElementById('drvnCwWebcamVideo');
  var webcamCanvas = document.getElementById('drvnCwWebcamCanvas');
  var webcamCapture = document.getElementById('drvnCwWebcamCapture');
  var webcamClose = document.getElementById('drvnCwWebcamClose');
  var webcamCancel = document.getElementById('drvnCwWebcamCancel');
  var webcamStream = null;
  var previewWrap = document.getElementById('drvnCwPreview');
  var previewImg = document.getElementById('drvnCwPreviewImg');
  var previewRemove = document.getElementById('drvnCwPreviewRemove');
  var emptyEl = document.getElementById('drvnCwEmpty');
  var isAuth = {{ auth()->check() ? 'true' : 'false' }};
  var fetchUrl = @json(auth()->check() ? route('user.chat.fetch') : null);
  var storeUrl = @json(auth()->check() ? route('user.chat.store') : null);
  var unreadUrl = @json(auth()->check() ? route('user.chat.unread') : null);
  var csrf = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : '';
  var lastId = 0;
  var lastDateKey = null;
  var pollTimer = null;
  var unreadTimer = null;
  var selectedFile = null;
  var loaded = false;
  var draftKey = 'drvn_cw_draft';
  var openKey = 'drvn_cw_open';
  var historyPushed = false;

  function syncViewport(){
    if(!panel) return;
    var mobile = window.matchMedia('(max-width: 767.98px)').matches;
    if(!mobile || !widget.classList.contains('is-open')){
      panel.style.removeProperty('--cw-vt');
      panel.style.removeProperty('--cw-vb');
      return;
    }
    var vv = window.visualViewport;
    var h = vv ? vv.height : window.innerHeight;
    var t = vv ? vv.offsetTop : 0;
    var b = Math.max(0, window.innerHeight - (t + h));
    panel.style.setProperty('--cw-vt', t + 'px');
    panel.style.setProperty('--cw-vb', b + 'px');
    // Prevent layout-viewport scroll from creating a white gap under the panel on mobile.
    if((window.scrollY || window.pageYOffset)) window.scrollTo(0, 0);
    // Keep latest messages visible when keyboard opens/resizes.
    if(messagesEl){
      var nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 140;
      if(nearBottom) scrollBottom();
    }
  }
  if(window.visualViewport){
    window.visualViewport.addEventListener('resize', syncViewport);
    window.visualViewport.addEventListener('scroll', syncViewport);
  }
  window.addEventListener('orientationchange', function(){ setTimeout(syncViewport, 120); });

  function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];}); }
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
  function scrollBottom(){ if(messagesEl) messagesEl.scrollTop = messagesEl.scrollHeight; }
  function setBadge(n){
    n = parseInt(n||0,10);
    if(!badge) return;
    if(n > 0){ badge.style.display=''; badge.textContent = n>99 ? '99+' : String(n); fab.classList.add('has-unread'); }
    else { badge.style.display='none'; badge.textContent='0'; fab.classList.remove('has-unread'); }
  }
  function updateSendState(){ if(sendBtn && input) sendBtn.disabled = !(input.value.trim() || selectedFile); }
  function setPreview(file){
    selectedFile = file || null;
    if(!previewWrap || !previewImg) { updateSendState(); return; }
    if(file){ previewImg.src = URL.createObjectURL(file); previewWrap.style.display='inline-block'; }
    else { previewImg.src=''; previewWrap.style.display='none'; if(imageInput) imageInput.value=''; }
    updateSendState();
  }
  function renderMessage(m){
    if(!messagesEl) return;
    if(emptyEl) emptyEl.style.display='none';
    var existingEmpty = document.getElementById('drvnCwEmpty');
    if(existingEmpty) existingEmpty.style.display='none';
    if(m.date_key && m.date_key !== lastDateKey){
      var sep = document.createElement('div');
      sep.className = 'drvn-cw__date';
      sep.innerHTML = '<span>'+esc(m.date_label || m.date_key)+'</span>';
      messagesEl.appendChild(sep);
      lastDateKey = m.date_key;
    }
    var wrap = document.createElement('div');
    wrap.className = 'drvn-cw__msg ' + (m.is_admin ? 'is-admin' : 'is-me');
    wrap.dataset.createdAt = m.created_at_iso || '';
    var product = '';
    if (m.product) {
      var pimg = m.product.image_url ? '<img src="'+esc(m.product.image_url)+'" alt="'+esc(m.product.title||'Product')+'" class="drvn-cw__product-img">' : '<div class="drvn-cw__product-img"></div>';
      product = '<a href="'+esc(m.product.url||'#')+'" class="drvn-cw__product" target="_blank">'+pimg+'<div class="drvn-cw__product-body"><div class="drvn-cw__product-label">Product</div><div class="drvn-cw__product-title">'+esc(m.product.title||'Product')+'</div><div class="drvn-cw__product-price">'+esc(m.product.price_formatted||'')+'</div></div></a>';
    }
    var img = m.image_url ? '<a href="'+esc(m.image_url)+'" target="_blank"><img src="'+esc(m.image_url)+'" alt="Image" class="drvn-cw__img"></a>' : '';
    var body = m.body ? '<div class="drvn-cw__text">'+esc(m.body).replace(/\n/g,'<br>')+'</div>' : '';
    var ticks = m.is_mine ? '<span class="drvn-cw__ticks '+(m.is_read?'is-read':'')+'"><svg width="16" height="11" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>' : '';
    var imageOnly = !!(m.image_url && !m.body && !m.product);
    var hasImage = !!(m.image_url && !imageOnly);
    wrap.innerHTML = '<div class="drvn-cw__bubble'+(imageOnly?' is-image-only':(hasImage?' has-image':''))+'">'+product+img+body+'<div class="drvn-cw__meta">'+esc(m.created_at || '')+' '+ticks+'</div></div>';
    messagesEl.appendChild(wrap);
    lastId = Math.max(lastId, parseInt(m.id,10)||0);
  }
  function updateReadTicks(adminLastReadAt){
    if(!adminLastReadAt || !messagesEl) return;
    var readTs = Date.parse(adminLastReadAt);
    if(isNaN(readTs)) return;
    messagesEl.querySelectorAll('.drvn-cw__msg.is-me[data-created-at]').forEach(function(el){
      var ts = Date.parse(el.getAttribute('data-created-at'));
      var tick = el.querySelector('.drvn-cw__ticks');
      if(tick && !isNaN(ts) && ts <= readTs) tick.classList.add('is-read');
    });
  }
  function loadMessages(){
    if(!isAuth || !fetchUrl || loaded) return;
    fetch(fetchUrl + '?after=0', {headers:{'Accept':'application/json'}})
      .then(function(r){return r.json();})
      .then(function(data){
        if(messagesEl){
          messagesEl.innerHTML = '<div class="drvn-cw__empty" id="drvnCwEmpty"><div class="drvn-cw__empty-icon">💬</div><div class="drvn-cw__empty-title">{{ __('ui.no_messages') }}</div><div class="drvn-cw__empty-text">{{ __('ui.start_chat') }}</div></div>';
          emptyEl = document.getElementById('drvnCwEmpty');
          lastId = 0; lastDateKey = null;
        }
        (data.messages||[]).forEach(renderMessage);
        if(data.conversation && data.conversation.admin_last_read_at) updateReadTicks(data.conversation.admin_last_read_at);
        loaded = true;
        scrollBottom();
        setBadge(0);
      }).catch(function(){});
  }
  function pollMessages(){
    if(!isAuth || !fetchUrl || !widget.classList.contains('is-open')) return;
    fetch(fetchUrl + '?after=' + lastId, {headers:{'Accept':'application/json'}})
      .then(function(r){return r.json();})
      .then(function(data){
        if(data.conversation && data.conversation.admin_last_read_at) updateReadTicks(data.conversation.admin_last_read_at);
        var msgs = data.messages || [];
        if(msgs.length){
          var nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 120;
          msgs.forEach(renderMessage);
          if(nearBottom) scrollBottom();
          setBadge(0);
        }
      }).catch(function(){});
  }
  function pollUnread(){
    if(!isAuth || !unreadUrl || widget.classList.contains('is-open')) return;
    fetch(unreadUrl, {headers:{'Accept':'application/json'}})
      .then(function(r){return r.json();})
      .then(function(d){ setBadge(d.unread || 0); })
      .catch(function(){});
  }
  var prevBodyOverflow = '';
  function lockBodyScroll(){
    if(!window.matchMedia('(max-width: 767.98px)').matches) return;
    prevBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
  }
  function unlockBodyScroll(){
    document.body.style.overflow = prevBodyOverflow;
  }

  function openPanel(skipHistory){
    if(widget.classList.contains('is-open')) return;
    widget.classList.add('is-open');
    panel.setAttribute('aria-hidden','false');
    fab.setAttribute('aria-expanded','true');
    try{ sessionStorage.setItem(openKey,'1'); }catch(e){}
    if(!skipHistory){
      try{ history.pushState({drvnCwOpen:true}, ''); historyPushed = true; }catch(e){}
    }
    lockBodyScroll();
    syncViewport();
    if(isAuth){
      loadMessages();
      setTimeout(function(){ if(input) input.focus(); syncViewport(); }, 220);
      clearInterval(pollTimer); pollTimer = setInterval(pollMessages, 4000);
      setBadge(0);
    }
  }
  function stopWebcam(){
    if(webcamStream){ webcamStream.getTracks().forEach(function(t){t.stop();}); webcamStream=null; }
    if(webcamVideo) webcamVideo.srcObject=null;
    if(webcamModal) webcamModal.style.display='none';
  }
  async function openWebcam(){
    if(!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia) || !window.isSecureContext){
      if(cameraCapture) { cameraCapture.click(); return; }
      if(imageInput) { imageInput.click(); return; }
      alert('Kamera tidak didukung di browser ini.');
      return;
    }
    try{
      webcamStream = await navigator.mediaDevices.getUserMedia({video:{facingMode:'user'}, audio:false});
      if(webcamVideo) webcamVideo.srcObject = webcamStream;
      if(webcamModal) webcamModal.style.display='flex';
    }catch(e){
      // Fallback for mobile/permission issues: use native file capture.
      if(cameraCapture) { cameraCapture.click(); return; }
      alert('Tidak dapat mengakses kamera. Pastikan izin kamera diberikan dan halaman dibuka via HTTPS.');
    }
  }
  function openCamera(){
    var isMobile = window.matchMedia('(max-width: 767.98px)').matches || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
    if(isMobile && cameraCapture){
      cameraCapture.click();
      return;
    }
    openWebcam();
  }

  function closePanel(fromPopstate){
    if(!widget.classList.contains('is-open')) return;
    widget.classList.remove('is-open');
    panel.setAttribute('aria-hidden','true');
    fab.setAttribute('aria-expanded','false');
    try{ sessionStorage.setItem(openKey,'0'); }catch(e){}
    clearInterval(pollTimer);
    stopWebcam();
    unlockBodyScroll();
    syncViewport();
    if(!fromPopstate && historyPushed){
      historyPushed = false;
      try{ history.back(); }catch(e){}
    } else {
      historyPushed = false;
    }
  }
  fab.addEventListener('click', function(){
    if(widget.classList.contains('is-open')) closePanel(); else openPanel();
  });
  if(closeBtn) closeBtn.addEventListener('click', closePanel);
  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape' && widget.classList.contains('is-open')) closePanel();
  });
  window.addEventListener('popstate', function(){
    if(widget.classList.contains('is-open')){
      closePanel(true);
    }
  });

  if(input){
    try{ var draft = sessionStorage.getItem(draftKey) || ''; if(draft) { input.value = draft; } }catch(e){}
    input.addEventListener('input', function(){
      this.style.height='auto'; this.style.height=Math.min(this.scrollHeight,96)+'px';
      updateSendState();
      try{ sessionStorage.setItem(draftKey, this.value); }catch(e){}
    });
    input.addEventListener('focus', function(){ setTimeout(syncViewport, 60); setTimeout(syncViewport, 300); });
    input.addEventListener('blur', function(){ setTimeout(syncViewport, 60); });
    input.addEventListener('keydown', function(e){
      if(e.key === 'Enter' && !e.shiftKey && !e.isComposing){
        e.preventDefault();
        if(form && !sendBtn.disabled){ if(form.requestSubmit) form.requestSubmit(); else form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true})); }
      }
    });
    updateSendState();
  }
  if(imageInput) imageInput.addEventListener('change', function(){
    var f = imageInput.files && imageInput.files[0]; setPreview(f || null);
  });
  if(cameraCapture) cameraCapture.addEventListener('change', function(){
    var f = cameraCapture.files && cameraCapture.files[0];
    if(f){ if(imageInput) imageInput.value=''; setPreview(f); }
    cameraCapture.value='';
  });
  if(previewRemove) previewRemove.addEventListener('click', function(){ setPreview(null); });
  if(cameraBtn) cameraBtn.addEventListener('click', openCamera);
  if(webcamClose) webcamClose.addEventListener('click', stopWebcam);
  if(webcamCancel) webcamCancel.addEventListener('click', stopWebcam);
  if(webcamModal) webcamModal.addEventListener('click', function(e){ if(e.target===webcamModal) stopWebcam(); });
  if(webcamCapture) webcamCapture.addEventListener('click', function(){
    if(!webcamVideo || !webcamCanvas) return;
    var wv=webcamVideo.videoWidth||1280, hv=webcamVideo.videoHeight||720;
    webcamCanvas.width=wv; webcamCanvas.height=hv;
    webcamCanvas.getContext('2d').drawImage(webcamVideo,0,0,wv,hv);
    webcamCanvas.toBlob(function(blob){
      if(!blob) return;
      var file = new File([blob],'camera-'+Date.now()+'.jpg',{type:'image/jpeg'});
      if(imageInput) imageInput.value='';
      setPreview(file);
      stopWebcam();
    },'image/jpeg',0.92);
  });

  if(form){
    form.addEventListener('submit', async function(e){
      e.preventDefault();
      if(!isAuth || !storeUrl) return;
      var body = input.value.trim();
      if(!body && !selectedFile) return;
      sendBtn.disabled = true;
      try{
        var fileToSend = selectedFile;
        if(fileToSend) fileToSend = await compressImage(fileToSend, 1600, 0.82);
        var fd = new FormData();
        fd.append('body', body);
        if(fileToSend) fd.append('image', fileToSend);
        var r = await fetch(storeUrl, {method:'POST', headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}, body:fd});
        var data = null;
        try { data = await r.json(); } catch(parseErr) { data = null; }
        if(!r.ok){
          var msg = (data && (data.message || (data.errors && (data.errors.image && data.errors.image[0]) || (data.errors.body && data.errors.body[0])))) || ('Gagal mengirim pesan (HTTP '+r.status+')');
          throw new Error(msg);
        }
        renderMessage(data.message);
        input.value = '';
        input.style.height='auto';
        setPreview(null);
        try{ sessionStorage.removeItem(draftKey); }catch(e){}
        scrollBottom();
      }catch(err){
        alert(err.message || 'Gagal mengirim pesan');
      }finally{
        sendBtn.disabled=false; updateSendState(); if(input) input.focus();
      }
    });
  }

  if(isAuth){
    pollUnread();
    unreadTimer = setInterval(pollUnread, 15000);
    try{
      if(sessionStorage.getItem(openKey) === '1') openPanel();
    }catch(e){}
  }
})();
</script>
