/* DealsIndia — public scripts (no dependencies) */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var base = (window.DI && DI.base) || '';

  /* Toast */
  var toastEl = $('.toast'), toastT;
  function toast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg; toastEl.classList.add('show');
    clearTimeout(toastT); toastT = setTimeout(function () { toastEl.classList.remove('show'); }, 2200);
  }
  function copyText(v) {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(v);
    var t = document.createElement('textarea'); t.value = v; t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove();
    return Promise.resolve();
  }

  /* Drawer */
  var drawer = $('#drawer');
  $$('[data-open="drawer"]').forEach(function (b) { b.addEventListener('click', function () { drawer.classList.add('open'); drawer.setAttribute('aria-hidden', 'false'); }); });
  if (drawer) drawer.addEventListener('click', function (e) { if (e.target === drawer || e.target.closest('[data-close]')) { drawer.classList.remove('open'); drawer.setAttribute('aria-hidden', 'true'); } });

  /* Filters drawer (mobile) */
  var filters = $('#filters');
  $$('[data-open-filters]').forEach(function (b) { b.addEventListener('click', function () { filters.classList.add('open'); }); });
  if (filters) filters.addEventListener('click', function (e) { if (e.target === filters || e.target.closest('[data-close-filters]')) filters.classList.remove('open'); });
  $$('[data-price]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = b.dataset.price.split(','), f = b.closest('form');
      f.querySelector('[name=min]').value = p[0]; f.querySelector('[name=max]').value = p[1];
      f.submit();
    });
  });
  // desktop: auto-apply radios/checkboxes
  $$('form[data-autosubmit] input[type=radio], form[data-autosubmit] input[type=checkbox]').forEach(function (i) {
    i.addEventListener('change', function () { if (window.innerWidth > 860) i.form.submit(); });
  });
  $$('[data-sort]').forEach(function (s) {
    s.addEventListener('change', function () {
      var u = new URL(location.href); u.searchParams.set('sort', s.value); u.searchParams.delete('page'); location.href = u.toString();
    });
  });

  /* Hero slider */
  $$('[data-slider]').forEach(function (sl) {
    var slides = $$('.slide', sl), dots = $$('.dots button', sl), i = 0, timer;
    if (slides.length < 2) return;
    function go(n) {
      slides[i].classList.remove('active'); if (dots[i]) dots[i].classList.remove('active');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('active'); if (dots[i]) dots[i].classList.add('active');
    }
    function auto() { clearInterval(timer); timer = setInterval(function () { go(i + 1); }, 5500); }
    var prev = $('.prev', sl), next = $('.next', sl);
    if (prev) prev.addEventListener('click', function (e) { e.preventDefault(); go(i - 1); auto(); });
    if (next) next.addEventListener('click', function (e) { e.preventDefault(); go(i + 1); auto(); });
    dots.forEach(function (d, n) { d.addEventListener('click', function (e) { e.preventDefault(); go(n); auto(); }); });
    var x0 = null;
    sl.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    sl.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { go(i + (dx < 0 ? 1 : -1)); auto(); } x0 = null; });
    sl.addEventListener('mouseenter', function () { clearInterval(timer); });
    sl.addEventListener('mouseleave', auto);
    auto();
  });

  /* Gallery */
  $$('[data-gallery]').forEach(function (g) {
    var main = $('.gallery-main img', g);
    $$('.thumbs button', g).forEach(function (b) {
      b.addEventListener('click', function () { main.src = b.dataset.src; $$('.thumbs button', g).forEach(function (x) { x.classList.remove('active'); }); b.classList.add('active'); });
    });
  });

  /* Countdowns */
  function fmt(ms) {
    if (ms <= 0) return 'Expired';
    var s = Math.floor(ms / 1000), d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sec = s % 60;
    if (d > 0) return d + 'd ' + h + 'h ' + m + 'm';
    return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (sec < 10 ? '0' : '') + sec;
  }
  var cds = $$('[data-countdown]');
  if (cds.length) {
    var tick = function () { cds.forEach(function (c) { $('b', c).textContent = fmt(new Date(c.dataset.countdown) - new Date()); }); };
    tick(); setInterval(tick, 1000);
  }

  /* Copy buttons */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]');
    if (!b) return;
    copyText(b.dataset.copy).then(function () { toast('Code copied: ' + b.dataset.copy); var em = $('em', b); if (em) em.textContent = 'Copied!'; });
  });

  /* Coupon reveal: copy code, open store in new tab, reveal code here */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.code-reveal');
    if (!b) return;
    var code = b.dataset.code;
    if (b.classList.contains('revealed')) { copyText(code).then(function () { toast('Code copied: ' + code); }); return; }
    copyText(code);
    b.classList.add('revealed'); $('.code-mask', b).textContent = code;
    toast('Code copied! Opening the store…');
    window.open(b.dataset.href + '?direct=1', '_blank', 'noopener');
  });

  /* Share */
  $$('[data-share]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (navigator.share) navigator.share({ title: b.dataset.title, url: b.dataset.url }).catch(function () {});
      else copyText(b.dataset.url).then(function () { toast('Link copied'); });
    });
  });

  /* Saved deals (localStorage) */
  var KEY = 'di_saved';
  function getSaved() { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; } }
  function setSaved(a) { try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {} paintSaved(); }
  function paintSaved() {
    var s = getSaved();
    $$('[data-save]').forEach(function (b) {
      var on = s.indexOf(+b.dataset.save) > -1; b.classList.toggle('saved', on);
      var lbl = $('span', b); if (lbl) lbl.textContent = on ? 'Saved' : 'Save';
    });
    $$('[data-saved-count]').forEach(function (c) { c.textContent = s.length; c.hidden = !s.length; });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-save]');
    if (!b) return;
    e.preventDefault();
    var id = +b.dataset.save, s = getSaved(), k = s.indexOf(id);
    if (k > -1) { s.splice(k, 1); toast('Removed from saved'); } else { s.unshift(id); toast('Saved ♥ — find it under Saved deals'); }
    setSaved(s.slice(0, 100));
  });
  paintSaved();

  var savedList = $('[data-saved-list]');
  if (savedList) {
    var ids = getSaved();
    var empty = $('[data-saved-empty]');
    if (!ids.length) { empty.hidden = false; }
    else fetch(base + '/api/deals?ids=' + ids.join(',')).then(function (r) { return r.json(); }).then(function (d) {
      savedList.innerHTML = d.html; if (!d.html.trim()) empty.hidden = false; paintSaved();
    });
  }

  /* Search suggestions */
  $$('[data-suggest]').forEach(function (inp) {
    var box = inp.form.querySelector('.suggest'), t, ctrl, hl = -1;
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
    function close() { box.hidden = true; hl = -1; }
    inp.addEventListener('input', function () {
      clearTimeout(t);
      var q = inp.value.trim();
      if (q.length < 2) { close(); return; }
      t = setTimeout(function () {
        if (ctrl) ctrl.abort(); ctrl = window.AbortController ? new AbortController() : null;
        fetch(base + '/api/suggest?q=' + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : {}).then(function (r) { return r.json(); }).then(function (d) {
          var h = '';
          if (d.categories.length || d.stores.length) {
            h += '<div class="s-label">Categories & stores</div><div>';
            d.categories.concat(d.stores).forEach(function (c) { h += '<a class="s-chip" href="' + c.url + '">' + esc(c.name) + '</a>'; });
            h += '</div>';
          }
          if (d.items.length) {
            h += '<div class="s-label">Deals</div>';
            d.items.forEach(function (i) { h += '<a href="' + i.url + '"><img src="' + esc(i.image) + '" alt="" referrerpolicy="no-referrer"><span><span class="s-title">' + esc(i.title) + '</span><span class="s-price">' + esc(i.price) + (i.discount ? ' · <b>' + i.discount + '% off</b>' : '') + ' · ' + esc(i.store) + '</span></span></a>'; });
          }
          h += '<a href="' + base + '/deals?q=' + encodeURIComponent(q) + '"><span class="s-title">See all results for “' + esc(q) + '” →</span></a>';
          box.innerHTML = h; box.hidden = false; hl = -1;
        }).catch(function () {});
      }, 180);
    });
    inp.addEventListener('keydown', function (e) {
      var links = $$('a', box); if (box.hidden || !links.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault(); hl = (hl + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        links.forEach(function (l, n) { l.classList.toggle('hl', n === hl); });
      } else if (e.key === 'Enter' && hl > -1) { e.preventDefault(); location.href = links[hl].href; }
      else if (e.key === 'Escape') close();
    });
    document.addEventListener('click', function (e) { if (!inp.form.contains(e.target)) close(); });
  });

  /* AJAX newsletter */
  $$('form[data-ajax-subscribe]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.json(); }).then(function (d) { toast(d.message); if (d.ok) f.reset(); })
        .catch(function () { f.submit(); });
    });
  });

  /* Back to top */
  var top = $('[data-top]');
  if (top) {
    window.addEventListener('scroll', function () { top.classList.toggle('show', window.scrollY > 700); }, { passive: true });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }
})();
