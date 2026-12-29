(function () {
  var d = document, go = false;
  function run() {
    if (go) return; go = true;
    var late = [], oD = d.addEventListener, oW = window.addEventListener;
    // scripts that start themselves on DOMContentLoaded / load (Ninja Forms does) would miss those events now; collect their listeners and call them once everything has loaded
    d.addEventListener = function (t, f, o) { if (t === 'DOMContentLoaded') { late.push([d, f, t]); return; } return oD.apply(this, arguments); };
    window.addEventListener = function (t, f, o) { if (t === 'load') { late.push([window, f, t]); return; } return oW.apply(this, arguments); };
    var list = [].slice.call(d.querySelectorAll('script[type="nz/delayed"]'));
    // visitor said No to cookies (see nz-site/site.js): the chat widget (it sets cookies) is held back until they accept
    var declined = false; try { declined = localStorage.getItem('nz_consent') === 'no'; } catch (e) {}
    if (declined) {
      var held = list.filter(function (o) { return /leadconnector/.test(o.getAttribute('data-nz-src')); });
      list = list.filter(function (o) { return held.indexOf(o) < 0; });
      window.__nzChat = function () { held.forEach(function (o) { var s = d.createElement('script'); s.src = o.getAttribute('data-nz-src'); s.async = true; for (var i = 0; i < o.attributes.length; i++) { var a = o.attributes[i]; if (a.name !== 'type' && a.name !== 'data-nz-src') s.setAttribute(a.name, a.value); } o.parentNode.replaceChild(s, o); }); held = []; };
    }
    list.sort(function (a, b) { var x = /recaptcha|leadconnector/.test(a.getAttribute('data-nz-src')) ? 1 : 0, y = /recaptcha|leadconnector/.test(b.getAttribute('data-nz-src')) ? 1 : 0; return x - y; });
    var left = list.length;
    function done() {
      if (--left > 0) return;
      d.addEventListener = oD; window.addEventListener = oW;
      late.forEach(function (x) { try { x[1].call(x[0], new Event(x[2])); } catch (e) { /* ignore */ } });
    }
    if (!left) { d.addEventListener = oD; window.addEventListener = oW; return; }
    list.forEach(function (o) {
      var s = d.createElement('script');
      for (var i = 0; i < o.attributes.length; i++) { var a = o.attributes[i]; if (a.name === 'type' || a.name === 'data-nz-src') continue; s.setAttribute(a.name, a.value); }
      s.async = false; s.onload = s.onerror = done; s.src = o.getAttribute('data-nz-src');
      o.parentNode.replaceChild(s, o);
    });
  }
  ['scroll', 'pointerdown', 'keydown', 'touchstart', 'mousemove'].forEach(function (e) { addEventListener(e, run, { once: true, passive: true }); });
})();
