/* DealsIndia admin scripts */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var base = (window.ADM && ADM.base) || '';

  /* Sidebar (mobile) */
  $$('[data-sb-open]').forEach(function (b) { b.addEventListener('click', function () { document.body.classList.add('sb-open'); }); });
  $$('[data-sb-close]').forEach(function (b) { b.addEventListener('click', function () { document.body.classList.remove('sb-open'); }); });

  /* Confirm dialogs */
  $$('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
  $$('form[data-bulk]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var sub = e.submitter;
      if (sub && sub.getAttribute('formaction')) return;
      var a = f.querySelector('[name=action]');
      if (a && a.value === 'delete' && !confirm('Delete the selected items? This cannot be undone.')) e.preventDefault();
    });
  });
  $$('[data-check-all]').forEach(function (c) { c.addEventListener('change', function () { $$('input[name="ids[]"]', c.closest('form')).forEach(function (i) { i.checked = c.checked; }); }); });

  /* Slugs */
  function slugify(s) { return s.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120); }
  $$('[data-slug-from]').forEach(function (slug) {
    var src = document.getElementById(slug.dataset.slugFrom); if (!src) return;
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    src.addEventListener('input', function () { if (!touched) slug.placeholder = slugify(src.value) || 'created automatically'; });
  });

  /* Colour pickers */
  $$('[data-color-for]').forEach(function (p) {
    var t = document.getElementById(p.dataset.colorFor);
    p.addEventListener('input', function () { t.value = p.value; t.dispatchEvent(new Event('input')); });
    t.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(t.value)) p.value = t.value; });
  });

  /* Image fields: live preview */
  $$('[data-img-field]').forEach(function (w) {
    var prev = $('.img-preview', w), url = $('[data-img-url]', w), file = $('[data-img-file]', w), clr = $('[data-img-clear]', w);
    function show(src) { prev.innerHTML = src ? '<img src="' + src.replace(/"/g, '&quot;') + '" alt="" referrerpolicy="no-referrer">' : ''; }
    url.addEventListener('change', function () { var v = url.value.trim(); show(v ? (/^(https?:)?\/\//.test(v) ? v : base + '/' + v.replace(/^\//, '')) : ''); });
    file.addEventListener('change', function () { if (file.files[0]) { show(URL.createObjectURL(file.files[0])); url.value = ''; url.placeholder = 'Will upload: ' + file.files[0].name; } });
    if (clr) clr.addEventListener('click', function () { url.value = ''; show(''); });
  });

  /* Date presets */
  $$('.presets').forEach(function (p) {
    var t = document.getElementById(p.dataset.target);
    $$('button', p).forEach(function (b) {
      b.addEventListener('click', function () {
        var a = b.dataset.add; if (!a) { t.value = ''; return; }
        var n = parseInt(a, 10), unit = a.slice(-1), d = new Date();
        d.setTime(d.getTime() + n * (unit === 'h' ? 3600e3 : 86400e3));
        if (unit === 'd') d.setHours(23, 59, 0, 0);
        var pad = function (x) { return (x < 10 ? '0' : '') + x; };
        t.value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
      });
    });
  });

  /* Rich text editors (Quill if available, plain HTML otherwise) */
  var editors = [];
  function initEditors() {
    $$('[data-editor]').forEach(function (w) {
      if (w.classList.contains('ready') || !window.Quill) return;
      var src = $('.editor-src', w), el = $('.editor', w);
      var q = new Quill(el, {
        theme: 'snow',
        modules: { toolbar: { container: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline', 'link'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'image', 'video'], ['clean']], handlers: { image: function () { uploadImage(q); } } } }
      });
      q.clipboard.dangerouslyPasteHTML(src.value || '');
      w.classList.add('ready');
      var mode = 'visual';
      $$('.editor-tabs button', w).forEach(function (b) {
        b.addEventListener('click', function () {
          if (b.dataset.mode === mode) return;
          $$('.editor-tabs button', w).forEach(function (x) { x.classList.toggle('active', x === b); });
          if (b.dataset.mode === 'html') { src.value = q.root.innerHTML === '<p><br></p>' ? '' : q.root.innerHTML; w.classList.add('html-mode'); }
          else { q.clipboard.dangerouslyPasteHTML(src.value || ''); w.classList.remove('html-mode'); }
          mode = b.dataset.mode;
        });
      });
      editors.push({ q: q, src: src, w: w, mode: function () { return mode; } });
    });
  }
  function uploadImage(q) {
    var inp = document.createElement('input'); inp.type = 'file'; inp.accept = 'image/*';
    inp.onchange = function () {
      var fd = new FormData(); fd.append('file', inp.files[0]); fd.append('_csrf', ADM.csrf);
      fetch(base + '/admin/upload', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.ok) { alert(d.error || 'Upload failed'); return; }
        var range = q.getSelection(true); q.insertEmbed(range.index, 'image', d.url);
      });
    };
    inp.click();
  }
  window.addEventListener('load', initEditors);
  var ef = $('#editForm');
  if (ef) ef.addEventListener('submit', function () {
    editors.forEach(function (ed) { if (ed.mode() === 'visual') ed.src.value = ed.q.root.innerHTML === '<p><br></p>' ? '' : ed.q.root.innerHTML; });
  });
  function setEditor(name, html) {
    var src = $('textarea[name="' + name + '"].editor-src'); if (!src) return;
    src.value = html;
    editors.forEach(function (ed) { if (ed.src === src) ed.q.clipboard.dangerouslyPasteHTML(html); });
  }

  /* Fetch product details from link */
  $$('[data-fetch]').forEach(function (btn) {
    var inp = $('[data-fetch-url]'), status = $('[data-fetch-status]');
    btn.addEventListener('click', function () {
      var u = inp.value.trim();
      if (!/^https?:\/\//.test(u)) { status.className = 'fetch-status err'; status.textContent = 'Paste a full product link first (starting with https://).'; return; }
      btn.disabled = true; var old = btn.innerHTML; btn.textContent = 'Fetching…';
      status.className = 'fetch-status'; status.textContent = 'Reading the product page…';
      var fd = new FormData(); fd.append('url', u); fd.append('_csrf', ADM.csrf);
      fetch(base + '/admin/fetch', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (d) {
        var set = function (n, v, force) { var el = document.querySelector('[name="' + n + '"]:not([type=file])'); if (el && v !== null && v !== undefined && v !== '' && (force || !el.value)) { el.value = v; el.dispatchEvent(new Event('change')); el.dispatchEvent(new Event('input')); } };
        if (d.product_url) inp.value = d.product_url;
        if (d.store_id) set('store_id', d.store_id, true);
        if (d.ok) {
          set('title', d.title, true); set('image', d.image, true); set('price', d.price, true); set('mrp', d.mrp, true);
          set('short_desc', (d.description || '').slice(0, 200)); set('rating', d.rating);
          if (d.gallery && d.gallery.length) set('gallery', d.gallery.join('\n'));
          if (d.description) { var cur = $('textarea[name=description]'); if (cur && !cur.value.trim()) setEditor('description', '<p>' + d.description.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; }) + '</p>'); }
          status.className = 'fetch-status ok';
          status.textContent = '✓ Filled in from ' + (d.store || 'the page') + (d.price ? ' — price ₹' + d.price : '') + '. Please check before saving.' + (d.warnings.length ? ' ' + d.warnings.join(' ') : '');
        } else {
          status.className = 'fetch-status err'; status.textContent = d.error || 'Could not read that page.';
        }
      }).catch(function () { status.className = 'fetch-status err'; status.textContent = 'Something went wrong. Please try again.'; })
        .finally(function () { btn.disabled = false; btn.innerHTML = old; });
    });
  });

  /* Home sections ordering */
  $$('[data-sortable]').forEach(function (ul) {
    var hidden = $('[data-sections-order]');
    function sync() { hidden.value = $$('li', ul).map(function (li) { return li.dataset.key; }).join(','); }
    ul.addEventListener('click', function (e) {
      var b = e.target.closest('[data-move]'); if (!b) return;
      var li = b.closest('li');
      if (b.dataset.move === '-1' && li.previousElementSibling) ul.insertBefore(li, li.previousElementSibling);
      if (b.dataset.move === '1' && li.nextElementSibling) ul.insertBefore(li.nextElementSibling, li);
      sync();
    });
  });

  /* Theme presets + live preview */
  var keys = ['color_primary', 'color_accent', 'color_success', 'color_bg', 'color_text', 'color_header_bg', 'color_footer_bg'];
  var prev = $('[data-theme-preview]');
  function paint() {
    if (!prev) return;
    var g = function (k) { var el = $('[data-theme-key="' + k + '"]'); return el ? el.value : ''; };
    prev.style.setProperty('--tp-primary', g('color_primary')); prev.style.setProperty('--tp-accent', g('color_accent'));
    prev.style.setProperty('--tp-success', g('color_success')); prev.style.setProperty('--tp-bg', g('color_bg'));
    prev.style.setProperty('--tp-text', g('color_text')); prev.style.setProperty('--tp-header', g('color_header_bg'));
    prev.style.setProperty('--tp-footer', g('color_footer_bg'));
    var r = $('[name=radius]'); if (r) prev.style.setProperty('--tp-radius', (r.value || 14) + 'px');
  }
  $$('[data-theme]').forEach(function (b) {
    b.addEventListener('click', function () {
      var c = JSON.parse(b.dataset.theme);
      keys.forEach(function (k, i) { var el = $('[data-theme-key="' + k + '"]'); if (el) { el.value = c[i]; el.dispatchEvent(new Event('input')); } });
      paint();
    });
  });
  $$('[data-theme-key], [name=radius]').forEach(function (el) { el.addEventListener('input', paint); });
  paint();
})();
