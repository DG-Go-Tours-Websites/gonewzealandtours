/* Cookie banner + cookie-free visitor counting (replaces the Cookie Notice plugin; see app/Http/Controllers/TrackController.php) */
(function () {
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
    d.body.insertBefore(b, d.body.firstChild); // first in the page, so keyboard users reach it at once (the Skip link, if present, stays first)
  }
  if (d.body) show(); else d.addEventListener('DOMContentLoaded', show);
})();
