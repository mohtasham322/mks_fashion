/* Admin discounts / coupons: list, create, edit, activate/deactivate, delete. Codes work in the storefront cart. */
MKS.admin.page({ key: 'discounts', title: 'Discounts', crumb: 'Marketing' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  shell.setActions('<button type="button" class="btn btn--primary btn--sm" data-new>' + icon('plus', 'icon--sm') + 'New coupon</button>');

  function state(d) {
    if (!d.active) return ['muted', 'Inactive'];
    if (d.expiresAt && new Date(d.expiresAt) < new Date()) return ['danger', 'Expired'];
    if (d.usageLimit && d.usageCount >= d.usageLimit) return ['warn', 'Limit reached'];
    return ['success', 'Active'];
  }
  function load() {
    MKS.api.discounts.list().then(function (list) {
      el.innerHTML = '<div class="a-head"><p>Coupons apply to orderable cart items (not quote items). Try the codes in the storefront cart.</p></div><div class="panel">' + (list.length ? '<div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Coupons</caption><thead><tr><th scope="col">Code</th><th scope="col">Discount</th><th scope="col">Minimum</th><th scope="col">Usage</th><th scope="col">Expires</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' +
        list.map(function (d) {
          var s = state(d);
          return '<tr><td class="cell-main" data-label="Code"><span class="kbd">' + esc(d.code) + '</span><span class="sub">' + esc(d.description || '') + '</span></td>' +
            '<td data-label="Discount"><strong>' + (d.type === 'percent' ? d.value + '%' : fmt.money(d.value)) + '</strong></td><td data-label="Minimum">' + (d.minSubtotal ? fmt.money(d.minSubtotal) : '—') + '</td>' +
            '<td data-label="Usage">' + (d.usageCount || 0) + (d.usageLimit ? ' / ' + d.usageLimit : '') + '</td><td data-label="Expires">' + (d.expiresAt ? fmt.date(d.expiresAt) : 'Never') + '</td>' +
            '<td data-label="Status"><span class="badge badge--' + s[0] + '">' + s[1] + '</span></td>' +
            '<td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap"><button type="button" class="btn btn--ghost btn--sm" data-toggle="' + d.id + '">' + (d.active ? 'Deactivate' : 'Activate') + '</button><button type="button" class="btn btn--ghost btn--icon btn--sm" data-edit="' + d.id + '" aria-label="Edit ' + esc(d.code) + '">' + icon('edit') + '</button><button type="button" class="btn btn--ghost btn--icon btn--sm" data-del="' + d.id + '" aria-label="Delete ' + esc(d.code) + '">' + icon('trash') + '</button></div></td></tr>';
        }).join('') + '</tbody></table></div>' : '<div class="panel__body">' + ui.emptyState({ icon: 'percent', title: 'No coupons yet', actions: '<button type="button" class="btn btn--dark btn--sm" data-new>Create a coupon</button>' }) + '</div>') + '</div>';
      el._list = list;
    });
  }
  function edit(d) {
    d = d ? MKS.clone(d) : { code: '', description: '', type: 'percent', value: 10, minSubtotal: 0, active: true, expiresAt: MKS.fmt.isoDay(new Date(Date.now() + 30 * 86400000)), usageLimit: null };
    ui.modal({
      title: d.id ? 'Edit coupon' : 'New coupon',
      body: '<form id="d-form" novalidate><div class="field-row"><div class="field"><label class="label" for="d-code">Code <span class="req">*</span></label><input class="input" id="d-code" name="code" value="' + esc(d.code) + '" style="text-transform:uppercase" autocomplete="off"></div><div class="field"><label class="label" for="d-type">Type</label><select class="select" id="d-type" name="type"><option value="percent"' + (d.type === 'percent' ? ' selected' : '') + '>Percentage</option><option value="fixed"' + (d.type === 'fixed' ? ' selected' : '') + '>Fixed amount</option></select></div></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="d-val">Value <span class="req">*</span></label><input class="input" id="d-val" name="value" type="number" min="1" value="' + d.value + '"></div><div class="field"><label class="label" for="d-min">Minimum subtotal</label><input class="input" id="d-min" name="minSubtotal" type="number" min="0" value="' + (d.minSubtotal || 0) + '"></div></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="d-exp">Expires</label><input class="input" id="d-exp" name="expiresAt" type="date" value="' + esc((d.expiresAt || '').slice(0, 10)) + '"></div><div class="field"><label class="label" for="d-lim">Usage limit <span class="opt">optional</span></label><input class="input" id="d-lim" name="usageLimit" type="number" min="1" value="' + (d.usageLimit || '') + '"></div></div>' +
        '<div class="field"><label class="label" for="d-desc">Internal description</label><input class="input" id="d-desc" name="description" value="' + esc(d.description || '') + '"></div><label class="check mt-2"><input type="checkbox" name="active"' + (d.active ? ' checked' : '') + '><span>Active</span></label></form>',
      footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Save coupon', className: 'btn--primary', onClick: function (m, btn) {
        var f = ui.qs('#d-form', m.el), v = ui.formValues(f);
        Object.assign(d, { code: v.code, type: v.type, value: v.value, minSubtotal: v.minSubtotal, expiresAt: v.expiresAt || null, usageLimit: v.usageLimit ? Number(v.usageLimit) : null, description: v.description, active: v.active });
        ui.busy(btn, true, 'Saving…');
        MKS.api.discounts.save(d).then(function () { m.close(); ui.toast('Coupon saved.', { type: 'success' }); load(); })
          .catch(function (err) { ui.busy(btn, false); ui.showErrors(f, { code: err.message }); });
      } }]
    });
  }
  document.addEventListener('click', function (e) {
    var t, list = el._list || [];
    if (e.target.closest('[data-new]')) { edit(null); return; }
    if ((t = e.target.closest('[data-edit]'))) { edit(list.filter(function (d) { return d.id === t.dataset.edit; })[0]); return; }
    if ((t = e.target.closest('[data-toggle]'))) { var d = MKS.clone(list.filter(function (x) { return x.id === t.dataset.toggle; })[0]); d.active = !d.active; MKS.api.discounts.save(d).then(function () { ui.toast(d.code + (d.active ? ' activated.' : ' deactivated.'), { type: 'success' }); load(); }); return; }
    if ((t = e.target.closest('[data-del]'))) ui.confirm({ title: 'Delete coupon?', message: 'Customers will no longer be able to use it.', confirmLabel: 'Delete', danger: true }).then(function (ok) { if (ok) MKS.api.discounts.remove(t.dataset.del).then(function () { ui.toast('Coupon deleted.'); load(); }); });
  });
  load();
});
