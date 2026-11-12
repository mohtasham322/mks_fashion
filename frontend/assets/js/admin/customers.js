/* Admin customers list. */
MKS.admin.page({ key: 'customers', title: 'Customers', crumb: 'Sales' }, function (el) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var q = '', sort = 'spent';
  el.innerHTML = '<div class="toolbar"><div class="input-addon">' + icon('search') + '<label class="sr-only" for="c-q">Search customers</label><input class="input" id="c-q" type="search" placeholder="Name, email, company, city…"></div>' +
    '<label class="small" for="c-sort">Sort</label><select class="select" id="c-sort"><option value="spent">Total spent</option><option value="recent">Most recent order</option><option value="name">Name</option><option value="new">Newest customers</option></select></div>' +
    '<p class="small muted" id="c-count" role="status"></p><div class="panel" id="c-table"></div>';
  function load() {
    MKS.api.customers.list(q).then(function (list) {
      list.sort(function (a, b) {
        if (sort === 'name') return a.name.localeCompare(b.name);
        if (sort === 'recent') return String(b.lastOrderAt || '').localeCompare(String(a.lastOrderAt || ''));
        if (sort === 'new') return new Date(b.createdAt) - new Date(a.createdAt);
        return b.totalSpent - a.totalSpent;
      });
      ui.qs('#c-count').textContent = fmt.plural(list.length, 'customer') + ' · sample data';
      ui.qs('#c-table').innerHTML = list.length ? '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Customers</caption><thead><tr><th scope="col">Customer</th><th scope="col">Company</th><th scope="col">City</th><th scope="col" class="num">Orders</th><th scope="col" class="num">Quotes</th><th scope="col">Last order</th><th scope="col" class="num">Spent</th></tr></thead><tbody>' +
        list.map(function (c) {
          return '<tr><td class="cell-main" data-label="Customer"><div class="cell-flex"><span class="avatar avatar--sm">' + esc(fmt.initials(c.name)) + '</span><div><a class="strong" href="customer.html?id=' + c.id + '">' + esc(c.name) + '</a><span class="sub">' + esc(c.email) + '</span></div></div></td>' +
            '<td data-label="Company">' + esc(c.company || '—') + '</td><td data-label="City">' + esc(c.city || '—') + '</td><td class="num" data-label="Orders">' + c.orderCount + '</td><td class="num" data-label="Quotes">' + c.quoteCount + '</td>' +
            '<td data-label="Last order">' + (c.lastOrderAt ? fmt.date(c.lastOrderAt) : '—') + '</td><td class="num" data-label="Spent"><strong>' + fmt.money(c.totalSpent) + '</strong></td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel__body">' + ui.emptyState({ icon: 'users', title: 'No customers match', text: 'Try a different search.' }) + '</div>';
    });
  }
  el.addEventListener('input', ui.debounce(function (e) { if (e.target.id === 'c-q') { q = e.target.value.trim(); load(); } }, 250));
  el.addEventListener('change', function (e) { if (e.target.id === 'c-sort') { sort = e.target.value; load(); } });
  load();
});
