/* কটিয়াদি সরকারি স্কুল — mobile drawer with working submenus, achievements
   carousel, Bengali event calendar, video modal, back-to-top. */
(function () {
  "use strict";
  function $(s, c) { return (c || document).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
  var BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
  function bn(n) { return String(n).replace(/[0-9]/g, function (d) { return BN[+d]; }); }

  /* ---------- mobile nav drawer ---------- */
  var toggle = $('#navToggle'), nav = $('#mainNav');
  function closeAllDrops() {
    $$('.nav-drop.open').forEach(function (d) {
      d.classList.remove('open');
      var b = $('.nav-drop-btn', d);
      if (b) b.setAttribute('aria-expanded', 'false');
    });
  }
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.classList.toggle('nav-open', open);
      if (!open) closeAllDrops();
    });
  }
  /* Drawer close button (top of the mobile drawer). */
  var navClose = $('#navClose');
  if (navClose && nav) {
    navClose.addEventListener('click', function () {
      nav.classList.remove('open');
      if (toggle) toggle.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('nav-open');
      closeAllDrops();
    });
  }
  /* Dropdowns open on CLICK (desktop + touch). CSS :hover alone fails on
     phones because :hover sticks after a tap; the JS .open class is the
     single source of truth, and the mobile CSS no longer hides :hover menus. */
  $$('.nav-drop-btn').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var drop = btn.closest('.nav-drop');
      var wasOpen = drop.classList.contains('open');
      closeAllDrops();
      if (!wasOpen) {
        drop.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.nav-drop')) closeAllDrops();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeAllDrops();
      if (nav && nav.classList.contains('open')) {
        nav.classList.remove('open');
        document.body.classList.remove('nav-open');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
      }
    }
  });
  /* Tapping a submenu link closes the drawer on mobile; keyboard focus
     leaving a dropdown closes it too. */
  $$('.nav-drop-menu a').forEach(function (a) {
    a.addEventListener('click', function () {
      closeAllDrops();
      if (nav && nav.classList.contains('open')) {
        nav.classList.remove('open');
        document.body.classList.remove('nav-open');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
      }
    });
  });
  $$('.nav-drop').forEach(function (drop) {
    drop.addEventListener('focusout', function (e) {
      if (!drop.contains(e.relatedTarget)) {
        drop.classList.remove('open');
        var b = $('.nav-drop-btn', drop);
        if (b) b.setAttribute('aria-expanded', 'false');
      }
    });
  });

  /* ---------- table scroll hint: show only when the table really overflows ----------
     The "scroll to see more" hint must not appear on tablets where the
     routine table already fits (2026-12-02: it showed even with no overflow). */
  function updateScrollHints() {
    $$('.tbl-scroll').forEach(function (el) {
      var wrap = el.closest('.routine-table-wrap');
      if (wrap) wrap.classList.toggle('has-scroll', el.scrollWidth > el.clientWidth + 1);
    });
  }
  window.addEventListener('resize', updateScrollHints);
  updateScrollHints();

  /* ---------- back to top ---------- */
  var toTop = $('#toTop');
  if (toTop) {
    window.addEventListener('scroll', function () {
      toTop.classList.toggle('show', window.scrollY > 300);
    });
    toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  /* ---------- ticker pause on hover ---------- */
  var tick = $('.ticker-track span');
  if (tick) {
    var tr = tick.closest('.ticker-track');
    tr.addEventListener('mouseenter', function () { tick.style.animationPlayState = 'paused'; });
    tr.addEventListener('mouseleave', function () { tick.style.animationPlayState = 'running'; });
  }

  /* ---------- achievements carousel (2 per page) ---------- */
  var ach = $('#achTrack');
  if (ach) {
    var cards = $$('.ach-card', ach);
    var prev = $('#achPrev'), next = $('#achNext'), ind = $('#achInd');
    var per = 2, page = 0, pages = Math.max(1, Math.ceil(cards.length / per));
    function render() {
      cards.forEach(function (c, i) {
        c.style.display = (i >= page * per && i < (page + 1) * per) ? '' : 'none';
      });
      if (ind) ind.textContent = bn(page + 1) + ' / ' + bn(pages);
    }
    if (prev) prev.addEventListener('click', function () { page = (page - 1 + pages) % pages; render(); });
    if (next) next.addEventListener('click', function () { page = (page + 1) % pages; render(); });
    render();
  }

  /* ---------- Bengali event calendar ---------- */
  var cal = $('#calGrid');
  if (cal) {
    var MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    var WDAYS = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহ', 'শুক্র', 'শনি'];
    var ev = {};
    try { ev = JSON.parse(cal.getAttribute('data-events') || '{}'); } catch (e) { ev = {}; }
    var today = new Date();
    var cur = new Date(today.getFullYear(), today.getMonth(), 1);
    var title = $('#calTitle'), prevB = $('#calPrev'), nextB = $('#calNext');
    function renderCal() {
      var y = cur.getFullYear(), m = cur.getMonth();
      if (title) title.textContent = MONTHS[m] + ' ' + bn(y);
      var first = new Date(y, m, 1).getDay();
      var dim = new Date(y, m + 1, 0).getDate();
      var prevDim = new Date(y, m, 0).getDate();
      var html = '';
      WDAYS.forEach(function (w) { html += '<div class="wd">' + w + '</div>'; });
      for (var i = 0; i < first; i++) html += '<div class="day other">' + bn(prevDim - first + 1 + i) + '</div>';
      for (var d = 1; d <= dim; d++) {
        var key = y + '-' + String(m + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
        var cls = 'day' + (ev[key] ? ' ev' : '') + ((d === today.getDate() && m === today.getMonth() && y === today.getFullYear()) ? ' today' : '');
        html += '<div class="' + cls + '">' + bn(d) + '</div>';
      }
      var tail = (7 - ((first + dim) % 7)) % 7;
      for (var j = 1; j <= tail; j++) html += '<div class="day other">' + bn(j) + '</div>';
      cal.innerHTML = html;
    }
    if (prevB) prevB.addEventListener('click', function () { cur.setMonth(cur.getMonth() - 1); renderCal(); });
    if (nextB) nextB.addEventListener('click', function () { cur.setMonth(cur.getMonth() + 1); renderCal(); });
    renderCal();
  }

  /* ---------- video modal ---------- */
  var modal = $('#videoModal'), frame = $('#videoFrame'), vnote = $('#videoNote');
  function openVideo(id, title, note) {
    if (!modal) return;
    if (id) {
      frame.innerHTML = '<iframe src="https://www.youtube.com/embed/' + id + '" title="' + title + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
      vnote.textContent = title;
    } else {
      frame.innerHTML = '';
      vnote.textContent = note || 'এই ভিডিওটি এখনো যুক্ত করা হয়নি — অ্যাডমিন প্যানেলের ভিডিও গ্যালারি থেকে YouTube লিংক যোগ করুন।';
    }
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
  }
  function closeVideo() {
    if (!modal) return;
    modal.hidden = true;
    frame.innerHTML = '';
    document.body.style.overflow = '';
  }
  $$('[data-video]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      e.preventDefault();
      openVideo(el.getAttribute('data-video'), el.getAttribute('data-title') || '', el.getAttribute('data-note') || '');
    });
  });
  var vc = $('#videoClose');
  if (vc) vc.addEventListener('click', closeVideo);
  if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) closeVideo(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeVideo(); });
})();

/* ---------- Patch 3: search toggle, accessibility, PWA install, QR render ---------- */
(function () {
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };

  /* Header search toggle */
  var sBtn = $('#navSearchBtn'), sForm = $('#navSearchForm');
  if (sBtn && sForm) {
    sBtn.addEventListener('click', function () {
      var open = sForm.hidden;
      sForm.hidden = !open;
      sBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var inp = sForm.querySelector('input'); if (inp) inp.focus(); }
    });
  }

  /* Accessibility settings (localStorage: kgs_a11y) */
  var KEY = 'kgs_a11y';
  var defaults = { font: 'normal', contrast: false, motion: false, spacing: false };
  var a11y = defaults;
  try { var saved = JSON.parse(localStorage.getItem(KEY) || '{}'); a11y = Object.assign({}, defaults, saved); } catch (e) {}
  function applyA11y() {
    var html = document.documentElement;
    html.classList.toggle('font-small', a11y.font === 'small');
    html.classList.toggle('font-large', a11y.font === 'large');
    html.classList.toggle('high-contrast', !!a11y.contrast);
    html.classList.toggle('reduce-motion', !!a11y.motion);
    html.classList.toggle('text-spacing', !!a11y.spacing);
    $$('#a11yPanel [data-font]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-font') === a11y.font); });
    var c = $('#a11yContrast'); if (c) c.checked = !!a11y.contrast;
    var m = $('#a11yMotion'); if (m) m.checked = !!a11y.motion;
    var sp = $('#a11ySpacing'); if (sp) sp.checked = !!a11y.spacing;
    try { localStorage.setItem(KEY, JSON.stringify(a11y)); } catch (e) {}
  }
  applyA11y();
  var aBtn = $('#a11yBtn'), aPanel = $('#a11yPanel');
  if (aBtn && aPanel) {
    aBtn.addEventListener('click', function () {
      var open = aPanel.hidden;
      aPanel.hidden = !open;
      aBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!aPanel.hidden && !aPanel.contains(e.target) && e.target !== aBtn && !aBtn.contains(e.target)) { aPanel.hidden = true; aBtn.setAttribute('aria-expanded', 'false'); }
    });
  }
  $$('#a11yPanel [data-font]').forEach(function (b) {
    b.addEventListener('click', function () { a11y.font = b.getAttribute('data-font'); applyA11y(); });
  });
  [['#a11yContrast', 'contrast'], ['#a11yMotion', 'motion'], ['#a11ySpacing', 'spacing']].forEach(function (pair) {
    var el = $(pair[0]);
    if (el) el.addEventListener('change', function () { a11y[pair[1]] = el.checked; applyA11y(); });
  });

  /* PWA install prompt */
  var deferredPrompt = null;
  var installBtn = $('#pwaInstall');
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    if (installBtn) installBtn.hidden = false;
  });
  if (installBtn) {
    installBtn.addEventListener('click', function () {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function () { deferredPrompt = null; installBtn.hidden = true; });
    });
  }

  /* QR render: any [data-qr] element gets a QR code */
  $$('[data-qr]').forEach(function (el) {
    if (window.QRKGS) { try { window.QRKGS.renderInto(el, el.getAttribute('data-qr') || ''); } catch (e) {} }
  });
})();
