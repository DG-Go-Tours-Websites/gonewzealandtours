/*
 * Phone package carousels for the gonewzealandtours.com copy (same pattern as Go Iceland Tours).
 * Below 768px every list of package cards (the home page's three carousels and the stacked grids on the tour-type, landing and
 * location pages) becomes one swipeable row: cards 86% wide so the next one peeks in, snap scrolling, previous/next buttons,
 * an "n / total" counter with a progress bar, and a 5 second autoplay that stops as soon as the visitor touches it.
 * Wider screens are left exactly as the live site renders them.
 */
(function () {
  var MQ = window.matchMedia('(max-width: 767px)');
  var START = MQ.matches;
  // Crossing the phone/desktop width needs the other layout: reload, but only if the new width is still there half a second later and only once
  // (a tool that briefly resizes the window, such as a full-page screenshot, must not cause a reload loop).
  if (MQ.addEventListener) MQ.addEventListener('change', function () {
    setTimeout(function () {
      if (MQ.matches === START) return;
      try { if (sessionStorage.getItem('nz-reloaded')) return; sessionStorage.setItem('nz-reloaded', '1'); } catch (e) { /* ignore */ }
      location.reload();
    }, 500);
  });
  if (!START) return;
  var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function cardsOf(container) {
    var nodes = container.classList.contains('swiper')
      ? [].slice.call(container.querySelectorAll('.swiper-slide:not(.swiper-slide-duplicate)'))
      : [].slice.call(container.children).filter(function (n) { return !/^(STYLE|SCRIPT|LINK|TEMPLATE)$/.test(n.tagName); });
    var seen = {}, out = [];
    nodes.forEach(function (n) {
      var a = n.querySelector('a[href]'); var h = n.querySelector('h1,h2,h3,h4');
      var key = (a ? a.getAttribute('href') : '') + '|' + (h ? h.textContent.trim() : n.textContent.trim().slice(0, 60));
      if (!seen[key] && n.textContent.trim()) { seen[key] = 1; out.push(n); }
    });
    return out;
  }
  // package cards: "(N Day / M Night Tour)" text, or a link to a /package/ page
  var isPackages = function (cards) {
    return cards.length > 1 && cards.slice(0, 3).every(function (c) { return /\d+\s*Day\s*\/\s*\d+\s*Night/i.test(c.textContent) || !!c.querySelector('a[href*="/package/"]'); });
  };

  // any = true: every swiper / row of cards is converted (value points, reviews, gallery, tour-type cards ...); false: only package lists
  function build(widget, forced, any) {
    var container = forced || widget.querySelector('.elementor-loop-container') || widget.querySelector('.swiper');
    if (!container || widget.__nzmp) return;
    var cards = any ? cardsOf(container) : cardsOf(container).filter(function (c) { return /\d+\s*Day\s*\/\s*\d+\s*Night/i.test(c.textContent) || !!c.querySelector('a[href*="/package/"]'); });
    if (any ? cards.length < 2 : !isPackages(cards)) return;
    widget.__nzmp = true;
    if (container.swiper && container.swiper.destroy) { try { container.swiper.destroy(true, true); } catch (e) { /* ignore */ } }

    var wrap = document.createElement('div'); wrap.className = 'nzmp';
    var track = document.createElement('div'); track.className = 'nzmp-track'; track.setAttribute('role', 'group'); track.setAttribute('aria-label', 'Carousel'); track.tabIndex = 0;
    cards.forEach(function (c, i) {
      var slot = document.createElement('div'); slot.className = 'nzmp-slot'; slot.setAttribute('role', 'group'); slot.setAttribute('aria-roledescription', 'slide'); slot.setAttribute('aria-label', (i + 1) + ' of ' + cards.length);
      c.removeAttribute('style'); c.classList.remove('swiper-slide'); if (/\d+\s*Day\s*\/\s*\d+\s*Night/i.test(c.textContent)) slot.classList.add('nzmp-pkg'); slot.appendChild(c); track.appendChild(slot);
    });
    var bar = document.createElement('div'); bar.className = 'nzmp-bar';
    bar.innerHTML = '<button type="button" class="nzmp-btn" aria-label="Previous"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>'
      + '<div class="nzmp-pos"><p><span class="nzmp-now">1</span> / ' + cards.length + '</p><div class="nzmp-prog" aria-hidden="true"><i></i></div></div>'
      + '<button type="button" class="nzmp-btn" aria-label="Next"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
    wrap.appendChild(track); wrap.appendChild(bar);
    container.parentNode.insertBefore(wrap, container);
    // keep the spacing the cards had in the page (the text above relies on it: e.g. a -65px bottom margin plus the cards' 60px top margin)
    var cs = getComputedStyle(container); wrap.style.marginTop = cs.marginTop; wrap.style.marginBottom = cs.marginBottom;
    // on a dark (navy) section the counter and arrows are drawn light
    (function () { for (var n = wrap; n && n.nodeType === 1; n = n.parentElement) { var c = getComputedStyle(n).backgroundColor, m = c.match(/[\d.]+/g); if (m && (m.length < 4 || parseFloat(m[3]) > 0.9)) { var v = m.slice(0, 3).map(function (x) { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }); if (0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2] < 0.2) bar.classList.add('nzmp-dark'); return; } } })();
    container.style.display = 'none';
    // archive pages are paginated: keep "Next" / page links visible, right under the carousel
    [].slice.call(container.children).forEach(function (n) { if (/^(NAV|UL)$/.test(n.tagName) && /pagination|page-numbers|nav-links/.test(n.className + ' ' + n.innerHTML.slice(0, 200))) wrap.parentNode.insertBefore(n, container); });
    var pager = widget.querySelector('.swiper-pagination'); if (pager) pager.style.display = 'none';
    widget.querySelectorAll('.elementor-swiper-button').forEach(function (b) { b.style.display = 'none'; });

    var slots = [].slice.call(track.children), now = bar.querySelector('.nzmp-now'), fill = bar.querySelector('.nzmp-prog i');
    var btns = bar.querySelectorAll('.nzmp-btn'), stopped = false, visible = false, timer = null;
    var step = function () { var d = slots.length > 1 ? slots[1].offsetLeft - slots[0].offsetLeft : 0; return d > 0 ? d : (track.clientWidth || 1); };
    var index = function () { return Math.max(0, Math.min(slots.length - 1, Math.round(track.scrollLeft / step()))); };
    var go = function (i, smooth) { track.scrollTo({ left: slots[i].offsetLeft - slots[0].offsetLeft, behavior: smooth === false ? 'auto' : 'smooth' }); };
    var move = function (d) { var n = slots.length, i = (index() + d + n) % n; go(i); };
    var sync = function () { var i = index(); now.textContent = i + 1; fill.style.width = ((i + 1) / slots.length * 100) + '%'; };
    var stop = function () { stopped = true; clearInterval(timer); };
    track.addEventListener('scroll', sync, { passive: true });
    track.addEventListener('touchstart', stop, { passive: true });
    track.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { stop(); move(1); e.preventDefault(); } if (e.key === 'ArrowLeft') { stop(); move(-1); e.preventDefault(); } });
    btns[0].addEventListener('click', function () { stop(); move(-1); });
    btns[1].addEventListener('click', function () { stop(); move(1); });
    sync();
    if (!REDUCED && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(wrap);
      timer = setInterval(function () { if (visible && !stopped && !document.hidden) move(1); }, 5000);
    }
    wrap.__nzmp = { move: move, index: index };
  }

  // the three tour-type cards (Self Drive / Chauffeur Driven / Coach Tours): their common parent holds one card per type
  function tourTypeRow() {
    var names = ['Self Drive', 'Chauffeur Driven', 'Coach Tours'], found = null;
    [].slice.call(document.querySelectorAll('h2,h3')).forEach(function (h) {
      if (found || h.closest('header, .elementskit-megamenu-panel, nav, footer, .nzmp') || h.textContent.trim() !== names[0]) return;
      var n = h;
      while (n.parentElement && n.parentElement !== document.body) {
        var p = n.parentElement;
        var heads = [].slice.call(p.querySelectorAll('h2,h3')).map(function (x) { return x.textContent.trim(); });
        if (names.every(function (nm) { return heads.indexOf(nm) > -1; })) {
          var kids = [].slice.call(p.children).filter(function (k) { return !/^(STYLE|SCRIPT)$/.test(k.tagName); });
          if (kids.length === 3 && kids.every(function (k) { return k.querySelector('h2,h3'); })) { found = p; }
          break;
        }
        n = p;
      }
    });
    return found;
  }

  // Build a carousel only when it is about to be seen (a phone page has ~10; doing them all at load costs main-thread time)
  function lazy(host, fn) {
    if (host.__nzq) return; host.__nzq = true;
    if (!('IntersectionObserver' in window)) { fn(); return; }
    var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { io.disconnect(); fn(); } }, { rootMargin: '900px 0px' });
    io.observe(host);
  }

  function run() {
    document.querySelectorAll('.elementor-widget-n-carousel, .elementor-widget-nested-carousel, .elementor-widget-loop-carousel').forEach(function (w) { lazy(w, function () { build(w, null, true); }); });
    document.querySelectorAll('.elementor-widget-dce-acf-repeater-v2').forEach(function (w) { if (w.querySelector('.swiper')) lazy(w, function () { build(w, null, true); }); }); // package page: Duration / Price / People going
    document.querySelectorAll('.elementor-widget-loop-grid').forEach(function (w) { lazy(w, function () { build(w); }); });
    // theme archives (a location's packages): main > .page-content > article.post
    if (document.body.classList.contains('archive')) document.querySelectorAll('main .page-content').forEach(function (pc) { lazy(pc, function () { build(pc, pc); }); });
    var row = tourTypeRow(); if (row && !row.__nzmp) { row.__nzmp = true; lazy(row, function () { build({ querySelector: function () { return null; }, querySelectorAll: function () { return []; } }, row, true); }); }
  }
  var tries = 0;
  function start() { run(); if (++tries < 6) setTimeout(run, 500 * tries); }
  if (document.readyState === 'complete') setTimeout(start, 400); else window.addEventListener('load', function () { setTimeout(start, 400); });
})();
