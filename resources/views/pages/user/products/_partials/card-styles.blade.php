<style>
  .home-prod-pic { position: relative; overflow: hidden; background: #f3f4f6; }
  .home-prod-pic .home-prod-img { transition: transform 0.35s ease, opacity .25s ease; width:100%; height:100%; object-fit:cover; opacity:0; }
  .home-prod-pic.is-loaded .home-prod-img,
  .home-prod-pic:not(.img-skel) .home-prod-img { opacity:1; }
  .home-prod-pic:hover .home-prod-img { transform: scale(1.04); }
  .img-skel::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, #eceff3 25%, #f7f8fa 37%, #eceff3 63%);
    background-size: 400% 100%;
    animation: drvnSkel 1.2s ease-in-out infinite;
    z-index: 1;
    pointer-events: none;
  }
  .img-skel.is-loaded::before { display: none; }
  .img-skel > a:not(.how-pos1):not(.block2-btn), .img-skel .home-prod-img { position: relative; z-index: 2; }
  @keyframes drvnSkel { 0% { background-position: 100% 0; } 100% { background-position: 0 0; } }
  .home-prod-actions {
    position: absolute; top: 12px; right: 12px; display: flex; flex-direction: column; gap: 8px;
    opacity: 1; transform: none; transition: opacity 0.3s ease, transform 0.3s ease; z-index: 5;
  }
  .home-prod-action-btn {
    width: 38px; height: 38px; border-radius: 50%; border: none;
    background: rgba(255,255,255,0.96); color: #111827;
    display: inline-flex; align-items: center; justify-content: center;
    padding: 0; line-height: 1; font-size: 18px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08); cursor: pointer;
    transition: background 0.25s ease, color 0.25s ease, transform 0.25s ease; text-decoration: none;
  }
  .home-prod-action-btn i { display:block; line-height:1; }
  .home-prod-action-btn:hover { background: #4F46E5; color: #fff; transform: scale(1.04); text-decoration: none; }
  .home-prod-action-btn.is-wishlisted { color: #e53935; }
  .home-prod-action-btn.is-wishlisted:hover { background:#e53935; color:#fff; }
  .home-prod-cat { display:block; font-family: Poppins-Medium, Poppins, sans-serif; font-size: 10px; letter-spacing: 0.14em; color: #6b7280 !important; line-height: 22px; min-height: 22px; }
  .home-prod-title { display: -webkit-box !important; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.4em; margin-bottom:2px; font-family: Poppins-SemiBold, Poppins, sans-serif; color: #1f2937 !important; }
  .home-prod-quickview { z-index: 4; }
  @media (hover: none), (pointer: coarse) { .home-prod-actions { opacity: 1; transform: none; } }
</style>
<script>
  (function () {
    function markLoaded() {
      document.querySelectorAll('.img-skel img').forEach(function (img) {
        if (img.complete) {
          var wrap = img.closest('.img-skel');
          if (wrap) wrap.classList.add('is-loaded');
        }
      });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', markLoaded);
    else markLoaded();
    window.addEventListener('load', markLoaded);
  })();
</script>
