/*
 * Phones only: the package, review, gallery and benefit carousels are replaced by public/nz-mobile/mobile-packages.js, so Elementor must not
 * start its own carousel widgets for them (that start-up costs ~0.8 s of main-thread time on a phone). While the page is being parsed,
 * the widget type of those elements is renamed (data-widget_type -> data-nz-widget_type); the markup and styles are untouched.
 */
(function () {
  if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches) return;
  var re = /^(loop-carousel|nested-carousel|n-carousel)\./;
  function fix(el) {
    if (el.nodeType !== 1) return;
    var w = el.getAttribute && el.getAttribute('data-widget_type');
    if (w && re.test(w)) { el.setAttribute('data-nz-widget_type', w); el.removeAttribute('data-widget_type'); }
    if (el.querySelectorAll) { var l = el.querySelectorAll('[data-widget_type]'); for (var i = 0; i < l.length; i++) { var t = l[i].getAttribute('data-widget_type'); if (re.test(t)) { l[i].setAttribute('data-nz-widget_type', t); l[i].removeAttribute('data-widget_type'); } } }
  }
  new MutationObserver(function (ms) { for (var i = 0; i < ms.length; i++) for (var j = 0; j < ms[i].addedNodes.length; j++) fix(ms[i].addedNodes[j]); }).observe(document.documentElement, { childList: true, subtree: true });
})();
