/* Cookie banner + cookie-free visitor counting (replaces the Cookie Notice plugin; see app/Http/Controllers/TrackController.php) */
(function () {
  // The page's orange is darkened for readable text on light backgrounds (App\Support\Brand). On the dark navy parts of the page the
  // original lighter orange is the readable one, so text, borders and icons that are the new orange on a dark background go back to it.
  function lightOnDark() {
    var NEW = 'rgb(177, 90, 0)', OLD = '#ea9216';
    function lum(c) { var m = c.match(/[\d.]+/g); if (!m) return 1; var v = m.slice(0, 3).map(function (x) { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }); return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]; }
    function bgOf(e) {
      for (var a = e; a && a.nodeType === 1; a = a.parentElement) {
        var cs = getComputedStyle(a);
        if (cs.backgroundImage !== 'none') {
          if (/url\(/.test(cs.backgroundImage)) return null; // a photo: leave alone
          var g = cs.backgroundImage.match(/rgba?\([^)]*\)/); // a gradient: judge by its first colour
          if (g) return g[0];
        }
        var c = cs.backgroundColor, m = c.match(/[\d.]+/g);
        if (m && (m.length < 4 || parseFloat(m[3]) > 0.9)) return c;
      }
      return 'rgb(255, 255, 255)';
    }
    var all = document.body.getElementsByTagName('*'), props = [['color', 'color'], ['borderTopColor', 'border-color'], ['fill', 'fill']];
    for (var i = 0; i < all.length; i++) {
      var e = all[i], cs = getComputedStyle(e), hit = null;
      if (e.matches('a.ekit-menu-nav-link')) continue; // the top-level menu links are handled in fixes.css
      // a dark box (navy section, drop-down panel): everything inside it that takes the theme's orange (hover and active colours too) gets the lighter one
      var own = cs.backgroundColor, om = own.match(/[\d.]+/g);
      if (om && (om.length < 4 || parseFloat(om[3]) > 0.9) && lum(own) < 0.2) e.classList.add('nz-dark');
      for (var k = 0; k < props.length; k++) if (cs[props[k][0]] === NEW) { hit = hit || []; hit.push(props[k][1]); }
      if (!hit) continue;
      var bg = bgOf(e);
      if (!bg) continue;
      // dark background: the original light orange; a tinted light background where the new orange is still under 4.5:1: a deeper orange
      var L = lum(bg), col = L < 0.2 ? OLD : ((L + 0.05) / (lum(NEW) + 0.05) < 4.5 ? '#8f4a00' : null);
      if (col) hit.forEach(function (p) { e.classList.add(col === OLD ? 'nz-lod-' + p.replace('-color', '') : 'nz-deep-' + p.replace('-color', '')); });
    }
  }
  function whenIdle() { (window.requestIdleCallback || function (f) { setTimeout(f, 300); })(lightOnDark); }
  if (document.readyState === 'complete') whenIdle(); else window.addEventListener('load', whenIdle);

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
