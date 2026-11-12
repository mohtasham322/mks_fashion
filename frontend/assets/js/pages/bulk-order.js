/* Bulk order / quote request.
 * Prefill: ?product=slug | ?design=savedDesignId | ?from=cart (cart items flagged "quote required")
 * Submits via MKS.api.quotes.create → POST /api/quotes in Laravel.
 */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url;
  var form = ui.qs('#quote-form');
  var itemsBox = ui.qs('#q-items');
  var products = [];
  var items = [];
  var files = [];
  var cartItemIds = [];
  var MAX_FILES = 8;

  function newItem(p, preset) {
    preset = preset || {};
    var it = { uid: MKS.uid('li'), productId: p ? p.id : '', other: '', color: preset.color || (p && p.colors[0]) || null, options: preset.options || (p ? MKS.pricing.defaultOptions(p) : {}), sizes: preset.sizes || {}, qty: preset.qty || 25, areas: preset.areas || [], method: preset.method || null, dimensions: preset.dimensions || { width: 6, height: 3, material: 'standard-flex', finishing: 'eyelets' }, personalization: preset.personalization || null };
    if (p && p.customization && p.customization.mode === 'garment') {
      if (!preset.areas) it.areas = [p.customization.areas[0]];
      if (!preset.method) it.method = p.customization.methods[p.customization.methods.length - 1];
      if (!Object.keys(it.sizes).length) { var mid = p.sizes.slice(1, 4); mid.forEach(function (s) { it.sizes[s] = 10; }); }
    }
    return it;
  }
  function productOf(it) { return products.filter(function (p) { return p.id === it.productId; })[0] || null; }
  function isGarment(p) { return p && p.pricingModel === 'garment'; }
  function itemConfig(it, p) {
    var c = { color: it.color, options: it.options };
    if (isGarment(p)) { c.sizes = {}; Object.keys(it.sizes).forEach(function (k) { if (it.sizes[k] > 0) c.sizes[k] = it.sizes[k]; }); } else c.qty = it.qty;
    if (p && p.customization && p.customization.mode === 'garment') { c.areas = it.areas; c.method = it.method; }
    if (p && p.pricingModel === 'area') c.dimensions = it.dimensions;
    return c;
  }

  function productSelect(it, idx) {
    var groups = {};
    products.forEach(function (p) { var k = p.category ? p.category.name : 'Other'; (groups[k] = groups[k] || []).push(p); });
    return '<div class="field"><label class="label" for="pi-' + it.uid + '">Product <span class="req">*</span></label><select class="select" id="pi-' + it.uid + '" data-f="productId" name="product-' + idx + '"><option value="">Choose a product…</option>' +
      Object.keys(groups).map(function (g) { return '<optgroup label="' + esc(g) + '">' + groups[g].map(function (p) { return '<option value="' + p.id + '"' + (p.id === it.productId ? ' selected' : '') + '>' + esc(p.name) + '</option>'; }).join('') + '</optgroup>'; }).join('') +
      '<option value="other"' + (it.productId === 'other' ? ' selected' : '') + '>Something else / not listed</option></select></div>';
  }

  function itemHtml(it, idx) {
    var p = productOf(it);
    var body = productSelect(it, idx);
    if (it.productId === 'other') {
      body += '<div class="field"><label class="label" for="po-' + it.uid + '">Describe the product <span class="req">*</span></label><textarea class="textarea" id="po-' + it.uid + '" data-f="other" name="other-' + idx + '" placeholder="Product type, material, size…">' + esc(it.other) + '</textarea></div>' +
        '<div class="field"><label class="label" for="pq-' + it.uid + '">Quantity <span class="req">*</span></label><input class="input" style="max-width:160px" type="number" min="1" id="pq-' + it.uid + '" data-f="qty" name="qty-' + idx + '" value="' + it.qty + '"></div>';
    }
    if (p) {
      var rules = MKS.api.pricing.rulesSync();
      if (p.colors.length > 1) body += '<div class="field"><label class="label" for="pc-' + it.uid + '">Colour</label><select class="select" id="pc-' + it.uid + '" data-f="color">' + p.colorList.map(function (c) { return '<option value="' + c.id + '"' + (c.id === it.color ? ' selected' : '') + '>' + esc(c.name) + '</option>'; }).join('') + '</select><p class="help">Need several colours? Add another line for each colour.</p></div>';
      (p.options || []).forEach(function (o) {
        body += '<div class="field"><label class="label" for="pop-' + it.uid + o.id + '">' + esc(o.label) + '</label><select class="select" id="pop-' + it.uid + o.id + '" data-option="' + o.id + '">' + o.values.map(function (v) { return '<option value="' + v.id + '"' + (it.options[o.id] === v.id ? ' selected' : '') + '>' + esc(v.label) + '</option>'; }).join('') + '</select></div>';
      });
      if (isGarment(p)) {
        body += '<fieldset class="mt-2" data-error-for="sizes-' + idx + '"><legend class="label mb-1">Quantity by size <span class="req">*</span></legend><div class="size-grid">' + p.sizes.map(function (s) {
          return '<div class="size-cell' + (it.sizes[s] ? ' has-qty' : '') + '"><label for="ps-' + it.uid + s + '">' + s + '</label><input id="ps-' + it.uid + s + '" type="number" min="0" inputmode="numeric" data-size="' + s + '" value="' + (it.sizes[s] || '') + '" placeholder="0"></div>';
        }).join('') + '</div></fieldset>';
      } else if (p.pricingModel === 'area') {
        body += '<div class="field-row mt-2"><div class="field"><label class="label" for="pw-' + it.uid + '">Width (ft)</label><input class="input" type="number" min="0.5" step="0.5" id="pw-' + it.uid + '" data-dim="width" value="' + it.dimensions.width + '"></div><div class="field"><label class="label" for="ph-' + it.uid + '">Height (ft)</label><input class="input" type="number" min="0.5" step="0.5" id="ph-' + it.uid + '" data-dim="height" value="' + it.dimensions.height + '"></div></div>' +
          '<div class="field-row"><div class="field"><label class="label" for="pm-' + it.uid + '">Material</label><select class="select" id="pm-' + it.uid + '" data-dim="material">' + Object.keys(rules.banner.materials).map(function (k) { return '<option value="' + k + '"' + (it.dimensions.material === k ? ' selected' : '') + '>' + esc(rules.banner.materials[k].label) + '</option>'; }).join('') + '</select></div>' +
          '<div class="field"><label class="label" for="pf-' + it.uid + '">Finishing</label><select class="select" id="pf-' + it.uid + '" data-dim="finishing">' + Object.keys(rules.banner.finishing).map(function (k) { return '<option value="' + k + '"' + (it.dimensions.finishing === k ? ' selected' : '') + '>' + esc(rules.banner.finishing[k].label) + '</option>'; }).join('') + '</select></div></div>' +
          '<div class="field"><label class="label" for="pq-' + it.uid + '">Quantity <span class="req">*</span></label><input class="input" style="max-width:160px" type="number" min="1" id="pq-' + it.uid + '" data-f="qty" name="qty-' + idx + '" value="' + it.qty + '"></div>';
      } else {
        body += '<div class="field"><label class="label" for="pq-' + it.uid + '">Quantity <span class="req">*</span></label><input class="input" style="max-width:160px" type="number" min="1" id="pq-' + it.uid + '" data-f="qty" name="qty-' + idx + '" value="' + it.qty + '"></div>';
      }
      if (p.customization && p.customization.mode === 'garment') {
        body += '<fieldset class="mt-2"><legend class="label mb-1">Print locations</legend><div class="chips">' + p.customization.areas.map(function (a) {
          return '<label class="chip"><input type="checkbox" data-area="' + a + '"' + (it.areas.indexOf(a) > -1 ? ' checked' : '') + '><span class="chip__box">' + esc(rules.printAreas[a].label) + '</span></label>';
        }).join('') + '</div></fieldset>' +
          '<div class="field"><label class="label" for="pmt-' + it.uid + '">Printing method</label><select class="select" id="pmt-' + it.uid + '" data-f="method">' + p.customization.methods.map(function (m) { return '<option value="' + m + '"' + (it.method === m ? ' selected' : '') + '>' + esc(rules.printMethods[m].label) + '</option>'; }).join('') + '<option value="advise"' + (it.method === 'advise' ? ' selected' : '') + '>Not sure — please advise</option></select></div>';
      }
    }
    var est = p && it.method !== 'advise' ? MKS.api.pricing.estimate(p, itemConfig(it, p)) : null;
    var thumb = p ? MKS.mockup.render(MKS.mockup.forProduct(p, it.color)) : '';
    return '<div class="card card--flat mt-2" data-item="' + it.uid + '"><div class="row row--between mb-1"><h3 class="h4 mb-0 row" style="gap:10px">' + (thumb ? '<span style="width:40px;height:40px;display:block">' + thumb + '</span>' : '') + 'Item ' + (idx + 1) + (p ? ' · ' + esc(p.name) : '') + '</h3>' +
      (items.length > 1 ? '<button type="button" class="btn btn--ghost btn--sm" data-remove-item="' + it.uid + '">' + icon('trash', 'icon--sm') + 'Remove</button>' : '') + '</div>' + body +
      (est && est.valid ? '<p class="small muted mt-2 mb-0" data-est>' + fmt.plural(est.qty, 'piece') + ' · indicative ' + fmt.money(est.total) + (est.requiresQuote ? ' · large order, priced by quote' : '') + '</p>' : '<p class="small muted mt-2 mb-0" data-est>' + (est ? esc(est.errors[0] || '') : '') + '</p>') + '</div>';
  }

  function renderItems() { itemsBox.innerHTML = items.map(itemHtml).join(''); renderSummary(); }

  function renderSummary() {
    var totalQty = 0, total = 0, allPriced = true;
    var rows = items.map(function (it, i) {
      var p = productOf(it);
      var est = p && it.method !== 'advise' ? MKS.api.pricing.estimate(p, itemConfig(it, p)) : null;
      var q = est ? est.qty : (parseInt(it.qty, 10) || 0);
      totalQty += q;
      if (est && est.valid) total += est.total; else allPriced = false;
      return '<div class="summary-line"><span>' + (i + 1) + '. ' + esc(p ? p.name : (it.productId === 'other' ? 'Custom request' : 'Not chosen yet')) + '<br><span class="small muted">' + fmt.plural(q, 'piece') + '</span></span><span>' + (est && est.valid ? fmt.money(est.total) : '—') + '</span></div>';
    }).join('');
    ui.qs('#q-summary').innerHTML = '<h2 class="card__title">Request summary</h2>' + rows +
      '<div class="summary-line muted"><span>Artwork files</span><span>' + files.length + '</span></div>' +
      '<div class="summary-total"><span>' + fmt.plural(totalQty, 'piece') + '<br><span class="small muted">Indicative guide' + (allPriced ? '' : ' (partial)') + '</span></span><strong>' + (total ? fmt.money(total) : '—') + '</strong></div>' +
      '<p class="help mt-1">Your quote may differ — bulk quotes can include better pricing than the online estimate. Placeholder prices.</p>' +
      '<button type="submit" form="quote-form" class="btn btn--primary btn--block mt-2" id="q-submit">' + icon('clipboard') + 'Submit quote request</button>' +
      '<p class="help mt-2 mb-0">' + icon('lock', 'icon--sm') + ' Prototype: your request is saved in this browser and appears in Admin → Quotes. No email is sent.</p>';
  }

  // ---------- item events ----------
  itemsBox.addEventListener('change', function (e) {
    var card = e.target.closest('[data-item]'); if (!card) return;
    var it = items.filter(function (x) { return x.uid === card.dataset.item; })[0];
    var t = e.target;
    if (t.dataset.f === 'productId') {
      var p = products.filter(function (x) { return x.id === t.value; })[0];
      var fresh = newItem(p || null);
      fresh.uid = it.uid; fresh.productId = t.value;
      items = items.map(function (x) { return x.uid === it.uid ? fresh : x; });
      renderItems();
      var sel = ui.qs('#pi-' + it.uid); if (sel) sel.focus();
      return;
    }
    if (t.dataset.f === 'color') it.color = t.value;
    if (t.dataset.f === 'method') it.method = t.value;
    if (t.dataset.option) it.options[t.dataset.option] = t.value;
    if (t.dataset.area) { if (t.checked) it.areas.push(t.dataset.area); else it.areas = it.areas.filter(function (a) { return a !== t.dataset.area; }); }
    if (t.dataset.dim === 'material' || t.dataset.dim === 'finishing') it.dimensions[t.dataset.dim] = t.value;
    refreshItem(card, it);
  });
  itemsBox.addEventListener('input', function (e) {
    var card = e.target.closest('[data-item]'); if (!card) return;
    var it = items.filter(function (x) { return x.uid === card.dataset.item; })[0];
    var t = e.target;
    if (t.dataset.size) { it.sizes[t.dataset.size] = Math.max(0, parseInt(t.value, 10) || 0); t.parentNode.classList.toggle('has-qty', it.sizes[t.dataset.size] > 0); }
    if (t.dataset.f === 'qty') it.qty = Math.max(0, parseInt(t.value, 10) || 0);
    if (t.dataset.f === 'other') it.other = t.value;
    if (t.dataset.dim === 'width' || t.dataset.dim === 'height') it.dimensions[t.dataset.dim] = t.value;
    refreshItem(card, it);
  });
  function refreshItem(card, it) {
    var p = productOf(it);
    var est = p && it.method !== 'advise' ? MKS.api.pricing.estimate(p, itemConfig(it, p)) : null;
    var el = card.querySelector('[data-est]');
    if (el) el.textContent = est ? (est.valid ? fmt.plural(est.qty, 'piece') + ' · indicative ' + fmt.money(est.total) + (est.requiresQuote ? ' · large order, priced by quote' : '') : (est.errors[0] || '')) : '';
    renderSummary();
  }
  itemsBox.addEventListener('click', function (e) {
    var r = e.target.closest('[data-remove-item]');
    if (!r) return;
    items = items.filter(function (x) { return x.uid !== r.dataset.removeItem; });
    renderItems();
    ui.qs('#add-item').focus();
  });
  ui.qs('#add-item').addEventListener('click', function () {
    items.push(newItem(null));
    renderItems();
    ui.qs('#pi-' + items[items.length - 1].uid).focus();
  });

  // ---------- files ----------
  function renderFiles() {
    ui.qs('#q-file-list').innerHTML = files.map(function (f, i) { return ui.fileItem(f, 'data-remove-file="' + i + '"'); }).join('') + (files.length ? ui.uploadNotice : '');
    renderSummary();
  }
  ui.qs('#q-files').addEventListener('change', function (e) {
    var list = Array.prototype.slice.call(e.target.files || []);
    var errs = [];
    var room = MAX_FILES - files.length;
    if (list.length > room) { errs.push('You can attach up to ' + MAX_FILES + ' files. ' + (list.length - room) + ' file(s) were skipped.'); list = list.slice(0, Math.max(0, room)); }
    Promise.all(list.map(function (f) { return ui.readArtwork(f).then(function (m) { files.push(m); }).catch(function (err) { errs.push(err.message); }); })).then(function () {
      renderFiles();
      ui.qs('#q-file-errors').innerHTML = errs.map(function (m) { return '<p class="error-msg" role="alert">' + esc(m) + '</p>'; }).join('');
      e.target.value = '';
    });
  });
  ui.qs('#q-file-list').addEventListener('click', function (e) {
    var r = e.target.closest('[data-remove-file]'); if (!r) return;
    files.splice(Number(r.dataset.removeFile), 1); renderFiles(); ui.qs('#q-files').focus();
  });

  // ---------- submit ----------
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = ui.formValues(form);
    var schema = {
      deadline: { label: 'Deadline', rules: [['required'], ['futureDate', 2]] },
      name: { label: 'Full name', rules: [['required'], ['minLength', 2]] },
      email: { label: 'Email', rules: [['required'], ['email']] },
      phone: { label: 'Phone number', rules: [['required'], ['phone']] },
      city: { label: 'City', rules: [['required']] },
      consent: { label: 'Consent', rules: [[function (val) { return val ? null : 'Please confirm we may contact you about this request.'; }]] }
    };
    var r = MKS.validate.run(v, schema);
    var errors = r.errors;
    items.forEach(function (it, i) {
      var p = productOf(it);
      if (!it.productId) { errors['product-' + i] = 'Item ' + (i + 1) + ': choose a product.'; return; }
      if (it.productId === 'other') { if (!it.other.trim()) errors['other-' + i] = 'Item ' + (i + 1) + ': describe what you need.'; if (!(it.qty > 0)) errors['qty-' + i] = 'Item ' + (i + 1) + ': enter a quantity.'; return; }
      var q = MKS.pricing.totalQty(itemConfig(it, p));
      if (q <= 0) { if (isGarment(p)) errors['sizes-' + i] = 'Item ' + (i + 1) + ': enter at least one size quantity.'; else errors['qty-' + i] = 'Item ' + (i + 1) + ': enter a quantity.'; }
      if (p.customization && p.customization.mode === 'garment' && !it.areas.length) errors['sizes-' + i] = errors['sizes-' + i] || 'Item ' + (i + 1) + ': choose at least one print location.';
    });
    if (Object.keys(errors).length) { ui.showErrors(form, errors); return; }

    var btn = ui.qs('#q-submit');
    ui.busy(btn, true, 'Sending request…');
    var payload = {
      contact: { name: v.name, company: v.company, email: v.email, phone: v.phone, city: v.city, preferred: v.preferred || 'whatsapp' },
      deadline: v.deadline + (v.flexible ? '' : ''), flexible: !!v.flexible, instructions: v.instructions,
      source: cartItemIds.length ? 'cart' : (ui.param('design') ? 'design builder' : 'bulk order form'),
      cartItemIds: cartItemIds,
      artwork: files.map(function (f) { return { fileName: f.fileName, fileSize: f.fileSize, preview: f.preview }; }),
      items: items.map(function (it) {
        var p = productOf(it);
        if (!p) return { productId: null, name: 'Custom request: ' + it.other, qty: it.qty, notes: it.other };
        var c = itemConfig(it, p);
        return { productId: p.id, name: p.name, color: c.color, options: c.options, sizes: c.sizes || null, qty: MKS.pricing.totalQty(c), areas: c.areas || null, method: it.method, dimensions: c.dimensions || null,
          mockup: { kind: MKS.mockup.forProduct(p).kind, color: c.color || 'white', art: files[0] && files[0].preview ? files[0].preview : null } };
      })
    };
    if (v.flexible) payload.instructions = (payload.instructions ? payload.instructions + '\n' : '') + '(Deadline is flexible.)';
    MKS.api.quotes.create(payload).then(showConfirmation).catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
  });

  function showConfirmation(q) {
    var root = ui.qs('#quote-root');
    root.className = '';
    root.innerHTML = '<div class="section"><div class="card card--pad-lg confirm-hero" style="max-width:760px;margin:0 auto" tabindex="-1" id="q-done">' +
      '<div class="confirm-hero__icon">' + icon('check') + '</div><h2>Quote request received</h2>' +
      '<p class="muted">Thanks, ' + esc(q.contact.name.split(' ')[0]) + '. Your reference is</p><p><span class="ref-code">' + esc(q.number) + '</span></p>' +
      '<div class="alert alert--info mt-3" style="text-align:left">' + icon('info') + '<div><strong>Prototype:</strong> this request is saved in your browser only. No email or message has been sent. You can see it in <a href="' + U('account.html#quotes') + '">My account → Quotes</a> and in <a href="' + U('admin/quote.html?id=' + q.id) + '">Admin → Quotes</a>.</div></div>' +
      '<div class="table-wrap mt-3" style="text-align:left"><table class="table"><caption class="sr-only">Requested items</caption><thead><tr><th scope="col">Item</th><th scope="col" class="num">Qty</th></tr></thead><tbody>' +
      q.items.map(function (i) { return '<tr><td><strong>' + esc(i.name) + '</strong><br><span class="small muted">' + esc(ui.lineSummary(i)) + (i.sizes ? ' · ' + esc(ui.sizesText(i.sizes)) : '') + '</span></td><td class="num">' + i.qty + '</td></tr>'; }).join('') +
      '</tbody></table></div>' +
      '<h3 class="mt-4">What happens next</h3><ol class="steps mt-2" style="list-style:none;padding:0;text-align:left">' +
      ['We review your request and artwork.', 'You receive a quote with pricing and a timeframe.', 'Accept the quote and we send artwork proofs.', 'Approved proofs go to production.'].map(function (s, i) {
        return '<li class="card card--flat"><div class="step__num" style="font-family:var(--font-head);font-weight:800;color:var(--orange);font-size:1.6rem">0' + (i + 1) + '</div><p class="mb-0 small">' + s + '</p></li>';
      }).join('') + '</ol>' +
      '<div class="row mt-4" style="justify-content:center"><a class="btn btn--dark" href="' + U('account.html#quotes') + '">View my quotes</a><a class="btn btn--outline" href="' + U('shop.html') + '">Continue browsing</a></div></div></div>';
    ui.qs('#q-done').focus();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  // ---------- boot / prefill ----------
  ui.qs('#q-deadline').min = fmt.isoDay(new Date(Date.now() + 2 * 86400000));
  MKS.api.catalog.products({ all: true }).then(function (r) {
    // Print-only services have their own builder (sizes per design / linear metres) with a quote option
    products = r.items.filter(function (p) { return !(p.customization && (p.customization.mode === 'transfers' || p.customization.mode === 'meter')); });
    ui.qs('#prefill-note').insertAdjacentHTML('beforebegin', '<div class="proto-note mb-2">' + icon('layers') + '<span><strong>Need prints only, without garments?</strong> Use <a href="' + U('customize.html?path=transfers') + '">DTF transfers / print stickers by quantity</a> or <a href="' + U('customize.html?path=meter') + '">printing by the metre</a> — both let you request a quote or layout review.</span></div>');
    var cust = MKS.api.customers.currentSync();
    if (cust) {
      ui.qs('#q-name').value = cust.name; ui.qs('#q-email').value = cust.email; ui.qs('#q-phone').value = cust.phone;
      ui.qs('#q-city').value = cust.city || ''; ui.qs('#q-company').value = cust.company || '';
    }
    var note = ui.qs('#prefill-note');
    var designId = ui.param('design');
    if (ui.param('from') === 'cart') {
      var snap = MKS.api.cart.snapshot();
      var qi = snap.items.filter(function (i) { return i.requiresQuote; });
      qi.forEach(function (i) {
        var p = products.filter(function (x) { return x.id === i.productId; })[0];
        if (!p) return;
        items.push(newItem(p, { color: i.config.color, options: i.config.options, sizes: i.config.sizes || {}, qty: i.qty, areas: i.config.areas, method: i.config.method, dimensions: i.config.dimensions }));
        (i.artwork || []).forEach(function (f) { files.push(f); });
        cartItemIds.push(i.id);
      });
      if (qi.length) note.innerHTML = '<div class="alert alert--info mb-2">' + icon('cart') + '<span>We’ve added the ' + fmt.plural(qi.length, 'cart item') + ' that need a quote. They’ll be removed from your cart when you submit.</span></div>';
    } else if (designId) {
      return MKS.api.designs.get(designId).then(function (d) {
        var p = products.filter(function (x) { return x.id === d.productId; })[0];
        if (p) {
          items.push(newItem(p, { color: d.config.color, options: d.config.options, sizes: d.config.sizes || {}, qty: d.config.qty, areas: d.config.areas, method: d.config.method, dimensions: d.config.dimensions }));
          Object.keys(d.state.art || {}).forEach(function (a) { files.push(d.state.art[a]); });
          if (d.state.notes) ui.qs('#q-instructions').value = d.state.notes;
          note.innerHTML = '<div class="alert alert--info mb-2">' + icon('save') + '<span>Prefilled from your design <strong>' + esc(d.name) + '</strong>. Adjust quantities as needed.</span></div>';
        }
      }).catch(function () { ui.toast('Saved design not found.', { type: 'error' }); }).then(finish);
    } else if (ui.param('product')) {
      var pp = products.filter(function (x) { return x.slug === ui.param('product'); })[0];
      if (pp) items.push(newItem(pp));
    }
    finish();
  });
  function finish() {
    if (!items.length) items.push(newItem(null));
    renderItems();
    renderFiles();
  }
});
