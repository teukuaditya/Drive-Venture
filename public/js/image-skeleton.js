/* Global product image skeleton: handles load/error, cached images, and dynamic nodes. */
(function () {
  function markLoaded(img) {
    var wrap = img.closest('.img-skel');
    if (wrap) wrap.classList.add('is-loaded');
  }

  function markError(img) {
    var wrap = img.closest('.img-skel');
    if (!wrap) return;
    wrap.classList.add('is-error');
    wrap.classList.remove('is-loaded');
    // hide broken image icon; keep alt for a11y but visual handled by placeholder
    img.style.display = 'none';
    if (!wrap.querySelector('.img-skel__fallback')) {
      var fb = document.createElement('div');
      fb.className = 'img-skel__fallback';
      fb.setAttribute('aria-hidden', 'true');
      fb.innerHTML = '<i class="fa fa-image" aria-hidden="true"></i><span>Gambar tidak tersedia</span>';
      wrap.appendChild(fb);
    }
  }

  function bindImg(img) {
    if (!img || img.dataset.skelBound === '1') return;
    img.dataset.skelBound = '1';
    if (img.complete) {
      if (img.naturalWidth > 0) markLoaded(img);
      else markError(img);
      return;
    }
    img.addEventListener('load', function () { markLoaded(img); }, { once: true });
    img.addEventListener('error', function () { markError(img); }, { once: true });
  }

  function scan(root) {
    (root || document).querySelectorAll('.img-skel img').forEach(bindImg);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { scan(document); });
  else scan(document);
  window.addEventListener('load', function () { scan(document); });

  // Handle dynamically inserted content (e.g. AJAX-rendered cards)
  if ('MutationObserver' in window) {
    var obs = new MutationObserver(function (mutations) {
      mutations.forEach(function (m) {
        m.addedNodes.forEach(function (node) {
          if (!node || node.nodeType !== 1) return;
          if (node.matches && node.matches('.img-skel img')) bindImg(node);
          if (node.querySelectorAll) scan(node);
        });
      });
    });
    obs.observe(document.documentElement, { childList: true, subtree: true });
  }
})();
