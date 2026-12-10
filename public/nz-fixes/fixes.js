/*
 * Accessibility fixes for the copy of gonewzealandtours.com, run in the browser once the page is built:
 * names for icon-only links, context for "More Info" links, alt text, heading order, list roles and text contrast.
 * Nothing here changes the layout; colours change only where the original text fails WCAG AA contrast, and only as far as needed.
 */
(function () {
  function text(el) { return (el.textContent || '').replace(/\s+/g, ' ').trim(); }

  /* ---------- structure / names ---------- */
  function structure() {
    document.querySelectorAll('img:not([alt])').forEach(function (i) { i.setAttribute('alt', ''); });

    // links without a name
    document.querySelectorAll('a[href]').forEach(function (a) {
      if (text(a) || a.getAttribute('aria-label') || a.getAttribute('aria-labelledby') || a.getAttribute('title')) return;
      if (a.querySelector('img[alt]:not([alt=""])')) return;
      var h = a.querySelector('h1,h2,h3,h4,h5,h6'); var label = h ? text(h) : '';
      if (!label) { var href = a.getAttribute('href') || ''; if (href === '/' || /gonewzealandtours\.com\/?$/.test(href)) label = 'Go New Zealand Tours home'; else if (/popup%3Aopen/.test(href)) label = 'Request a quote'; else if (/facebook/.test(href)) label = 'Facebook'; else if (/instagram/.test(href)) label = 'Instagram'; }
      if (!label) { var card = a.closest('[data-elementor-type="loop-item"],article,.e-con'); var t = card && card.querySelector('h1,h2,h3,h4'); label = t ? text(t) : 'Read more'; }
      a.setAttribute('aria-label', label);
    });

    // "More Info" / "Read More" need context
    var vague = /^(more info\.*|read more|learn more|click here|view more|more)$/i;
    document.querySelectorAll('a[href]').forEach(function (a) {
      if (a.querySelector('.nz-sr') || !vague.test(text(a))) return;
      var card = a.closest('[data-elementor-type="loop-item"],article,.elementor-element[data-element_type="container"]'); var t = card && card.querySelector('h1,h2,h3,h4,h5');
      var ctx = t && text(t) !== text(a) ? text(t) : '';
      if (!ctx) { var m = (a.getAttribute('href') || '').match(/\/([a-z0-9-]+)\/?$/i); ctx = m ? m[1].replace(/-/g, ' ') : ''; }
      if (ctx) { var s = document.createElement('span'); s.className = 'nz-sr'; s.textContent = ' about ' + ctx; a.appendChild(s); }
    });

    // role="list" containers whose children are not list items (Elementor loop grids)
    document.querySelectorAll('[role="list"]').forEach(function (l) { if (!l.querySelector('[role="listitem"]')) l.removeAttribute('role'); });

    // heading order: never jump more than one level down (the visual size is untouched)
    var prev = 0;
    document.querySelectorAll('h1,h2,h3,h4,h5,h6,[role="heading"]').forEach(function (h) {
      if (h.getAttribute('role') === 'presentation') return;
      if (!h.getClientRects().length && !h.closest('.nzmp')) return;
      var lvl = +(h.getAttribute('aria-level') || (h.tagName.match(/^H(\d)$/) || [0, 2])[1]);
      if (prev && lvl > prev + 1) { lvl = prev + 1; h.setAttribute('aria-level', String(lvl)); }
      prev = lvl;
    });
  }

  /* ---------- contrast ---------- */
  function rgb(s) { var m = s && s.match(/rgba?\(([^)]+)\)/); if (!m) return null; var p = m[1].split(',').map(parseFloat); return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 }; }
  function chan(v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }
  function lum(c) { return 0.2126 * chan(c.r) + 0.7152 * chan(c.g) + 0.0722 * chan(c.b); }
  function ratio(a, b) { var l1 = lum(a), l2 = lum(b); return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); }
  function bgOf(el) {
    // Walk the whole chain: a photo (or an overlay on a photo) anywhere behind the text means the real background is unknown, so leave the text alone,
    // even when a nearer container has a plain colour (Elementor puts a white colour behind many photo sections).
    var found = null;
    for (var p = el; p && p.nodeType === 1; p = p.parentElement) {
      var cs = getComputedStyle(p);
      if (cs.backgroundImage !== 'none' || p.hasAttribute('data-dce-background-image-url') || p.hasAttribute('data-dce-background-overlay-color')) return null;
      if (!found) { var c = rgb(cs.backgroundColor); if (c && c.a > 0.95) found = c; }
    }
    return found || { r: 255, g: 255, b: 255, a: 1 };
  }
  function fixContrast(el) {
    if (!el.getClientRects().length || !text(el)) return;
    // Buttons keep the page's own colours (brand orange with white text); only text outside buttons is adjusted here
    if (el.closest('.elementor-button, .cn-button')) return;
    var cs = getComputedStyle(el); var fg = rgb(cs.color), bg = bgOf(el); if (!fg || !bg) return;
    var r0 = ratio(fg, bg);
    if (r0 >= 4.5) return;
    if (r0 < 1.8) return; // text that is almost invisible against the detected colour: something we cannot see (an overlay) sits behind it; do not touch
    // aim at whichever of navy / white reads better on this background (the brand orange takes navy: 5.2:1 against 2.4:1 for white)
    var NAVY = { r: 24, g: 52, b: 72 }, WHITE = { r: 255, g: 255, b: 255 };
    var target = ratio(NAVY, bg) >= ratio(WHITE, bg) ? NAVY : WHITE;
    var best = null;
    for (var t = 0.1; t <= 1.001; t += 0.1) { // smallest step towards the target that passes (keeps the colour family)
      var c = { r: fg.r + (target.r - fg.r) * t, g: fg.g + (target.g - fg.g) * t, b: fg.b + (target.b - fg.b) * t };
      if (ratio(c, bg) >= 4.6) { best = c; break; }
    }
    if (!best) best = target;
    el.style.setProperty('color', 'rgb(' + Math.round(best.r) + ',' + Math.round(best.g) + ',' + Math.round(best.b) + ')', 'important');
  }
  function skipLink() {
    var main = document.querySelector('main') || document.querySelector('[data-elementor-type="wp-page"], [data-elementor-type="single-page"]');
    if (!main || document.querySelector('.nz-skip, .skip-link')) return;
    if (!main.id) main.id = 'nz-main';
    main.setAttribute('tabindex', '-1');
    var a = document.createElement('a'); a.className = 'nz-skip'; a.href = '#' + main.id; a.textContent = 'Skip to content';
    document.body.insertBefore(a, document.body.firstChild);
  }
  function contrast() {
    skipLink();
    var nodes = [].slice.call(document.querySelectorAll('a, button, .elementor-button-text, .e-n-tab-title-text, h1, h2, h3, h4, h5, h6'));
    var i = 0;
    (function chunk() {
      var end = Math.min(i + 40, nodes.length);
      for (; i < end; i++) { var n = nodes[i]; if (n.closest && n.closest('.e-n-tab-title, [role="tab"], [aria-selected], [aria-expanded], .e-n-accordion-item-title')) continue; if (n.children.length > 2 && !/^(A|BUTTON)$/.test(n.tagName)) continue; try { fixContrast(n); } catch (e) { /* ignore */ } }
      if (i < nodes.length) (window.requestIdleCallback || function (f) { setTimeout(f, 30); })(chunk, { timeout: 200 });
    })();
  }

  function run() { structure(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
  window.addEventListener('load', function () { setTimeout(function () { structure(); contrast(); }, 900); });
})();

/* Package cards: give every title in a row the height of the longest one, so ratings, prices, inclusions and buttons line up. */
(function () {
  function equalise() {
    var groups = [];
    [].forEach.call(document.querySelectorAll('.e-loop-item h3.elementor-heading-title'), function (h) {
      var g = h.closest('.swiper, .e-loop-container, .elementor-loop-container') || document.body;
      var i = groups.findIndex(function (x) { return x.g === g; });
      if (i < 0) { groups.push({ g: g, items: [h] }); } else { groups[i].items.push(h); }
    });
    groups.forEach(function (x) {
      x.items.forEach(function (h) { h.style.minHeight = ''; });
      if (window.innerWidth < 768) return;
      var max = 0;
      x.items.forEach(function (h) { if (h.offsetParent) max = Math.max(max, h.offsetHeight); });
      if (max) x.items.forEach(function (h) { h.style.minHeight = max + 'px'; });
    });
  }
  var t;
  function later() { clearTimeout(t); t = setTimeout(equalise, 150); }
  window.addEventListener('load', function () { setTimeout(equalise, 1000); });
  window.addEventListener('resize', later);
})();

/* Headings: dark greys become the brand navy, and section titles share one weight, so every section heading matches. */
(function () {
  function tidy() {
    var NAVY = '#183448';
    var hero = document.querySelector('.elementor-element-58f53325');
    [].forEach.call(document.querySelectorAll('[data-elementor-type="wp-page"] h1, [data-elementor-type="wp-page"] h2, [data-elementor-type="wp-page"] h3, [data-elementor-type="wp-page"] h4'), function (h) {
      if (!h.offsetParent || h.closest('.e-loop-item') || (hero && hero.contains(h))) return;
      var cs = getComputedStyle(h);
      var m = /^rgb\((\d+), (\d+), (\d+)\)$/.exec(cs.color);
      if (m) {
        var r = +m[1], g = +m[2], b = +m[3];
        if (r < 105 && g < 105 && b < 115 && Math.abs(r - g) < 16 && !(r === 24 && g === 52 && b === 72)) h.style.setProperty('color', NAVY, 'important');
      }
      if (parseFloat(cs.fontSize) >= 28 && +cs.fontWeight !== 600) h.style.setProperty('font-weight', '600', 'important');
    });
  }
  window.addEventListener('load', function () { setTimeout(tidy, 1200); });
})();

/* Phones and tablets: nothing under 12px, whatever the original page set. */
(function () {
  function bump() {
    if (window.innerWidth >= 1025) return;
    var els = document.querySelectorAll('p, li, span, a, label, small, h2, h3, h4, h5, h6, td, div');
    var i = 0;
    (function chunk() {
      var end = Math.min(i + 300, els.length);
      for (; i < end; i++) {
        var e = els[i];
        if (!e.offsetParent && getComputedStyle(e).position !== 'fixed') continue;
        var own = false;
        for (var n = e.firstChild; n; n = n.nextSibling) { if (n.nodeType === 3 && n.textContent.replace(/\s+/g, '').length > 2) { own = true; break; } }
        if (own && parseFloat(getComputedStyle(e).fontSize) < 12) e.style.setProperty('font-size', '12px', 'important');
      }
      if (i < els.length) (window.requestIdleCallback || function (f) { setTimeout(f, 30); })(chunk, { timeout: 300 });
    })();
  }
  window.addEventListener('load', function () { setTimeout(bump, 1500); });
})();

/* "Step 1" ... "Step 5" labels become small badges */
(function () {
  function steps() {
    [].forEach.call(document.querySelectorAll('h1,h2,h3,h4,h5,h6'), function (h) {
      if (/^Step\s*\d+$/i.test(h.textContent.trim())) h.classList.add('nz-step');
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', steps); else steps();
})();
