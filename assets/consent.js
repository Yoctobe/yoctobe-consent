/* The banner itself. The rest is in guard.js. */
(function (w, d) {
  'use strict';
  function start() {
    var Y = w.ycc, b = d.getElementById('kncc-banner'), f = d.getElementById('kncc-floating-btn');
    if (!Y || !b || b._ycc) return;
    b._ycc = 1;
    var more = b.querySelector('.kncc-details'), link = b.querySelector('[data-kncc="toggle-details"]'), from = null;
    var modal = b.getAttribute('data-kncc-modal') === '1';

    function boxes() { return Array.prototype.slice.call(b.querySelectorAll('.kncc-category__check:not(:disabled)')); }
    function details(on) { more.style.display = on ? '' : 'none'; link.setAttribute('aria-expanded', on ? 'true' : 'false'); }
    function open(trigger) {
      var c = Y.get();
      from = trigger || null;
      boxes().forEach(function (x) { x.checked = !!(c && c[x.getAttribute('data-category')]); });
      if (f) f.style.display = 'none';
      b.style.display = '';
      if (trigger || modal) { var x = b.querySelector('button'); if (x) x.focus(); }
    }
    function close() {
      b.style.display = 'none';
      details(false);
      if (f) f.style.display = '';
      if (from && d.contains(from)) from.focus();
      from = null;
    }

    if (d.body.firstChild !== b && b.parentNode === d.body) d.body.insertBefore(b, d.body.firstChild);
    details(false);

    b.addEventListener('click', function (e) {
      var t = e.target.closest('[data-kncc]'), a = t && t.getAttribute('data-kncc'), c = {};
      if (a === 'accept') Y.set({ analytics: 1, marketing: 1, preferences: 1 }, 'accept');
      else if (a === 'reject') Y.set({}, 'reject');
      else if (a === 'toggle-details') details(more.style.display === 'none');
      else if (a === 'save') { boxes().forEach(function (x) { c[x.getAttribute('data-category')] = x.checked; }); Y.set(c, 'custom'); }
    });
    // Any choice closes the banner, also one made on a video.
    d.addEventListener('ycc:choice', function () { close(); status(); });
    if (f) f.addEventListener('click', function () { open(f); });
    d.addEventListener('click', function (e) {
      var t = e.target.closest && e.target.closest('.kncc-open-settings,.kncc-edit-consent-btn');
      if (t) { e.preventDefault(); open(t); }
    });
    // Opened again after a choice: Escape goes back, the earlier choice stays.
    d.addEventListener('keydown', function (e) {
      if (b.style.display === 'none') return;
      if (e.key === 'Escape' && Y.get()) close();
      if (e.key === 'Tab' && modal) {
        var l = Array.prototype.filter.call(b.querySelectorAll('a[href],button,input:not(:disabled)'), function (x) { return x.offsetParent || x.getClientRects().length; });
        if (e.shiftKey && d.activeElement === l[0]) { e.preventDefault(); l[l.length - 1].focus(); }
        else if (!e.shiftKey && d.activeElement === l[l.length - 1]) { e.preventDefault(); l[0].focus(); }
      }
    });

    function status() {
      var el = d.getElementById('kncc-policy-consent-status'), c = Y.get();
      if (!el) return;
      var t = JSON.parse(el.getAttribute('data-text')), n = JSON.parse(el.getAttribute('data-names')), x;
      el.textContent = '';
      if (!c) { x = d.createElement('p'); x.className = 'kncc-policy__consent-status-note'; x.textContent = t.none; el.appendChild(x); return; }
      x = d.createElement('ul'); x.className = 'kncc-policy__consent-status-list';
      Object.keys(n).forEach(function (k) {
        var li = d.createElement('li');
        li.textContent = n[k] + ': ' + (k === 'necessary' ? t.always : c[k] ? t.yes : t.no);
        x.appendChild(li);
      });
      el.appendChild(x);
    }
    status();
    w.knccEditConsent = open;
    if (Y.get()) { if (f) f.style.display = ''; } else open();
  }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', start); else start();
})(window, document);
