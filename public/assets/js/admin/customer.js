/* Admin customer detail: profile, stats, orders, quotes, tags and staff notes. */
MKS.admin.page({ key: 'customers', title: 'Customer', crumb: 'Sales / Customers' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var id = ui.param('id');
  function render() {
    Promise.all([MKS.api.customers.get(id), MKS.api.orders.list({ customerId: id }), MKS.api.quotes.list({ customerId: id })]).then(function (r) {
      var c = r[0], orders = r[1], quotes = r[2];
      var spent = orders.filter(function (o) { return o.status !== 'cancelled'; }).reduce(function (s, o) { return s + o.totals.total; }, 0);
      shell.setTitle(c.name);
      shell.setActions('<a class="btn btn--ghost btn--sm" href="customers.html">' + icon('arrow-left', 'icon--sm') + 'Customers</a><a class="btn btn--outline btn--sm" href="mailto:' + esc(c.email) + '">' + icon('mail', 'icon--sm') + 'Email</a>');
      el.innerHTML = '<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr))">' +
        '<div class="kpi"><div class="kpi__label">' + icon('box') + 'Orders</div><div class="kpi__value">' + orders.length + '</div></div>' +
        '<div class="kpi"><div class="kpi__label">' + icon('chart') + 'Total spent</div><div class="kpi__value">' + fmt.money(spent) + '</div></div>' +
        '<div class="kpi"><div class="kpi__label">' + icon('tag') + 'Average order</div><div class="kpi__value">' + fmt.money(orders.length ? spent / orders.length : 0) + '</div></div>' +
        '<div class="kpi"><div class="kpi__label">' + icon('clipboard') + 'Quotes</div><div class="kpi__value">' + quotes.length + '</div></div></div>' +
        '<div class="detail"><div>' +
        '<section class="panel"><div class="panel__head"><h2>Orders</h2></div>' + (orders.length ? '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Orders</caption><thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col" class="num">Total</th></tr></thead><tbody>' +
          orders.map(function (o) { return '<tr><td class="cell-main" data-label="Order"><a class="strong" href="order.html?id=' + o.id + '">' + esc(o.number) + '</a><span class="sub">' + esc(o.items.map(function (i) { return i.name; }).join(', ')) + '</span></td><td data-label="Date">' + fmt.date(o.createdAt) + '</td><td data-label="Status">' + ui.statusBadge('order', o.status) + '</td><td class="num" data-label="Total">' + fmt.money(o.totals.total) + '</td></tr>'; }).join('') + '</tbody></table></div>' : '<div class="panel__body"><p class="muted mb-0">No orders yet.</p></div>') + '</section>' +
        '<section class="panel"><div class="panel__head"><h2>Quotes</h2></div>' + (quotes.length ? '<div class="panel__body">' + quotes.map(function (q) { return '<div class="summary-line"><span><a class="strong" href="quote.html?id=' + q.id + '">' + esc(q.number) + '</a> · ' + fmt.date(q.createdAt) + '<br><span class="small muted">' + esc(q.items.map(function (i) { return i.name; }).join(', ')) + '</span></span>' + ui.statusBadge('quote', q.status) + '</div>'; }).join('') + '</div>' : '<div class="panel__body"><p class="muted mb-0">No quotes.</p></div>') + '</section>' +
        '</div><div>' +
        '<section class="panel"><div class="panel__head"><h2>Profile</h2><span class="badge badge--placeholder">Sample customer</span></div><div class="panel__body"><div class="cell-flex mb-2"><span class="avatar">' + esc(fmt.initials(c.name)) + '</span><div><strong>' + esc(c.name) + '</strong><br><span class="small muted">Customer since ' + fmt.date(c.createdAt) + '</span></div></div>' +
        '<dl class="dl"><dt>Email</dt><dd>' + esc(c.email) + '</dd><dt>Phone</dt><dd>' + esc(c.phone || '—') + '</dd><dt>Company</dt><dd>' + esc(c.company || '—') + '</dd><dt>Address</dt><dd>' + esc([c.address, c.city, c.postcode].filter(Boolean).join(', ') || '—') + '</dd><dt>Marketing</dt><dd>' + (c.marketing ? 'Opted in' : 'Not opted in') + '</dd></dl></div></section>' +
        '<section class="panel"><div class="panel__head"><h2>Tags &amp; notes</h2></div><div class="panel__body"><form id="cust-form" novalidate><div class="field"><label class="label" for="c-tags">Tags <span class="opt">comma separated</span></label><input class="input" id="c-tags" name="tags" value="' + esc((c.tags || []).join(', ')) + '"></div>' +
        '<div class="field"><label class="label" for="c-notes">Staff notes</label><textarea class="textarea" id="c-notes" name="notes" style="min-height:90px">' + esc(c.notes || '') + '</textarea></div><button class="btn btn--dark btn--sm mt-2" type="submit">Save</button></form></div></section>' +
        '</div></div>';
    }).catch(function () { el.innerHTML = ui.emptyState({ icon: 'users', title: 'Customer not found', actions: '<a class="btn btn--dark" href="customers.html">Back to customers</a>' }); });
  }
  el.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = ui.formValues(e.target);
    MKS.api.customers.save(id, { tags: v.tags.split(',').map(function (t) { return t.trim(); }).filter(Boolean), notes: v.notes }).then(function () { ui.toast('Customer saved.', { type: 'success' }); render(); });
  });
  render();
});
