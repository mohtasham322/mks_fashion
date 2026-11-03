/* Admin orders list: search, filters (status, payment, type, date), inline status change. */
MKS.admin.page({ key: 'orders', title: 'Orders', crumb: 'Sales' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  var S = MKS.data.statuses;
  var f = { q: ui.param('q') || '', status: ui.param('status') || '', payment: '', type: '', from: '', to: '' };
  shell.setActions('<button type="button" class="btn btn--outline btn--sm" data-export>' + icon('download', 'icon--sm') + 'Export CSV <span class="demo-tag">Demo</span></button>');

  el.innerHTML = '<div class="toolbar" role="search">' +
    '<div class="input-addon">' + icon('search') + '<label class="sr-only" for="o-q">Search orders</label><input class="input" id="o-q" type="search" placeholder="Order #, customer, product…" value="' + esc(f.q) + '"></div>' +
    '<label class="sr-only" for="o-status">Status</label><select class="select" id="o-status"><option value="">All statuses</option>' + Object.keys(S.order).map(function (k) { return '<option value="' + k + '"' + (f.status === k ? ' selected' : '') + '>' + S.order[k].label + '</option>'; }).join('') + '</select>' +
    '<label class="sr-only" for="o-pay">Payment</label><select class="select" id="o-pay"><option value="">All payments</option>' + Object.keys(S.payment).map(function (k) { return '<option value="' + k + '">' + S.payment[k].label + '</option>'; }).join('') + '</select>' +
    '<label class="sr-only" for="o-type">Type</label><select class="select" id="o-type"><option value="">Custom &amp; standard</option><option value="custom">Contains printed garments/products</option><option value="print">Contains print-only (transfers / metres)</option><option value="standard">Ready-made only</option></select>' +
    '<label class="small" for="o-from">From</label><input class="input" type="date" id="o-from"><label class="small" for="o-to">To</label><input class="input" type="date" id="o-to">' +
    '<button type="button" class="link-btn small" data-clear>Clear</button></div>' +
    '<p class="small muted" id="o-count" role="status" aria-live="polite"></p><div class="panel"><div id="o-table">' + ui.loading() + '</div></div>';

  function load() {
    ui.qs('#o-table').innerHTML = ui.loading('Loading orders…');
    MKS.api.orders.list(f).then(function (list) {
      ui.qs('#o-count').textContent = fmt.plural(list.length, 'order') + ' · ' + fmt.money(list.filter(function (o) { return o.status !== 'cancelled'; }).reduce(function (s, o) { return s + o.totals.total; }, 0)) + ' total';
      if (!list.length) { ui.qs('#o-table').innerHTML = '<div class="panel__body">' + ui.emptyState({ icon: 'box', title: 'No orders match', text: 'Try clearing the filters.', actions: '<button type="button" class="btn btn--dark btn--sm" data-clear>Clear filters</button>' }) + '</div>'; return; }
      ui.qs('#o-table').innerHTML = '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Orders</caption><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Work</th><th scope="col">Production</th><th scope="col">Artwork approval</th><th scope="col">Payment</th><th scope="col" class="num">Total</th></tr></thead><tbody>' +
        list.map(function (o) {
          return '<tr' + (o.status === 'cancelled' ? ' class="is-muted"' : '') + '><td class="cell-main" data-label="Order"><div class="cell-flex">' + A.thumb(o.items[0] && o.items[0].mockup) + '<div><a class="strong" href="order.html?id=' + o.id + '">' + esc(o.number) + '</a><span class="sub">' + fmt.date(o.createdAt, true) + '</span></div></div></td>' +
            '<td data-label="Customer">' + esc(o.customer ? o.customer.name : '—') + '<span class="sub">' + esc(o.customer && o.customer.company ? o.customer.company : '') + '</span></td>' +
            '<td data-label="Work">' + A.productionText(o.production) + '</td>' +
            '<td data-label="Production"><label class="sr-only" for="st-' + o.id + '">Production status for ' + esc(o.number) + '</label>' + A.statusSelect('order', o.status, 'id="st-' + o.id + '" data-status="' + o.id + '"') + '</td>' +
            '<td data-label="Artwork approval">' + ui.statusBadge('artworkSummary', o.artworkStatus) + '</td>' +
            '<td data-label="Payment">' + ui.statusBadge('payment', o.paymentStatus) + '</td>' +
            '<td class="num" data-label="Total"><strong>' + fmt.money(o.totals.total) + '</strong></td></tr>';
        }).join('') + '</tbody></table></div>';
    });
  }

  el.addEventListener('input', ui.debounce(function (e) { if (e.target.id === 'o-q') { f.q = e.target.value.trim(); load(); } }, 300));
  el.addEventListener('change', function (e) {
    var t = e.target;
    if (t.dataset.status) {
      var id = t.dataset.status;
      MKS.api.orders.setStatus(id, t.value, 'Status changed from order list.').then(function (o) { ui.toast(o.number + ' → ' + S.order[o.status].label + ' (demo — no customer email sent).', { type: 'success' }); shell.refreshCounts(); });
      return;
    }
    if (t.id === 'o-status') f.status = t.value;
    if (t.id === 'o-pay') f.payment = t.value;
    if (t.id === 'o-type') f.type = t.value;
    if (t.id === 'o-from') f.from = t.value ? new Date(t.value + 'T00:00:00').toISOString() : '';
    if (t.id === 'o-to') f.to = t.value;
    load();
  });
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-clear]')) {
      f = { q: '', status: '', payment: '', type: '', from: '', to: '' };
      ['#o-q', '#o-from', '#o-to'].forEach(function (s) { ui.qs(s).value = ''; });
      ['#o-status', '#o-pay', '#o-type'].forEach(function (s) { ui.qs(s).value = ''; });
      load();
    }
    if (e.target.closest('[data-export]')) ui.toast('CSV export is a demo — nothing was downloaded.');
  });
  load();
});
