/* Admin settings: store details, contact placeholders, order rules, payment toggles, staff & roles, demo reset. */
MKS.admin.page({ key: 'settings', title: 'Settings & staff', crumb: 'Store' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var ROLES = MKS.data.roles, PERMS = MKS.data.permissions;

  function render() {
    Promise.all([MKS.api.settings.get(), MKS.api.staff.list()]).then(function (r) {
      var s = r[0], staff = r[1];
      el.innerHTML = '<nav class="tabs" aria-label="Settings sections"><a class="tab is-active" href="#store">Store</a><a class="tab" href="#staff">Staff &amp; roles</a><a class="tab" href="#demo">Demo data</a></nav>' +
        '<form id="set-form" novalidate><section class="panel" id="store"><div class="panel__head"><h2>Store details</h2></div><div class="panel__body">' +
        '<div class="field-row"><div class="field"><label class="label" for="s-name">Store name</label><input class="input" id="s-name" name="storeName" value="' + esc(s.storeName) + '"></div><div class="field"><label class="label" for="s-domain">Domain</label><input class="input" id="s-domain" name="domain" value="' + esc(s.domain) + '"></div></div>' +
        '<div class="field-row field-row--3"><div class="field"><label class="label" for="s-cur">Currency code</label><input class="input" id="s-cur" name="currencyCode" value="' + esc(s.currencyCode) + '" maxlength="3"></div><div class="field"><label class="label" for="s-sym">Currency symbol</label><input class="input" id="s-sym" name="currencySymbol" value="' + esc(s.currencySymbol) + '" maxlength="4"></div><div class="field"><label class="label" for="s-low">Low stock threshold</label><input class="input" id="s-low" name="lowStockThreshold" type="number" min="0" value="' + s.lowStockThreshold + '"></div></div>' +
        '<h3 class="h4 mt-3">Contact details <span class="badge badge--placeholder">Shown in footer &amp; contact page</span></h3><p class="help">Left empty on purpose — add the real details here. Empty fields show “to be added” placeholders on the storefront.</p>' +
        '<div class="field-row"><div class="field"><label class="label" for="s-phone">Phone</label><input class="input" id="s-phone" name="phone" type="tel" value="' + esc(s.contact.phone) + '"></div><div class="field"><label class="label" for="s-wa">WhatsApp</label><input class="input" id="s-wa" name="whatsapp" type="tel" value="' + esc(s.contact.whatsapp) + '"></div></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="s-email">Email</label><input class="input" id="s-email" name="email" type="email" value="' + esc(s.contact.email) + '"></div><div class="field"><label class="label" for="s-hours">Opening hours</label><input class="input" id="s-hours" name="hours" value="' + esc(s.contact.hours) + '"></div></div>' +
        '<div class="field"><label class="label" for="s-addr">Studio address</label><input class="input" id="s-addr" name="address" value="' + esc(s.contact.address) + '"></div>' +
        '<h3 class="h4 mt-3">Orders &amp; quotes</h3><div class="field-row field-row--3"><div class="field"><label class="label" for="s-op">Order number prefix</label><input class="input" id="s-op" name="orderPrefix" value="' + esc(s.orderPrefix) + '"></div><div class="field"><label class="label" for="s-qp">Quote number prefix</label><input class="input" id="s-qp" name="quotePrefix" value="' + esc(s.quotePrefix) + '"></div><div class="field"><label class="label" for="s-qv">Quote valid for (days)</label><input class="input" id="s-qv" name="quoteValidityDays" type="number" min="1" value="' + s.quoteValidityDays + '"></div></div>' +
        '<label class="check mt-2"><input type="checkbox" name="requireArtworkApproval"' + (s.requireArtworkApproval ? ' checked' : '') + '><span>Require artwork approval before production</span></label>' +
        '<h3 class="h4 mt-3">Payment methods shown at checkout <span class="demo-tag">Visual only</span></h3><div class="row"><label class="check"><input type="checkbox" name="pay_cod"' + (s.payments.cod ? ' checked' : '') + '><span>Cash on delivery</span></label><label class="check"><input type="checkbox" name="pay_transfer"' + (s.payments.transfer ? ' checked' : '') + '><span>Bank transfer</span></label><label class="check"><input type="checkbox" name="pay_card" disabled><span>Card (needs payment gateway — Laravel phase)</span></label></div>' +
        '<h3 class="h4 mt-3">Staff notifications <span class="demo-tag">Demo — no emails</span></h3><div class="row"><label class="check"><input type="checkbox" name="n_order"' + (s.notifications.newOrder ? ' checked' : '') + '><span>New order</span></label><label class="check"><input type="checkbox" name="n_quote"' + (s.notifications.newQuote ? ' checked' : '') + '><span>New quote</span></label><label class="check"><input type="checkbox" name="n_art"' + (s.notifications.artworkChange ? ' checked' : '') + '><span>Artwork approved / changes requested</span></label></div>' +
        '<button class="btn btn--primary mt-3" type="submit">' + icon('save', 'icon--sm') + 'Save settings</button></div></section></form>' +
        '<section class="panel" id="staff"><div class="panel__head"><h2>Staff</h2><button type="button" class="btn btn--dark btn--sm" data-invite>' + icon('plus', 'icon--sm') + 'Invite staff <span class="demo-tag">Demo</span></button></div><div class="table-wrap"><table class="table a-table a-table--stack"><caption class="sr-only">Staff</caption><thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last active</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' +
        staff.map(function (m) {
          return '<tr><td class="cell-main" data-label="Name"><div class="cell-flex"><span class="avatar avatar--sm">' + esc(fmt.initials(m.name)) + '</span><div><strong>' + esc(m.name) + '</strong><span class="sub">' + esc(m.email) + '</span></div></div></td>' +
            '<td data-label="Role"><label class="sr-only" for="role-' + m.id + '">Role for ' + esc(m.name) + '</label><select class="select select--sm" id="role-' + m.id + '" data-role="' + m.id + '">' + Object.keys(ROLES).map(function (k) { return '<option value="' + k + '"' + (m.role === k ? ' selected' : '') + '>' + ROLES[k].label + '</option>'; }).join('') + '</select></td>' +
            '<td data-label="Status"><span class="badge badge--' + (m.status === 'active' ? 'success' : 'warn') + '">' + esc(m.status) + '</span></td><td data-label="Last active">' + (m.lastActive ? fmt.relative(m.lastActive) : '—') + '</td>' +
            '<td data-label="Actions"><button type="button" class="btn btn--ghost btn--icon btn--sm" data-remove="' + m.id + '" aria-label="Remove ' + esc(m.name) + '">' + icon('trash') + '</button></td></tr>';
        }).join('') + '</tbody></table></div>' +
        '<div class="panel__body"><h3 class="h4">Role permissions</h3><p class="help">Reference matrix for the Laravel phase (policies/gates). Not enforced in this prototype.</p><div class="table-wrap"><table class="table table--compact matrix"><caption class="sr-only">Permissions by role</caption><thead><tr><th scope="col">Permission</th>' + Object.keys(ROLES).map(function (k) { return '<th scope="col">' + ROLES[k].label + '</th>'; }).join('') + '</tr></thead><tbody>' +
        PERMS.map(function (p) { return '<tr><td>' + esc(p.label) + '</td>' + Object.keys(ROLES).map(function (k) { var y = p.roles.indexOf(k) > -1; return '<td class="' + (y ? 'yes' : 'no') + '">' + (y ? icon('check') + '<span class="sr-only">Yes</span>' : '—<span class="sr-only">No</span>') + '</td>'; }).join('') + '</tr>'; }).join('') +
        '</tbody></table></div><ul class="small muted mt-2">' + Object.keys(ROLES).map(function (k) { return '<li><strong>' + ROLES[k].label + ':</strong> ' + esc(ROLES[k].description) + '</li>'; }).join('') + '</ul></div></section>' +
        '<section class="panel" id="demo"><div class="panel__head"><h2>Demo data</h2></div><div class="panel__body"><p>Restore every product, price, order, quote, artwork record, coupon and setting to the original sample data, and clear carts and saved designs in this browser.</p><button type="button" class="btn btn--danger" data-reset-demo>' + icon('refresh', 'icon--sm') + 'Reset demo data</button></div></section>';
    });
  }

  el.addEventListener('submit', function (e) {
    if (e.target.id !== 'set-form') return;
    e.preventDefault();
    var v = ui.formValues(e.target);
    var r = MKS.validate.run(v, { storeName: { label: 'Store name', rules: [['required']] }, currencySymbol: { label: 'Currency symbol', rules: [['required']] }, email: { label: 'Email', rules: [['email']] }, phone: { label: 'Phone', rules: [['phone']] }, whatsapp: { label: 'WhatsApp', rules: [['phone']] }, lowStockThreshold: { label: 'Low stock threshold', rules: [['required'], ['min', 0]] } });
    if (!r.valid) { ui.showErrors(e.target, r.errors); return; }
    MKS.api.settings.get().then(function (s) {
      Object.assign(s, { storeName: v.storeName, domain: v.domain, currencyCode: v.currencyCode.toUpperCase(), currencySymbol: v.currencySymbol, lowStockThreshold: Number(v.lowStockThreshold), orderPrefix: v.orderPrefix, quotePrefix: v.quotePrefix, quoteValidityDays: Number(v.quoteValidityDays), requireArtworkApproval: v.requireArtworkApproval });
      s.contact = { phone: v.phone, whatsapp: v.whatsapp, email: v.email, hours: v.hours, address: v.address };
      s.payments = { cod: v.pay_cod, transfer: v.pay_transfer, card: false };
      s.notifications = { newOrder: v.n_order, newQuote: v.n_quote, artworkChange: v.n_art };
      if (!s.payments.cod && !s.payments.transfer) { ui.toast('Keep at least one payment method enabled.', { type: 'error' }); return; }
      return MKS.api.settings.save(s).then(function () { ui.toast('Settings saved.', { type: 'success' }); render(); });
    });
  });
  el.addEventListener('change', function (e) {
    var id = e.target.dataset.role;
    if (!id) return;
    MKS.api.staff.list().then(function (list) {
      var m = list.filter(function (x) { return x.id === id; })[0];
      var owners = list.filter(function (x) { return x.role === 'owner'; });
      if (m.role === 'owner' && e.target.value !== 'owner' && owners.length <= 1) { ui.toast('The store needs at least one owner.', { type: 'error' }); render(); return; }
      m.role = e.target.value;
      MKS.api.staff.save(m).then(function () { ui.toast(m.name + ' is now ' + ROLES[m.role].label + ' (demo — not enforced).', { type: 'success' }); });
    });
  });
  el.addEventListener('click', function (e) {
    var t;
    if (e.target.closest('[data-invite]')) {
      ui.modal({
        title: 'Invite staff member', body: '<form id="inv-form" novalidate><div class="field"><label class="label" for="i-name">Name <span class="req">*</span></label><input class="input" id="i-name" name="name"></div><div class="field"><label class="label" for="i-email">Email <span class="req">*</span></label><input class="input" id="i-email" name="email" type="email"></div><div class="field"><label class="label" for="i-role">Role</label><select class="select" id="i-role" name="role">' + Object.keys(ROLES).map(function (k) { return '<option value="' + k + '"' + (k === 'support' ? ' selected' : '') + '>' + ROLES[k].label + '</option>'; }).join('') + '</select></div><p class="help mt-1">Demo: no invitation email is sent.</p></form>',
        footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Send invite', className: 'btn--primary', onClick: function (m) {
          var f = ui.qs('#inv-form', m.el), v = ui.formValues(f);
          var r = MKS.validate.run(v, { name: { label: 'Name', rules: [['required']] }, email: { label: 'Email', rules: [['required'], ['email']] } });
          if (!r.valid) { ui.showErrors(f, r.errors); return; }
          MKS.api.staff.save({ name: v.name, email: v.email, role: v.role }).then(function () { m.close(); ui.toast('Invitation recorded (demo — no email).', { type: 'success' }); render(); });
        } }]
      });
      return;
    }
    if ((t = e.target.closest('[data-remove]'))) {
      ui.confirm({ title: 'Remove staff member?', message: 'They will lose access to the admin.', confirmLabel: 'Remove', danger: true }).then(function (ok) {
        if (ok) MKS.api.staff.remove(t.dataset.remove).then(function () { ui.toast('Staff member removed.'); render(); }).catch(function (err) { ui.toast(err.message, { type: 'error' }); });
      });
      return;
    }
    if (e.target.closest('[data-reset-demo]')) {
      ui.confirm({ title: 'Reset all demo data?', message: 'All changes made in this browser — storefront and admin — will be lost.', confirmLabel: 'Reset demo data', danger: true }).then(function (ok) {
        if (!ok) return;
        var user = MKS.api.admin.user();
        MKS.api.demo.reset().then(function () { MKS.api.admin.signIn(user || 'owner@example.com', 'demo').then(function () { ui.toast('Demo data reset.', { type: 'success' }); setTimeout(function () { location.reload(); }, 500); }); });
      });
    }
  });
  render();
});
