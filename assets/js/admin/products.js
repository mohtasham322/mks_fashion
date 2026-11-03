/* Admin products list: search, filter, duplicate, archive/restore. */
MKS.admin.page({ key: 'products', title: 'Products', crumb: 'Catalogue' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var f = { q: '', cat: '', type: '', status: 'active' };
  shell.setActions('<a class="btn btn--primary btn--sm" href="product-edit.html">' + icon('plus', 'icon--sm') + 'Add product</a>');
  var cats = MKS.api.catalog.categoriesSync();
  el.innerHTML = '<div class="toolbar"><div class="input-addon">' + icon('search') + '<label class="sr-only" for="p-q">Search products</label><input class="input" id="p-q" type="search" placeholder="Search products…"></div>' +
    '<label class="sr-only" for="p-cat">Category</label><select class="select" id="p-cat"><option value="">All categories</option>' + cats.map(function (c) { return '<option value="' + c.id + '">' + esc(c.name) + '</option>'; }).join('') + '</select>' +
    '<label class="sr-only" for="p-type">Type</label><select class="select" id="p-type"><option value="">Custom &amp; standard</option><option value="custom">Custom print</option><option value="standard">Standard</option></select>' +
    '<label class="sr-only" for="p-status">Status</label><select class="select" id="p-status"><option value="active">Active</option><option value="draft">Draft</option><option value="archived">Archived</option><option value="">All statuses</option></select></div>' +
    '<p class="small muted" id="p-count" role="status"></p><div class="panel" id="p-table"></div>';

  function load() {
    MKS.api.catalog.adminProducts().then(function (list) {
      list = list.filter(function (p) {
        if (f.q && (p.name + ' ' + p.slug).toLowerCase().indexOf(f.q.toLowerCase()) === -1) return false;
        if (f.cat && p.categoryId !== f.cat) return false;
        if (f.type && p.purchaseType !== f.type) return false;
        if (f.status && p.status !== f.status) return false;
        return true;
      });
      ui.qs('#p-count').textContent = fmt.plural(list.length, 'product');
      ui.qs('#p-table').innerHTML = list.length ? '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Products</caption><thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Type</th><th scope="col">Variants</th><th scope="col">Stock</th><th scope="col" class="num">Base price</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' +
        list.map(function (p) {
          return '<tr' + (p.status !== 'active' ? ' class="is-muted"' : '') + '><td class="cell-main" data-label="Product"><div class="cell-flex"><span class="thumb">' + MKS.mockup.render(MKS.mockup.forProduct(p)) + '</span><div><a class="strong" href="product-edit.html?id=' + p.id + '">' + esc(p.name) + '</a><span class="sub">/' + esc(p.slug) + (p.featured ? ' · ★ featured' : '') + '</span></div></div></td>' +
            '<td data-label="Category">' + esc(p.category ? p.category.name : '—') + '</td><td data-label="Type">' + ui.typeBadge(p.purchaseType) + '</td>' +
            '<td data-label="Variants">' + (p.colors.length ? p.colors.length + ' colours' : '') + (p.sizes.length ? ' · ' + p.sizes.length + ' sizes' : '') + ((p.options || []).length ? ' · ' + p.options.map(function (o) { return o.values.length + ' ' + o.label.toLowerCase(); }).join(', ') : '') + '</td>' +
            '<td data-label="Stock">' + ui.stockBadge(p.stockStatus) + (p.stockTotal ? '<span class="sub">' + p.stockTotal + ' units' + (p.purchaseType === 'custom' ? ' (blanks)' : '') + '</span>' : '') + '</td>' +
            '<td class="num" data-label="Base price"><span class="ph">' + fmt.money(p.basePrice) + '</span></td>' +
            '<td data-label="Status"><span class="badge badge--' + (p.status === 'active' ? 'success' : p.status === 'draft' ? 'warn' : 'muted') + '">' + esc(p.status) + '</span></td>' +
            '<td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap"><a class="btn btn--ghost btn--icon btn--sm" href="product-edit.html?id=' + p.id + '" aria-label="Edit ' + esc(p.name) + '">' + icon('edit') + '</a>' +
            '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-dup="' + p.id + '" aria-label="Duplicate ' + esc(p.name) + '">' + icon('copy') + '</button>' +
            '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-arch="' + p.id + '" data-archived="' + (p.status === 'archived') + '" aria-label="' + (p.status === 'archived' ? 'Restore ' : 'Archive ') + esc(p.name) + '">' + icon(p.status === 'archived' ? 'refresh' : 'archive') + '</button>' +
            '<a class="btn btn--ghost btn--icon btn--sm" href="../product.html?slug=' + p.slug + '" target="_blank" rel="noopener" aria-label="View ' + esc(p.name) + ' on storefront (opens new tab)">' + icon('external') + '</a></div></td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel__body">' + ui.emptyState({ icon: 'shirt', title: 'No products match', text: 'Try a different filter, or add a product.', actions: '<a class="btn btn--dark btn--sm" href="product-edit.html">Add product</a>' }) + '</div>';
    });
  }
  el.addEventListener('input', ui.debounce(function (e) { if (e.target.id === 'p-q') { f.q = e.target.value.trim(); load(); } }, 250));
  el.addEventListener('change', function (e) {
    var map = { 'p-cat': 'cat', 'p-type': 'type', 'p-status': 'status' };
    if (map[e.target.id] != null) { f[map[e.target.id]] = e.target.value; load(); }
  });
  el.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-dup]'))) MKS.api.catalog.duplicateProduct(t.dataset.dup).then(function (p) { ui.toast('Duplicated as draft: ' + p.name, { type: 'success', action: { label: 'Edit', href: 'product-edit.html?id=' + p.id } }); load(); });
    if ((t = e.target.closest('[data-arch]'))) {
      var restore = t.dataset.archived === 'true';
      ui.confirm({ title: restore ? 'Restore product?' : 'Archive product?', message: restore ? 'It will be visible on the storefront again.' : 'Archived products are hidden from the storefront but kept for past orders.', confirmLabel: restore ? 'Restore' : 'Archive', danger: !restore }).then(function (ok) {
        if (ok) MKS.api.catalog.archiveProduct(t.dataset.arch, !restore).then(function () { ui.toast(restore ? 'Product restored.' : 'Product archived.', { type: 'success' }); load(); });
      });
    }
  });
  load();
});
