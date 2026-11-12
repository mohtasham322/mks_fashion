/* Admin inventory: every tracked variant across products, inline stock edits, low/out filters. */
MKS.admin.page({ key: 'inventory', title: 'Inventory', crumb: 'Catalogue' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var filter = ui.param('filter') || 'all', q = '', type = '';
  var th = MKS.api.settings.getSync().lowStockThreshold || 5;
  shell.setActions('<button type="button" class="btn btn--outline btn--sm" data-count>' + icon('clipboard', 'icon--sm') + 'Start stock count <span class="demo-tag">Demo</span></button>');

  el.innerHTML = '<div class="toolbar"><div class="input-addon">' + icon('search') + '<label class="sr-only" for="i-q">Search</label><input class="input" id="i-q" type="search" placeholder="Product, colour, size…"></div>' +
    '<div class="cat-tabs" style="margin:0" role="toolbar" aria-label="Stock filter">' + [['all', 'All variants'], ['low', 'Low & out'], ['out', 'Out of stock']].map(function (f) { return '<button type="button" class="cat-tab" data-f="' + f[0] + '" aria-pressed="' + (filter === f[0]) + '" aria-current="' + (filter === f[0]) + '">' + f[1] + '</button>'; }).join('') + '</div>' +
    '<label class="sr-only" for="i-type">Stock type</label><select class="select" id="i-type"><option value="">Sellable &amp; blanks</option><option value="standard">Sellable stock</option><option value="custom">Blank stock (custom)</option></select></div>' +
    '<p class="small muted" id="i-count" role="status"></p><div class="panel" id="i-table"></div>';

  function rows(prods) {
    var out = [];
    prods.forEach(function (p) {
      Object.keys(p.inventory || {}).forEach(function (k) {
        var parts = k.split('|');
        var label = parts.length > 1 ? ui.colorName(parts[0]) + ' / ' + parts[1] : ((p.options[0] || { values: [] }).values.filter(function (v) { return v.id === k; })[0] || { label: k }).label;
        out.push({ p: p, key: k, label: label, qty: p.inventory[k], color: parts.length > 1 ? parts[0] : null });
      });
    });
    return out;
  }
  function load() {
    MKS.api.catalog.adminProducts().then(function (prods) {
      var list = rows(prods.filter(function (p) { return p.status !== 'archived'; })).filter(function (r) {
        if (filter === 'low' && r.qty > th) return false;
        if (filter === 'out' && r.qty > 0) return false;
        if (type && r.p.purchaseType !== type) return false;
        if (q && (r.p.name + ' ' + r.label).toLowerCase().indexOf(q.toLowerCase()) === -1) return false;
        return true;
      });
      var units = list.reduce(function (s, r) { return s + r.qty; }, 0);
      ui.qs('#i-count').textContent = fmt.plural(list.length, 'variant') + ' · ' + fmt.number(units) + ' units · low stock at ≤ ' + th;
      ui.qs('#i-table').innerHTML = list.length ? '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Inventory</caption><thead><tr><th scope="col">Product</th><th scope="col">Variant</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col" class="num">On hand</th><th scope="col">Adjust</th></tr></thead><tbody>' +
        list.map(function (r) {
          var st = r.qty <= 0 ? 'out_of_stock' : r.qty <= th ? 'low_stock' : 'in_stock';
          var inputId = 'inv-' + r.p.id + '-' + r.key.replace(/[^a-z0-9]/gi, '');
          return '<tr><td class="cell-main" data-label="Product"><a class="strong" href="product-edit.html?id=' + r.p.id + '&tab=inventory">' + esc(r.p.name) + '</a></td>' +
            '<td data-label="Variant">' + (r.color ? '<span class="color-dot" style="background:' + MKS.mockup.hex(r.color) + '"></span> ' : '') + esc(r.label) + '</td>' +
            '<td data-label="Type">' + (r.p.purchaseType === 'custom' ? '<span class="small">Blank (custom)</span>' : '<span class="small">Sellable</span>') + '</td>' +
            '<td data-label="Status">' + ui.stockBadge(st) + '</td>' +
            '<td class="num" data-label="On hand"><label class="sr-only" for="' + inputId + '">Stock for ' + esc(r.p.name + ' ' + r.label) + '</label><input class="input input--sm stock-input' + (r.qty <= 0 ? ' out' : r.qty <= th ? ' low' : '') + '" type="number" min="0" id="' + inputId + '" value="' + r.qty + '" data-p="' + r.p.id + '" data-k="' + esc(r.key) + '"></td>' +
            '<td data-label="Adjust"><div class="row" style="gap:4px;flex-wrap:nowrap"><button type="button" class="btn btn--ghost btn--sm" data-adj="-1" data-p="' + r.p.id + '" data-k="' + esc(r.key) + '" aria-label="Remove 1">−1</button><button type="button" class="btn btn--ghost btn--sm" data-adj="10" data-p="' + r.p.id + '" data-k="' + esc(r.key) + '" aria-label="Add 10">+10</button><button type="button" class="btn btn--ghost btn--sm" data-adj="50" data-p="' + r.p.id + '" data-k="' + esc(r.key) + '" aria-label="Add 50">+50</button></div></td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel__body">' + ui.emptyState({ icon: 'check-circle', title: filter === 'all' ? 'No tracked stock' : 'Nothing low on stock', text: 'Stock is tracked per colour/size or option on each product.' }) + '</div>';
    });
  }
  function setStock(pid, key, qty, label) {
    return MKS.api.catalog.setStock(pid, key, qty).then(function () { ui.toast('Stock updated: ' + label + ' → ' + qty, { type: 'success', timeout: 2200 }); });
  }
  el.addEventListener('change', function (e) {
    var t = e.target;
    if (t.dataset.p) { setStock(t.dataset.p, t.dataset.k, t.value, t.getAttribute('id')).then(load); return; }
    if (t.id === 'i-type') { type = t.value; load(); }
  });
  el.addEventListener('input', ui.debounce(function (e) { if (e.target.id === 'i-q') { q = e.target.value.trim(); load(); } }, 250));
  el.addEventListener('click', function (e) {
    var t = e.target.closest('[data-f]');
    if (t) { filter = t.dataset.f; ui.qsa('[data-f]').forEach(function (b) { b.setAttribute('aria-pressed', b === t); b.setAttribute('aria-current', b === t); }); load(); return; }
    var a = e.target.closest('[data-adj]');
    if (a) {
      var input = a.closest('tr').querySelector('input');
      var v = Math.max(0, (parseInt(input.value, 10) || 0) + Number(a.dataset.adj));
      setStock(a.dataset.p, a.dataset.k, v, a.closest('tr').querySelector('.strong').textContent).then(load);
    }
  });
  document.addEventListener('click', function (e) { if (e.target.closest('[data-count]')) ui.toast('Stock counts / purchase orders are planned for the Laravel phase (demo).'); });
  load();
});
