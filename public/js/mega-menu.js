(function () {
  var nav = document.getElementById('navMegaCategory');
  var panel = document.getElementById('megaMenuPanel');
  if (!nav || !panel) return;

  var trigger = nav.querySelector('.nav-mega__trigger');
  var items = Array.prototype.slice.call(nav.querySelectorAll('.mega-menu__catitem'));
  var panels = Array.prototype.slice.call(nav.querySelectorAll('.mega-menu__panel'));
  var visuals = Array.prototype.slice.call(nav.querySelectorAll('.mega-menu__visual'));
  var closeTimer = null;

  function positionPanel() {
    var rect = trigger.getBoundingClientRect();
    panel.style.top = (rect.bottom + 14) + 'px';
  }

  function openMenu() {
    if (window.innerWidth <= 991) return;
    clearTimeout(closeTimer);
    positionPanel();
    nav.classList.add('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');
  }

  function closeMenu() {
    clearTimeout(closeTimer);
    nav.classList.remove('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
  }

  function scheduleClose() {
    clearTimeout(closeTimer);
    closeTimer = setTimeout(closeMenu, 180);
  }

  function activateCategory(catId) {
    items.forEach(function (btn) {
      var active = String(btn.getAttribute('data-cat-id')) === String(catId);
      btn.classList.toggle('is-active', active);
    });
    panels.forEach(function (p) {
      p.classList.toggle('is-active', String(p.getAttribute('data-cat-panel')) === String(catId));
    });
    visuals.forEach(function (v) {
      v.classList.toggle('is-active', String(v.getAttribute('data-cat-visual')) === String(catId));
    });
  }

  // Hover/focus open
  nav.addEventListener('mouseenter', openMenu);
  nav.addEventListener('mouseleave', scheduleClose);
  panel.addEventListener('mouseenter', openMenu);
  panel.addEventListener('mouseleave', scheduleClose);
  window.addEventListener('resize', function(){ if(nav.classList.contains('is-open')) positionPanel(); });
  window.addEventListener('scroll', function(){ if(nav.classList.contains('is-open')) positionPanel(); }, true);

  // Trigger keyboard
  if (trigger) {
    trigger.addEventListener('focus', openMenu);
    trigger.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { closeMenu(); trigger.blur(); }
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        openMenu();
        if (items[0]) items[0].focus();
      }
    });
  }

  // Category switching
  items.forEach(function (btn, idx) {
    btn.addEventListener('mouseenter', function () {
      activateCategory(btn.getAttribute('data-cat-id'));
    });
    btn.addEventListener('focus', function () {
      openMenu();
      activateCategory(btn.getAttribute('data-cat-id'));
    });
    btn.addEventListener('click', function () {
      // click on category row opens the filtered product page
      var url = btn.getAttribute('data-cat-url');
      if (url) window.location.href = url;
    });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeMenu();
        if (trigger) trigger.focus();
      }
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        var next = items[idx + 1] || items[0];
        next.focus();
        activateCategory(next.getAttribute('data-cat-id'));
      }
      if (e.key === 'ArrowUp') {
        e.preventDefault();
        var prev = items[idx - 1] || items[items.length - 1];
        prev.focus();
        activateCategory(prev.getAttribute('data-cat-id'));
      }
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        var url = btn.getAttribute('data-cat-url');
        if (url) window.location.href = url;
      }
    });
  });

  // Close on outside click / Esc
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenu();
  });
  document.addEventListener('click', function (e) {
    if (!nav.contains(e.target)) closeMenu();
  });

  // Keep first category active by default
  if (items[0]) activateCategory(items[0].getAttribute('data-cat-id'));
})();

  // Mobile accordion
  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('.mobile-mega__toggle');
    if (toggle) {
      e.preventDefault();
      var list = toggle.parentElement.querySelector('.mobile-mega__list');
      var open = toggle.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (list) list.classList.toggle('is-open', open);
      return;
    }
    var catToggle = e.target.closest('.mobile-mega__cat-toggle');
    if (catToggle) {
      e.preventDefault();
      var products = catToggle.parentElement.querySelector('.mobile-mega__products');
      var isOpen = catToggle.classList.toggle('is-open');
      catToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      if (products) products.classList.toggle('is-open', isOpen);
    }
  });
