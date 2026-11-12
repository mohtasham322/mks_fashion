/* Cart: editable quantities/variants, removal with undo, coupon, quote/artwork flags, summary. */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url;
  var root = ui.qs('#cart-root');

  if (ui.param('updated')) ui.toast('Cart item updated.', { type: 'success' });

  function thumb(item) {
    return MKS.mockup.render({ kind: item.mockup.kind, color: item.mockup.color, graphic: Object.keys(item.mockup.art || {}).length ? null : item.mockup.graphic, art: item.mockup.art, dims: item.config.dimensions, label: item.name });
  }

  function itemHtml(item) {
    var p = MKS.api.catalog.productSync(item.productId);
    var type = ui.orderTypeOf(item);
    var href = type === 'quote' ? U('account.html#quote/' + item.quoteId) : (p ? U('product.html?slug=' + p.slug) : '#');
    var garment = p && p.pricingModel === 'garment' && type !== 'quote';
    var controls = '';
    if (type === 'transfer') {
      controls = '<label class="small muted" for="q-' + item.id + '">Pieces</label>' + ui.qtyStepper({ small: true, value: item.qty, min: 1, max: 100000, name: 'qty', label: 'Pieces of ' + (item.config.design.name || 'this design'), id: 'q-' + item.id }) +
        '<a class="btn btn--ghost btn--sm" href="' + U('customize.html?cartItem=' + item.id) + '">' + icon('edit', 'icon--sm') + 'Edit design &amp; size</a>';
    } else if (type === 'meter') {
      controls = '<a class="btn btn--outline btn--sm" href="' + U('customize.html?cartItem=' + item.id) + '">' + icon('ruler', 'icon--sm') + 'Edit length, roll &amp; artwork</a>';
    } else if (type === 'quote') {
      controls = '<a class="btn btn--ghost btn--sm" href="' + href + '">' + icon('clipboard', 'icon--sm') + 'View quote ' + esc(item.quoteNumber) + '</a>';
    } else if (p && item.purchaseType === 'standard' && garment) {
      var size = Object.keys(item.config.sizes || {})[0];
      controls = '<label class="sr-only" for="c-' + item.id + '">Colour</label><select class="select select--sm" id="c-' + item.id + '" data-edit="color">' + p.colors.map(function (c) { return '<option value="' + c + '"' + (c === item.config.color ? ' selected' : '') + '>' + esc(ui.colorName(c)) + '</option>'; }).join('') + '</select>' +
        '<label class="sr-only" for="s-' + item.id + '">Size</label><select class="select select--sm" id="s-' + item.id + '" data-edit="size">' + p.sizes.map(function (s) { var n = p.inventory[item.config.color + '|' + s]; return '<option value="' + s + '"' + (s === size ? ' selected' : '') + (n === 0 && s !== size ? ' disabled' : '') + '>Size ' + s + (n === 0 ? ' (out of stock)' : '') + '</option>'; }).join('') + '</select>' +
        ui.qtyStepper({ small: true, value: item.qty, min: 1, max: 999, name: 'qty', label: 'Quantity for ' + item.name, id: 'q-' + item.id });
    } else if (p && item.purchaseType === 'standard') {
      var opt = p.options[0];
      controls = (opt ? '<label class="sr-only" for="o-' + item.id + '">' + esc(opt.label) + '</label><select class="select select--sm" id="o-' + item.id + '" data-edit="option" data-option="' + opt.id + '">' + opt.values.map(function (v) { return '<option value="' + v.id + '"' + (v.id === item.config.options[opt.id] ? ' selected' : '') + '>' + esc(v.label) + '</option>'; }).join('') + '</select>' : '') +
        ui.qtyStepper({ small: true, value: item.qty, min: 1, max: 999, name: 'qty', label: 'Quantity for ' + item.name, id: 'q-' + item.id });
    } else if (p && garment) {
      controls = '<button type="button" class="btn btn--outline btn--sm" data-edit-sizes="' + item.id + '">' + icon('edit', 'icon--sm') + 'Edit sizes &amp; qty</button>' +
        '<a class="btn btn--ghost btn--sm" href="' + U('customize.html?cartItem=' + item.id) + '">' + icon('palette', 'icon--sm') + 'Edit design</a>';
    } else if (p) {
      controls = ui.qtyStepper({ small: true, value: item.qty, min: 1, max: 10000, name: 'qty', label: 'Quantity for ' + item.name, id: 'q-' + item.id }) +
        '<a class="btn btn--ghost btn--sm" href="' + U('customize.html?cartItem=' + item.id) + '">' + icon('palette', 'icon--sm') + 'Edit design</a>';
    }
    var flags = ui.orderTypeBadge(item);
    if (item.requiresQuote) flags += item.layoutReview ? '<span class="badge badge--quote">' + icon('clipboard') + 'Layout review required</span>' : '<span class="badge badge--quote">' + icon('clipboard') + 'Quote required</span>';
    if (item.requiresArtworkApproval) flags += '<span class="badge badge--warn">' + icon('eye') + 'Artwork approval required</span>';
    if (item.artworkLater) flags += '<span class="badge badge--muted">Artwork to follow</span>';
    var files = (item.artwork || []).map(function (f) { return esc(ui.artworkLabel(f)) + ': ' + esc(f.fileName); }).join(' · ');
    var title = type === 'transfer' ? (item.config.design.name || 'Untitled design') + (item.config.design.ref ? ' · ref ' + item.config.design.ref : '') : item.name;
    var bd = item.breakdown || {};
    var breakdown = (bd.lines || []).map(function (l) { return '<tr><td>' + esc(l.label) + '</td><td class="num">' + fmt.money(l.amount) + '</td></tr>'; }).join('') +
      (bd.tierDiscount ? '<tr><td>' + (type === 'quote' ? 'Quote discount' : 'Quantity discount' + (bd.tier ? ' — ' + esc(bd.tier.label) + ' (' + bd.tier.discountPct + '%)' : '')) + '</td><td class="num">− ' + fmt.money(bd.tierDiscount) + '</td></tr>' : '') +
      (bd.setupFees && type !== 'meter' ? '<tr><td>Setup fees</td><td class="num">' + fmt.money(bd.setupFees) + '</td></tr>' : '') +
      '<tr><th scope="row">Line total</th><th class="num">' + (item.priced === false ? 'To be quoted' : fmt.money(item.lineTotal)) + '</th></tr>';
    return '<article class="cart-item" data-id="' + item.id + '">' +
      '<a class="cart-item__img" href="' + href + '" tabindex="-1" aria-hidden="true">' + thumb(item) + '</a>' +
      '<div style="min-width:0"><div class="cart-item__top"><div><a class="cart-item__name" href="' + href + '">' + esc(title) + '</a>' +
      (type === 'transfer' ? '<p class="cart-item__meta mb-0"><strong>' + esc(item.name) + '</strong></p>' : '') +
      '<p class="cart-item__meta mb-0">' + esc(ui.lineSummary(item)) + (garment && item.config.sizes ? '</p><div class="breakdown mt-1">' + Object.keys(item.config.sizes).map(function (s) { return '<span>' + s + ' × ' + item.config.sizes[s] + '</span>'; }).join('') + '</div>' : '</p>') +
      (files ? '<p class="cart-item__meta mb-0">' + icon('image', 'icon--sm') + ' ' + files + '</p>' : '') +
      (item.notes ? '<p class="cart-item__meta mb-0">Note: ' + esc(item.notes) + '</p>' : '') +
      '</div><div class="cart-item__price">' + (item.priced === false ? 'To be quoted' : fmt.money(item.lineTotal)) + '<small>' + esc(ui.qtyText(item)) + '</small><small>' + esc(ui.unitPriceText(item)) + '</small></div></div>' +
      '<div class="cart-item__flags">' + flags + '</div>' +
      (item.requiresQuote ? '<p class="small muted mb-0">' + esc((item.quoteReasons || []).join(' ')) + '</p>' : '') +
      '<details><summary>Specifications &amp; price breakdown</summary>' + ui.specTable(item) + '<table class="table table--compact"><caption class="sr-only">Price breakdown</caption><tbody>' + breakdown + '</tbody></table></details>' +
      '<div class="cart-item__controls">' + controls + '<button type="button" class="link-btn link-btn--danger small" data-remove="' + item.id + '">' + icon('trash', 'icon--sm') + ' Remove</button></div>' +
      '<p class="error-msg mt-1" data-item-error hidden></p></div></article>';
  }

  function render() {
    var snap = MKS.api.cart.snapshot();
    var items = snap.items, t = snap.totals;
    if (!items.length) {
      root.innerHTML = '<div class="section" style="padding-top:24px">' + ui.emptyState({
        icon: 'cart', title: 'Your cart is empty',
        text: 'Start a custom design or pick a ready-to-wear design. Saved designs are in your account.',
        actions: '<a class="btn btn--primary" href="' + U('customize.html') + '">Start designing</a><a class="btn btn--outline" href="' + U('shop.html') + '">Browse products</a><a class="btn btn--ghost" href="' + U('account.html#designs') + '">Saved designs</a>'
      }) + '</div>';
      return;
    }
    var ready = items.filter(function (i) { return !i.requiresQuote; });
    var quote = items.filter(function (i) { return i.requiresQuote; });
    var html = '<div class="cart-layout"><div>';
    if (ready.length) {
      html += '<section class="cart-group" aria-labelledby="g-ready"><div class="cart-group__head"><h2 id="g-ready">' + icon('check-circle') + 'Ready for checkout <span class="badge badge--muted">' + ready.length + '</span></h2></div>' + ready.map(itemHtml).join('') + '</section>';
    }
    if (quote.length) {
      var anyLayout = quote.some(function (i) { return i.layoutReview; });
      html += '<section class="cart-group" aria-labelledby="g-quote"><div class="cart-group__head"><h2 id="g-quote">' + icon('clipboard') + (anyLayout ? 'Needs a quote or layout review' : 'Needs a quote') + ' <span class="badge badge--quote">' + quote.length + '</span></h2>' +
        '<button type="button" class="btn btn--dark btn--sm" data-quote-cart>' + (anyLayout ? 'Request layout review &amp; quote' : 'Request quote for these items') + '</button></div>' +
        '<div class="alert alert--warn mb-2">' + icon('info') + '<span>These items can’t be checked out yet. Send them as a quote request; once you accept the quote in your account, you can add it to your cart and check out.</span></div>' + quote.map(itemHtml).join('') + '</section>';
    }
    html += '<p class="mt-3"><a class="arrow-link" href="' + U('shop.html') + '">' + icon('arrow-left', 'icon--sm') + ' Continue shopping</a></p></div>';

    html += '<aside aria-label="Order summary"><div class="summary"><h2 class="card__title">Order summary</h2>' +
      '<div class="summary-line"><span>Subtotal (' + fmt.plural(ready.length, 'line') + ')</span><span>' + fmt.money(t.subtotal) + '</span></div>' +
      (t.discount ? '<div class="summary-line summary-line--discount"><span>Coupon ' + esc(snap.couponCode) + ' <button type="button" class="link-btn small" data-remove-coupon>Remove</button></span><span>− ' + fmt.money(t.discount) + '</span></div>' : '') +
      (snap.totals.couponError ? '<p class="error-msg">' + esc(snap.couponCode) + ': ' + esc(snap.totals.couponError) + ' <button type="button" class="link-btn small" data-remove-coupon>Remove</button></p>' : '') +
      '<div class="summary-line muted"><span>Delivery</span><span>Calculated at checkout</span></div>' +
      (quote.length ? '<div class="summary-line muted"><span>Quote items (' + quote.length + ')</span><span>Priced by quote</span></div>' : '') +
      '<div class="summary-total"><span>Estimated total</span><strong>' + fmt.money(t.total) + '</strong></div>' +
      (!snap.couponCode ? '<form class="coupon-form" id="coupon-form" novalidate><label class="sr-only" for="coupon">Coupon code</label><input class="input" id="coupon" name="coupon" placeholder="Coupon code" autocomplete="off"><button class="btn btn--outline btn--sm" type="submit">Apply</button></form><p class="help mt-0">Demo codes: WELCOME10, BULK500</p><div id="coupon-msg" aria-live="polite"></div>' : '') +
      (t.artworkCount ? '<div class="alert alert--info mt-2">' + icon('eye') + '<span>' + fmt.plural(t.artworkCount, 'item') + (t.artworkCount === 1 ? ' needs' : ' need') + ' artwork approval. You’ll receive a proof before printing starts.</span></div>' : '') +
      (ready.length ? '<a class="btn btn--primary btn--block btn--lg mt-2" href="' + U('checkout.html') + '">Go to checkout ' + icon('arrow-right') + '</a>' : '<button class="btn btn--primary btn--block btn--lg mt-2" disabled>Checkout unavailable</button><p class="help mt-1">All items in your cart need a quote.</p>') +
      '<p class="help mt-2 mb-0">Indicative placeholder prices. No payment is taken in this prototype.</p></div></aside></div>';
    root.innerHTML = html;
  }

  function showItemError(id, msg) {
    var el = ui.qs('[data-id="' + id + '"] [data-item-error]');
    if (el) { el.hidden = false; el.textContent = msg; }
  }

  function update(id, patch) {
    var card = ui.qs('[data-id="' + id + '"]');
    if (card) card.style.opacity = '.6';
    return MKS.api.cart.update(id, patch).then(function () {
      var focusId = document.activeElement && document.activeElement.id;
      render();
      if (focusId && document.getElementById(focusId)) document.getElementById(focusId).focus();
    }).catch(function (err) { if (card) card.style.opacity = ''; showItemError(id, err.message); });
  }

  var qtyTimer;
  root.addEventListener('change', function (e) {
    var card = e.target.closest('[data-id]'); if (!card) return;
    var id = card.dataset.id;
    var item = MKS.api.cart.snapshot().items.filter(function (i) { return i.id === id; })[0];
    var t = e.target;
    if (t.dataset.edit === 'color') update(id, { config: { color: t.value } });
    if (t.dataset.edit === 'size') { var s = {}; s[t.value] = item.qty; update(id, { config: { sizes: s } }); }
    if (t.dataset.edit === 'option') { var o = Object.assign({}, item.config.options); o[t.dataset.option] = t.value; update(id, { config: { options: o } }); }
    if (t.name === 'qty') {
      clearTimeout(qtyTimer);
      var q = Math.max(1, parseInt(t.value, 10) || 1);
      qtyTimer = setTimeout(function () {
        if (item.config.sizes && Object.keys(item.config.sizes).length === 1) { var sz = {}; sz[Object.keys(item.config.sizes)[0]] = q; update(id, { config: { sizes: sz } }); }
        else update(id, { config: { qty: q } });
      }, 350);
    }
  });

  root.addEventListener('click', function (e) {
    var rm = e.target.closest('[data-remove]');
    if (rm) {
      MKS.api.cart.remove(rm.dataset.remove).then(function (r) {
        render();
        ui.toast('“' + r.item.name + '” removed.', { action: { label: 'Undo', onClick: function () { MKS.api.cart.restore(r.item, r.index).then(render); } } });
        var h = ui.qs('h1'); h.tabIndex = -1; h.focus();
      });
      return;
    }
    if (e.target.closest('[data-remove-coupon]')) { MKS.api.cart.removeCoupon().then(render); return; }
    if (e.target.closest('[data-quote-cart]')) {
      var lines = MKS.api.cart.snapshot().items.filter(function (i) { return i.requiresQuote; });
      var q = ui.cartLinesToQuote(lines);
      ui.requestQuoteModal({
        title: q.layoutReview ? 'Request layout review & quote' : 'Request a quote for these items',
        intro: fmt.plural(lines.length, 'cart line') + ' will be sent with their specifications and artwork. They are removed from your cart when you send the request.' + (q.layoutReview ? ' Our team confirms the layout and printing length before pricing.' : ''),
        items: q.items, artwork: q.artwork, layoutReview: q.layoutReview, source: 'cart', cartItemIds: lines.map(function (i) { return i.id; }),
        onDone: function () { render(); }
      });
      return;
    }
    var es = e.target.closest('[data-edit-sizes]');
    if (es) editSizes(es.dataset.editSizes);
  });

  root.addEventListener('submit', function (e) {
    if (e.target.id !== 'coupon-form') return;
    e.preventDefault();
    var code = ui.qs('#coupon').value;
    var btn = e.target.querySelector('button');
    ui.busy(btn, true, '…');
    MKS.api.cart.applyCoupon(code).then(function () { render(); ui.toast('Coupon applied.', { type: 'success' }); })
      .catch(function (err) { ui.busy(btn, false); ui.qs('#coupon-msg').innerHTML = '<p class="error-msg" role="alert">' + esc(err.message) + '</p>'; ui.qs('#coupon').setAttribute('aria-invalid', 'true'); });
  });

  function editSizes(id) {
    var item = MKS.api.cart.snapshot().items.filter(function (i) { return i.id === id; })[0];
    var p = MKS.api.catalog.productSync(item.productId);
    var sizes = MKS.clone(item.config.sizes || {});
    var body = '<form id="sz-form" novalidate><p class="small muted">' + esc(p.name) + ' · ' + esc(ui.colorName(item.config.color)) + '</p>' +
      '<div class="field mb-2"><label class="label" for="sz-color">Garment colour</label><select class="select" id="sz-color">' + p.colors.map(function (c) { return '<option value="' + c + '"' + (c === item.config.color ? ' selected' : '') + '>' + esc(ui.colorName(c)) + '</option>'; }).join('') + '</select></div>' +
      '<div class="size-grid" data-error-for="sizes">' + p.sizes.map(function (s) {
        return '<div class="size-cell"><label for="m-sz-' + s + '">' + s + '</label><input id="m-sz-' + s + '" type="number" min="0" inputmode="numeric" data-size="' + s + '" value="' + (sizes[s] || '') + '" placeholder="0"></div>';
      }).join('') + '</div><p class="mt-2 mb-0"><strong>Total: <span id="sz-total">' + item.qty + '</span></strong> · <span id="sz-price" class="muted"></span></p></form>';
    ui.modal({
      title: 'Edit sizes & quantity', body: body,
      onOpen: function (m) {
        function calc() {
          var c = MKS.clone(item.config); c.sizes = {};
          ui.qsa('[data-size]', m.el).forEach(function (i) { var n = parseInt(i.value, 10) || 0; if (n > 0) c.sizes[i.dataset.size] = n; });
          c.color = ui.qs('#sz-color', m.el).value;
          var est = MKS.api.pricing.estimate(p, c);
          ui.qs('#sz-total', m.el).textContent = est.qty;
          ui.qs('#sz-price', m.el).textContent = est.valid ? fmt.money(est.total) + ' indicative' : est.errors[0];
          return c;
        }
        m.el.addEventListener('input', calc); m.el.addEventListener('change', calc); calc();
        m.calc = calc;
      },
      footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Update item', className: 'btn--primary', onClick: function (m, btn) {
        var c = m.calc();
        if (!Object.keys(c.sizes).length) { ui.showErrors(ui.qs('#sz-form', m.el), { sizes: 'Enter at least one size quantity.' }, { summary: false }); return; }
        ui.busy(btn, true, 'Updating…');
        MKS.api.cart.update(id, { config: { sizes: c.sizes, color: c.color } }).then(function () { m.close(); render(); ui.toast('Item updated.', { type: 'success' }); })
          .catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
      } }]
    });
  }

  document.addEventListener('mks:cart', function () { /* keep header in sync; list re-renders on actions */ });
  setTimeout(render, 150); // brief skeleton = realistic loading state
});
