/* Admin categories: list, add/edit (modal), reorder, hide, delete (only when empty). */
MKS.admin.page({ key: 'categories', title: 'Categories', crumb: 'Catalogue' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  shell.setActions('<button type="button" class="btn btn--primary btn--sm" data-new>' + icon('plus', 'icon--sm') + 'Add category</button>');
  var ICONS = ['shirt', 'printer', 'layers', 'briefcase', 'tag', 'flag', 'award', 'box', 'palette'];

  function load() {
    Promise.all([MKS.api.catalog.adminProducts()]).then(function (r) {
      var prods = r[0];
      var cats = MKS.api.catalog.categoriesSync();
      el.innerHTML = '<div class="a-head"><p>Categories drive the shop navigation, category pages and footer links.</p></div><div class="panel"><div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Categories</caption><thead><tr><th scope="col">Order</th><th scope="col">Category</th><th scope="col">Type</th><th scope="col" class="num">Products</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' +
        cats.map(function (c, i) {
          var n = prods.filter(function (p) { return p.categoryId === c.id; }).length;
          return '<tr' + (c.status !== 'active' ? ' class="is-muted"' : '') + '><td data-label="Order"><div class="row" style="gap:2px;flex-wrap:nowrap"><button type="button" class="btn btn--ghost btn--icon btn--sm" data-move="' + c.id + '" data-dir="-1" aria-label="Move ' + esc(c.name) + ' up"' + (i === 0 ? ' disabled' : '') + '>' + icon('arrow-up') + '</button><button type="button" class="btn btn--ghost btn--icon btn--sm" data-move="' + c.id + '" data-dir="1" aria-label="Move ' + esc(c.name) + ' down"' + (i === cats.length - 1 ? ' disabled' : '') + '>' + icon('arrow-down') + '</button></div></td>' +
            '<td class="cell-main" data-label="Category"><div class="cell-flex"><span class="thumb">' + MKS.mockup.render({ kind: c.mockup.kind, color: c.mockup.color, graphic: c.mockup.graphic }) + '</span><div><a class="strong" href="#" data-edit="' + c.id + '">' + esc(c.name) + '</a><span class="sub">/' + esc(c.slug) + ' · ' + esc(c.summary) + '</span></div></div></td>' +
            '<td data-label="Type">' + ui.typeBadge(c.purchaseType) + '</td><td class="num" data-label="Products"><a href="products.html">' + n + '</a></td>' +
            '<td data-label="Status"><span class="badge badge--' + (c.status === 'active' ? 'success' : 'muted') + '">' + (c.status === 'active' ? 'Visible' : 'Hidden') + '</span></td>' +
            '<td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap"><button type="button" class="btn btn--ghost btn--icon btn--sm" data-edit="' + c.id + '" aria-label="Edit ' + esc(c.name) + '">' + icon('edit') + '</button><button type="button" class="btn btn--ghost btn--icon btn--sm" data-del="' + c.id + '" aria-label="Delete ' + esc(c.name) + '">' + icon('trash') + '</button><a class="btn btn--ghost btn--icon btn--sm" href="../category.html?slug=' + c.slug + '" target="_blank" rel="noopener" aria-label="View ' + esc(c.name) + ' on storefront">' + icon('external') + '</a></div></td></tr>';
        }).join('') + '</tbody></table></div></div>';
    });
  }

  function edit(cat) {
    var c = cat ? MKS.clone(cat) : { name: '', slug: '', summary: '', intro: '', purchaseType: 'custom', status: 'active', icon: 'tag', mockup: { kind: 'tee', color: 'white', graphic: 'your-design' } };
    ui.modal({
      title: cat ? 'Edit category' : 'Add category', size: 'lg',
      body: '<form id="cat-form" novalidate><div class="field-row"><div class="field"><label class="label" for="cf-name">Name <span class="req">*</span></label><input class="input" id="cf-name" name="name" value="' + esc(c.name) + '"></div><div class="field"><label class="label" for="cf-slug">Slug</label><input class="input" id="cf-slug" name="slug" value="' + esc(c.slug) + '" placeholder="auto from name"></div></div>' +
        '<div class="field"><label class="label" for="cf-sum">Short summary <span class="req">*</span></label><input class="input" id="cf-sum" name="summary" maxlength="140" value="' + esc(c.summary) + '"></div>' +
        '<div class="field"><label class="label" for="cf-intro">Category page introduction</label><textarea class="textarea" id="cf-intro" name="intro">' + esc(c.intro) + '</textarea></div>' +
        '<div class="field-row field-row--3"><div class="field"><label class="label" for="cf-type">Main purchase path</label><select class="select" id="cf-type" name="purchaseType"><option value="custom"' + (c.purchaseType === 'custom' ? ' selected' : '') + '>Custom print</option><option value="standard"' + (c.purchaseType === 'standard' ? ' selected' : '') + '>Ready to buy</option></select></div>' +
        '<div class="field"><label class="label" for="cf-status">Visibility</label><select class="select" id="cf-status" name="status"><option value="active"' + (c.status === 'active' ? ' selected' : '') + '>Visible</option><option value="hidden"' + (c.status !== 'active' ? ' selected' : '') + '>Hidden</option></select></div>' +
        '<div class="field"><label class="label" for="cf-icon">Icon</label><select class="select" id="cf-icon" name="icon">' + ICONS.map(function (i) { return '<option' + (c.icon === i ? ' selected' : '') + '>' + i + '</option>'; }).join('') + '</select></div></div>' +
        '<div class="field"><label class="label" for="cf-mock">Hero mockup</label><select class="select" id="cf-mock" name="mock">' + ['tee', 'hoodie', 'sweatshirt', 'polo', 'sheet', 'banner', 'rollup', 'shield'].map(function (k) { return '<option' + (c.mockup.kind === k ? ' selected' : '') + '>' + k + '</option>'; }).join('') + '</select></div></form>',
      footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Save category', className: 'btn--primary', onClick: function (m, btn) {
        var f = ui.qs('#cat-form', m.el), v = ui.formValues(f);
        var r = MKS.validate.run(v, { name: { label: 'Name', rules: [['required'], ['minLength', 2]] }, summary: { label: 'Summary', rules: [['required']] } });
        if (!r.valid) { ui.showErrors(f, r.errors); return; }
        Object.assign(c, { name: v.name, slug: v.slug ? MKS.fmt.slugify(v.slug) : '', summary: v.summary, intro: v.intro, purchaseType: v.purchaseType, status: v.status, icon: v.icon });
        c.mockup.kind = v.mock;
        ui.busy(btn, true, 'Saving…');
        MKS.api.catalog.saveCategory(c).then(function () { m.close(); ui.toast('Category saved.', { type: 'success' }); load(); })
          .catch(function (err) { ui.busy(btn, false); ui.showErrors(f, { slug: err.message }); });
      } }]
    });
  }

  document.addEventListener('click', function (e) {
    var t;
    if (e.target.closest('[data-new]')) { edit(null); return; }
    if ((t = e.target.closest('[data-edit]'))) { e.preventDefault(); edit(MKS.api.catalog.categoriesSync().filter(function (c) { return c.id === t.dataset.edit; })[0]); return; }
    if ((t = e.target.closest('[data-del]'))) {
      ui.confirm({ title: 'Delete category?', message: 'Only empty categories can be deleted.', confirmLabel: 'Delete', danger: true }).then(function (ok) {
        if (ok) MKS.api.catalog.deleteCategory(t.dataset.del).then(function () { ui.toast('Category deleted.', { type: 'success' }); load(); }).catch(function (err) { ui.toast(err.message, { type: 'error' }); });
      });
      return;
    }
    if ((t = e.target.closest('[data-move]'))) {
      var cats = MKS.api.catalog.categoriesSync();
      var i = cats.findIndex(function (c) { return c.id === t.dataset.move; }), j = i + Number(t.dataset.dir);
      if (j < 0 || j >= cats.length) return;
      var tmp = cats[i]; cats[i] = cats[j]; cats[j] = tmp;
      Promise.all(cats.map(function (c, n) { c.sort = n + 1; return MKS.api.catalog.saveCategory(c); })).then(function () { load(); ui.toast('Order updated.'); });
    }
  });
  load();
});
