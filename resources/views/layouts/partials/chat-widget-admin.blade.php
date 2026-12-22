{{-- Admin Floating Chat Widget (storefront) --}}
<div id="drvnAdminChatWidget" class="drvn-acw" aria-live="polite">
    <button type="button" class="drvn-acw__fab" id="drvnAcwFab" aria-label="Buka chat admin" aria-haspopup="dialog" aria-expanded="false">
        <span class="drvn-acw__fab-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        </span>
        <span class="drvn-acw__fab-text">Chat</span>
        <span class="drvn-acw__badge" id="drvnAcwBadge" style="display:none;">0</span>
    </button>

    <div class="drvn-acw__panel" id="drvnAcwPanel" role="dialog" aria-label="Chat Admin" aria-modal="false" aria-hidden="true">
        <div class="drvn-acw__header">
            <div class="drvn-acw__header-left">
                <button type="button" class="drvn-acw__icon-btn drvn-acw__back" id="drvnAcwBack" aria-label="Back" style="display:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <div>
                    <div class="drvn-acw__title" id="drvnAcwTitle">Chat Customer</div>
                    <div class="drvn-acw__subtitle" id="drvnAcwSubtitle">Admin inbox</div>
                </div>
            </div>
            <button type="button" class="drvn-acw__icon-btn" id="drvnAcwClose" aria-label="Tutup chat">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="drvn-acw__body">
            <div class="drvn-acw__list" id="drvnAcwList"></div>
            <div class="drvn-acw__chat" id="drvnAcwChat" style="display:none;">
                <div class="drvn-acw__messages" id="drvnAcwMessages"></div>
                <div class="drvn-acw__preview" id="drvnAcwPreview" style="display:none;">
                    <img id="drvnAcwPreviewImg" src="" alt="Preview">
                    <button type="button" id="drvnAcwPreviewRemove" class="drvn-acw__preview-remove" aria-label="Remove image">&times;</button>
                </div>
                <form class="drvn-acw__compose" id="drvnAcwForm" autocomplete="off">
                    <label class="drvn-acw__attach" for="drvnAcwImage" title="Lampirkan gambar">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </label>
                    <input type="file" id="drvnAcwImage" accept="image/*" hidden>
                    <input type="file" id="drvnAcwCameraCaptureInput" accept="image/*" capture="environment" hidden>
                    <button type="button" class="drvn-acw__attach" id="drvnAcwCameraBtn" title="Ambil foto">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    </button>
                    <textarea id="drvnAcwInput" class="drvn-acw__input" rows="1" placeholder="Tulis balasan..." maxlength="2000"></textarea>
                    <button type="submit" class="drvn-acw__send" id="drvnAcwSend" disabled>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                </form>
                <div id="drvnAcwWebcam" class="drvn-acw__webcam" style="display:none;">
                    <div class="drvn-acw__webcam-dialog">
                        <div class="drvn-acw__webcam-head"><strong>Ambil Foto</strong><button type="button" id="drvnAcwWebcamClose" class="drvn-acw__webcam-x">&times;</button></div>
                        <div class="drvn-acw__webcam-body"><video id="drvnAcwWebcamVideo" autoplay playsinline muted></video><canvas id="drvnAcwWebcamCanvas" style="display:none;"></canvas></div>
                        <div class="drvn-acw__webcam-foot">
                            <button type="button" id="drvnAcwWebcamCancel" class="drvn-acw__webcam-btn drvn-acw__webcam-btn--ghost">Cancel</button>
                            <button type="button" id="drvnAcwWebcamCapture" class="drvn-acw__webcam-btn drvn-acw__webcam-btn--primary">Ambil Foto</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.drvn-acw{--cw-bg:#111827;--cw-border:#1f2937;--cw-text:#e9edef;--cw-muted:#8696a0;position:fixed;right:20px;bottom:calc(16px + env(safe-area-inset-bottom,0px));z-index:1150;font-family:'Poppins',sans-serif;}
.drvn-acw__fab{position:relative;display:inline-flex;align-items:center;gap:10px;padding:13px 20px;border:1px solid rgba(255,255,255,.18);border-radius:999px;background:linear-gradient(135deg,#6366F1 0%,#7C3AED 50%,#8B5CF6 100%);color:#fff;font-size:14px;font-weight:600;letter-spacing:.01em;cursor:pointer;box-shadow:0 12px 28px rgba(99,102,241,.4),0 2px 6px rgba(0,0,0,.08),inset 0 1px 0 rgba(255,255,255,.2);transition:transform .25s cubic-bezier(.4,0,.2,1),box-shadow .25s ease,opacity .22s ease,visibility .22s ease;transform-origin:bottom right;overflow:visible;isolation:isolate;}
.drvn-acw__fab::before{content:'';position:absolute;inset:-3px;border-radius:999px;background:linear-gradient(135deg,rgba(99,102,241,.35),rgba(139,92,246,.35));z-index:-1;opacity:0;transition:opacity .25s ease;filter:blur(8px);}
.drvn-acw__fab::after{content:'';position:absolute;top:1px;left:14px;right:14px;height:40%;border-radius:999px;background:linear-gradient(180deg,rgba(255,255,255,.22),rgba(255,255,255,0));pointer-events:none;}
.drvn-acw__fab:hover{transform:translateY(-3px) scale(1.02);box-shadow:0 18px 36px rgba(99,102,241,.48),0 4px 10px rgba(0,0,0,.1),inset 0 1px 0 rgba(255,255,255,.25);}
.drvn-acw__fab:hover::before{opacity:1;}
.drvn-acw__fab:active{transform:translateY(-1px) scale(.99);}
.drvn-acw__fab:focus-visible,.drvn-acw__icon-btn:focus-visible,.drvn-acw__send:focus-visible,.drvn-acw__attach:focus-visible,.drvn-acw__input:focus-visible{outline:2px solid #818CF8;outline-offset:3px;}
.drvn-acw__fab-icon{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.14);}
.drvn-acw__fab-text{position:relative;}
.drvn-acw__badge{position:absolute;top:-5px;right:-2px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#4F46E5;color:#fff;font-size:11px;font-weight:700;line-height:20px;text-align:center;box-shadow:0 0 0 3px #fff,0 4px 10px rgba(79,70,229,.4);}
@keyframes drvn-acw-pulse{0%,100%{box-shadow:0 12px 28px rgba(99,102,241,.4),0 2px 6px rgba(0,0,0,.08),inset 0 1px 0 rgba(255,255,255,.2);}50%{box-shadow:0 14px 34px rgba(99,102,241,.55),0 0 0 6px rgba(99,102,241,.12),inset 0 1px 0 rgba(255,255,255,.2);}}
.drvn-acw__fab.has-unread{animation:drvn-acw-pulse 2.2s ease-in-out infinite;}
.drvn-acw:not(.is-ready) .drvn-acw__panel,.drvn-acw:not(.is-ready) .drvn-acw__fab{transition:none !important;}
.drvn-acw__panel{position:absolute;right:0;bottom:calc(-8px - env(safe-area-inset-bottom,0px));width:min(380px,calc(100vw - 24px));height:min(600px,calc(100vh - 32px));background:var(--cw-bg);border:1px solid var(--cw-border);border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.45);display:flex;flex-direction:column;overflow:hidden;opacity:0;transform:translateY(24px) scale(.18);transform-origin:bottom right;pointer-events:none;transition:opacity .28s cubic-bezier(.4,0,.2,1),transform .32s cubic-bezier(.34,1.2,.64,1);}
.drvn-acw.is-open .drvn-acw__panel{opacity:1;transform:translateY(0) scale(1);pointer-events:auto;}
.drvn-acw.is-open .drvn-acw__fab{opacity:0;visibility:hidden;transform:scale(.8);pointer-events:none;}
.drvn-acw__header{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#111827;color:#F9FAFB;border-bottom:1px solid #1f2937;}
.drvn-acw__header-left{display:flex;align-items:center;gap:8px;min-width:0;}
.drvn-acw__title{font-size:14px;font-weight:700;color:#F9FAFB;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.drvn-acw__subtitle{font-size:11px;color:#9CA3AF;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.drvn-acw__icon-btn{width:32px;height:32px;border:none;border-radius:8px;background:#1f2937;color:#e5e7eb;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:0 0 32px;}
.drvn-acw__icon-btn:hover{background:#374151;}
.drvn-acw__body{flex:1;display:flex;flex-direction:column;min-height:0;}
.drvn-acw__list{flex:1;overflow-y:auto;background:#111827;scrollbar-width:none;}
.drvn-acw__list::-webkit-scrollbar{display:none;}
.drvn-acw__item{display:flex;gap:10px;padding:12px 14px;border-bottom:1px solid #1f2937;cursor:pointer;color:#e5e7eb;text-decoration:none;}
.drvn-acw__item:hover{background:#1f2937;}
.drvn-acw__item-avatar{width:38px;height:38px;border-radius:50%;background:#202c33;color:#00a884;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex:0 0 38px;}
.drvn-acw__item-body{min-width:0;flex:1;}
.drvn-acw__item-top{display:flex;justify-content:space-between;gap:8px;}
.drvn-acw__item-name{font-size:13px;font-weight:600;color:#f9fafb;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.drvn-acw__item-time{font-size:11px;color:#8696a0;white-space:nowrap;}
.drvn-acw__item-bottom{display:flex;justify-content:space-between;gap:8px;margin-top:2px;}
.drvn-acw__item-preview{font-size:12px;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:flex;align-items:center;gap:4px;}
.drvn-acw__item-tick{display:inline-flex;flex:0 0 auto;color:#8696a0;}
.drvn-acw__item-tick.is-read{color:#53bdeb;}
.drvn-acw__item-badge{min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#00a884;color:#111b21;font-size:10px;font-weight:700;line-height:18px;text-align:center;}
.drvn-acw__chat{flex:1;display:flex;flex-direction:column;min-height:0;}
.drvn-acw__messages{flex:1;overflow-y:auto;padding:14px;background-color:#0b141a;background-image:url("{{ asset('images/chat-doodle.svg') }}?v={{ file_exists(public_path('images/chat-doodle.svg')) ? filemtime(public_path('images/chat-doodle.svg')) : time() }}");background-repeat:repeat;background-size:600px 600px;scrollbar-width:none;}
.drvn-acw__messages::-webkit-scrollbar{display:none;}
.drvn-acw__msg{display:flex;margin-bottom:10px;}
.drvn-acw__msg.is-me{justify-content:flex-end;}
.drvn-acw__msg.is-user{justify-content:flex-start;}
.drvn-acw__bubble{max-width:82%;padding:9px 11px;border-radius:14px;font-size:13px;line-height:1.45;box-shadow:0 1px 2px rgba(0,0,0,.2);word-wrap:break-word;}
.drvn-acw__msg.is-me .drvn-acw__bubble{background:#005c4b;color:#e9edef;border-bottom-right-radius:4px;}
.drvn-acw__msg.is-user .drvn-acw__bubble{background:#202c33;color:#e9edef;border-bottom-left-radius:4px;}
.drvn-acw__bubble.is-image-only{background:transparent !important;box-shadow:none !important;padding:0;}
.drvn-acw__bubble.is-image-only .drvn-acw__img{border-radius:14px;}
.drvn-acw__bubble.is-image-only .drvn-acw__meta{padding:2px 4px 0;}
.drvn-acw__bubble.has-image{box-shadow:none !important;padding:0;overflow:hidden;border-radius:14px;}
.drvn-acw__bubble.has-image .drvn-acw__img{width:100%;max-height:260px;border-radius:0;display:block;margin-bottom:0;}
.drvn-acw__bubble.has-image .drvn-acw__text{padding:6px 10px 1px;margin:0;font-size:13px;line-height:1.4;background:transparent !important;}
.drvn-acw__bubble.has-image .drvn-acw__meta{padding:0 10px 6px;margin-top:0;font-size:10px;line-height:1.2;background:transparent !important;}
.drvn-acw__msg.is-me .drvn-acw__bubble.has-image{background:#005c4b !important;}
.drvn-acw__msg.is-me .drvn-acw__bubble.has-image .drvn-acw__text{color:#e9edef;}
.drvn-acw__msg.is-me .drvn-acw__bubble.has-image .drvn-acw__meta{color:#86bbaf;}
.drvn-acw__msg.is-user .drvn-acw__bubble.has-image{background:#202c33 !important;}
.drvn-acw__msg.is-user .drvn-acw__bubble.has-image .drvn-acw__text{color:#e9edef;}
.drvn-acw__msg.is-user .drvn-acw__bubble.has-image .drvn-acw__meta{color:#8696a0;}
.drvn-acw__text{white-space:pre-wrap;}
.drvn-acw__img{display:block;max-width:220px;width:100%;border-radius:10px;margin-bottom:6px;}
.drvn-acw__product{display:flex;gap:8px;padding:8px;border-radius:10px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);text-decoration:none;color:inherit;margin-bottom:6px;}
.drvn-acw__product-img{width:52px;height:52px;border-radius:8px;object-fit:cover;background:#374151;flex:0 0 52px;}
.drvn-acw__product-body{min-width:0;flex:1;}
.drvn-acw__product-label{font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#a5b4fc;margin-bottom:2px;}
.drvn-acw__product-title{font-size:12px;font-weight:600;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.drvn-acw__product-price{font-size:11px;margin-top:2px;opacity:.9;}
.drvn-acw__meta{font-size:10px;margin-top:4px;opacity:.75;text-align:right;color:#d1d7db;}
.drvn-acw__ticks{display:inline-flex;vertical-align:middle;margin-left:3px;color:#8696a0;}
.drvn-acw__ticks.is-read{color:#53bdeb;}
.drvn-acw__date{display:flex;justify-content:center;margin:8px 0 12px;}
.drvn-acw__date span{font-size:11px;font-weight:600;color:#d1d7db;background:rgba(32,44,51,.92);padding:4px 10px;border-radius:999px;}
.drvn-acw__preview{padding:10px 14px 0;background:#111827;border-top:1px solid #1f2937;position:relative;width:fit-content;}
.drvn-acw__preview img{width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #374151;display:block;}
.drvn-acw__preview-remove{position:absolute;top:4px;right:8px;width:22px;height:22px;border:none;border-radius:50%;background:rgba(0,0,0,.55);color:#fff;cursor:pointer;line-height:1;}
.drvn-acw__compose{display:flex;align-items:flex-end;gap:8px;padding:12px 14px;background:#111827;border-top:1px solid #1f2937;}
.drvn-acw__attach{width:38px;height:38px;border-radius:10px;border:none;background:#202c33;color:#e9edef;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:0 0 38px;margin:0;}
.drvn-acw__attach:hover{background:#374151;}
.drvn-acw__compose textarea.drvn-acw__input,
.drvn-acw__input{flex:1;min-height:38px;max-height:96px;resize:none;border:1px solid #374151 !important;border-radius:10px;padding:9px 12px;font-size:13px;line-height:1.4;color:#e9edef !important;background:#202c33 !important;background-color:#202c33 !important;-webkit-text-fill-color:#e9edef !important;caret-color:#e9edef;outline:none;scrollbar-width:none;}
.drvn-acw__input::-webkit-scrollbar{display:none;}
.drvn-acw__compose textarea.drvn-acw__input::placeholder,
.drvn-acw__input::placeholder{color:#8696a0 !important;-webkit-text-fill-color:#8696a0 !important;opacity:1;}
.drvn-acw__compose textarea.drvn-acw__input:focus,
.drvn-acw__input:focus{border-color:#00a884 !important;box-shadow:0 0 0 3px rgba(0,168,132,.15) !important;background:#202c33 !important;background-color:#202c33 !important;color:#e9edef !important;-webkit-text-fill-color:#e9edef !important;}
.drvn-acw__send{width:38px;height:38px;border:none;border-radius:10px;background:#00a884;color:#111b21;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex:0 0 38px;}
.drvn-acw__send:disabled{opacity:.5;cursor:not-allowed;}
.drvn-acw__empty{padding:24px;text-align:center;color:#8696a0;font-size:13px;}
.drvn-acw__webcam{position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:12000;display:flex;align-items:center;justify-content:center;padding:16px;}
.drvn-acw__webcam-dialog{width:min(100%,520px);background:#111827;color:#e5e7eb;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.45);}
.drvn-acw__webcam-head{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #1f2937;}
.drvn-acw__webcam-x{background:none;border:none;color:#9ca3af;font-size:24px;line-height:1;cursor:pointer;}
.drvn-acw__webcam-body{padding:12px;background:#000;}
.drvn-acw__webcam-body video{width:100%;max-height:60vh;border-radius:10px;background:#000;display:block;}
.drvn-acw__webcam-foot{display:flex;justify-content:flex-end;gap:10px;padding:14px 16px;border-top:1px solid #1f2937;}
.drvn-acw__webcam-btn{border-radius:10px;padding:10px 14px;font-size:13px;font-weight:600;border:1px solid transparent;cursor:pointer;}
.drvn-acw__webcam-btn--ghost{background:#1f2937;color:#e5e7eb;border-color:#374151;}
.drvn-acw__webcam-btn--primary{background:#00a884;color:#111b21;}
@media (max-width:767.98px){
  .drvn-acw{right:14px;bottom:calc(14px + env(safe-area-inset-bottom,0px));}
  .drvn-acw__fab{width:54px;height:54px;padding:0;border-radius:50%;justify-content:center;}
  .drvn-acw__fab-text{display:none;}
  .drvn-acw__panel{position:fixed;top:var(--acw-vt,0px);left:0;right:0;bottom:var(--acw-vb,0px);width:100%;height:auto;max-height:none;border-radius:0;border:none;transform:translateY(16px);transform-origin:bottom center;overscroll-behavior:contain;background:#0b141a;}
  .drvn-acw.is-open .drvn-acw__panel{transform:translateY(0);}
  .drvn-acw.is-open .drvn-acw__fab{display:none;}
  .drvn-acw__head{padding-top:calc(14px + env(safe-area-inset-top,0px));}
  .drvn-acw__compose,.drvn-acw__footer{padding-bottom:max(12px, env(safe-area-inset-bottom,0px));}
}
</style>

<script>
(function(){
  var w=document.getElementById('drvnAdminChatWidget'); if(!w) return;
  requestAnimationFrame(function(){ requestAnimationFrame(function(){ w.classList.add('is-ready'); }); });
  var fab=document.getElementById('drvnAcwFab'), panel=document.getElementById('drvnAcwPanel'), closeBtn=document.getElementById('drvnAcwClose'), backBtn=document.getElementById('drvnAcwBack');
  var badge=document.getElementById('drvnAcwBadge'), listEl=document.getElementById('drvnAcwList'), chatEl=document.getElementById('drvnAcwChat'), msgsEl=document.getElementById('drvnAcwMessages');
  var titleEl=document.getElementById('drvnAcwTitle'), subEl=document.getElementById('drvnAcwSubtitle');
  var form=document.getElementById('drvnAcwForm'), input=document.getElementById('drvnAcwInput'), sendBtn=document.getElementById('drvnAcwSend'), imgInput=document.getElementById('drvnAcwImage');
  var prevWrap=document.getElementById('drvnAcwPreview'), prevImg=document.getElementById('drvnAcwPreviewImg'), prevRm=document.getElementById('drvnAcwPreviewRemove');
  var cameraBtn=document.getElementById('drvnAcwCameraBtn'), webcamModal=document.getElementById('drvnAcwWebcam'), webcamVideo=document.getElementById('drvnAcwWebcamVideo'), webcamCanvas=document.getElementById('drvnAcwWebcamCanvas'), webcamCapture=document.getElementById('drvnAcwWebcamCapture'), webcamClose=document.getElementById('drvnAcwWebcamClose'), webcamCancel=document.getElementById('drvnAcwWebcamCancel'), webcamStream=null;
  var listUrl=@json(route('admin.chats.list')), fetchTpl=@json(route('admin.chats.fetch', ['conversation'=>'__ID__'])), storeTpl=@json(route('admin.chats.store', ['conversation'=>'__ID__']));
  var csrf=document.querySelector('meta[name="csrf-token"]')?document.querySelector('meta[name="csrf-token"]').getAttribute('content'):'';
  var currentId=null,lastId=0,lastDateKey=null,selectedFile=null,pollTimer=null,listTimer=null,loadedList=false,historyPushed=false,convHistoryPushed=false;
  function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});}
  function compressImage(file, maxDim, quality){
    maxDim = maxDim || 1600; quality = quality || 0.82;
    return new Promise(function(resolve){
      if(!file || !file.type || !/^image\/(jpe?g|png|webp|heic|heif)$/i.test(file.type)) { resolve(file); return; }
      var img = new Image(); var url = URL.createObjectURL(file);
      img.onload = function(){
        try{
          var w=img.width,h=img.height,scale=Math.min(1,maxDim/Math.max(w,h));
          var cw=Math.round(w*scale), ch=Math.round(h*scale);
          var canvas=document.createElement('canvas'); canvas.width=cw; canvas.height=ch;
          canvas.getContext('2d').drawImage(img,0,0,cw,ch);
          canvas.toBlob(function(blob){
            URL.revokeObjectURL(url);
            if(!blob){ resolve(file); return; }
            if(blob.size>=file.size && scale===1){ resolve(file); return; }
            var name=(file.name||'image').replace(/\.[^.]+$/, '')+'.jpg';
            resolve(new File([blob], name, {type:'image/jpeg', lastModified:Date.now()}));
          }, 'image/jpeg', quality);
        }catch(e){ URL.revokeObjectURL(url); resolve(file); }
      };
      img.onerror = function(){ URL.revokeObjectURL(url); resolve(file); };
      img.src = url;
    });
  }
  function setBadge(n){n=parseInt(n||0,10); if(n>0){badge.style.display='';badge.textContent=n>99?'99+':String(n);fab.classList.add('has-unread');}else{badge.style.display='none';badge.textContent='0';fab.classList.remove('has-unread');}}
  function updateSend(){sendBtn.disabled=!(input.value.trim()||selectedFile);}
  function setPreview(f){selectedFile=f||null; if(f){prevImg.src=URL.createObjectURL(f);prevWrap.style.display='inline-block';}else{prevImg.src='';prevWrap.style.display='none';imgInput.value='';} updateSend();}
  var cameraCaptureInput=document.getElementById('drvnAcwCameraCaptureInput');
  function stopWebcam(){ if(webcamStream){webcamStream.getTracks().forEach(function(t){t.stop();});webcamStream=null;} if(webcamVideo) webcamVideo.srcObject=null; if(webcamModal) webcamModal.style.display='none'; }
  async function openWebcam(){ if(!(navigator.mediaDevices&&navigator.mediaDevices.getUserMedia) || !window.isSecureContext){ if(cameraCaptureInput){cameraCaptureInput.click();return;} if(imgInput){imgInput.click();return;} alert('Kamera tidak didukung di browser ini.'); return; } try{ webcamStream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user'},audio:false}); if(webcamVideo) webcamVideo.srcObject=webcamStream; if(webcamModal) webcamModal.style.display='flex'; }catch(e){ if(cameraCaptureInput){cameraCaptureInput.click();return;} alert('Tidak dapat mengakses kamera. Pastikan izin kamera diberikan dan halaman dibuka via HTTPS.'); } }
  function openCamera(){ var isMobile=window.matchMedia('(max-width:767.98px)').matches || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent); if(isMobile && cameraCaptureInput){ cameraCaptureInput.click(); return; } openWebcam(); }
  function scrollBottom(){msgsEl.scrollTop=msgsEl.scrollHeight;}
  function updateReadTicks(userLastReadAt){
    if(!userLastReadAt || !msgsEl) return;
    var readTs = Date.parse(userLastReadAt);
    if(isNaN(readTs)) return;
    msgsEl.querySelectorAll('.drvn-acw__msg.is-me[data-created-at]').forEach(function(el){
      var ts = Date.parse(el.getAttribute('data-created-at'));
      var tick = el.querySelector('.drvn-acw__ticks');
      if(tick && !isNaN(ts) && ts <= readTs) tick.classList.add('is-read');
    });
  }
  function renderMsg(m){
    if(m.date_key && m.date_key!==lastDateKey){var d=document.createElement('div');d.className='drvn-acw__date';d.innerHTML='<span>'+esc(m.date_label||m.date_key)+'</span>';msgsEl.appendChild(d);lastDateKey=m.date_key;}
    var wrap=document.createElement('div'); wrap.className='drvn-acw__msg '+(m.is_mine?'is-me':'is-user');
    wrap.dataset.createdAt = m.created_at_iso || '';
    var product='';
    if(m.product){var pimg=m.product.image_url?'<img src="'+esc(m.product.image_url)+'" alt="'+esc(m.product.title||'Product')+'" class="drvn-acw__product-img">':'<div class="drvn-acw__product-img"></div>';product='<a href="'+esc(m.product.url||'#')+'" class="drvn-acw__product" target="_blank">'+pimg+'<div class="drvn-acw__product-body"><div class="drvn-acw__product-label">Product</div><div class="drvn-acw__product-title">'+esc(m.product.title||'Product')+'</div><div class="drvn-acw__product-price">'+esc(m.product.price_formatted||'')+'</div></div></a>'; }
    var img=m.image_url?'<a href="'+esc(m.image_url)+'" target="_blank"><img src="'+esc(m.image_url)+'" class="drvn-acw__img" alt="img"></a>':'';
    var body=m.body?'<div class="drvn-acw__text">'+esc(m.body).replace(/\n/g,'<br>')+'</div>':'';
    var ticks=m.is_mine?'<span class="drvn-acw__ticks '+(m.is_read?'is-read':'')+'"><svg width="16" height="11" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>':'';
    var imageOnly = !!(m.image_url && !m.body && !m.product);
    var hasImage = !!(m.image_url && !imageOnly);
    wrap.innerHTML='<div class="drvn-acw__bubble'+(imageOnly?' is-image-only':(hasImage?' has-image':''))+'">'+product+img+body+'<div class="drvn-acw__meta">'+esc(m.sender_name)+' · '+esc(m.created_at||'')+' '+ticks+'</div></div>';
    msgsEl.appendChild(wrap); lastId=Math.max(lastId, parseInt(m.id,10)||0);
  }
  function syncViewport(){
    var mobile=window.matchMedia('(max-width:767.98px)').matches;
    if(!mobile || !w.classList.contains('is-open')){ panel.style.removeProperty('--acw-vt'); panel.style.removeProperty('--acw-vb'); return; }
    var vv=window.visualViewport, h=vv?vv.height:window.innerHeight, t=vv?vv.offsetTop:0;
    var b=Math.max(0, window.innerHeight-(t+h));
    panel.style.setProperty('--acw-vt', t+'px'); panel.style.setProperty('--acw-vb', b+'px');
    if(window.scrollY||window.pageYOffset) window.scrollTo(0,0);
    if(msgsEl && chatEl.style.display!=='none'){ var nearBottom=msgsEl.scrollHeight-msgsEl.scrollTop-msgsEl.clientHeight < 140; if(nearBottom) scrollBottom(); }
  }
  function lockBodyScroll(){ if(window.matchMedia('(max-width:767.98px)').matches){ document.body.dataset.acwOverflow=document.body.style.overflow; document.body.style.overflow='hidden'; } }
  function unlockBodyScroll(){ if(document.body.dataset.acwOverflow!==undefined){ document.body.style.overflow=document.body.dataset.acwOverflow||''; delete document.body.dataset.acwOverflow; } }
  if(window.visualViewport){ window.visualViewport.addEventListener('resize', syncViewport); window.visualViewport.addEventListener('scroll', syncViewport); }
  window.addEventListener('orientationchange', function(){ setTimeout(syncViewport,120); });

  function showList(){chatEl.style.display='none';listEl.style.display='';backBtn.style.display='none';titleEl.textContent='Chat Customer';subEl.textContent='Admin inbox';currentId=null;clearInterval(pollTimer);}
  function openConv(id,name,email){
    currentId=id; lastId=0; lastDateKey=null; msgsEl.innerHTML='<div class="drvn-acw__empty">Memuat...</div>';
    listEl.style.display='none'; chatEl.style.display='flex'; backBtn.style.display='inline-flex';
    titleEl.textContent=name||'Customer'; subEl.textContent=email||'';
    fetch(fetchTpl.replace('__ID__',id)+'?after=0',{headers:{'Accept':'application/json'}})
      .then(function(r){return r.json();})
      .then(function(d){
        msgsEl.innerHTML=''; lastId=0; lastDateKey=null;
        if(d.conversation){ titleEl.textContent=d.conversation.name||name||'Customer'; subEl.textContent=d.conversation.email||email||''; }
        (d.messages||[]).forEach(renderMsg);
        if(!(d.messages||[]).length) msgsEl.innerHTML='<div class="drvn-acw__empty">{{ __('ui.no_messages') }}.</div>';
        if(d.conversation && d.conversation.user_last_read_at) updateReadTicks(d.conversation.user_last_read_at);
        scrollBottom();
        loadList();
      }).catch(function(){msgsEl.innerHTML='<div class="drvn-acw__empty">Gagal memuat pesan.</div>';});
    clearInterval(pollTimer); pollTimer=setInterval(pollMsgs,4000);
  }
  function pollMsgs(){
    if(!currentId || !w.classList.contains('is-open')) return;
    fetch(fetchTpl.replace('__ID__',currentId)+'?after='+lastId,{headers:{'Accept':'application/json'}})
      .then(function(r){return r.json();})
      .then(function(d){
        if(d.conversation && d.conversation.user_last_read_at) updateReadTicks(d.conversation.user_last_read_at);
        var ms=d.messages||[]; if(ms.length){var near=msgsEl.scrollHeight-msgsEl.scrollTop-msgsEl.clientHeight<120; ms.forEach(renderMsg); if(near) scrollBottom();}
      });
  }
  function loadList(){
    fetch(listUrl,{headers:{'Accept':'application/json'}})
      .then(function(r){return r.json();})
      .then(function(d){
        var items=d.conversations||[]; var total=0;
        listEl.innerHTML = items.length ? items.map(function(c){
          total += parseInt(c.unread_count||0,10);
          return '<div class="drvn-acw__item" data-id="'+esc(c.id)+'" data-name="'+esc(c.name)+'" data-email="'+esc(c.email||'')+'">'
            +'<div class="drvn-acw__item-avatar">'+esc(c.initial||'U')+'</div>'
            +'<div class="drvn-acw__item-body"><div class="drvn-acw__item-top"><div class="drvn-acw__item-name">'+esc(c.name)+'</div><div class="drvn-acw__item-time">'+esc(c.time||'')+'</div></div>'
            +'<div class="drvn-acw__item-bottom"><div class="drvn-acw__item-preview">'+(c.last_is_mine?'<span class="drvn-acw__item-tick '+(c.last_is_read?'is-read':'')+'"><svg width="14" height="10" viewBox="0 0 16 11" fill="none"><path d="M1 5.5L4 8.5L10 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 5.5L9 8.5L15 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>':'')+((c.preview==='Foto'||c.preview==='[Gambar]')?'<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:4px;flex:0 0 auto;"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg><span>Foto</span>':('<span style="overflow:hidden;text-overflow:ellipsis;">'+esc(c.preview||'')+'</span>'))+'</div>'+((c.unread_count>0)?'<span class="drvn-acw__item-badge">'+esc(c.unread_count)+'</span>':'')+'</div></div></div>';
        }).join('') : '<div class="drvn-acw__empty">{{ __('ui.no_conversation') }}</div>';
        setBadge(total);
        loadedList=true;
      }).catch(function(){});
  }
  listEl.addEventListener('click', function(e){ var item=e.target.closest('.drvn-acw__item'); if(!item) return; openConv(parseInt(item.dataset.id,10), item.dataset.name, item.dataset.email||''); });
  backBtn.addEventListener('click', showList);
  function closeAcw(fromPopstate){ if(!w.classList.contains('is-open')) return; w.classList.remove('is-open'); panel.setAttribute('aria-hidden','true'); fab.setAttribute('aria-expanded','false'); clearInterval(pollTimer); stopWebcam(); unlockBodyScroll(); syncViewport(); if(!fromPopstate && historyPushed){ historyPushed=false; try{ history.back(); }catch(e){} } else { historyPushed=false; } }
  function openAcw(){ if(w.classList.contains('is-open')) return; w.classList.add('is-open'); panel.setAttribute('aria-hidden','false'); fab.setAttribute('aria-expanded','true'); try{ history.pushState({drvnAcwOpen:true}, ''); historyPushed=true; }catch(e){} lockBodyScroll(); syncViewport(); if(!loadedList) loadList(); if(currentId) { clearInterval(pollTimer); pollTimer=setInterval(pollMsgs,4000); } setTimeout(syncViewport,220); }
  fab.addEventListener('click', function(){ if(w.classList.contains('is-open')) closeAcw(); else openAcw(); });
  closeBtn.addEventListener('click', closeAcw);
  document.addEventListener('keydown', function(e){ if(e.key==='Escape' && w.classList.contains('is-open')) closeBtn.click(); });
  window.addEventListener('popstate', function(){
    if(!w.classList.contains('is-open')) return;
    if(currentId){ showList(); try{ history.pushState({drvnAcwOpen:true}, ''); historyPushed=true; }catch(e){} return; }
    closeAcw(true);
  });
  input.addEventListener('input', function(){ this.style.height='auto'; this.style.height=Math.min(this.scrollHeight,96)+'px'; updateSend(); });
  input.addEventListener('focus', function(){ setTimeout(syncViewport,60); setTimeout(syncViewport,300); });
  input.addEventListener('blur', function(){ setTimeout(syncViewport,60); });
  input.addEventListener('keydown', function(e){ if(e.key==='Enter' && !e.shiftKey && !e.isComposing){ e.preventDefault(); if(!sendBtn.disabled) form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true})); } });
  imgInput.addEventListener('change', function(){ var f=imgInput.files&&imgInput.files[0]; setPreview(f||null); });
  if(cameraCaptureInput) cameraCaptureInput.addEventListener('change', function(){ var f=cameraCaptureInput.files&&cameraCaptureInput.files[0]; if(f){ imgInput.value=''; setPreview(f); } cameraCaptureInput.value=''; });
  prevRm.addEventListener('click', function(){ setPreview(null); });
  if(cameraBtn) cameraBtn.addEventListener('click', openCamera);
  if(webcamClose) webcamClose.addEventListener('click', stopWebcam);
  if(webcamCancel) webcamCancel.addEventListener('click', stopWebcam);
  if(webcamModal) webcamModal.addEventListener('click', function(e){ if(e.target===webcamModal) stopWebcam(); });
  if(webcamCapture) webcamCapture.addEventListener('click', function(){ if(!webcamVideo||!webcamCanvas) return; var wv=webcamVideo.videoWidth||1280,hv=webcamVideo.videoHeight||720; webcamCanvas.width=wv; webcamCanvas.height=hv; webcamCanvas.getContext('2d').drawImage(webcamVideo,0,0,wv,hv); webcamCanvas.toBlob(function(blob){ if(!blob) return; var file=new File([blob],'camera-'+Date.now()+'.jpg',{type:'image/jpeg'}); imgInput.value=''; setPreview(file); stopWebcam(); },'image/jpeg',0.92); });
  form.addEventListener('submit', async function(e){
    e.preventDefault(); if(!currentId) return;
    var body=input.value.trim(); if(!body && !selectedFile) return;
    sendBtn.disabled=true;
    try{
      var fileToSend = selectedFile;
      if(fileToSend) fileToSend = await compressImage(fileToSend, 1600, 0.82);
      var fd=new FormData(); fd.append('body',body); if(fileToSend) fd.append('image',fileToSend);
      var r = await fetch(storeTpl.replace('__ID__',currentId), {method:'POST', headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}, body:fd});
      var data=null; try{ data = await r.json(); }catch(parseErr){ data=null; }
      if(!r.ok){
        var msg=(data && (data.message || (data.errors && ((data.errors.image&&data.errors.image[0]) || (data.errors.body&&data.errors.body[0]))))) || ('Gagal mengirim pesan (HTTP '+r.status+')');
        throw new Error(msg);
      }
      var empty=msgsEl.querySelector('.drvn-acw__empty'); if(empty) empty.remove();
      renderMsg(data.message); input.value=''; input.style.height='auto'; setPreview(null); scrollBottom(); loadList();
    }catch(err){ alert(err.message||'Gagal mengirim pesan'); }
    finally{ sendBtn.disabled=false; updateSend(); input.focus(); }
  });
  loadList(); listTimer=setInterval(function(){ if(!w.classList.contains('is-open') || !currentId) loadList(); }, 8000);
})();
</script>
