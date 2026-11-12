/* Admin quote detail: request review, draft quote editor, send/approve/reject, convert to order. */
MKS.admin.page({ key: 'quotes', title: 'Quote', crumb: 'Sales / Quote requests' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  var S = MKS.data.statuses;
  var id = ui.param('id');
  var quote = null, draft = null;

  function draftTotals() {
    var sub = draft.lines.reduce(function (s, l) { return s + (Number(l.qty) || 0) * (Number(l.unit) || 0); }, 0);
    return { sub: sub, total: Math.max(0, sub - (Number(draft.discount) || 0) + (Number(draft.shipping) || 0)) };
  }
  function draftHtml() {
    var t = draftTotals();
    var locked = ['converted', 'rejected'].indexOf(quote.status) > -1;
    return '<form id="draft-form" novalidate><div class="table-wrap"><table class="table edit-table"><caption class="sr-only">Quote lines</caption><thead><tr><th scope="col">Description</th><th scope="col" style="width:90px">Qty</th><th scope="col" style="width:110px">Unit</th><th scope="col" style="width:130px">Price (' + esc(fmt.currencySymbol()) + ')</th><th scope="col" class="num" style="width:120px">Line total</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
      draft.lines.map(function (l, i) {
        return '<tr><td><label class="sr-only" for="dl-l-' + i + '">Description line ' + (i + 1) + '</label><input class="input input--sm" id="dl-l-' + i + '" data-line="' + i + '" data-k="label" value="' + esc(l.label) + '"' + (locked ? ' disabled' : '') + '></td>' +
          '<td><label class="sr-only" for="dl-q-' + i + '">Quantity line ' + (i + 1) + '</label><input class="input input--sm" type="number" min="0" step="any" id="dl-q-' + i + '" data-line="' + i + '" data-k="qty" value="' + l.qty + '"' + (locked ? ' disabled' : '') + '></td>' +
          '<td><label class="sr-only" for="dl-ul-' + i + '">Unit line ' + (i + 1) + '</label><select class="select select--sm" id="dl-ul-' + i + '" data-line="' + i + '" data-k="unitLabel"' + (locked ? ' disabled' : '') + '>' + [['', 'pcs'], ['linear m', 'linear m'], ['job', 'job / fee']].map(function (u) { return '<option value="' + u[0] + '"' + ((l.unitLabel || '') === u[0] ? ' selected' : '') + '>' + u[1] + '</option>'; }).join('') + '</select></td>' +
          '<td><label class="sr-only" for="dl-u-' + i + '">Unit price line ' + (i + 1) + '</label><input class="input input--sm" type="number" min="0" id="dl-u-' + i + '" data-line="' + i + '" data-k="unit" value="' + l.unit + '"' + (locked ? ' disabled' : '') + '></td>' +
          '<td class="num" data-line-total="' + i + '">' + fmt.money((Number(l.qty) || 0) * (Number(l.unit) || 0)) + '</td>' +
          '<td>' + (locked ? '' : '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-line="' + i + '" aria-label="Remove line ' + (i + 1) + '">' + icon('trash') + '</button>') + '</td></tr>';
      }).join('') + (draft.lines.length ? '' : '<tr><td colspan="6" class="muted">No lines yet — add one or prefill from online pricing.</td></tr>') + '</tbody></table></div>' +
      (locked ? '' : '<div class="row mt-2"><button type="button" class="btn btn--outline btn--sm" data-add-line>' + icon('plus', 'icon--sm') + 'Add line</button><button type="button" class="btn btn--ghost btn--sm" data-prefill>' + icon('zap', 'icon--sm') + 'Prefill from online pricing</button></div>') +
      '<div class="field-row field-row--3 mt-2"><div class="field"><label class="label" for="d-disc">Discount (' + esc(fmt.currencySymbol()) + ')</label><input class="input" type="number" min="0" id="d-disc" data-k="discount" value="' + (draft.discount || 0) + '"' + (locked ? ' disabled' : '') + '></div>' +
      '<div class="field"><label class="label" for="d-ship">Delivery (' + esc(fmt.currencySymbol()) + ')</label><input class="input" type="number" min="0" id="d-ship" data-k="shipping" value="' + (draft.shipping || 0) + '"' + (locked ? ' disabled' : '') + '></div>' +
      '<div class="field"><label class="label" for="d-valid">Valid for (days)</label><input class="input" type="number" min="1" id="d-valid" data-k="validDays" value="' + (draft.validDays || 14) + '"' + (locked ? ' disabled' : '') + '></div></div>' +
      '<div class="field"><label class="label" for="d-msg">Message to customer</label><textarea class="textarea" id="d-msg" data-k="message" style="min-height:80px"' + (locked ? ' disabled' : '') + '>' + esc(draft.message || '') + '</textarea></div>' +
      '<div class="summary-total"><span>Quote total<br><span class="small muted">Subtotal ' + fmt.money(t.sub) + '</span></span><strong id="d-total">' + fmt.money(t.total) + '</strong></div>' +
      (locked ? '' : '<div class="row mt-2"><button type="submit" class="btn btn--dark btn--sm">' + icon('save', 'icon--sm') + 'Save draft</button><button type="button" class="btn btn--primary btn--sm" data-send>' + icon('mail', 'icon--sm') + 'Send quote to customer <span class="demo-tag">Demo</span></button></div>') + '</form>';
  }

  function render() {
    MKS.api.quotes.get(id).then(function (q) {
      quote = q;
      draft = q.draft ? MKS.clone(q.draft) : { lines: [], discount: 0, shipping: 0, validDays: MKS.api.settings.getSync().quoteValidityDays || 14, message: '' };
      shell.setTitle('Quote ' + q.number);
      shell.setActions('<a class="btn btn--ghost btn--sm" href="quotes.html">' + icon('arrow-left', 'icon--sm') + 'Quotes</a>');
      var canConvert = q.draft && q.draft.lines.length && ['quoted', 'accepted', 'reviewing'].indexOf(q.status) > -1;
      el.innerHTML = '<div class="a-head"><div class="row" style="gap:8px">' + ui.statusBadge('quote', q.status) + (q.layoutReview ? '<span class="badge badge--quote">' + icon('clipboard') + 'Layout review required</span>' : '') + '<span class="small muted">Received ' + fmt.date(q.createdAt, true) + ' via ' + esc(q.source || 'website') + '</span></div>' +
        (q.orderId ? '<a class="btn btn--dark btn--sm" href="order.html?id=' + q.orderId + '">View order</a>' : '') + '</div>' +
        '<div class="detail"><div>' +
        '<section class="panel"><div class="panel__head"><h2>Requested items</h2><span class="small muted">' + [q.totalQty ? fmt.number(q.totalQty) + ' pcs' : '', q.totalMeters ? MKS.printPricing.lengthText(q.totalMeters) : ''].filter(Boolean).join(' · ') + '</span></div>' +
        q.items.map(function (i) {
          var p = i.productId ? MKS.api.catalog.productSync(i.productId) : null;
          var est = p && i.method !== 'advise' ? MKS.api.pricing.estimate(p, i.config && (i.orderType === 'transfer' || i.orderType === 'meter') ? i.config : { color: i.color, options: i.options, sizes: i.sizes, qty: i.qty, areas: i.areas || [], method: i.method, dimensions: i.dimensions }) : null;
          var reviewNote = i.config && i.config.artworkMode === 'individual' ? '<div class="alert alert--warn mt-1">' + icon('clipboard') + '<span><strong>Layout review:</strong> arrange these designs at the ' + esc((MKS.printPricing.rollWidth(MKS.api.pricing.rulesSync(), i.config.rollWidth) || {}).widthCm || '') + ' cm roll width, then enter the confirmed length on the “linear m” line of the draft quote.</span></div>' : '';
          return '<div class="panel__body" style="border-bottom:1px solid var(--line-2)"><div class="cell-flex" style="align-items:flex-start">' + A.thumb(i.mockup) + '<div style="flex:1;min-width:0"><strong>' + esc(i.name) + '</strong><div class="mb-1">' + ui.orderTypeBadge(i) + '</div>' + (i.method === 'advise' ? '<p class="small muted mb-1">Method: customer asked us to advise</p>' : '') + ui.specTable(i) + reviewNote +
            '<p class="small mb-0"><strong>' + esc(i.unit === 'm' && !i.qty ? 'Length to be confirmed' : ui.qtyText(i)) + '</strong>' + (est && est.valid && est.priced !== false && !(est.layoutReview && est.orderType === 'transfer') ? ' · online estimate ' + fmt.money(est.total) : (est && est.layoutReview ? ' · price after layout review' : '')) + '</p></div></div></div>';
        }).join('') +
        '<div class="panel__body"><h3 class="h4">Artwork</h3>' + (q.artwork.length ? '<div class="file-list">' + q.artwork.map(function (a) { return ui.fileItem(a); }).join('') + '</div>' : '<p class="small muted mb-0">No files attached.</p>') +
        (q.instructions ? '<h3 class="h4 mt-2">Instructions</h3><p class="mb-0" style="white-space:pre-line">' + esc(q.instructions) + '</p>' : '') + '</div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Draft quote</h2><span class="badge badge--placeholder">Sample prices</span></div><div class="panel__body" id="draft">' + draftHtml() + '</div></section>' +
        '<section class="panel"><div class="panel__head"><h2>History</h2></div><div class="panel__body">' + A.historyHtml(q.history, 'quote') + '</div></section>' +
        '</div><div>' +
        '<section class="panel"><div class="panel__head"><h2>Decision</h2></div><div class="panel__body">' +
        (q.status === 'new' ? '<button type="button" class="btn btn--outline btn--block btn--sm" data-set="reviewing">Mark as in review</button>' : '') +
        (['quoted', 'reviewing', 'new'].indexOf(q.status) > -1 ? '<button type="button" class="btn btn--dark btn--block btn--sm mt-1" data-set="accepted">' + icon('check', 'icon--sm') + 'Approve / mark accepted</button><button type="button" class="btn btn--danger btn--block btn--sm mt-1" data-reject>' + icon('x', 'icon--sm') + 'Reject request</button>' : '') +
        (canConvert ? '<button type="button" class="btn btn--primary btn--block mt-2" data-convert>' + icon('box', 'icon--sm') + 'Convert to order</button>' : (q.status === 'converted' ? '<p class="small mb-0">Converted to an order.</p>' : '<p class="help mt-2 mb-0">Save a draft with at least one line to convert this quote to an order.</p>')) +
        '</div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Customer</h2>' + (q.customer ? '<a class="small" href="customer.html?id=' + q.customer.id + '">Profile</a>' : '') + '</div><div class="panel__body"><dl class="dl"><dt>Name</dt><dd>' + esc(q.contact.name) + '</dd>' + (q.contact.company ? '<dt>Company</dt><dd>' + esc(q.contact.company) + '</dd>' : '') + '<dt>Email</dt><dd>' + esc(q.contact.email) + '</dd><dt>Phone</dt><dd>' + esc(q.contact.phone) + '</dd><dt>City</dt><dd>' + esc(q.contact.city || '—') + '</dd><dt>Prefers</dt><dd>' + esc(q.contact.preferred || '—') + '</dd><dt>Needed by</dt><dd>' + (q.deadline ? fmt.date(q.deadline) : '—') + '</dd></dl></div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Internal notes</h2></div><div class="panel__body"><form id="qnote-form" novalidate><div class="field"><label class="label" for="qnote">Add a note</label><textarea class="textarea" id="qnote" name="note" style="min-height:70px"></textarea></div><button class="btn btn--dark btn--sm mt-1" type="submit">Add note</button></form><div class="mt-2">' + A.notesHtml(q.internalNotes) + '</div></div></section>' +
        '</div></div>';
    }).catch(function () {
      el.innerHTML = ui.emptyState({ icon: 'search', title: 'Quote not found', actions: '<a class="btn btn--dark" href="quotes.html">Back to quotes</a>' });
    });
  }

  function refreshTotals() {
    draft.lines.forEach(function (l, i) { var c = ui.qs('[data-line-total="' + i + '"]'); if (c) c.textContent = fmt.money((Number(l.qty) || 0) * (Number(l.unit) || 0)); });
    ui.qs('#d-total').textContent = fmt.money(draftTotals().total);
  }
  el.addEventListener('input', function (e) {
    var t = e.target;
    if (t.dataset.line != null && t.dataset.k) { draft.lines[Number(t.dataset.line)][t.dataset.k] = t.dataset.k === 'label' ? t.value : Number(t.value); refreshTotals(); }
    else if (t.closest('#draft-form') && t.dataset.k) { draft[t.dataset.k] = t.dataset.k === 'message' ? t.value : Number(t.value); refreshTotals(); }
  });
  function saveDraft(silent) {
    var bad = draft.lines.filter(function (l) { return !String(l.label).trim() || !(Number(l.qty) > 0); });
    if (bad.length) { ui.toast('Every line needs a description and a quantity above 0.', { type: 'error' }); return Promise.reject(); }
    return MKS.api.quotes.saveDraft(id, draft).then(function () { if (!silent) ui.toast('Draft saved.', { type: 'success' }); });
  }
  el.addEventListener('submit', function (e) {
    e.preventDefault();
    if (e.target.id === 'draft-form') saveDraft().then(function () { shell.refreshCounts(); render(); });
    if (e.target.id === 'qnote-form') MKS.api.quotes.addNote(id, ui.qs('#qnote').value).then(function () { ui.toast('Note added.', { type: 'success' }); render(); }).catch(function (err) { ui.showErrors(e.target, { note: err.message }, { summary: false }); });
  });
  el.addEventListener('click', function (e) {
    var t;
    if (e.target.closest('[data-add-line]')) { draft.lines.push({ label: '', qty: 1, unit: 0 }); ui.qs('#draft').innerHTML = draftHtml(); ui.qs('#dl-l-' + (draft.lines.length - 1)).focus(); return; }
    if ((t = e.target.closest('[data-del-line]'))) { draft.lines.splice(Number(t.dataset.delLine), 1); ui.qs('#draft').innerHTML = draftHtml(); return; }
    if (e.target.closest('[data-prefill]')) {
      quote.items.forEach(function (i) {
        var p = i.productId ? MKS.api.catalog.productSync(i.productId) : null;
        if (!p) { draft.lines.push({ label: i.name, qty: i.qty || 1, unit: 0 }); return; }
        var R = MKS.api.pricing.rulesSync(), PP = MKS.printPricing;
        if (i.orderType === 'meter' && i.config) {
          var c = i.config, ppm = PP.pricePerMeter(R, c.material, c.rollWidth) || 0, rw = PP.rollWidth(R, c.rollWidth), mat = PP.material(R, c.material);
          draft.lines.push({ label: 'Printing by the metre — ' + (mat ? mat.label : '') + ', ' + (rw ? rw.widthCm + ' cm roll' : '') + (c.artworkMode === 'individual' ? ' (length after layout review)' : ''), qty: Number(c.length) || 1, unit: ppm, unitLabel: 'linear m' });
          if (c.arrangement && R.printOnly.meter.arrangement.enabled) draft.lines.push({ label: R.printOnly.meter.arrangement.label + ' (' + (c.designs || []).length + ' designs)', qty: 1, unit: R.printOnly.meter.arrangement.flatFee + R.printOnly.meter.arrangement.perDesignFee * (c.designs || []).length, unitLabel: 'job' });
          return;
        }
        if (i.orderType === 'transfer' && i.config) {
          var et = MKS.api.pricing.estimate(p, i.config);
          draft.lines.push({ label: 'DTF transfers / print stickers — ' + (i.config.design.name || 'design') + ' ' + PP.dimText(i.config.design.width, i.config.design.height, i.config.design.unit) + (et.band ? '' : ' (oversize — price manually)'), qty: i.config.qty, unit: et.valid && et.band ? Math.round(et.total / et.qty * 100) / 100 : 0 });
          return;
        }
        var est = MKS.api.pricing.estimate(p, { color: i.color, options: i.options, sizes: i.sizes, qty: i.qty, areas: i.areas || [], method: i.method === 'advise' ? (p.customization ? p.customization.methods[0] : null) : i.method, dimensions: i.dimensions });
        var perPiece = est.qty ? Math.round((est.total - est.setupFees) / est.qty) : 0;
        draft.lines.push({ label: i.name + (i.color ? ', ' + ui.colorName(i.color) : '') + ' (' + i.qty + ' pcs)', qty: est.qty || i.qty, unit: perPiece });
        if (est.setupFees) draft.lines.push({ label: 'Setup fee', qty: 1, unit: est.setupFees });
      });
      ui.qs('#draft').innerHTML = draftHtml();
      ui.toast('Lines prefilled from online pricing — adjust before sending.');
      return;
    }
    if (e.target.closest('[data-send]')) {
      if (!draft.lines.length) { ui.toast('Add at least one line first.', { type: 'error' }); return; }
      saveDraft(true).then(function () { return MKS.api.quotes.setStatus(id, 'quoted', 'Quote sent to customer (demo — no email).', 'Owner (demo)'); })
        .then(function () { ui.toast('Quote marked as sent. The customer can accept it in their account (demo).', { type: 'success' }); shell.refreshCounts(); render(); })
        .catch(function (err) { if (err) ui.toast(err.message, { type: 'error' }); });
      return;
    }
    if ((t = e.target.closest('[data-set]'))) {
      MKS.api.quotes.setStatus(id, t.dataset.set, '', 'Owner (demo)').then(function () { ui.toast('Quote updated.', { type: 'success' }); shell.refreshCounts(); render(); });
      return;
    }
    if (e.target.closest('[data-reject]')) {
      ui.modal({
        title: 'Reject quote request', body: '<form id="rej-form" novalidate><div class="field"><label class="label" for="rej">Reason (shared with customer) <span class="req">*</span></label><textarea class="textarea" id="rej" name="reason" placeholder="E.g. we can’t meet this deadline"></textarea></div></form>',
        footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Reject request', className: 'btn--danger', onClick: function (m) {
          var reason = ui.qs('#rej', m.el).value.trim();
          if (reason.length < 3) { ui.showErrors(ui.qs('#rej-form', m.el), { reason: 'Add a short reason.' }, { summary: false }); return; }
          MKS.api.quotes.setStatus(id, 'rejected', reason, 'Owner (demo)').then(function () { m.close(); ui.toast('Quote request rejected (demo — no email).', { type: 'success' }); shell.refreshCounts(); render(); });
        } }]
      });
      return;
    }
    if (e.target.closest('[data-convert]')) {
      ui.confirm({ title: 'Convert to order?', message: 'This creates a confirmed order from the saved draft quote and moves any quote artwork into the artwork queue.', confirmLabel: 'Create order' }).then(function (ok) {
        if (!ok) return;
        MKS.api.quotes.convert(id).then(function (o) { ui.toast('Order ' + o.number + ' created.', { type: 'success' }); location.href = 'order.html?id=' + o.id; })
          .catch(function (err) { ui.toast(err.message, { type: 'error' }); });
      });
    }
  });
  render();
});
