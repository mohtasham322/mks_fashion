/* Admin quote requests list. */
MKS.admin.page({ key: 'quotes', title: 'Quote requests', crumb: 'Sales' }, function (el) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  var S = MKS.data.statuses;
  var f = { q: '', status: ui.param('status') || '' };

  el.innerHTML = '<div class="toolbar"><div class="input-addon">' + icon('search') + '<label class="sr-only" for="q-q">Search quotes</label><input class="input" id="q-q" type="search" placeholder="Quote #, name, company, product…"></div>' +
    '<div class="cat-tabs" style="margin:0" role="toolbar" aria-label="Filter by status" id="q-tabs"></div></div><div class="panel"><div id="q-table"></div></div>';

  function tabs(all) {
    var counts = {}; all.forEach(function (q) { counts[q.status] = (counts[q.status] || 0) + 1; });
    ui.qs('#q-tabs').innerHTML = [['', 'All', all.length]].concat(Object.keys(S.quote).map(function (k) { return [k, S.quote[k].label, counts[k] || 0]; })).map(function (t) {
      return '<button type="button" class="cat-tab" data-tab="' + t[0] + '" aria-pressed="' + (f.status === t[0]) + '" aria-current="' + (f.status === t[0]) + '">' + esc(t[1]) + ' <span class="small">(' + t[2] + ')</span></button>';
    }).join('');
  }
  function load() {
    MKS.api.quotes.list({ q: f.q }).then(function (all) {
      tabs(all);
      var list = f.status ? all.filter(function (q) { return q.status === f.status; }) : all;
      ui.qs('#q-table').innerHTML = list.length ? '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Quote requests</caption><thead><tr><th scope="col">Quote</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col">Needed by</th><th scope="col">Status</th><th scope="col" class="num">Quoted</th></tr></thead><tbody>' +
        list.map(function (q) {
          var soon = q.deadline && (new Date(q.deadline) - Date.now()) / 86400000 < 7 && ['new', 'reviewing'].indexOf(q.status) > -1;
          return '<tr><td class="cell-main" data-label="Quote"><div class="cell-flex">' + A.thumb(q.items[0] && q.items[0].mockup) + '<div><a class="strong" href="quote.html?id=' + q.id + '">' + esc(q.number) + '</a><span class="sub">' + fmt.relative(q.createdAt) + '</span></div></div></td>' +
            '<td data-label="Customer">' + esc(q.contact.name) + '<span class="sub">' + esc(q.contact.company || q.contact.city || '') + '</span></td>' +
            '<td data-label="Items">' + esc(q.items.map(function (i) { return i.name; }).join(', ')) + '<span class="sub">' + esc([q.totalQty ? fmt.number(q.totalQty) + ' pcs' : '', q.totalMeters ? MKS.printPricing.lengthText(q.totalMeters) : '', !q.totalQty && !q.totalMeters ? 'Length to be confirmed' : ''].filter(Boolean).join(' · ')) + '</span>' + (q.layoutReview ? ' <span class="badge badge--quote">Layout review</span>' : '') + '</td>' +
            '<td data-label="Needed by">' + (q.deadline ? fmt.date(q.deadline) : '—') + (soon ? ' <span class="badge badge--danger">Soon</span>' : '') + '</td>' +
            '<td data-label="Status">' + ui.statusBadge('quote', q.status) + '</td>' +
            '<td class="num" data-label="Quoted">' + (q.draftTotal != null ? fmt.money(q.draftTotal) : '—') + '</td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel__body">' + ui.emptyState({ icon: 'clipboard', title: 'No quote requests here', text: 'New requests from the storefront appear in this list.' }) + '</div>';
    });
  }
  el.addEventListener('input', ui.debounce(function (e) { if (e.target.id === 'q-q') { f.q = e.target.value.trim(); load(); } }, 300));
  el.addEventListener('click', function (e) { var t = e.target.closest('[data-tab]'); if (t) { f.status = t.dataset.tab; load(); } });
  load();
});
