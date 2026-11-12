/* Admin order detail: items, artwork status per item, status workflow, payment, internal notes, history. */
MKS.admin.page({ key: 'orders', title: 'Order', crumb: 'Sales / Orders' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  var S = MKS.data.statuses;
  var id = ui.param('id');

  function render() {
    MKS.api.orders.get(id).then(function (o) {
      shell.setTitle('Order ' + o.number);
      shell.setActions('<a class="btn btn--ghost btn--sm" href="orders.html">' + icon('arrow-left', 'icon--sm') + 'Orders</a><button type="button" class="btn btn--outline btn--sm" data-print>' + icon('printer', 'icon--sm') + 'Print job sheet</button>');
      var flow = S.orderFlow, idx = flow.indexOf(o.status);
      var next = idx > -1 && idx < flow.length - 1 ? flow[idx + 1] : null;
      var ship = MKS.api.pricing.rulesSync().shippingMethods.filter(function (m) { return m.id === o.shippingMethod; })[0];
      var items = o.items.map(function (i) {
        var arts = o.artwork.filter(function (a) { return a.itemId === i.id; });
        return '<div class="panel__body" style="border-bottom:1px solid var(--line-2)"><div class="cell-flex" style="align-items:flex-start">' + A.thumb(i.mockup) + '<div style="flex:1;min-width:0"><div class="row row--between"><strong>' + esc(i.name) + '</strong><strong>' + fmt.money(i.lineTotal) + '</strong></div>' +
          '<div class="row mb-1" style="gap:6px">' + ui.orderTypeBadge(i) + (i.requiresArtworkApproval ? ui.statusBadge('artworkSummary', i.artworkStatus) : '') + '</div>' +
          '<p class="small muted mb-1">' + esc(ui.qtyText(i)) + ' · ' + esc(ui.unitPriceText(i)) + (i.fromQuote ? ' · from ' + esc(i.fromQuote) : '') + '</p>' +
          '<details class="mb-1"><summary class="small"><strong>Print specification</strong></summary>' + ui.specTable(i) + '</details>' +
          (i.notes ? '<p class="small mb-1"><strong>Customer note:</strong> ' + esc(i.notes) + '</p>' : '') +
          (arts.length ? '<div class="row" style="gap:6px">' + arts.map(function (a) { return '<a class="badge badge--' + S.artwork[a.status].tone + '" href="artwork.html?id=' + a.id + '">' + icon('image') + esc(ui.artworkLabel(a)) + ': ' + esc(S.artwork[a.status].label) + '</a>'; }).join('') + '</div>' : (i.purchaseType === 'custom' ? '<span class="badge badge--muted">No artwork record</span>' : '')) +
          '</div></div></div>';
      }).join('');

      el.innerHTML = '<div class="a-head"><dl class="status-trio"><div><dt>Production</dt><dd>' + ui.statusBadge('order', o.status) + '</dd></div><div><dt>Artwork approval</dt><dd>' + ui.statusBadge('artworkSummary', o.artworkStatus) + '</dd></div><div><dt>Payment</dt><dd>' + ui.statusBadge('payment', o.paymentStatus) + '</dd></div></dl><p>Placed ' + fmt.date(o.createdAt, true) + (o.prototype ? ' · <span class="badge badge--placeholder">Placed on prototype storefront</span>' : '') + '</p></div>' +
        '<section class="panel mb-2"><div class="panel__head"><h2>Production summary</h2><a class="small" href="production.html?q=' + encodeURIComponent(o.number) + '&status=all">Open in production jobs</a></div><div class="panel__body">' + A.productionText(o.production) + '<p class="help mt-1 mb-0">Garments, transfer pieces and printing length are counted separately. Print-only lines never use garment stock.</p></div></section>' +
        '<div class="detail"><div>' +
        '<section class="panel"><div class="panel__head"><h2>Items</h2><span class="small muted">' + fmt.plural(o.items.length, 'line') + '</span></div>' + items +
        '<div class="panel__body"><div class="summary-line"><span>Subtotal</span><span>' + fmt.money(o.totals.subtotal) + '</span></div>' + (o.totals.discount ? '<div class="summary-line summary-line--discount"><span>Discount ' + esc(o.couponCode || '') + '</span><span>− ' + fmt.money(o.totals.discount) + '</span></div>' : '') +
        '<div class="summary-line"><span>' + esc(ship ? ship.label : 'Delivery') + '</span><span>' + fmt.money(o.totals.shipping) + '</span></div><div class="summary-total"><span>Total</span><strong>' + fmt.money(o.totals.total) + '</strong></div></div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Internal notes</h2><span class="small muted">Visible to staff only</span></div><div class="panel__body"><form id="note-form" novalidate><div class="field"><label class="label" for="note">Add a note</label><textarea class="textarea" id="note" name="note" style="min-height:80px" placeholder="E.g. printed on press 2, packed in 3 bags…"></textarea></div><button class="btn btn--dark btn--sm mt-1" type="submit">Add note</button></form><div class="mt-2" id="notes">' + A.notesHtml(o.internalNotes) + '</div></div></section>' +
        '<section class="panel"><div class="panel__head"><h2>History</h2></div><div class="panel__body">' + A.historyHtml(o.history, 'order') + '</div></section>' +
        '</div><div>' +
        '<section class="panel"><div class="panel__head"><h2>Production status</h2></div><div class="panel__body"><form id="status-form" novalidate><div class="field"><label class="label" for="new-status">Production / fulfilment</label>' + A.statusSelect('order', o.status, 'id="new-status" name="status"') + '</div>' +
        '<div class="field"><label class="label" for="st-note">Note for history <span class="opt">optional</span></label><input class="input" id="st-note" name="note"></div>' +
        '<label class="check mt-1"><input type="checkbox" name="notify" checked><span>Notify customer <span class="demo-tag">Demo — no email</span></span></label>' +
        '<button class="btn btn--primary btn--block mt-2" type="submit">Update status</button></form>' +
        (next ? '<button type="button" class="btn btn--outline btn--block btn--sm mt-1" data-next="' + next + '">Quick: mark as ' + esc(S.order[next].label) + '</button>' : '') +
        (o.artworkPending && ['in_production', 'ready', 'shipped'].indexOf(o.status) === -1 ? '<p class="small mt-2 mb-0">' + icon('alert', 'icon--sm') + ' ' + fmt.plural(o.artworkPending, 'artwork file') + ' not yet approved — check before starting production.</p>' : '') + '</div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Artwork approval</h2><a class="small" href="artwork.html">Artwork queue</a></div><div class="panel__body">' + (o.artwork.length ? o.artwork.map(function (a) { return '<div class="summary-line"><a href="artwork.html?id=' + a.id + '" class="small">' + esc(ui.artworkLabel(a)) + '</a>' + ui.statusBadge('artwork', a.status) + '</div>'; }).join('') : '<p class="small muted mb-0">No artwork on this order.</p>') + '<p class="help mt-1 mb-0">Tracked separately from production and payment.</p></div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Payment</h2></div><div class="panel__body"><p class="small mb-1">Method: <strong>' + esc(o.paymentMethod === 'cod' ? 'Cash on delivery' : 'Bank transfer') + '</strong></p><label class="label" for="pay">Payment status</label>' + A.statusSelect('payment', o.paymentStatus, 'id="pay"') + '<p class="help mt-1">Demo only — no payment is processed or refunded.</p></div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Customer</h2>' + (o.customer ? '<a class="small" href="customer.html?id=' + o.customer.id + '">Profile</a>' : '') + '</div><div class="panel__body"><dl class="dl"><dt>Name</dt><dd>' + esc((o.contact && o.contact.name) || (o.customer && o.customer.name) || '—') + '</dd><dt>Email</dt><dd>' + esc((o.contact && o.contact.email) || (o.customer && o.customer.email) || '—') + '</dd><dt>Phone</dt><dd>' + esc((o.contact && o.contact.phone) || '—') + '</dd>' +
        (o.shipping ? '<dt>Ship to</dt><dd>' + esc(o.shipping.address) + ', ' + esc(o.shipping.city) + ' ' + esc(o.shipping.postcode || '') + '</dd>' : '') + '<dt>Delivery</dt><dd>' + esc(ship ? ship.label : '—') + '</dd></dl>' +
        (o.customerNote ? '<div class="note mt-2"><div class="note__meta">Customer note</div>' + esc(o.customerNote) + '</div>' : '') + '</div></section>' +
        '</div></div>';
    }).catch(function () {
      el.innerHTML = ui.emptyState({ icon: 'search', title: 'Order not found', text: 'It may have been removed by a demo reset.', actions: '<a class="btn btn--dark" href="orders.html">Back to orders</a>' });
    });
  }

  el.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = ui.formValues(e.target);
    if (e.target.id === 'status-form') {
      MKS.api.orders.setStatus(id, v.status, v.note, 'Owner (demo)').then(function (o) { ui.toast('Status updated to ' + S.order[o.status].label + (v.notify ? ' — customer notification simulated.' : '.'), { type: 'success' }); shell.refreshCounts(); render(); });
    }
    if (e.target.id === 'note-form') {
      MKS.api.orders.addNote(id, v.note, 'Owner (demo)').then(function () { ui.toast('Note added.', { type: 'success' }); render(); }).catch(function (err) { ui.showErrors(e.target, { note: err.message }, { summary: false }); });
    }
  });
  el.addEventListener('change', function (e) {
    if (e.target.id === 'pay') MKS.api.orders.setPayment(id, e.target.value).then(function () { ui.toast('Payment status updated (demo).', { type: 'success' }); render(); });
  });
  document.addEventListener('click', function (e) {
    var n = e.target.closest('[data-next]');
    if (n) MKS.api.orders.setStatus(id, n.dataset.next, 'Quick status update.', 'Owner (demo)').then(function () { ui.toast('Order moved forward.', { type: 'success' }); shell.refreshCounts(); render(); });
    if (e.target.closest('[data-print]')) window.print();
  });
  render();
});
