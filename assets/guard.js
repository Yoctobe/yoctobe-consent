/* Printed in the page head, before anything else can run. Knows the visitor's choice, sets Google Consent Mode, and
   parks every video and tracker of a category that is not allowed yet, whether it is in the page or added later
   (popups, sliders, tag managers). When the choice allows it, they start without a reload. */
(function (w, d) {
  'use strict';
  var C = w.yccConfig;
  if (!C || w.ycc) return;

  function read() {
    var m = d.cookie.match(/(?:^|; )kncc_consent=([^;]*)/);
    try { return m ? JSON.parse(decodeURIComponent(m[1])) : null; } catch (e) { return null; }
  }
  var choice = read();

  function ok(cats) {
    return String(cats || '').split(' ').some(function (c) { return c === 'necessary' || !!(choice && choice[c]); });
  }
  function find(list, url) {
    url = String(url || '').toLowerCase();
    for (var i = 0; i < list.length; i++) if (url.indexOf(list[i][0]) > -1) return list[i][1];
    return '';
  }

  /* Google Consent Mode v2 */
  function gtag() { w.dataLayer.push(arguments); }
  function modes(c) {
    var g = function (v) { return v ? 'granted' : 'denied'; };
    return { analytics_storage: g(c.analytics), ad_storage: g(c.marketing), ad_user_data: g(c.marketing), ad_personalization: g(c.marketing), functionality_storage: g(c.preferences), personalization_storage: g(c.preferences), security_storage: 'granted' };
  }
  if (C.mode) {
    w.dataLayer = w.dataLayer || [];
    w.gtag = w.gtag || gtag;
    var def = modes({});
    def.wait_for_update = 500;
    gtag('consent', 'default', def);
    if (choice) gtag('consent', 'update', modes(choice));
  }

  /* Videos and other frames */
  var SRC = 'data-kncc-src', CAT = 'data-kncc-category';

  function thumb(url) {
    var m = String(url).match(/(?:youtu\.be\/|\/embed\/|[?&]v=)([\w-]{11})(?![\w-])/);
    return m && /youtu/.test(url) ? 'https://i.ytimg.com/vi/' + m[1] + '/hqdefault.jpg' : '';
  }
  function cover(f) {
    if (f._ycc || !f.parentNode) return;
    var url = f.getAttribute(SRC), t = C.text, img = thumb(url), p = d.createElement('div');
    p.className = 'kncc-iframe-placeholder' + (img ? ' kncc-iframe-placeholder--has-thumb' : '');
    p.setAttribute(CAT, f.getAttribute(CAT));
    if (img) {
      var i = d.createElement('img');
      i.className = 'kncc-iframe-placeholder__thumb';
      i.onerror = function () { i.remove(); };
      i.alt = ''; i.loading = 'lazy'; i.referrerPolicy = 'no-referrer'; i.src = img;
      p.appendChild(i);
    }
    var o = d.createElement('div'), s = d.createElement('p'), b = d.createElement('button');
    o.className = 'kncc-iframe-placeholder__overlay';
    s.textContent = t[0];
    b.type = 'button';
    b.className = 'kncc-btn kncc-btn--primary kncc-iframe-accept';
    b.textContent = t[1];
    b.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      var n = { analytics: false, preferences: false, marketing: false };
      for (var k in n) n[k] = !!(choice && choice[k]);
      f.getAttribute(CAT).split(' ').forEach(function (c) { n[c] = true; });
      set(n, 'custom');
    });
    o.appendChild(s); o.appendChild(b); p.appendChild(o);
    f._ycc = p;
    f.parentNode.insertBefore(p, f);
    fit(f);
  }
  /* A frame that was laid over a box with a fixed shape: the message takes the same place. */
  function fit(f) {
    var p = f._ycc, box = p && p.parentElement;
    if (!box || !d.body) return;
    p.classList.remove('kncc-iframe-placeholder--fill');
    if (getComputedStyle(f).position !== 'absolute' || getComputedStyle(box).position === 'static') return;
    p.style.display = 'none';
    var h = box.getBoundingClientRect().height;
    p.style.display = '';
    if (h > 90) p.classList.add('kncc-iframe-placeholder--fill');
  }
  function uncover(f) {
    if (f._ycc) { f._ycc.remove(); f._ycc = null; }
    f.classList.remove('kncc-blocked-iframe');
  }
  function park(f, url, cat) {
    f.setAttribute(CAT, cat);
    f.setAttribute(SRC, url);
    rawRemove.call(f, 'src');
    f.classList.add('kncc-blocked-iframe');
    cover(f);
  }
  /* While the browser is still reading the page it ignores an address given to a frame it has just met,
     so the address is given a moment later. */
  function start(f) {
    if (f._yccGo) return;
    f._yccGo = 1;
    setTimeout(function () {
      var held = f.getAttribute(SRC);
      f._yccGo = 0;
      if (!held || !ok(f.getAttribute(CAT) || find(C.frames, held) || 'marketing')) { if (held) frame(f); return; }
      f.removeAttribute(SRC);
      uncover(f);
      rawSet.call(f, 'src', held);
    }, 0);
  }
  function frame(f) {
    var held = f.getAttribute(SRC), src = f.getAttribute('src'), cat;
    if (held) {
      cat = f.getAttribute(CAT) || find(C.frames, held) || 'marketing';
      if (ok(cat)) {
        start(f);
      } else {
        f.setAttribute(CAT, cat);
        f.classList.add('kncc-blocked-iframe');
        cover(f);
      }
    } else if (src && (cat = find(C.frames, src)) && !ok(cat)) {
      park(f, src, cat);
    } else if (f._ycc) {
      uncover(f);
    }
  }

  /* Code that builds a frame or loads a tracker sets its address through one of these two doors. */
  var rawSet = Element.prototype.setAttribute, rawRemove = Element.prototype.removeAttribute;
  function door(el, url) {
    var tag = el.nodeName, cat;
    if (tag === 'IFRAME') {
      cat = find(C.frames, url);
      if (cat && !ok(cat)) {
        rawSet.call(el, CAT, cat);
        rawSet.call(el, SRC, url);
        el.classList.add('kncc-blocked-iframe');
        rawRemove.call(el, 'src');
        return true;
      }
      if (el.hasAttribute(SRC)) { rawRemove.call(el, SRC); uncover(el); }
    } else if (tag === 'SCRIPT' && !el.hasAttribute('data-kncc-injected')) {
      cat = find(C.scripts, url);
      if (cat && !ok(cat)) {
        rawSet.call(el, CAT, cat);
        rawSet.call(el, SRC, url);
        rawSet.call(el, 'type', 'text/plain');
        return true;
      }
    }
    return false;
  }
  [w.HTMLIFrameElement, w.HTMLScriptElement].forEach(function (K) {
    var p = K && Object.getOwnPropertyDescriptor(K.prototype, 'src');
    if (!p || !p.set || !p.configurable) return;
    Object.defineProperty(K.prototype, 'src', {
      configurable: true, enumerable: p.enumerable, get: p.get,
      set: function (v) { if (!door(this, v)) p.set.call(this, v); }
    });
  });
  Element.prototype.setAttribute = function (n, v) {
    if (String(n).toLowerCase() === 'src' && (this.nodeName === 'IFRAME' || this.nodeName === 'SCRIPT') && door(this, v)) return;
    return rawSet.apply(this, arguments);
  };

  function each(sel, fn) { Array.prototype.forEach.call(d.querySelectorAll(sel), fn); }
  new MutationObserver(function (list) {
    list.forEach(function (m) {
      if (m.type === 'attributes') {
        if (m.target.nodeName === 'IFRAME') frame(m.target);
        return;
      }
      Array.prototype.forEach.call(m.addedNodes, function (n) {
        if (n.nodeType !== 1) return;
        if (n.nodeName === 'IFRAME') frame(n);
        else if (n.firstElementChild) Array.prototype.forEach.call(n.getElementsByTagName('iframe'), frame);
      });
    });
  }).observe(d.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['src', SRC] });
  ['DOMContentLoaded', 'load'].forEach(function (e) {
    w.addEventListener(e, function () { each('iframe[' + SRC + ']', function (f) { frame(f); fit(f); }); });
  });

  /* Trackers run one after the other, in the order of the page. */
  var busy = false, ran = false;
  function run() {
    if (busy) return;
    var next = Array.prototype.filter.call(d.querySelectorAll('script[' + CAT + ']:not([data-kncc-injected])'), function (s) {
      return !s._ycc && (s.type === 'text/plain' || s.hasAttribute(SRC)) && ok(s.getAttribute(CAT));
    })[0];
    if (!next) {
      // Some of them set Google's defaults to "denied" again: repeat the visitor's choice after them.
      if (ran && C.mode && choice) gtag('consent', 'update', modes(choice));
      ran = false;
      return;
    }
    ran = true;
    next._ycc = 1;
    var s = d.createElement('script'), src = next.getAttribute(SRC) || next.getAttribute('src');
    s.setAttribute('data-kncc-injected', '1');
    Array.prototype.forEach.call(next.attributes, function (a) {
      if (['type', 'id', 'src', SRC, 'defer'].indexOf(a.name) < 0) s.setAttribute(a.name, a.value);
    });
    if (next.getAttribute('data-kncc-type') === 'module') s.type = 'module';
    if (src) {
      busy = true;
      s.onload = s.onerror = function () { busy = false; run(); };
      s.src = src;
    } else {
      s.textContent = next.textContent;
    }
    next.parentNode.insertBefore(s, next.nextSibling);
    if (!src) run();
  }

  /* WP Consent API and WooCommerce order attribution, when the site has them */
  function others() {
    if (!choice) return;
    if (typeof w.wp_set_consent === 'function') {
      w.wp_set_consent('functional', 'allow');
      [['statistics', 'analytics'], ['statistics-anonymous', 'analytics'], ['marketing', 'marketing'], ['preferences', 'preferences']].forEach(function (p) {
        w.wp_set_consent(p[0], choice[p[1]] ? 'allow' : 'deny');
      });
    }
    var o = w.wc_order_attribution;
    if (o && typeof o.setOrderTracking === 'function') { try { o.setOrderTracking(!!choice.marketing); } catch (e) {} }
  }

  function clean() {
    var h = location.hostname, up = h.split('.').slice(-2).join('.'), doms = ['', h, '.' + h, h.replace(/^www/, ''), '.' + up];
    var hit = function (n) {
      for (var c in C.cookies) {
        if (choice[c]) continue;
        for (var i = 0; i < C.cookies[c].length; i++) {
          var p = C.cookies[c][i];
          if (p.slice(-1) === '*' ? n.indexOf(p.slice(0, -1)) === 0 : n === p) return true;
        }
      }
    };
    d.cookie.split(';').forEach(function (e) {
      var n = e.split('=')[0].trim();
      if (n && n !== 'kncc_consent' && hit(n)) doms.forEach(function (x) {
        d.cookie = n + '=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/' + (x ? ';domain=' + x : '');
      });
    });
  }

  function apply() {
    each('iframe[' + SRC + ']', frame);
    each('iframe[src]', frame);
    run();
    others();
    d.dispatchEvent(new CustomEvent('ycc:choice', { detail: choice }));
  }

  function set(c, how) {
    var ref = choice && choice.ref;
    if (!ref) {
      ref = '';
      Array.prototype.forEach.call(w.crypto.getRandomValues(new Uint8Array(8)), function (b) { ref += ('0' + b.toString(16)).slice(-2); });
    }
    choice = { necessary: true, analytics: !!c.analytics, marketing: !!c.marketing, preferences: !!c.preferences, choice: how, ref: ref, timestamp: new Date().toISOString() };
    d.cookie = 'kncc_consent=' + encodeURIComponent(JSON.stringify(choice)) + ';max-age=31536000;path=/;SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
    if (C.mode) gtag('consent', 'update', modes(choice));
    w.dataLayer = w.dataLayer || [];
    w.dataLayer.push({ event: 'consent_update', consent_necessary: true, consent_analytics: choice.analytics, consent_marketing: choice.marketing, consent_preferences: choice.preferences });
    clean();
    apply();
    try {
      fetch(C.log, { method: 'POST', keepalive: true, credentials: 'omit', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ref: ref, choice: how, a: choice.analytics, m: choice.marketing, p: choice.preferences }) }).catch(function () {});
    } catch (e) {}
  }

  w.ycc = { get: function () { return choice; }, set: set, ok: ok };
  d.addEventListener('DOMContentLoaded', function () {
    run();
    others();
    if (choice) clean();
  });
})(window, document);
