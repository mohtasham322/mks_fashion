/* Reusable UI components (DOM). Each maps to a future Blade component:
 * productCard → <x-product-card>, statusBadge → <x-status-badge>, emptyState → <x-empty-state>, etc.
 */
(function () {
  'use strict';
  var ui = MKS.ui = MKS.ui || {};
  var esc = MKS.esc, fmt = MKS.fmt, icon = function (n, c) { return ui.icon(n, c); };

  ui.qs = function (sel, root) { return (root || document).querySelector(sel); };
  ui.qsa = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  ui.param = function (name) { return new URLSearchParams(location.search).get(name); };
  ui.debounce = function (fn, ms) { var t; return function () { var a = arguments, s = this; clearTimeout(t); t = setTimeout(function () { fn.apply(s, a); }, ms || 250); }; };
  ui.url = MKS.url;

  /* ---------- Buttons ---------- */
  ui.busy = function (btn, isBusy, label) {
    if (!btn) return;
    if (isBusy) {
      btn.dataset.label = btn.innerHTML;
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.innerHTML = '<span class="spinner" aria-hidden="true"></span> ' + esc(label || 'Working…');
    } else {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      if (btn.dataset.label) btn.innerHTML = btn.dataset.label;
    }
  };

  /* ---------- Toasts ---------- */
  ui.toast = function (message, opts) {
    opts = opts || {};
    var wrap = document.querySelector('.toasts');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.className = 'toasts';
      wrap.setAttribute('role', 'status');
      wrap.setAttribute('aria-live', 'polite');
      document.body.appendChild(wrap);
    }
    var el = document.createElement('div');
    el.className = 'toast toast--' + (opts.type || 'info');
    var ic = opts.type === 'success' ? 'check-circle' : opts.type === 'error' ? 'alert' : 'info';
    el.innerHTML = icon(ic) + '<span>' + esc(message) + '</span>';
    if (opts.action) {
      var b = document.createElement(opts.action.href ? 'a' : 'button');
      b.textContent = opts.action.label;
      if (opts.action.href) b.href = opts.action.href;
      else { b.type = 'button'; b.addEventListener('click', function () { opts.action.onClick(); el.remove(); }); }
      el.appendChild(b);
    }
    wrap.appendChild(el);
    setTimeout(function () { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 320); }, opts.timeout || 4200);
    return el;
  };

  /* ---------- Modal (focus-trapped, Esc to close) ---------- */
  ui.modal = function (opts) {
    var lastFocus = document.activeElement;
    var bd = document.createElement('div');
    bd.className = 'modal-backdrop';
    var titleId = MKS.uid('mt');
    bd.innerHTML = '<div class="modal' + (opts.size === 'lg' ? ' modal--lg' : '') + '" role="dialog" aria-modal="true" aria-labelledby="' + titleId + '">' +
      '<div class="modal__head"><h2 id="' + titleId + '">' + esc(opts.title || '') + '</h2><button type="button" class="btn btn--ghost btn--icon btn--sm" data-close aria-label="Close">' + icon('x') + '</button></div>' +
      '<div class="modal__body"></div>' + (opts.footer ? '<div class="modal__foot"></div>' : '') + '</div>';
    var body = bd.querySelector('.modal__body');
    if (typeof opts.body === 'string') body.innerHTML = opts.body; else if (opts.body) body.appendChild(opts.body);
    if (opts.footer) {
      var foot = bd.querySelector('.modal__foot');
      opts.footer.forEach(function (b) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn--sm ' + (b.className || 'btn--outline');
        btn.innerHTML = b.html || esc(b.label);
        btn.addEventListener('click', function () { b.onClick ? b.onClick(api, btn) : api.close(); });
        foot.appendChild(btn);
      });
    }
    function onKey(e) {
      if (e.key === 'Escape') { api.close(); }
      if (e.key === 'Tab') {
        var f = ui.qsa('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', bd).filter(function (x) { return x.offsetParent !== null; });
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      }
    }
    var api = {
      el: bd, body: body,
      close: function () {
        document.removeEventListener('keydown', onKey);
        bd.remove();
        document.body.style.overflow = '';
        if (opts.onClose) opts.onClose();
        if (lastFocus && lastFocus.focus) lastFocus.focus();
      }
    };
    bd.addEventListener('click', function (e) { if (e.target === bd || e.target.closest('[data-close]')) api.close(); });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(bd);
    document.body.style.overflow = 'hidden';
    var first = bd.querySelector('.modal__body input, .modal__body select, .modal__body textarea') || bd.querySelector('[data-close]');
    if (first) first.focus();
    if (opts.onOpen) opts.onOpen(api);
    return api;
  };

  ui.confirm = function (opts) {
    return new Promise(function (resolve) {
      var done = false;
      ui.modal({
        title: opts.title || 'Are you sure?',
        body: '<p class="mb-0">' + esc(opts.message || '') + '</p>',
        footer: [
          { label: opts.cancelLabel || 'Cancel', className: 'btn--ghost', onClick: function (m) { done = true; m.close(); resolve(false); } },
          { label: opts.confirmLabel || 'Confirm', className: opts.danger ? 'btn--danger' : 'btn--primary', onClick: function (m) { done = true; m.close(); resolve(true); } }
        ],
        onClose: function () { if (!done) resolve(false); }
      });
    });
  };

  /* ---------- Badges ---------- */
  ui.statusBadge = function (dictName, key) {
    var d = MKS.data.statuses[dictName] && MKS.data.statuses[dictName][key];
    if (!d) return '<span class="badge badge--muted">' + esc(key || '—') + '</span>';
    return '<span class="badge badge--' + d.tone + '"><span class="dot"></span>' + esc(d.label) + '</span>';
  };
  ui.stockBadge = function (status) {
    var d = MKS.data.statuses.stock[status];
    return d ? '<span class="badge badge--' + d.tone + '">' + esc(d.label) + '</span>' : '';
  };
  ui.typeBadge = function (type) {
    return type === 'custom'
      ? '<span class="badge badge--custom">' + icon('palette') + 'Custom print</span>'
      : '<span class="badge badge--standard">' + icon('tag') + 'Ready to buy</span>';
  };
  ui.placeholderPrice = function (amount, suffix) {
    return '<span class="ph" title="Placeholder price — the MKS team can edit this in Admin → Pricing">' + fmt.money(amount) + '</span>' + (suffix ? ' <small>' + esc(suffix) + '</small>' : '');
  };

  /* ---------- Product card ---------- */
  ui.productCard = function (p) {
    var href = MKS.url('product.html?slug=' + encodeURIComponent(p.slug));
    var spec = MKS.mockup.forProduct(p);
    var colors = (p.colorList || []).slice(0, 5).map(function (c) { return '<span style="background:' + c.hex + '" title="' + esc(c.name) + '"></span>'; }).join('');
    var more = (p.colorList || []).length > 5 ? '<small>+' + (p.colorList.length - 5) + '</small>' : '';
    var printMode = p.customization && (p.customization.mode === 'transfers' || p.customization.mode === 'meter') ? p.customization.mode : null;
    var minLine = printMode ? (printMode === 'meter' ? 'Prints only · by the linear metre' : 'Prints only · by the piece')
      : p.purchaseType === 'custom'
      ? (p.limits && p.limits.min > 1 ? 'Min ' + p.limits.min + ' pcs' : 'From 1 piece') + (p.limits && p.limits.bulkFrom ? ' · bulk ' + p.limits.bulkFrom + '+' : '')
      : (p.limits && p.limits.bulkFrom ? 'Bulk pricing ' + p.limits.bulkFrom + '+' : '');
    return '<article class="pcard">' +
      '<div class="pcard__media">' + MKS.mockup.render(spec) +
      '<div class="pcard__badges">' + ui.typeBadge(p.purchaseType) + (p.stockStatus && p.stockStatus !== 'in_stock' ? ui.stockBadge(p.stockStatus) : '') + '</div></div>' +
      '<div class="pcard__body">' +
      '<span class="pcard__cat">' + esc(p.category ? p.category.name : '') + '</span>' +
      '<h3 class="pcard__name"><a href="' + href + '">' + esc(p.name) + '</a></h3>' +
      '<div class="pcard__meta">' + (colors ? '<span class="swatch-dots">' + colors + more + '</span>' : '') + (minLine ? '<span>' + esc(minLine) + '</span>' : '') + '</div>' +
      '<div class="pcard__foot"><div class="pcard__price"><small>From</small> ' + ui.placeholderPrice(p.from.amount) + (p.from.short ? ' <small>' + esc(p.from.short) + '</small>' : '') + '</div>' +
      (p.purchaseType === 'custom'
        ? '<a class="btn btn--sm btn--dark pcard__cta" href="' + ui.customizeUrl(p) + '" aria-label="' + (printMode ? 'Order prints: ' : 'Customise ') + esc(p.name) + '">' + (printMode ? 'Order prints' : 'Customise') + '</a>'
        : '<a class="btn btn--sm btn--outline pcard__cta" href="' + href + '" aria-label="View ' + esc(p.name) + '">View</a>') +
      '</div></div></article>';
  };

  ui.skeletonCards = function (n) {
    var s = '';
    for (var i = 0; i < (n || 6); i++) s += '<div class="skeleton-card" aria-hidden="true"><div class="skeleton"></div><div class="skeleton sk-line"></div><div class="skeleton sk-line short"></div></div>';
    return s;
  };
  ui.loading = function (text) {
    return '<div class="loading-block" role="status"><span class="spinner" aria-hidden="true"></span><span>' + esc(text || 'Loading…') + '</span></div>';
  };
  ui.emptyState = function (o) {
    return '<div class="empty"><div class="empty__art">' + icon(o.icon || 'box') + '</div><h3>' + esc(o.title) + '</h3>' +
      (o.text ? '<p>' + esc(o.text) + '</p>' : '') + (o.actions ? '<div class="row" style="justify-content:center">' + o.actions + '</div>' : '') + '</div>';
  };
  ui.errorState = function (msg, retryLabel) {
    return '<div class="alert alert--danger" role="alert">' + icon('alert') + '<div><strong>Something went wrong.</strong> ' + esc(msg || '') +
      (retryLabel ? ' <button type="button" class="link-btn" data-retry>' + esc(retryLabel) + '</button>' : '') + '</div></div>';
  };

  /* ---------- Quantity stepper ---------- */
  ui.qtyStepper = function (o) {
    return '<div class="qty' + (o.small ? ' qty--sm' : '') + '">' +
      '<button type="button" data-qty-step="-1" aria-label="Decrease quantity">' + icon('minus', 'icon--sm') + '</button>' +
      '<input type="number" inputmode="numeric" name="' + esc(o.name || 'qty') + '" value="' + (o.value || 1) + '" min="' + (o.min == null ? 1 : o.min) + '"' + (o.max ? ' max="' + o.max + '"' : '') + ' aria-label="' + esc(o.label || 'Quantity') + '"' + (o.id ? ' id="' + o.id + '"' : '') + '>' +
      '<button type="button" data-qty-step="1" aria-label="Increase quantity">' + icon('plus', 'icon--sm') + '</button></div>';
  };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-qty-step]');
    if (!b) return;
    var input = b.parentNode.querySelector('input');
    var min = input.min === '' ? 0 : Number(input.min), max = input.max ? Number(input.max) : Infinity;
    var v = Math.max(min, Math.min(max, (parseInt(input.value, 10) || 0) + Number(b.dataset.qtyStep)));
    input.value = v;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---------- Artwork file → preview (downscaled, kept in the browser only) ---------- */
  ui.readArtwork = function (file) {
    return new Promise(function (resolve, reject) {
      var err = MKS.validate.artworkFile(file);
      if (err) return reject(new Error(err));
      var meta = { fileName: file.name, fileSize: file.size, type: file.type || '', preview: null };
      if (!/^image\/(png|jpe?g|webp|svg\+xml)$/.test(file.type)) return resolve(meta); // PDF/AI/PSD: filename only
      var reader = new FileReader();
      reader.onerror = function () { reject(new Error('Could not read “' + file.name + '”.')); };
      reader.onload = function () {
        if (file.type === 'image/svg+xml' && file.size < 300000) { meta.preview = reader.result; return resolve(meta); }
        var img = new Image();
        img.onload = function () {
          var max = MKS.config.maxArtworkPreviewPx;
          var s = Math.min(1, max / Math.max(img.width, img.height));
          var cv = document.createElement('canvas');
          cv.width = Math.round(img.width * s); cv.height = Math.round(img.height * s);
          cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height);
          var out = cv.toDataURL('image/webp', 0.85);
          if (out.indexOf('data:image/webp') !== 0) out = cv.toDataURL('image/png');
          meta.preview = out;
          meta.width = img.width; meta.height = img.height;
          resolve(meta);
        };
        img.onerror = function () { resolve(meta); };
        img.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  };
  ui.fileItem = function (f, removeAttr) {
    return '<div class="file-item"><div class="file-item__thumb">' + (f.preview ? '<img src="' + esc(f.preview) + '" alt="Preview of ' + esc(f.fileName) + '">' : icon('file')) + '</div>' +
      '<div style="min-width:0;flex:1"><div class="file-item__name">' + esc(f.fileName) + '</div><div class="file-item__meta">' + fmt.fileSize(f.fileSize) + (f.preview ? ' · preview only' : ' · preview not available for this file type') + '</div></div>' +
      (removeAttr ? '<button type="button" class="btn btn--ghost btn--icon btn--sm" ' + removeAttr + ' aria-label="Remove ' + esc(f.fileName) + '">' + icon('trash') + '</button>' : '') + '</div>';
  };
  ui.uploadNotice = '<p class="help mt-1">' + icon('lock', 'icon--sm') + ' Prototype: files stay in this browser for preview only — nothing is uploaded to a server.</p>';

  /* Enable drag-over styling on dropzones */
  document.addEventListener('dragover', function (e) { var z = e.target.closest && e.target.closest('.dropzone'); if (z) z.classList.add('is-drag'); });
  ['dragleave', 'drop'].forEach(function (ev) { document.addEventListener(ev, function (e) { var z = e.target.closest && e.target.closest('.dropzone'); if (z) z.classList.remove('is-drag'); }); });

  /* ---------- Forms ---------- */
  ui.formValues = function (form) {
    var out = {};
    ui.qsa('input, select, textarea', form).forEach(function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') {
        if (form.querySelectorAll('input[type=checkbox][name="' + el.name + '"]').length > 1) { out[el.name] = out[el.name] || []; if (el.checked) out[el.name].push(el.value); }
        else out[el.name] = el.checked;
      } else if (el.type === 'radio') { if (el.checked) out[el.name] = el.value; else if (!(el.name in out)) out[el.name] = ''; }
      else if (el.type !== 'file') out[el.name] = el.value.trim();
    });
    return out;
  };
  ui.clearErrors = function (form) {
    ui.qsa('.error-msg[data-for]', form).forEach(function (e) { e.remove(); });
    ui.qsa('.is-invalid', form).forEach(function (e) { e.classList.remove('is-invalid'); });
    ui.qsa('[aria-invalid]', form).forEach(function (e) { e.removeAttribute('aria-invalid'); });
    var sum = form.querySelector('.form-errors'); if (sum) sum.remove();
  };
  /** Show inline errors + a summary; focus the first invalid field. */
  ui.showErrors = function (form, errors, opts) {
    ui.clearErrors(form);
    var keys = Object.keys(errors);
    if (!keys.length) return;
    keys.forEach(function (name) {
      var el = form.querySelector('[name="' + name + '"]');
      var field = form.querySelector('[data-error-for="' + name + '"]') || (el ? (el.closest('.field') || el.parentNode) : null);
      if (!field) return;
      field.classList.add('is-invalid');
      var msgId = MKS.uid('err');
      var msg = document.createElement('p');
      msg.className = 'error-msg'; msg.dataset.for = name; msg.id = msgId; msg.textContent = errors[name];
      field.appendChild(msg);
      if (el) { el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', msgId); }
    });
    if (!opts || opts.summary !== false) {
      var box = document.createElement('div');
      box.className = 'alert alert--danger form-errors';
      box.setAttribute('role', 'alert');
      box.tabIndex = -1;
      box.innerHTML = icon('alert') + '<div><strong>Please fix ' + (keys.length === 1 ? 'this' : 'these ' + keys.length) + ' before continuing:</strong><ul>' +
        keys.map(function (k) { return '<li><a href="#" data-jump="' + esc(k) + '">' + esc(errors[k]) + '</a></li>'; }).join('') + '</ul></div>';
      form.insertBefore(box, form.firstChild);
      box.addEventListener('click', function (e) {
        var a = e.target.closest('[data-jump]'); if (!a) return;
        e.preventDefault();
        var el = form.querySelector('[name="' + a.dataset.jump + '"]') || form.querySelector('[data-error-for="' + a.dataset.jump + '"] input, [data-error-for="' + a.dataset.jump + '"] button');
        if (el) el.focus();
      });
    }
    var first = form.querySelector('[aria-invalid="true"]');
    if (first) { first.focus({ preventScroll: true }); first.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  };
  /** Live-clear an error when the user edits the field. */
  function liveClear(e) {
    var el = e.target;
    if (!el.closest) return;
    var f = el.closest('.is-invalid');
    if (el.getAttribute('aria-invalid') === 'true' || f) {
      el.removeAttribute('aria-invalid');
      if (f) { f.classList.remove('is-invalid'); var m = f.querySelector('.error-msg'); if (m) m.remove(); }
    }
  }
  document.addEventListener('input', liveClear);
  document.addEventListener('change', liveClear);

  /* ---------- Misc ---------- */
  ui.colorName = function (id) { return id && MKS.data.colors[id] ? MKS.data.colors[id].name : (id || ''); };
  ui.sizesText = function (sizes) {
    if (!sizes) return '';
    return Object.keys(sizes).filter(function (k) { return sizes[k] > 0; }).map(function (k) { return k + ' × ' + sizes[k]; }).join(', ');
  };
  ui.optionText = function (product, options) {
    if (!product || !options) return '';
    return (product.options || []).map(function (o) {
      var v = o.values.filter(function (x) { return x.id === options[o.id]; })[0];
      return v ? o.label + ': ' + v.label : '';
    }).filter(Boolean).join(' · ');
  };
  ui.areaText = function (areas) {
    var r = MKS.data.pricing.printAreas;
    return (areas || []).map(function (a) { return r[a] ? r[a].label : a; }).join(', ');
  };
  ui.methodText = function (m) { var r = MKS.api.pricing.rulesSync().printMethods; return r[m] ? r[m].label : (m || ''); };
  /** One-line description of a configured line (cart, orders, quotes). */
  /**
   * Shared "request a quote" dialog. Sends STRUCTURED lines (order type, unit, qty, config, artwork specs).
   * opts: { title, intro, items, artwork, layoutReview, source, cartItemIds, notes, onDone(quote) }
   */
  ui.requestQuoteModal = function (opts) {
    var cust = MKS.api.customers.currentSync() || {};
    ui.modal({
      title: opts.title || 'Request a quote', size: 'lg',
      body: '<form id="rq-form" novalidate>' + (opts.intro ? '<div class="alert alert--info mb-2">' + icon('info') + '<span>' + opts.intro + '</span></div>' : '') +
        '<div class="field-row"><div class="field"><label class="label" for="rq-name">Full name <span class="req">*</span></label><input class="input" id="rq-name" name="name" autocomplete="name" value="' + esc(cust.name || '') + '"></div>' +
        '<div class="field"><label class="label" for="rq-company">Company <span class="opt">optional</span></label><input class="input" id="rq-company" name="company" value="' + esc(cust.company || '') + '"></div></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="rq-email">Email <span class="req">*</span></label><input class="input" id="rq-email" name="email" type="email" autocomplete="email" value="' + esc(cust.email || '') + '"></div>' +
        '<div class="field"><label class="label" for="rq-phone">Phone / WhatsApp <span class="req">*</span></label><input class="input" id="rq-phone" name="phone" type="tel" autocomplete="tel" value="' + esc(cust.phone || '') + '"></div></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="rq-city">City <span class="req">*</span></label><input class="input" id="rq-city" name="city" value="' + esc(cust.city || '') + '"></div>' +
        '<div class="field"><label class="label" for="rq-deadline">Needed by <span class="opt">optional</span></label><input class="input" id="rq-deadline" name="deadline" type="date" min="' + MKS.fmt.isoDay(new Date(Date.now() + 86400000)) + '"></div></div>' +
        '<div class="field"><label class="label" for="rq-notes">Notes <span class="opt">optional</span></label><textarea class="textarea" id="rq-notes" name="notes" style="min-height:70px">' + esc(opts.notes || '') + '</textarea></div>' +
        '<label class="check mt-2"><input type="checkbox" name="consent"><span>I agree that MKS Fashion may contact me about this request. <span class="req">*</span></span></label></form>',
      footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: opts.layoutReview ? 'Send for layout review' : 'Send quote request', className: 'btn--primary', onClick: function (m, btn) {
        var f = ui.qs('#rq-form', m.el), v = ui.formValues(f);
        var r = MKS.validate.run(v, { name: { label: 'Full name', rules: [['required']] }, email: { label: 'Email', rules: [['required'], ['email']] }, phone: { label: 'Phone', rules: [['required'], ['phone']] }, city: { label: 'City', rules: [['required']] },
          deadline: { label: 'Deadline', rules: [['futureDate', 1]] }, consent: { label: 'Consent', rules: [[function (x) { return x ? null : 'Please confirm we may contact you.'; }]] } });
        if (!r.valid) { ui.showErrors(f, r.errors); return; }
        ui.busy(btn, true, 'Sending…');
        MKS.api.quotes.create({ contact: { name: v.name, company: v.company, email: v.email, phone: v.phone, city: v.city, preferred: 'whatsapp' }, deadline: v.deadline || null,
          instructions: v.notes, items: opts.items, artwork: opts.artwork || [], source: opts.source || 'website', layoutReview: !!opts.layoutReview, cartItemIds: opts.cartItemIds || [] })
          .then(function (q) {
            m.close();
            ui.modal({ title: opts.layoutReview ? 'Layout review requested' : 'Quote request received',
              body: '<div class="confirm-hero" style="padding:8px"><div class="confirm-hero__icon">' + icon('check') + '</div><p>Your reference is</p><p><span class="ref-code">' + esc(q.number) + '</span></p>' +
                '<p class="small">' + (opts.layoutReview ? 'The team will arrange your designs, confirm the length and send a quote.' : 'The team will review your request and send a quote.') + ' Follow it in your account. Prototype: no email was sent.</p></div>',
              footer: [{ label: 'Close', className: 'btn--ghost', onClick: function (mm) { mm.close(); if (opts.onDone) opts.onDone(q); } }, { label: 'View my quote', className: 'btn--primary', onClick: function () { location.href = MKS.url('account.html#quote/' + q.id); } }] });
          }).catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
      } }]
    });
  };
  /** Turn cart lines into structured quote items + artwork. */
  ui.cartLinesToQuote = function (lines) {
    var items = lines.map(function (i) {
      return { productId: i.productId, name: i.name, orderType: i.orderType || 'custom', unit: i.unit || 'pcs', qty: i.qty, config: MKS.clone(i.config),
        color: i.config.color || null, sizes: i.config.sizes || null, areas: i.config.areas || null, method: i.config.method || null, options: i.config.options || {}, dimensions: i.config.dimensions || null,
        layoutReview: !!i.layoutReview, indicativeTotal: i.priced === false ? null : i.lineTotal,
        mockup: { kind: i.mockup.kind, color: i.mockup.color, art: (i.artwork || []).filter(function (a) { return a.preview; }).map(function (a) { return a.preview; })[0] || null, graphic: i.mockup.graphic } };
    });
    var artwork = [];
    lines.forEach(function (i) { (i.artwork || []).forEach(function (a) { artwork.push(MKS.clone(a)); }); });
    return { items: items, artwork: artwork, layoutReview: lines.some(function (i) { return i.layoutReview; }) };
  };

  /** Builder URL for a custom product — print-only products open their own path. */
  ui.customizeUrl = function (p, color) {
    var mode = p.customization && p.customization.mode;
    if (mode === 'transfers') return MKS.url('customize.html?path=transfers');
    if (mode === 'meter') return MKS.url('customize.html?path=meter');
    return MKS.url('customize.html?path=garment&product=' + encodeURIComponent(p.slug) + (color ? '&color=' + color : ''));
  };

  /* ---------- Order types, units and exact print specifications ---------- */
  function typeOf(item) {
    if (item.orderType) return item.orderType;
    if (item.config && item.config.design) return 'transfer';
    if (item.config && item.config.rollWidth) return 'meter';
    return item.purchaseType === 'standard' ? 'standard' : 'custom';
  }
  ui.orderTypeOf = typeOf;
  ui.orderTypeBadge = function (item) {
    var t = typeOf(item), d = MKS.data.statuses.orderTypes[t] || { label: t };
    var tone = t === 'standard' ? 'standard' : t === 'quote' || t === 'service' ? 'quote' : t === 'custom' ? 'custom' : 'dark';
    var ic = t === 'meter' ? 'ruler' : t === 'transfer' ? 'layers' : t === 'standard' ? 'tag' : t === 'quote' ? 'clipboard' : 'palette';
    return '<span class="badge badge--' + tone + '">' + icon(ic) + esc(d.label) + '</span>';
  };
  /** "100 pcs", "2.5 linear m", "1 quoted job" */
  ui.qtyText = function (item) {
    if (item.unit === 'm') return MKS.printPricing.lengthText(item.qty);
    if (item.unit === 'job') return '1 quoted job';
    return MKS.fmt.number(item.qty) + ' pcs';
  };
  /** Unit price label: "Rs 49 / pc", "Rs 1,800 / linear m" */
  ui.unitPriceText = function (item) {
    if (item.unit === 'job') return 'Fixed quoted price';
    if (item.priced === false) return 'Priced after layout review';
    return MKS.fmt.money(item.unit === 'm' && item.breakdown && item.breakdown.ppm ? item.breakdown.ppm : item.unitPrice) + (item.unit === 'm' ? ' / linear m' : ' / pc');
  };
  ui.designDims = function (d) { return MKS.printPricing.dimText(d.width, d.height, d.unit || d.dimUnit || 'cm'); };

  /** Exact specification rows [label, value] for any order/cart/quote line (used on every screen). */
  ui.specRows = function (item) {
    var t = typeOf(item), cfg = item.config || item, rules = MKS.api.pricing.rulesSync(), PP = MKS.printPricing;
    var rows = [['Order type', (MKS.data.statuses.orderTypes[t] || { label: t }).label]];
    if (t === 'transfer') {
      var d = cfg.design || {}, mat = PP.material(rules, cfg.material);
      rows.push(['Design', (d.name || 'Untitled design') + (d.ref ? ' (ref ' + d.ref + ')' : '')]);
      rows.push(['Print size', ui.designDims(d) + (d.unit === 'in' ? ' (' + PP.dimText(PP.toCm(d.width, 'in'), PP.toCm(d.height, 'in'), 'cm') + ')' : '')]);
      if (item.breakdown && item.breakdown.band) rows.push(['Size band', item.breakdown.band.label + ' — up to ' + PP.dimText(item.breakdown.band.maxW, item.breakdown.band.maxH, 'cm')]);
      rows.push(['Material', mat ? mat.label + (mat.adhesive ? ' — self-adhesive' : ' — heat-applied, not adhesive') : (cfg.material || '—')]);
      rows.push(['Quantity', ui.qtyText({ unit: 'pcs', qty: cfg.qty != null ? cfg.qty : item.qty })]);
    } else if (t === 'meter') {
      var m = PP.material(rules, cfg.material), rw = PP.rollWidth(rules, cfg.rollWidth);
      rows.push(['Material', m ? m.label : (cfg.material || '—')]);
      rows.push(['Roll width', rw ? rw.label + ' — ' + PP.widthText(rw.widthCm) : (cfg.rollWidth || '—')]);
      rows.push(['Length', Number(cfg.length) > 0 ? PP.lengthText(cfg.length) + (cfg.artworkMode === 'individual' ? ' (customer estimate — confirmed by layout review)' : '') : 'To be confirmed by layout review']);
      rows.push(['Artwork', cfg.artworkMode === 'individual' ? 'Individual designs for arrangement' : 'Prepared gang sheet']);
      (cfg.designs || []).forEach(function (x, i) { rows.push(['Design ' + (i + 1), (x.name || 'Untitled') + ' — ' + ui.designDims(x) + ' × ' + x.repeat + ' copies']); });
      if (cfg.arrangement) rows.push(['Arrangement', 'Artwork arrangement service requested']);
      if (cfg.artworkMode === 'individual' || cfg.arrangement) rows.push(['Layout', 'Layout review required']);
    } else if (t === 'quote') {
      (item.quoteItems || []).forEach(function (qi, n) {
        ui.specRows(qi).slice(1).forEach(function (r) { rows.push([(item.quoteItems.length > 1 ? (n + 1) + '. ' : '') + r[0], r[1]]); });
      });
    } else {
      var p = MKS.api.catalog.productSync(item.productId);
      if (cfg.color) rows.push(['Colour', ui.colorName(cfg.color)]);
      var o = ui.optionText(p, cfg.options); if (o) rows.push(['Options', o]);
      var sizes = cfg.sizes || item.sizes; if (sizes) rows.push(['Sizes', ui.sizesText(sizes)]);
      if (cfg.areas && cfg.areas.length) rows.push(['Print locations', ui.areaText(cfg.areas)]);
      if (cfg.method) rows.push(['Method', ui.methodText(cfg.method)]);
      if (cfg.dimensions && cfg.dimensions.width) rows.push(['Banner size', cfg.dimensions.width + ' × ' + cfg.dimensions.height + ' ft']);
      if (cfg.personalization && cfg.personalization.lines && cfg.personalization.lines.filter(Boolean).length) rows.push(['Text', cfg.personalization.lines.filter(Boolean).join(' / ')]);
      rows.push(['Quantity', ui.qtyText({ unit: 'pcs', qty: item.qty })]);
    }
    return rows;
  };
  ui.specTable = function (item, cls) {
    return '<table class="table spec-table table--compact ' + (cls || '') + '"><tbody>' + ui.specRows(item).map(function (r) { return '<tr><th scope="row">' + esc(r[0]) + '</th><td>' + esc(r[1]) + '</td></tr>'; }).join('') + '</tbody></table>';
  };
  /** Label for an artwork record or cart artwork entry. */
  ui.artworkLabel = function (a) {
    if (a.kind === 'gang-sheet') return 'Gang sheet' + (a.width ? ' — ' + MKS.printPricing.dimText(a.width, a.height, a.dimUnit) : '');
    if (a.designName || a.kind === 'design') return (a.designName || 'Design') + (a.width ? ' — ' + MKS.printPricing.dimText(a.width, a.height, a.dimUnit) : '') + (a.qty ? ' × ' + a.qty : '');
    var pa = MKS.data.pricing.printAreas[a.area];
    return pa ? pa.label : (a.area === 'main' ? 'Artwork' : (a.area || 'Artwork'));
  };

  ui.lineSummary = function (item) {
    var t = typeOf(item);
    if (t === 'transfer' || t === 'meter' || t === 'quote') {
      return ui.specRows(item).slice(1).filter(function (r) { return r[0] !== 'Quantity'; }).map(function (r) { return r[1]; }).join(' · ');
    }
    var p = MKS.api.catalog.productSync(item.productId);
    var cfg = item.config || item;
    var parts = [];
    if (cfg.color) parts.push(ui.colorName(cfg.color));
    var o = ui.optionText(p, cfg.options); if (o) parts.push(o);
    if (cfg.dimensions && cfg.dimensions.width) {
      var mats = MKS.api.pricing.rulesSync().banner.materials;
      parts.push(cfg.dimensions.width + ' × ' + cfg.dimensions.height + ' ft' + (mats[cfg.dimensions.material] ? ', ' + mats[cfg.dimensions.material].label : ''));
    }
    if (cfg.areas && cfg.areas.length) parts.push(ui.areaText(cfg.areas) + (cfg.method ? ' · ' + ui.methodText(cfg.method) : ''));
    if (cfg.personalization && cfg.personalization.lines && cfg.personalization.lines.filter(Boolean).length) parts.push('Text: “' + cfg.personalization.lines.filter(Boolean).join(' / ') + '”');
    return parts.join(' · ');
  };
})();
