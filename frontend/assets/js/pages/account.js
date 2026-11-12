/* Customer account prototype. Hash routes:
 * #overview · #orders · #order/{id} · #quotes · #quote/{id} · #designs · #artwork · #profile
 * Laravel: AccountController + resources/views/account/*.blade.php behind `auth` middleware.
 */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url;
  var root = ui.qs('#account-root');
  var S = MKS.data.statuses;

  var NAV = [['overview', 'Overview', 'home'], ['orders', 'Orders', 'box'], ['quotes', 'Quotes', 'clipboard'], ['designs', 'Saved designs', 'save'], ['artwork', 'Artwork proofs', 'image'], ['profile', 'Profile', 'user']];

  function route() {
    var h = (location.hash || '#overview').slice(1).split('/');
    return { name: h[0] || 'overview', id: h[1] || null };
  }

  function thumb(m, extra) {
    if (!m) return '';
    return MKS.mockup.render(Object.assign({ kind: m.kind || 'tee', color: m.color || 'white', graphic: m.art ? null : m.graphic, art: m.art }, extra || {}));
  }

  /* ---------- signed-out state ---------- */
  function signIn() {
    root.innerHTML = '<div class="section" style="padding-top:16px"><div class="grid-2" style="align-items:start">' +
      '<div class="card card--pad-lg"><h1 class="h2" style="font-size:1.8rem">Sign in</h1>' +
      '<div class="proto-note mb-3">' + icon('lock') + '<span><strong>Prototype sign-in.</strong> This is not real authentication — any email and password opens the demo customer account. Real login will be added with Laravel.</span></div>' +
      '<form id="signin-form" novalidate><div class="field"><label class="label" for="si-email">Email</label><input class="input" id="si-email" name="email" type="email" autocomplete="username" value="sana.demo@example.com"></div>' +
      '<div class="field"><label class="label" for="si-pass">Password</label><input class="input" id="si-pass" name="password" type="password" autocomplete="current-password" value="demo-password"></div>' +
      '<button class="btn btn--dark btn--block mt-3" type="submit">Sign in to demo account</button></form>' +
      '<p class="small mt-2 mb-0"><a href="#" data-forgot>Forgot password?</a></p></div>' +
      '<div class="card card--pad-lg"><h2>New to MKS Fashion?</h2><p class="muted">An account lets you save designs, track orders, approve artwork proofs and reorder in a click.</p>' +
      '<ul class="info-list mb-3"><li>' + icon('save') + 'Save designs and come back later</li><li>' + icon('eye') + 'Approve proofs before printing</li><li>' + icon('repeat') + 'Reorder previous jobs</li></ul>' +
      '<button type="button" class="btn btn--outline" data-register>Create an account (demo)</button><p class="help mt-2">You can also check out as a guest.</p></div></div></div>';
    ui.qs('#signin-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var v = ui.formValues(e.target);
      var r = MKS.validate.run(v, { email: { label: 'Email', rules: [['required'], ['email']] }, password: { label: 'Password', rules: [['required']] } });
      if (!r.valid) { ui.showErrors(e.target, r.errors); return; }
      var btn = e.target.querySelector('button');
      ui.busy(btn, true, 'Signing in…');
      MKS.api.customers.signIn().then(function () { ui.toast('Signed in to the demo account.', { type: 'success' }); render(); });
    });
    root.addEventListener('click', function h(e) {
      if (e.target.closest('[data-forgot]')) { e.preventDefault(); ui.toast('Password reset is not part of this prototype.'); }
      if (e.target.closest('[data-register]')) { MKS.api.customers.signIn().then(function () { ui.toast('Demo account opened — registration will be built in Laravel.', { type: 'success' }); render(); }); root.removeEventListener('click', h); }
    });
  }

  /* ---------- shell ---------- */
  function shell(customer, active, content) {
    return '<div class="account"><nav class="account-nav" aria-label="Account"><div class="account-nav__user"><span class="avatar">' + esc(fmt.initials(customer.name)) + '</span><div><strong>' + esc(customer.name) + '</strong><br><span class="small muted">Demo customer</span></div></div><ul>' +
      NAV.map(function (n) { return '<li><a href="#' + n[0] + '"' + (active === n[0] ? ' aria-current="page"' : '') + '>' + icon(n[2]) + n[1] + '</a></li>'; }).join('') +
      '<li><a href="#" data-signout>' + icon('logout') + 'Sign out</a></li></ul></nav><section id="acc-main" tabindex="-1" aria-live="polite">' + content + '</section></div>';
  }

  function orderRow(o) {
    var first = o.items[0];
    return '<div class="list-row"><span class="list-row__thumb">' + thumb(first && first.mockup) + '</span><div class="list-row__main"><div class="list-row__title">' + esc(o.number) + '</div>' +
      '<div class="small muted">' + fmt.date(o.createdAt) + ' · ' + fmt.plural(o.itemCount, 'item') + ' · ' + fmt.money(o.totals.total) + '</div>' +
      '<div class="row mt-1" style="gap:6px">' + ui.statusBadge('order', o.status) + ui.statusBadge('artworkSummary', o.artworkStatus) + ui.statusBadge('payment', o.paymentStatus) + '</div></div>' +
      '<div class="row" style="gap:8px"><a class="btn btn--outline btn--sm" href="#order/' + o.id + '">View order</a>' + (o.status === 'delivered' || o.status === 'shipped' ? '<button type="button" class="btn btn--ghost btn--sm" data-reorder="' + o.id + '">' + icon('repeat', 'icon--sm') + 'Reorder</button>' : '') + '</div></div>';
  }

  /* ---------- views ---------- */
  var views = {
    overview: function (c) {
      return Promise.all([MKS.api.orders.list({ mine: true }), MKS.api.quotes.list({ mine: true }), MKS.api.designs.list(), MKS.api.artwork.list({ mine: true })]).then(function (r) {
        var orders = r[0], quotes = r[1], designs = r[2], art = r[3];
        var proofs = art.filter(function (a) { return a.status === 'proof_sent'; });
        var open = orders.filter(function (o) { return ['delivered', 'cancelled'].indexOf(o.status) === -1; });
        return '<h1 class="h2" style="font-size:1.8rem">Hello, ' + esc(c.name.split(' ')[0]) + '</h1><p class="muted">Track orders, approve proofs and manage your designs.</p>' +
          '<div class="stat-row mb-3"><a class="stat card-link" href="#orders"><div class="stat__label">' + icon('box', 'icon--sm') + 'Open orders</div><div class="stat__value">' + open.length + '</div><div class="stat__sub">' + orders.length + ' total</div></a>' +
          '<a class="stat card-link" href="#artwork"><div class="stat__label">' + icon('eye', 'icon--sm') + 'Proofs to review</div><div class="stat__value">' + proofs.length + '</div><div class="stat__sub">Awaiting your approval</div></a>' +
          '<a class="stat card-link" href="#quotes"><div class="stat__label">' + icon('clipboard', 'icon--sm') + 'Quotes</div><div class="stat__value">' + quotes.length + '</div><div class="stat__sub">' + quotes.filter(function (q) { return q.status === 'quoted'; }).length + ' ready to review</div></a>' +
          '<a class="stat card-link" href="#designs"><div class="stat__label">' + icon('save', 'icon--sm') + 'Saved designs</div><div class="stat__value">' + designs.length + '</div><div class="stat__sub">In this browser</div></a></div>' +
          (proofs.length ? '<div class="alert alert--warn mb-3">' + icon('eye') + '<div><strong>' + fmt.plural(proofs.length, 'proof') + ' waiting for you.</strong> Printing starts after you approve. ' + proofs.map(function (a) { return '<a href="#order/' + a.orderId + '">' + esc(a.orderNumber) + ' — ' + esc(a.fileName || 'artwork') + '</a>'; }).join(', ') + '</div></div>' : '') +
          (quotes.some(function (q) { return q.status === 'quoted'; }) ? '<div class="alert alert--info mb-3">' + icon('clipboard') + '<div><strong>You have a quote ready.</strong> ' + quotes.filter(function (q) { return q.status === 'quoted'; }).map(function (q) { return '<a href="#quote/' + q.id + '">' + esc(q.number) + '</a>'; }).join(', ') + '</div></div>' : '') +
          '<div class="row row--between mt-3 mb-2"><h2 class="h4 mb-0">Recent orders</h2><a class="arrow-link small" href="#orders">All orders ' + icon('arrow-right', 'icon--sm') + '</a></div>' +
          (orders.length ? orders.slice(0, 3).map(orderRow).join('') : ui.emptyState({ icon: 'box', title: 'No orders yet', text: 'When you place an order it will appear here.', actions: '<a class="btn btn--primary" href="' + U('customize.html') + '">Start designing</a>' }));
      });
    },
    orders: function () {
      return MKS.api.orders.list({ mine: true }).then(function (orders) {
        return '<h1 class="h2" style="font-size:1.8rem">Orders</h1>' + (orders.length ? orders.map(orderRow).join('') :
          ui.emptyState({ icon: 'box', title: 'No orders yet', text: 'Your orders will appear here after checkout.', actions: '<a class="btn btn--primary" href="' + U('shop.html') + '">Shop now</a>' }));
      });
    },
    order: function (c, id) {
      return MKS.api.orders.get(id).then(function (o) {
        if (o.customerId !== c.id) throw new Error('This order belongs to a different customer.');
        var flow = S.orderFlow;
        var cur = flow.indexOf(o.status);
        var timeline = o.status === 'cancelled'
          ? '<ol class="timeline"><li class="is-current"><strong>Cancelled</strong><span class="muted">' + esc((o.history.slice(-1)[0] || {}).note || '') + '</span></li></ol>'
          : '<ol class="timeline">' + flow.map(function (s, i) {
            var h = o.history.filter(function (x) { return x.status === s; }).slice(-1)[0];
            var cls = i < cur ? 'is-done' : (i === cur ? 'is-current' : '');
            return '<li class="' + cls + '"' + (i === cur ? ' aria-current="step"' : '') + '><strong>' + esc(S.order[s].label) + '</strong>' + (h ? '<time datetime="' + h.at + '">' + fmt.date(h.at, true) + '</time>' : '<span class="muted">' + (i > cur ? 'Upcoming' : '') + '</span>') + '</li>';
          }).join('') + '</ol>';
        var items = o.items.map(function (i) {
          var arts = o.artwork.filter(function (a) { return a.itemId === i.id; });
          return '<div class="card card--flat mt-2"><div class="row" style="flex-wrap:nowrap;align-items:flex-start"><span class="list-row__thumb">' + thumb(i.mockup) + '</span><div style="flex:1;min-width:0"><div class="row row--between"><strong class="list-row__title">' + esc(i.name) + '</strong><strong>' + fmt.money(i.lineTotal) + '</strong></div>' +
            '<p class="small muted mb-0">' + esc(ui.lineSummary(i)) + (i.sizes ? ' · ' + esc(ui.sizesText(i.sizes)) : '') + ' · ' + esc(ui.qtyText(i)) + '</p>' + (i.fromQuote ? '<p class="small mb-0">From quote ' + esc(i.fromQuote) + '</p>' : '') + '</div></div>' +
            '<details class="mt-1"><summary class="small">Specifications</summary>' + ui.specTable(i) + '</details>' + arts.map(proofCard).join('') + '</div>';
        }).join('');
        var ship = MKS.api.pricing.rulesSync().shippingMethods.filter(function (m) { return m.id === o.shippingMethod; })[0];
        return '<p class="mb-1"><a class="arrow-link small" href="#orders">' + icon('arrow-left', 'icon--sm') + ' All orders</a></p>' +
          '<div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Order ' + esc(o.number) + '</h1></div><dl class="status-trio"><div><dt>Production</dt><dd>' + ui.statusBadge('order', o.status) + '</dd></div><div><dt>Artwork approval</dt><dd>' + ui.statusBadge('artworkSummary', o.artworkStatus) + '</dd></div><div><dt>Payment</dt><dd>' + ui.statusBadge('payment', o.paymentStatus) + '</dd></div></dl>' +
          '<p class="muted">Placed ' + fmt.date(o.createdAt, true) + (o.prototype ? ' · <span class="badge badge--placeholder">Prototype order — no payment taken</span>' : '') + '</p>' +
          '<div class="grid-2 mt-2" style="align-items:start"><div class="card"><h2 class="card__title">Progress</h2>' + timeline + '<p class="small muted mb-0">' + esc(S.order[o.status].customer) + '</p></div>' +
          '<div class="card"><h2 class="card__title">Summary</h2><div class="summary-line"><span>Subtotal</span><span>' + fmt.money(o.totals.subtotal) + '</span></div>' + (o.totals.discount ? '<div class="summary-line summary-line--discount"><span>Discount' + (o.couponCode ? ' (' + esc(o.couponCode) + ')' : '') + '</span><span>− ' + fmt.money(o.totals.discount) + '</span></div>' : '') +
          '<div class="summary-line"><span>' + esc(ship ? ship.label : 'Delivery') + '</span><span>' + fmt.money(o.totals.shipping) + '</span></div><div class="summary-total"><span>Total</span><strong>' + fmt.money(o.totals.total) + '</strong></div>' +
          '<p class="small mt-2 mb-0"><strong>Payment:</strong> ' + esc(o.paymentMethod === 'cod' ? 'Cash on delivery' : 'Bank transfer') + '<br>' + (o.shipping ? '<strong>Ship to:</strong> ' + esc(o.shipping.address + ', ' + o.shipping.city) : '') + '</p>' +
          '<div class="row mt-2"><button type="button" class="btn btn--dark btn--sm" data-reorder="' + o.id + '">' + icon('repeat', 'icon--sm') + 'Reorder</button><a class="btn btn--ghost btn--sm" href="' + U('contact.html?order=' + o.number) + '">Get help</a></div></div></div>' +
          '<h2 class="h4 mt-4">Items &amp; artwork</h2>' + items +
          (o.customerNote ? '<div class="card card--flat mt-2"><h3 class="h4">Your note</h3><p class="mb-0">' + esc(o.customerNote) + '</p></div>' : '');
      });
    },
    quotes: function () {
      return MKS.api.quotes.list({ mine: true }).then(function (list) {
        return '<div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Quotes</h1><a class="btn btn--dark btn--sm" href="' + U('bulk-order.html') + '">New quote request</a></div><div class="mt-3"></div>' +
          (list.length ? list.map(function (q) {
            return '<div class="list-row"><span class="list-row__thumb">' + thumb(q.items[0] && q.items[0].mockup) + '</span><div class="list-row__main"><div class="list-row__title">' + esc(q.number) + '</div><div class="small muted">' + fmt.date(q.createdAt) + ' · ' + esc(q.items.map(function (i) { return i.name; }).join(', ')) + ' · ' + fmt.plural(q.totalQty, 'piece') + '</div><div class="mt-1">' + ui.statusBadge('quote', q.status) + '</div></div>' +
              '<a class="btn btn--outline btn--sm" href="#quote/' + q.id + '">View</a></div>';
          }).join('') : ui.emptyState({ icon: 'clipboard', title: 'No quote requests', text: 'Request a quote for bulk orders or anything not listed.', actions: '<a class="btn btn--primary" href="' + U('bulk-order.html') + '">Request a quote</a>' }));
      });
    },
    quote: function (c, id) {
      return MKS.api.quotes.get(id).then(function (q) {
        if (q.customerId !== c.id) throw new Error('This quote belongs to a different customer.');
        var d = q.draft;
        var offer = q.status === 'quoted' || q.status === 'accepted' || q.status === 'converted'
          ? '<div class="card mt-3"><h2 class="card__title">Your quote <span class="badge badge--placeholder">Sample pricing</span></h2>' + (d.message ? '<p>' + esc(d.message) + '</p>' : '') +
            '<div class="table-wrap"><table class="table"><caption class="sr-only">Quote lines</caption><thead><tr><th scope="col">Description</th><th class="num" scope="col">Qty</th><th class="num" scope="col">Unit</th><th class="num" scope="col">Total</th></tr></thead><tbody>' +
            d.lines.map(function (l) { return '<tr><td>' + esc(l.label) + '</td><td class="num">' + l.qty + (l.unitLabel ? ' ' + esc(l.unitLabel) : '') + '</td><td class="num">' + fmt.money(l.unit) + '</td><td class="num">' + fmt.money(l.qty * l.unit) + '</td></tr>'; }).join('') + '</tbody></table></div>' +
            (d.discount ? '<div class="summary-line summary-line--discount"><span>Discount</span><span>− ' + fmt.money(d.discount) + '</span></div>' : '') + (d.shipping ? '<div class="summary-line"><span>Delivery</span><span>' + fmt.money(d.shipping) + '</span></div>' : '') +
            '<div class="summary-total"><span>Quote total</span><strong>' + fmt.money(q.draftTotal) + '</strong></div><p class="help">Valid for ' + (d.validDays || 14) + ' days from sending.</p>' +
            (q.status === 'quoted' ? '<div class="row mt-2"><button type="button" class="btn btn--primary" data-quote-accept="' + q.id + '">Accept quote <span class="demo-tag">Demo</span></button><button type="button" class="btn btn--ghost" data-quote-decline="' + q.id + '">Decline</button></div>' : '') +
            (q.status === 'accepted' ? '<div class="alert alert--success mt-2">' + icon('check-circle') + '<span>You accepted this quote. Add it to your cart to check out (no payment in this prototype), or wait for the team to convert it.</span></div><p class="mt-2"><button type="button" class="btn btn--primary" data-quote-cart="' + q.id + '">' + icon('cart') + 'Add quoted job to cart</button></p>' : '') +
            (q.orderId ? '<p class="mt-2"><a class="btn btn--dark btn--sm" href="#order/' + q.orderId + '">View order</a></p>' : '') + '</div>'
          : '<div class="alert alert--info mt-3">' + icon('clock') + '<span>' + (q.status === 'rejected' ? 'This quote was declined. ' + esc((q.history.slice(-1)[0] || {}).note || '') : 'We’re preparing your quote. You’ll see pricing here when it’s ready.') + '</span></div>';
        return '<p class="mb-1"><a class="arrow-link small" href="#quotes">' + icon('arrow-left', 'icon--sm') + ' All quotes</a></p>' +
          '<div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Quote ' + esc(q.number) + '</h1><span class="row" style="gap:6px">' + (q.layoutReview ? '<span class="badge badge--quote">' + icon('clipboard') + 'Layout review</span>' : '') + ui.statusBadge('quote', q.status) + '</span></div>' +
          '<p class="muted">Requested ' + fmt.date(q.createdAt) + (q.deadline ? ' · needed by ' + fmt.date(q.deadline) : '') + '</p>' +
          '<div class="card"><h2 class="card__title">Requested items</h2>' + q.items.map(function (i) {
            return '<div class="list-row"><span class="list-row__thumb">' + thumb(i.mockup) + '</span><div class="list-row__main"><div class="list-row__title">' + esc(i.name) + '</div><div class="small muted">' + ui.orderTypeBadge(i) + '</div><details class="mt-1"><summary class="small">Specifications</summary>' + ui.specTable(i) + '</details></div><strong>' + esc(i.unit === 'm' && !i.qty ? 'Length TBC' : ui.qtyText(i)) + '</strong></div>';
          }).join('') + (q.artwork.length ? '<p class="small mt-2 mb-0">' + icon('image', 'icon--sm') + ' Files: ' + q.artwork.map(function (a) { return esc(a.fileName); }).join(', ') + '</p>' : '') + (q.instructions ? '<p class="small mt-1 mb-0">Instructions: ' + esc(q.instructions) + '</p>' : '') + '</div>' + offer;
      });
    },
    designs: function () {
      return MKS.api.designs.list().then(function (list) {
        return '<div class="row row--between"><h1 class="h2 mb-0" style="font-size:1.8rem">Saved designs</h1><a class="btn btn--dark btn--sm" href="' + U('customize.html') + '">New design</a></div><p class="muted">Kept in this browser for the prototype.</p>' +
          (list.length ? '<div class="product-grid">' + list.map(function (d) {
            var art = {};
            Object.keys(d.state.art || {}).forEach(function (a) { if (d.state.art[a].preview) art[a] = { src: d.state.art[a].preview, scale: d.state.art[a].scale, offsetY: d.state.art[a].offsetY }; });
            return '<article class="pcard"><div class="pcard__media">' + MKS.mockup.render({ kind: d.mockup.kind, color: d.mockup.color, art: art, dims: d.config.dimensions, lines: d.config.personalization ? d.config.personalization.lines : null, label: d.name }) + '</div>' +
              '<div class="pcard__body"><span class="pcard__cat">' + esc(d.productName) + '</span><h2 class="pcard__name" style="font-size:.95rem">' + esc(d.name) + '</h2><p class="small muted mb-0">Updated ' + fmt.relative(d.updatedAt) + ' · ' + fmt.plural(MKS.pricing.totalQty(d.config), 'piece') + '</p>' +
              '<div class="row mt-1" style="gap:6px"><a class="btn btn--dark btn--sm" href="' + U('customize.html?design=' + d.id) + '">Open</a><a class="btn btn--outline btn--sm" href="' + U('bulk-order.html?design=' + d.id) + '">Quote</a><button type="button" class="btn btn--ghost btn--sm btn--icon" data-del-design="' + d.id + '" aria-label="Delete ' + esc(d.name) + '">' + icon('trash') + '</button></div></div></article>';
          }).join('') + '</div>' : ui.emptyState({ icon: 'save', title: 'No saved designs yet', text: 'Use “Save design” in the builder to keep a design and come back to it later.', actions: '<a class="btn btn--primary" href="' + U('customize.html') + '">Open the builder</a>' }));
      });
    },
    artwork: function () {
      return MKS.api.artwork.list({ mine: true }).then(function (list) {
        return '<h1 class="h2" style="font-size:1.8rem">Artwork proofs</h1><p class="muted">Every custom item is checked by the team. Approve proofs to move your order into production.</p>' +
          (list.length ? list.map(function (a) { return '<div class="mt-2">' + '<p class="small mb-1"><a href="#order/' + a.orderId + '">Order ' + esc(a.orderNumber) + '</a> · ' + esc(a.itemName) + '</p>' + proofCard(a) + '</div>'; }).join('') :
            ui.emptyState({ icon: 'image', title: 'No artwork yet', text: 'Artwork for custom orders will appear here.' }));
      });
    },
    profile: function (c) {
      return Promise.resolve('<h1 class="h2" style="font-size:1.8rem">Profile</h1><div class="card card--pad-lg"><form id="profile-form" novalidate>' +
        '<div class="field-row"><div class="field"><label class="label" for="pf-name">Full name <span class="req">*</span></label><input class="input" id="pf-name" name="name" autocomplete="name" value="' + esc(c.name) + '"></div>' +
        '<div class="field"><label class="label" for="pf-company">Company <span class="opt">optional</span></label><input class="input" id="pf-company" name="company" value="' + esc(c.company) + '"></div></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="pf-email">Email <span class="req">*</span></label><input class="input" id="pf-email" name="email" type="email" autocomplete="email" value="' + esc(c.email) + '"></div>' +
        '<div class="field"><label class="label" for="pf-phone">Phone <span class="req">*</span></label><input class="input" id="pf-phone" name="phone" type="tel" autocomplete="tel" value="' + esc(c.phone) + '"></div></div>' +
        '<div class="field"><label class="label" for="pf-address">Default address</label><input class="input" id="pf-address" name="address" autocomplete="street-address" value="' + esc(c.address) + '"></div>' +
        '<div class="field-row"><div class="field"><label class="label" for="pf-city">City</label><input class="input" id="pf-city" name="city" value="' + esc(c.city) + '"></div><div class="field"><label class="label" for="pf-post">Postal code</label><input class="input" id="pf-post" name="postcode" value="' + esc(c.postcode) + '"></div></div>' +
        '<div class="field"><label class="check"><input type="checkbox" name="marketing"' + (c.marketing ? ' checked' : '') + '><span>Send me offers and new designs (no messages are sent in this prototype)</span></label></div>' +
        '<div class="row mt-3"><button type="submit" class="btn btn--dark">Save changes</button><span class="small muted">Password changes will be added with real authentication.</span></div></form></div>');
    }
  };

  function proofCard(a) {
    var st = S.artwork[a.status];
    var latest = (a.proofs || []).slice(-1)[0];
    var img = latest && latest.preview ? latest.preview : a.preview;
    return '<div class="proof-card mt-2"><div class="proof-card__img">' + (img ? '<img src="' + esc(img) + '" alt="' + (latest ? 'Proof' : 'Your artwork') + ' for ' + esc(ui.artworkLabel(a)) + '">' : icon('file', 'icon--lg')) + '</div>' +
      '<div><div class="row row--between"><strong>' + esc(ui.artworkLabel(a)) + '</strong>' + ui.statusBadge('artwork', a.status) + '</div>' +
      '<p class="small muted mb-1">' + (a.fileName ? 'File: ' + esc(a.fileName) : 'No file uploaded yet') + '</p><p class="small mb-1">' + esc(st.customer) + '</p>' +
      (latest ? '<p class="small mb-1"><strong>Proof note:</strong> ' + esc(latest.note) + ' <span class="muted">— ' + fmt.relative(latest.at) + '</span></p>' : '') +
      (a.status === 'changes_requested' && a.customerNotes ? '<p class="small mb-1"><strong>Your request:</strong> ' + esc(a.customerNotes) + '</p>' : '') +
      (a.status === 'proof_sent' ? '<div class="row mt-2"><button type="button" class="btn btn--primary btn--sm" data-approve="' + a.id + '">' + icon('check', 'icon--sm') + 'Approve proof</button><button type="button" class="btn btn--outline btn--sm" data-changes="' + a.id + '">Request changes</button></div>' : '') +
      (a.status === 'awaiting_upload' ? '<div class="dropzone mt-2" style="padding:12px"><label for="up-' + a.id + '"><strong>Upload artwork</strong></label><input id="up-' + a.id + '" type="file" data-upload-art="' + a.id + '" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf"></div>' + ui.uploadNotice : '') +
      '</div></div>';
  }

  /* ---------- render ---------- */
  function render() {
    var c = MKS.api.customers.currentSync();
    if (!c) { signIn(); return; }
    var r = route();
    var active = r.name === 'order' ? 'orders' : r.name === 'quote' ? 'quotes' : r.name;
    var view = views[r.name] || views.overview;
    root.innerHTML = shell(c, active, ui.loading());
    var nameMap = { order: 'Order', quote: 'Quote' };
    document.title = (nameMap[r.name] || (NAV.filter(function (n) { return n[0] === active; })[0] || NAV[0])[1]) + ' | My account | MKS Fashion';
    view(c, r.id).then(function (html) {
      var main = ui.qs('#acc-main');
      main.innerHTML = html;
      if (r.name === 'profile') bindProfile(c);
    }).catch(function (err) {
      ui.qs('#acc-main').innerHTML = ui.emptyState({ icon: 'alert', title: 'We couldn’t open that', text: err.message, actions: '<a class="btn btn--dark" href="#overview">Back to overview</a>' });
    });
  }

  function bindProfile() {
    ui.qs('#profile-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var v = ui.formValues(e.target);
      var r = MKS.validate.run(v, { name: { label: 'Full name', rules: [['required']] }, email: { label: 'Email', rules: [['required'], ['email']] }, phone: { label: 'Phone', rules: [['required'], ['phone']] }, postcode: { label: 'Postal code', rules: [['postcode']] } });
      if (!r.valid) { ui.showErrors(e.target, r.errors); return; }
      var btn = e.target.querySelector('[type=submit]');
      ui.busy(btn, true, 'Saving…');
      MKS.api.customers.updateProfile(v).then(function () { ui.busy(btn, false); ui.toast('Profile saved.', { type: 'success' }); });
    });
  }

  root.addEventListener('click', function (e) {
    var t;
    if (e.target.closest('[data-signout]')) { e.preventDefault(); MKS.api.customers.signOut().then(function () { location.hash = ''; render(); ui.toast('Signed out of the demo account.'); }); return; }
    if ((t = e.target.closest('[data-reorder]'))) {
      ui.busy(t, true, 'Adding…');
      MKS.api.orders.reorder(t.dataset.reorder).then(function (r) {
        ui.busy(t, false);
        if (!r.added) { ui.toast('None of these items can be reordered online — please request a quote.', { type: 'error' }); return; }
        ui.toast(fmt.plural(r.added, 'item') + ' added to your cart' + (r.skipped.length ? ' (' + r.skipped.length + ' unavailable)' : '') + '.', { type: 'success', action: { label: 'View cart', href: U('cart.html') } });
      });
      return;
    }
    if ((t = e.target.closest('[data-approve]'))) {
      ui.confirm({ title: 'Approve this proof?', message: 'Approving tells the team your artwork is ready to print exactly as shown.', confirmLabel: 'Approve proof' }).then(function (ok) {
        if (!ok) return;
        MKS.api.artwork.setStatus(t.dataset.approve, 'approved', 'Approved by customer in account.', 'Customer').then(function () { ui.toast('Proof approved — thank you!', { type: 'success' }); render(); });
      });
      return;
    }
    if ((t = e.target.closest('[data-changes]'))) {
      var id = t.dataset.changes;
      ui.modal({
        title: 'Request changes', body: '<form id="chg-form" novalidate><div class="field"><label class="label" for="chg">What should we change? <span class="req">*</span></label><textarea class="textarea" id="chg" name="note" maxlength="600" placeholder="E.g. make the logo larger, change the text colour to white…"></textarea></div></form>',
        footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Send request', className: 'btn--primary', onClick: function (m, btn) {
          var note = ui.qs('#chg', m.el).value.trim();
          if (note.length < 5) { ui.showErrors(ui.qs('#chg-form', m.el), { note: 'Please describe the change (at least 5 characters).' }, { summary: false }); return; }
          ui.busy(btn, true, 'Sending…');
          MKS.api.artwork.setStatus(id, 'changes_requested', note, 'Customer').then(function () { m.close(); ui.toast('Change request sent to the team (demo).', { type: 'success' }); render(); });
        } }]
      });
      return;
    }
    if ((t = e.target.closest('[data-quote-cart]'))) {
      ui.busy(t, true, 'Adding…');
      MKS.api.quotes.addToCart(t.dataset.quoteCart).then(function () {
        ui.toast('Quoted job added to your cart.', { type: 'success', action: { label: 'Checkout', href: U('checkout.html') } });
        ui.busy(t, false);
      }).catch(function (err) { ui.busy(t, false); ui.toast(err.message, { type: 'error' }); });
      return;
    }
    if ((t = e.target.closest('[data-quote-accept]')) || (t = e.target.closest('[data-quote-decline]'))) {
      var accept = !!t.dataset.quoteAccept;
      var qid = t.dataset.quoteAccept || t.dataset.quoteDecline;
      ui.confirm({ title: accept ? 'Accept this quote?' : 'Decline this quote?', message: accept ? 'The team will convert it into an order and send artwork proofs. No payment is taken in this prototype.' : 'You can always request a new quote later.', confirmLabel: accept ? 'Accept quote' : 'Decline quote', danger: !accept }).then(function (ok) {
        if (!ok) return;
        MKS.api.quotes.respond(qid, accept).then(function () { ui.toast(accept ? 'Quote accepted.' : 'Quote declined.', { type: 'success' }); render(); });
      });
      return;
    }
    if ((t = e.target.closest('[data-del-design]'))) {
      var did = t.dataset.delDesign;
      ui.confirm({ title: 'Delete saved design?', message: 'This removes the design from this browser.', confirmLabel: 'Delete', danger: true }).then(function (ok) {
        if (ok) MKS.api.designs.remove(did).then(function () { ui.toast('Design deleted.'); render(); });
      });
    }
  });
  root.addEventListener('change', function (e) {
    var id = e.target.dataset.uploadArt;
    if (!id || !e.target.files[0]) return;
    ui.readArtwork(e.target.files[0]).then(function (f) { return MKS.api.artwork.upload(id, f); })
      .then(function () { ui.toast('Artwork added — the team will review it.', { type: 'success' }); render(); })
      .catch(function (err) { ui.toast(err.message, { type: 'error' }); });
  });

  window.addEventListener('hashchange', function () { render(); var m = ui.qs('#acc-main'); if (m) m.focus({ preventScroll: true }); window.scrollTo({ top: 0 }); });
  render();
});
