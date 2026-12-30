/* Cookie banner + cookie-free visitor counting (replaces the Cookie Notice plugin; see app/Http/Controllers/TrackController.php) */
(function () {
  // The page's orange is darkened for readable text on light backgrounds (App\Support\Brand). Wherever the background is dark (navy sections,
  // drop-down panels, photos) the original lighter orange is the readable one, and a few other colours of the saved site (yellow, plain orange,
  // pink, red) only fail on one kind of background. This looks at the colours as they are now and sets or removes a class on each element,
  // so it can run again whenever a tab, slide or pop-up changes what sits behind the text.
  var CLASSES = ['nz-lod-color', 'nz-lod-border', 'nz-lod-fill', 'nz-deep-color', 'nz-deep-border', 'nz-deep-fill', 'nz-red-dark', 'nz-orange-light', 'nz-gold-light', 'nz-pink-light'];
  var GOLD = ['rgb(254, 196, 45)', 'rgb(255, 176, 0)', 'rgb(244, 206, 8)', 'rgb(181, 120, 10)', 'rgb(234, 146, 22)', 'rgb(255, 165, 0)'];
  function lum(c) { var m = c.match(/[\d.]+/g); if (!m) return 1; var v = m.slice(0, 3).map(function (x) { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; }
  function ratio(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
  function bgOf(e) {
    for (var a = e; a && a.nodeType === 1; a = a.parentElement) {
      var cs = getComputedStyle(a);
      if (cs.backgroundImage !== 'none') {
        if (/url\(/.test(cs.backgroundImage)) return null; // a photo
        var g = (cs.backgroundImage.match(/rgba?\([^)]*\)/g) || []).filter(function (x) { var m = x.match(/[\d.]+/g); return m.length < 4 || parseFloat(m[3]) > 0.9; }); // a gradient: judge by its first solid colour (faint tints do not count)
        if (g.length) return g[0];
      }
      var c = cs.backgroundColor, m = c.match(/[\d.]+/g);
      if (m && (m.length < 4 || parseFloat(m[3]) > 0.9)) return c;
    }
    return 'rgb(255, 255, 255)';
  }
  var NEW = 'rgb(177, 90, 0)';
  function fixColors() {
    // our own classes change the very colours tested below, so take them off first and judge the page as it was saved
    document.documentElement.classList.add('nz-fixing');
    var had = document.body.querySelectorAll('.' + CLASSES.join(',.')), prev = [], q;
    for (q = 0; q < had.length; q++) { prev.push([had[q], CLASSES.filter(function (n) { return had[q].classList.contains(n); })]); had[q].classList.remove.apply(had[q].classList, CLASSES); }
    var all = document.body.getElementsByTagName('*'), props = [['color', 'color'], ['borderTopColor', 'border'], ['fill', 'fill']];
    for (var i = 0; i < all.length; i++) {
      var e = all[i];
      if (e.tagName === 'SCRIPT' || e.tagName === 'STYLE' || e.matches('a.ekit-menu-nav-link')) continue; // the top-level menu links are handled in fixes.css
      var cs = getComputedStyle(e), want = [], col = cs.color, bg = null, bgDone = false;
      function back() { if (!bgDone) { bg = bgOf(e); bgDone = true; } return bg; }
      for (var k = 0; k < props.length; k++) {
        if (cs[props[k][0]] !== NEW) continue;
        var b = back();
        if (b === null) want.push('nz-lod-' + props[k][1]); // over a photo: the light orange it was designed with
        else if (lum(b) < 0.2) want.push('nz-lod-' + props[k][1]);
        else if (ratio(NEW, b) < 4.5) want.push('nz-deep-' + props[k][1]);
      }
      if (col === 'rgb(232, 0, 0)') { var b1 = back(); if (b1 && lum(b1) < 0.2) want.push('nz-red-dark'); }
      else if (col === 'rgb(252, 165, 165)') { var b2 = back(); if (b2 && ratio(col, b2) < 4.5) want.push('nz-pink-light'); }
      else if (GOLD.indexOf(col) >= 0) {
        var b3 = back();
        if (b3 && lum(b3) >= 0.2 && ratio(col, b3) < 4.5) want.push(col === 'rgb(255, 165, 0)' && ratio('rgb(177, 90, 0)', b3) >= 4.5 ? 'nz-orange-light' : 'nz-gold-light');
      }
      for (var c = 0; c < CLASSES.length; c++) {
        var has = e.classList.contains(CLASSES[c]), need = want.indexOf(CLASSES[c]) >= 0;
        if (need && !has) e.classList.add(CLASSES[c]); else if (!need && has) e.classList.remove(CLASSES[c]);
      }
    }
    void document.body.offsetWidth; // let the new colours take effect while transitions are off
    document.documentElement.classList.remove('nz-fixing');
    headingOrder();
  }
  // Reviews slider (4 or more reviews): the arrows move one screenful, and are switched off at the ends
  function reviewSliders() {
    var wraps = document.querySelectorAll('[data-nz-slider]');
    Array.prototype.forEach.call(wraps, function (w) {
      var tr = w.querySelector('.nz-reviews'), pv = w.querySelector('.nz-reviews-prev'), nx = w.querySelector('.nz-reviews-next');
      if (!tr || w.getAttribute('data-ready')) return;
      w.setAttribute('data-ready', '1');
      function state() { pv.disabled = tr.scrollLeft < 4; nx.disabled = tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 4; }
      function go(dir) { tr.scrollBy({ left: dir * tr.clientWidth, behavior: 'smooth' }); }
      pv.addEventListener('click', function () { go(-1); });
      nx.addEventListener('click', function () { go(1); });
      tr.addEventListener('scroll', state, { passive: true });
      tr.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { e.preventDefault(); go(1); } else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); } });
      window.addEventListener('resize', state);
      state();
    });
  }
  reviewSliders();

  // Heading order: a heading may only be one level deeper than the visible heading before it. Where the saved page jumps further, give the
  // heading the level that fits (aria-level; nothing changes visually). Hidden headings (other breakpoints, closed pop-ups) do not count.
  function headingOrder() {
    var hs = document.querySelectorAll('h1,h2,h3,h4,h5,h6,[role=heading]'), prev = 0, i, h, lvl, role;
    for (i = 0; i < hs.length; i++) { if (hs[i].hasAttribute('data-nz-al')) { hs[i].removeAttribute('aria-level'); hs[i].removeAttribute('data-nz-al'); } }
    for (i = 0; i < hs.length; i++) {
      h = hs[i]; role = h.getAttribute('role');
      if (role === 'presentation' || role === 'none' || h.closest('[aria-hidden=true]')) continue;
      if (h.checkVisibility ? !h.checkVisibility({ checkVisibilityCSS: true, visibilityProperty: true }) : !h.getClientRects().length) continue;
      lvl = parseInt(h.getAttribute('aria-level'), 10) || (/^H[1-6]$/.test(h.tagName) ? +h.tagName.charAt(1) : 2);
      if (prev && lvl > prev + 1) { lvl = prev + 1; h.setAttribute('aria-level', lvl); h.setAttribute('data-nz-al', '1'); }
      prev = lvl;
    }
  }
  // Hover and focus colours that the page's stylesheets write as the (now darker) orange: where the element sits on a dark background,
  // add a matching rule with the lighter orange (a hover state cannot be checked at load, so the stylesheet rules themselves are read).
  function darkHoverRules() {
    var NEWRGB = 'rgb(177, 90, 0)', done = 0;
    function lum(c) { var m = c.match(/[\d.]+/g); if (!m) return 1; var v = m.slice(0, 3).map(function (x) { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; }
    function darkBehind(e) {
      for (var a = e; a && a.nodeType === 1; a = a.parentElement) {
        var cs = getComputedStyle(a), bi = cs.backgroundImage;
        if (bi !== 'none') { if (/url\(/.test(bi)) return false; var g = bi.match(/rgba?\([^)]*\)/); if (g) return lum(g[0]) < 0.2; }
        var m = cs.backgroundColor.match(/[\d.]+/g);
        if (m && (m.length < 4 || parseFloat(m[3]) > 0.9)) return lum(cs.backgroundColor) < 0.2;
      }
      return false;
    }
    var extra = [];
    function walk(rules) {
      for (var i = 0; i < rules.length; i++) {
        var r = rules[i];
        if (r.cssRules && !r.selectorText) { if (!r.media || matchMedia(r.media.mediaText).matches) walk(r.cssRules); continue; }
        if (!r.selectorText || !r.style || !/:(hover|focus|active)/.test(r.selectorText)) continue;
        var col = r.style.getPropertyValue('color'), bgc = r.style.getPropertyValue('background-color') || r.style.getPropertyValue('background');
        if (col !== NEWRGB || (bgc && !/^(transparent|none)$/i.test(bgc))) continue;
        var base = r.selectorText.split(',').map(function (s) { return s.replace(/:(hover|focus-visible|focus-within|focus|active)/g, ''); }).join(',');
        var els; try { els = document.querySelectorAll(base); } catch (e) { continue; }
        for (var k = 0; k < els.length && k < 40; k++) if (darkBehind(els[k])) { extra.push(r.selectorText.split(',').map(function (x) { return 'html body ' + x.trim(); }).join(',') + '{color:#ea9216!important}'); break; }
      }
    }
    for (var s = 0; s < document.styleSheets.length; s++) { try { walk(document.styleSheets[s].cssRules); } catch (e) { /* other origin */ } }
    if (extra.length) { var st = document.createElement('style'); st.textContent = extra.join('\n'); document.head.appendChild(st); }
  }
  function whenIdle() {
    setTimeout(function () {
       fixColors(); darkHoverRules();
      // pop-ups, forms and menus are built by scripts after the page has loaded: look again when new parts appear
      var t, mo = new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 250); });
      function watch() { mo.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'aria-selected', 'aria-hidden', 'hidden', 'open'] }); }
      function run() { mo.disconnect(); try { fixColors();} catch (e) { /* never break the page */ } watch(); }
      watch();
    }, 400);
  }
  // start as soon as the page is parsed (the load event can be seconds away on pages with many photos), and once more when everything has loaded
  whenIdle();
  window.addEventListener('load', function () { setTimeout(function () { try { fixColors(); } catch (e) { /* never break the page */ } }, 300); });

  var d = document, KEY = 'nz_consent', ls = null;
  try { ls = window.localStorage; } catch (e) {}
  function get() {
    try { var v = ls && ls.getItem(KEY); if (v) return v; } catch (e) {}
    var m = d.cookie.match(/(?:^|; )nz_consent=([^;]+)/); return m ? m[1] : '';
  }
  function set(v) {
    try { ls && ls.setItem(KEY, v); } catch (e) {}
    d.cookie = KEY + '=' + v + '; max-age=' + (v === 'yes' ? 31536000 : 15552000) + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }

  // UTM capture (replaces the HandL UTM Grabber plugin). The campaign tags in the address (utm_*, gclid, fbclid, msclkid) go into the forms'
  // hidden fields so each enquiry says which advert or link it came from. They are only remembered for 90 days, across pages, after
  // the visitor accepts cookies; without that, a form still gets the tags of the page it is on.
  var UTM = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'msclkid'];
  var UTM_LABELS = { 'utm source': 'utm_source', 'utm medium': 'utm_medium', 'utm campaign': 'utm_campaign', 'utm term': 'utm_term', 'utm content': 'utm_content', 'utm gclid': 'gclid' };
  function utmNow() {
    var o = {}, q;
    try { q = new URLSearchParams(location.search); } catch (e) { return o; }
    UTM.forEach(function (k) { var v = q.get(k); if (v) o[k] = v.slice(0, 200); });
    return o;
  }
  function utmSaved() {
    var m = d.cookie.match(/(?:^|; )nz_utm=([^;]+)/);
    try { return m ? JSON.parse(decodeURIComponent(m[1])) : {}; } catch (e) { return {}; }
  }
  function utmKeep(o) {
    if (!Object.keys(o).length) return;
    d.cookie = 'nz_utm=' + encodeURIComponent(JSON.stringify(o)) + '; max-age=7776000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function utmValues() {
    var now = utmNow(), has = Object.keys(now).length > 0;
    if (get() === 'yes') { if (has) utmKeep(now); return has ? now : utmSaved(); }
    if (get() === 'no' && d.cookie.indexOf('nz_utm=') > -1) d.cookie = 'nz_utm=; max-age=0; path=/; SameSite=Lax'; // declined: forget an older tag
    return now;
  }
  function putField(id, v) {
    try { var m = window.nfRadio && nfRadio.channel('fields').request('get:field', id); if (m) m.set('value', v); } catch (e) {}
    var el = d.getElementById('nf-field-' + id); if (el) el.value = v;
  }
  function fillForms() {
    var vals = utmValues();
    (window.nfForms || []).forEach(function (f) {
      (f.fields || []).forEach(function (x) {
        if (x.type !== 'hidden') return;
        var l = String(x.label || '').replace(/<[^>]*>/g, '').trim().toLowerCase();
        if (UTM_LABELS[l]) putField(x.id, vals[UTM_LABELS[l]] || '');
        else if (l === 'url source') putField(x.id, location.origin + location.pathname); // the saved copy holds a wrong baked path here
      });
    });
  }
  if (window.jQuery) jQuery(d).on('nfFormReady', fillForms);
  window.addEventListener('load', function () { setTimeout(fillForms, 800); });
  d.addEventListener('nz-consent', function (e) {
    if (e.detail === 'yes') utmKeep(utmNow());
    else d.cookie = 'nz_utm=; max-age=0; path=/; SameSite=Lax';
  });

  // 1. page view (no cookies; counts only once the tab is actually visible)
  function count() {
    var body = 'p=' + encodeURIComponent(location.pathname) + '&r=' + encodeURIComponent(d.referrer || '');
    try { if (navigator.sendBeacon && navigator.sendBeacon('/nz-t', new Blob([body], { type: 'application/x-www-form-urlencoded' }))) return; } catch (e) {}
    try { var x = new XMLHttpRequest(); x.open('POST', '/nz-t'); x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded'); x.send(body); } catch (e) {}
  }
  function whenVisible(f) {
    if (d.visibilityState === 'visible') return f();
    d.addEventListener('visibilitychange', function h() { if (d.visibilityState === 'visible') { d.removeEventListener('visibilitychange', h); f(); } });
  }
  setTimeout(function () { whenVisible(count); }, 1200);

  // 2. cookie banner
  if (get()) return;
  function show() {
    var b = d.createElement('div');
    b.id = 'nz-cookie'; b.setAttribute('role', 'dialog'); b.setAttribute('aria-label', 'Cookies');
    b.innerHTML = '<p>We use cookies to remember your choice, to see which advert or link brought you here, and to run the chat. Our visitor counts do not use cookies. <a href="/privacy-policy/">Privacy policy</a></p>'
      + '<div class="nzc-btns"><button type="button" class="nzc-yes">Accept</button><button type="button" class="nzc-no">Decline</button></div>';
    function close(v) { set(v); b.hidden = true; d.dispatchEvent(new CustomEvent('nz-consent', { detail: v })); if (v === 'yes' && window.__nzChat) window.__nzChat(); }
    b.querySelector('.nzc-yes').onclick = function () { close('yes'); };
    b.querySelector('.nzc-no').onclick = function () { close('no'); };
    d.body.insertBefore(b, d.body.firstChild); // first in the page, so keyboard users reach it at once
  }
  if (d.body) show(); else d.addEventListener('DOMContentLoaded', show);
})();
