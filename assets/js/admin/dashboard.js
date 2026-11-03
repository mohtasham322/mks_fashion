/* Admin dashboard: KPIs, 14-day sales chart, order status mix, queues, low stock. All computed from live demo data. */
MKS.admin.page({ key: 'dashboard', title: 'Dashboard', crumb: 'Overview' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  shell.setActions('<a class="btn btn--primary btn--sm" href="quotes.html?status=new">' + icon('clipboard', 'icon--sm') + 'New quotes</a>');

  function delta(cur, prev) {
    if (!prev) return '<span class="kpi__delta flat">No prior data</span>';
    var p = Math.round((cur - prev) / prev * 100);
    return '<span class="kpi__delta ' + (p > 0 ? 'up' : p < 0 ? 'down' : 'flat') + '">' + (p > 0 ? '▲ ' : p < 0 ? '▼ ' : '') + Math.abs(p) + '% vs previous 30 days</span>';
  }

  MKS.api.admin.dashboard().then(function (d) {
    var max = Math.max.apply(null, d.series.map(function (s) { return s.total; }).concat([1]));
    var chart = '<div class="chart" role="list" aria-label="Sales per day, last 14 days">' + d.series.map(function (s) {
      var h = Math.round(s.total / max * 100);
      return '<div class="chart__bar" role="listitem" tabindex="0" aria-label="' + fmt.date(s.date) + ': ' + fmt.money(s.total) + ', ' + fmt.plural(s.count, 'order') + '"><span class="chart__tip">' + fmt.date(s.date) + ' · ' + fmt.money(s.total) + ' · ' + s.count + '</span><span class="bar" style="height:' + Math.max(1, h) + '%"></span></div>';
    }).join('') + '</div><div class="chart__labels" aria-hidden="true">' + d.series.map(function (s, i) { var dt = new Date(s.date); return '<span>' + (i % 2 === 0 ? dt.getDate() + '/' + (dt.getMonth() + 1) : '') + '</span>'; }).join('') + '</div>';

    var totalOrders = Object.keys(d.statusCounts).reduce(function (s, k) { return s + d.statusCounts[k]; }, 0) || 1;
    var statusBars = MKS.data.statuses.orderFlow.concat(['cancelled']).filter(function (k) { return d.statusCounts[k]; }).map(function (k) {
      return '<a class="status-bar" style="text-decoration:none;color:inherit" href="orders.html?status=' + k + '"><span>' + esc(MKS.data.statuses.order[k].label) + '</span><span class="track"><span class="fill" style="width:' + Math.round(d.statusCounts[k] / totalOrders * 100) + '%"></span></span><strong class="num">' + d.statusCounts[k] + '</strong></a>';
    }).join('');

    el.innerHTML =
      '<div class="a-head"><p>Sample data for the last 30 days · figures update as you change orders, quotes and artwork.</p><span class="badge badge--placeholder">Demo figures</span></div>' +
      '<div class="kpis">' +
      '<a class="kpi" href="orders.html"><div class="kpi__label">' + icon('chart') + 'Sales (30 days)</div><div class="kpi__value">' + fmt.money(d.sales30) + '</div>' + delta(d.sales30, d.salesPrev30) + '</a>' +
      '<a class="kpi" href="orders.html"><div class="kpi__label">' + icon('box') + 'Orders (30 days)</div><div class="kpi__value">' + d.orders30 + '</div>' + delta(d.orders30, d.ordersPrev30) + '</a>' +
      '<div class="kpi"><div class="kpi__label">' + icon('tag') + 'Avg. order value</div><div class="kpi__value">' + fmt.money(d.avgOrder) + '</div><span class="kpi__delta flat">Excludes cancelled</span></div>' +
      '<a class="kpi' + (d.pendingQuotes ? ' kpi--alert' : '') + '" href="quotes.html"><div class="kpi__label">' + icon('clipboard') + 'Pending quotes</div><div class="kpi__value">' + d.pendingQuotes + '</div><span class="kpi__delta flat">' + d.newQuotes + ' new, not yet reviewed</span></a>' +
      '<a class="kpi' + (d.artworkNeedsAction ? ' kpi--alert' : '') + '" href="artwork.html"><div class="kpi__label">' + icon('image') + 'Artwork approvals</div><div class="kpi__value">' + d.artworkPending + '</div><span class="kpi__delta flat">' + d.artworkNeedsAction + ' need staff action</span></a>' +
      '<a class="kpi' + (d.lowStock.length ? ' kpi--alert' : '') + '" href="inventory.html?filter=low"><div class="kpi__label">' + icon('alert') + 'Low stock variants</div><div class="kpi__value">' + d.lowStock.length + '</div><span class="kpi__delta flat">' + d.lowStock.filter(function (x) { return x.qty === 0; }).length + ' out of stock</span></a>' +
      '</div>' +
      '<div class="a-grid a-grid--2">' +
      '<section class="panel"><div class="panel__head"><h2>Sales — last 14 days</h2><span class="small muted">Open orders: ' + d.openOrders + '</span></div><div class="panel__body">' + chart + '</div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Orders by status</h2><a class="small" href="orders.html">All orders</a></div><div class="panel__body"><div class="status-bars">' + statusBars + '</div></div></section>' +
      '</div>' +
      '<section class="panel mt-2"><div class="panel__head"><h2>Open production work</h2><a class="small" href="production.html">Production jobs</a></div><div class="panel__body"><div class="kpis" style="margin:0">' +
      [['shirt', 'Garments to print', fmt.number(d.openProduction.garmentPcs) + ' pcs', 'custom'], ['layers', 'Transfers / stickers', fmt.number(d.openProduction.transferPcs) + ' pcs', 'transfer'], ['ruler', 'Printing by the metre', MKS.printPricing.lengthText(d.openProduction.meters), 'meter'], ['palette', 'Other printed items', fmt.number(d.openProduction.otherCustomPcs) + ' pcs', 'custom'], ['tag', 'Ready-made to pick', fmt.number(d.openProduction.readyPcs) + ' pcs', 'standard'], ['clipboard', 'Quoted jobs', String(d.openProduction.quotedJobs), 'quote']].map(function (k) {
        return '<a class="kpi" href="production.html?type=' + k[3] + '"><div class="kpi__label">' + icon(k[0]) + esc(k[1]) + '</div><div class="kpi__value" style="font-size:1.25rem">' + esc(k[2]) + '</div></a>';
      }).join('') + '</div><p class="help mt-1 mb-0">Orders in review, confirmed or in production. Print-only work never uses garment stock.</p></div></section>' +
      '<div class="a-grid a-grid--2 mt-2">' +
      '<section class="panel"><div class="panel__head"><h2>Recent orders</h2><a class="small" href="orders.html">View all</a></div><div class="panel__body panel__body--flush"><div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Recent orders</caption><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col" class="num">Total</th></tr></thead><tbody>' +
      d.recentOrders.map(function (o) {
        return '<tr><td class="cell-main" data-label="Order"><a class="strong" href="order.html?id=' + o.id + '">' + esc(o.number) + '</a><span class="sub">' + fmt.relative(o.createdAt) + '</span></td><td data-label="Customer">' + esc(o.customer ? o.customer.name : '—') + '</td><td data-label="Status">' + ui.statusBadge('order', o.status) + '</td><td class="num" data-label="Total">' + fmt.money(o.totals.total) + '</td></tr>';
      }).join('') + '</tbody></table></div></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Top products (30 days)</h2></div><div class="panel__body">' +
      (d.topProducts.length ? d.topProducts.map(function (p, i) { return '<div class="summary-line"><span>' + (i + 1) + '. ' + esc(p.name) + '</span><strong>' + fmt.money(p.total) + '</strong></div>'; }).join('') : '<p class="muted">No sales yet.</p>') + '</div></section>' +
      '</div>' +
      '<div class="a-grid a-grid--3 mt-2">' +
      '<section class="panel"><div class="panel__head"><h2>Quotes to review</h2><a class="small" href="quotes.html">All</a></div><div class="panel__body">' +
      (d.recentQuotes.length ? d.recentQuotes.map(function (q) { return '<div class="summary-line"><span><a class="strong" href="quote.html?id=' + q.id + '">' + esc(q.number) + '</a> · ' + esc(q.contact.name) + '<br><span class="small muted">' + (q.totalMeters ? MKS.printPricing.lengthText(q.totalMeters) : fmt.plural(q.totalQty, 'pc')) + ' · ' + esc(q.items.map(function (i) { return i.name; }).join(', ')) + '</span></span>' + ui.statusBadge('quote', q.status) + '</div>'; }).join('') : '<p class="muted mb-0">All caught up.</p>') + '</div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Artwork queue</h2><a class="small" href="artwork.html">All</a></div><div class="panel__body">' +
      (d.artworkQueue.length ? d.artworkQueue.map(function (a) { return '<div class="summary-line"><span><a class="strong" href="artwork.html?id=' + a.id + '">' + esc(a.fileName || 'Awaiting file') + '</a><br><span class="small muted">' + esc(a.orderNumber) + ' · ' + esc(a.customerName) + '</span></span>' + ui.statusBadge('artwork', a.status) + '</div>'; }).join('') : '<p class="muted mb-0">No artwork waiting.</p>') + '</div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Low stock</h2><a class="small" href="inventory.html?filter=low">Inventory</a></div><div class="panel__body">' +
      (d.lowStock.length ? d.lowStock.slice(0, 7).map(function (s) { var parts = s.key.split('|'); return '<div class="summary-line"><span>' + esc(s.name) + '<br><span class="small muted">' + esc(parts.length > 1 ? ui.colorName(parts[0]) + ' / ' + parts[1] : parts[0]) + (s.purchaseType === 'custom' ? ' · blank stock' : '') + '</span></span><span class="badge badge--' + (s.qty ? 'warn' : 'danger') + '">' + (s.qty ? s.qty + ' left' : 'Out') + '</span></div>'; }).join('') + (d.lowStock.length > 7 ? '<p class="small mt-1 mb-0"><a href="inventory.html?filter=low">+ ' + (d.lowStock.length - 7) + ' more</a></p>' : '') : '<p class="muted mb-0">Stock levels look healthy.</p>') + '</div></section>' +
      '</div>';
  }).catch(function (e) { el.innerHTML = ui.errorState(e.message); });
});
