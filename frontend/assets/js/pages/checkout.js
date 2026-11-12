/* Checkout prototype: Contact → Shipping → Delivery → Review & payment (visual only).
 * No card data is collected and no payment is processed. Confirmation: checkout.html?order=o-1049
 * Laravel: CheckoutController (show/store) + OrderPlaced event; payment gateway added later.
 */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url;
  var root = ui.qs('#checkout-root');
  var rules = MKS.api.pricing.rulesSync();
  var settings = MKS.api.settings.getSync();
  var KEY = MKS.config.storagePrefix + 'checkout';
  var STEPS = ['Contact', 'Shipping', 'Delivery', 'Review'];

  function loadDraft() { try { return JSON.parse(sessionStorage.getItem(KEY)) || null; } catch (e) { return null; } }
  function saveDraft() { try { sessionStorage.setItem(KEY, JSON.stringify(data)); } catch (e) { /* ignore */ } }

  var cust = MKS.api.customers.currentSync();
  var data = loadDraft() || {
    step: 0,
    contact: { name: cust ? cust.name : '', email: cust ? cust.email : '', phone: cust ? cust.phone : '' },
    shipping: { address: cust ? cust.address : '', city: cust ? cust.city : '', postcode: cust ? cust.postcode : '', country: 'Pakistan' },
    shippingMethod: 'standard', paymentMethod: settings.payments && settings.payments.cod ? 'cod' : 'transfer', notes: ''
  };

  /* ---------- confirmation ---------- */
  var orderId = ui.param('order');
  if (orderId) {
    MKS.api.orders.get(orderId).then(function (o) {
      document.title = 'Order ' + o.number + ' received | MKS Fashion';
      var needsArt = o.items.some(function (i) { return i.requiresArtworkApproval; });
      root.innerHTML = '<div class="section" style="padding-top:16px"><div class="card card--pad-lg confirm-hero" style="max-width:780px;margin:0 auto" tabindex="-1" id="done">' +
        '<div class="confirm-hero__icon">' + icon('check') + '</div><h1 class="h2" style="font-size:clamp(1.6rem,3vw,2.2rem)">Thank you — order received</h1>' +
        '<p class="muted">Your order number is</p><p><span class="ref-code">' + esc(o.number) + '</span></p>' +
        '<div class="alert alert--warn mt-3" style="text-align:left">' + icon('alert') + '<div><strong>Prototype order — no payment has been processed.</strong> Nothing was charged and no confirmation email was sent. This order is stored in your browser so you can review it in your account and in the admin panel.</div></div>' +
        '<div class="table-wrap mt-3" style="text-align:left"><table class="table"><caption class="sr-only">Order items</caption><thead><tr><th scope="col">Item</th><th scope="col" class="num">Qty</th><th scope="col" class="num">Total</th></tr></thead><tbody>' +
        o.items.map(function (i) { return '<tr><td><strong>' + esc(i.name) + '</strong><br><span class="small muted">' + esc(ui.lineSummary(i)) + '</span></td><td class="num">' + esc(ui.qtyText(i)) + '</td><td class="num">' + fmt.money(i.lineTotal) + '</td></tr>'; }).join('') +
        '</tbody></table></div>' +
        '<div class="summary mt-2" style="text-align:left"><div class="summary-line"><span>Subtotal</span><span>' + fmt.money(o.totals.subtotal) + '</span></div>' + (o.totals.discount ? '<div class="summary-line summary-line--discount"><span>Discount</span><span>− ' + fmt.money(o.totals.discount) + '</span></div>' : '') +
        '<div class="summary-line"><span>Delivery</span><span>' + fmt.money(o.totals.shipping) + '</span></div><div class="summary-total"><span>Total (indicative)</span><strong>' + fmt.money(o.totals.total) + '</strong></div>' +
        '<p class="small mb-0 mt-1">Payment method selected: ' + esc(o.paymentMethod === 'cod' ? 'Cash on delivery' : 'Bank transfer') + ' · ' + ui.statusBadge('payment', o.paymentStatus) + '</p></div>' +
        '<h2 class="h4 mt-4">What happens next</h2><ul class="info-list" style="text-align:left">' +
        '<li>' + icon('clipboard') + '<span>The MKS team reviews your order' + (needsArt ? ' and artwork' : '') + ' and confirms pricing and timeframe.</span></li>' +
        (needsArt ? '<li>' + icon('eye') + '<span>You’ll receive a proof for each custom item. Approve it in <a href="' + U('account.html#order/' + o.id) + '">your account</a> to start production.</span></li>' : '') +
        '<li>' + icon('truck') + '<span>' + esc((rules.shippingMethods.filter(function (m) { return m.id === o.shippingMethod; })[0] || {}).note || '') + '</span></li></ul>' +
        '<div class="row mt-4" style="justify-content:center"><a class="btn btn--dark" href="' + U('account.html#order/' + o.id) + '">View order in my account</a><a class="btn btn--outline" href="' + U('shop.html') + '">Continue shopping</a></div></div></div>';
      ui.qs('#done').focus();
    }).catch(function () {
      root.innerHTML = ui.emptyState({ icon: 'search', title: 'Order not found', text: 'This order may have been cleared by a demo reset.', actions: '<a class="btn btn--dark" href="' + U('account.html#orders') + '">My orders</a>' });
    });
    return;
  }

  /* ---------- checkout steps ---------- */
  function stepper() {
    return '<ol class="stepper" aria-label="Checkout progress">' + STEPS.map(function (s, i) {
      var cls = i < data.step ? 'is-done' : (i === data.step ? 'is-current' : '');
      return '<li class="' + cls + '"' + (i === data.step ? ' aria-current="step"' : '') + '><button type="button" data-goto="' + i + '"' + (i < data.step ? '' : ' disabled') + '>' + s + (i < data.step ? '<span class="sr-only"> (completed — edit)</span>' : '') + '</button></li>';
    }).join('') + '</ol>';
  }

  function contactStep() {
    return '<h2>Contact details</h2><p class="muted">We’ll use these to confirm your order and send proofs.</p>' +
      (!cust ? '<p class="small"><a href="' + U('account.html') + '">Sign in</a> to prefill your details, or continue as a guest.</p>' : '') +
      '<div class="field"><label class="label" for="co-name">Full name <span class="req">*</span></label><input class="input" id="co-name" name="name" autocomplete="name" value="' + esc(data.contact.name) + '"></div>' +
      '<div class="field-row"><div class="field"><label class="label" for="co-email">Email <span class="req">*</span></label><input class="input" id="co-email" name="email" type="email" inputmode="email" autocomplete="email" value="' + esc(data.contact.email) + '"></div>' +
      '<div class="field"><label class="label" for="co-phone">Phone / WhatsApp <span class="req">*</span></label><input class="input" id="co-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="' + esc(data.contact.phone) + '"><p class="help">For delivery updates and artwork questions.</p></div></div>';
  }
  function shippingStep() {
    return '<h2>Shipping address</h2><p class="muted">Collecting from the studio? You can choose pickup in the next step.</p>' +
      '<div class="field"><label class="label" for="sh-address">Street address <span class="req">*</span></label><input class="input" id="sh-address" name="address" autocomplete="street-address" value="' + esc(data.shipping.address) + '"></div>' +
      '<div class="field-row field-row--3"><div class="field"><label class="label" for="sh-city">City <span class="req">*</span></label><input class="input" id="sh-city" name="city" autocomplete="address-level2" value="' + esc(data.shipping.city) + '"></div>' +
      '<div class="field"><label class="label" for="sh-post">Postal code <span class="opt">optional</span></label><input class="input" id="sh-post" name="postcode" autocomplete="postal-code" value="' + esc(data.shipping.postcode) + '"></div>' +
      '<div class="field"><label class="label" for="sh-country">Country <span class="req">*</span></label><select class="select" id="sh-country" name="country" autocomplete="country-name">' + ['Pakistan', 'Other — the team will confirm'].map(function (c) { return '<option' + (c === data.shipping.country ? ' selected' : '') + '>' + c + '</option>'; }).join('') + '</select></div></div>' +
      '<div class="field"><label class="label" for="sh-notes">Delivery notes <span class="opt">optional</span></label><textarea class="textarea" id="sh-notes" name="notes" maxlength="500" placeholder="Landmark, gate code, best time to call…">' + esc(data.notes) + '</textarea></div>';
  }
  function deliveryStep() {
    return '<h2>Delivery method</h2><p class="muted">Delivery fees are placeholders. Timeframes are confirmed after order review.</p>' +
      '<fieldset data-error-for="shippingMethod"><legend class="sr-only">Delivery method</legend><div class="options" style="grid-template-columns:1fr">' + rules.shippingMethods.map(function (m) {
        return '<label class="option"><input type="radio" name="shippingMethod" value="' + m.id + '"' + (data.shippingMethod === m.id ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(m.label) + '</span><span class="option__meta">' + esc(m.note) + '</span></span><span class="option__price">' + (m.fee ? fmt.money(m.fee) : 'Free') + '</span></span></label>';
      }).join('') + '</div></fieldset>';
  }
  function reviewStep(snap) {
    var ready = snap.items.filter(function (i) { return !i.requiresQuote; });
    var ship = rules.shippingMethods.filter(function (m) { return m.id === data.shippingMethod; })[0];
    var pay = settings.payments || { cod: true, transfer: true, card: false };
    return '<h2>Review &amp; payment</h2>' +
      '<div class="review-block"><div><h3>Contact</h3><p>' + esc(data.contact.name) + '<br>' + esc(data.contact.email) + ' · ' + esc(data.contact.phone) + '</p></div><button type="button" class="link-btn small" data-goto="0">Edit</button></div>' +
      '<div class="review-block"><div><h3>' + (data.shippingMethod === 'pickup' ? 'Billing address' : 'Ship to') + '</h3><p>' + esc(data.shipping.address) + ', ' + esc(data.shipping.city) + (data.shipping.postcode ? ' ' + esc(data.shipping.postcode) : '') + ', ' + esc(data.shipping.country) + '</p></div><button type="button" class="link-btn small" data-goto="1">Edit</button></div>' +
      '<div class="review-block"><div><h3>Delivery</h3><p>' + esc(ship.label) + ' — ' + (ship.fee ? fmt.money(ship.fee) : 'Free') + '</p></div><button type="button" class="link-btn small" data-goto="2">Edit</button></div>' +
      '<h3 class="mt-3">Items (' + ready.length + ')</h3>' + ready.map(function (i) {
        return '<div class="list-row"><span class="list-row__thumb">' + MKS.mockup.render({ kind: i.mockup.kind, color: i.mockup.color, graphic: Object.keys(i.mockup.art || {}).length ? null : i.mockup.graphic, art: i.mockup.art, dims: i.config.dimensions }) + '</span><div class="list-row__main"><div class="list-row__title">' + esc(i.name) + '</div><div class="small muted">' + esc(ui.lineSummary(i)) + (i.config.sizes ? ' · ' + esc(ui.sizesText(i.config.sizes)) : '') + '</div>' +
          (i.requiresArtworkApproval ? '<span class="badge badge--warn mt-1">' + icon('eye') + 'Artwork approval required</span>' : '') + '</div><strong>' + fmt.money(i.lineTotal) + '</strong></div>';
      }).join('') +
      '<h3 class="mt-3">Payment method</h3><p class="small muted">Payment options are a visual prototype. No payment details are collected and nothing is charged.</p>' +
      '<fieldset data-error-for="paymentMethod"><legend class="sr-only">Payment method</legend><div class="options" style="grid-template-columns:1fr">' +
      (pay.cod ? payOpt('cod', 'cash', 'Cash on delivery', 'Pay when your order arrives (placeholder — MKS team to confirm availability).', false) : '') +
      (pay.transfer ? payOpt('transfer', 'bank', 'Bank transfer', 'Bank details are shared after the team confirms your order (placeholder).', false) : '') +
      payOpt('card', 'card', 'Debit / credit card', 'Online card payment is not active in this prototype.', !pay.card) +
      '</div></fieldset>' +
      '<div class="field mt-3" data-error-for="agree"><label class="check"><input type="checkbox" name="agree"><span>I understand prices are indicative, custom items need artwork approval, and this is a <strong>prototype order — no payment will be taken</strong>. <span class="req">*</span></span></label></div>';
  }
  function payOpt(id, ic, title, meta, disabled) {
    return '<label class="option pay-option"><input type="radio" name="paymentMethod" value="' + id + '"' + (data.paymentMethod === id && !disabled ? ' checked' : '') + (disabled ? ' disabled' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span>' + icon(ic) + '<span><span class="option__title">' + esc(title) + (disabled ? ' <span class="badge badge--muted">Coming later</span>' : '') + '</span><span class="option__meta">' + esc(meta) + '</span></span></span></label>';
  }

  function summary(snap) {
    var t = MKS.api.cart.snapshot(data.shippingMethod).totals;
    var ready = snap.items.filter(function (i) { return !i.requiresQuote; });
    var quote = snap.items.filter(function (i) { return i.requiresQuote; });
    return '<div class="summary"><h2 class="card__title">Order summary</h2>' + ready.map(function (i) {
      return '<div class="summary-line"><span>' + esc(i.name) + ' <span class="muted">· ' + esc(ui.qtyText(i)) + '</span></span><span>' + fmt.money(i.lineTotal) + '</span></div>';
    }).join('') +
      '<hr style="margin:10px 0"><div class="summary-line"><span>Subtotal</span><span>' + fmt.money(t.subtotal) + '</span></div>' +
      (t.discount ? '<div class="summary-line summary-line--discount"><span>Coupon ' + esc(snap.couponCode) + '</span><span>− ' + fmt.money(t.discount) + '</span></div>' : '') +
      '<div class="summary-line"><span>Delivery</span><span>' + (data.step >= 2 ? (t.shipping ? fmt.money(t.shipping) : 'Free') : 'Next steps') + '</span></div>' +
      '<div class="summary-total"><span>Total</span><strong>' + fmt.money(t.total) + '</strong></div>' +
      '<p class="help mt-1">' + esc(rules.taxNote) + ' Placeholder prices.</p>' +
      (quote.length ? '<div class="alert alert--warn mt-2">' + icon('clipboard') + '<span>' + fmt.plural(quote.length, 'item') + ' needing a quote ' + (quote.length === 1 ? 'stays' : 'stay') + ' in your cart. <a href="' + U('bulk-order.html?from=cart') + '">Request quote</a></span></div>' : '') +
      '<p class="small mt-2 mb-0"><a href="' + U('cart.html') + '">Edit cart</a></p></div>';
  }

  function render(focusHeading) {
    var snap = MKS.api.cart.snapshot();
    var ready = snap.items.filter(function (i) { return !i.requiresQuote; });
    if (!ready.length) {
      root.innerHTML = '<div class="section" style="padding-top:16px">' + ui.emptyState({ icon: 'cart', title: 'Nothing to check out yet', text: snap.items.length ? 'The items in your cart need a quote before they can be ordered.' : 'Your cart is empty.', actions: '<a class="btn btn--dark" href="' + U('cart.html') + '">Back to cart</a><a class="btn btn--outline" href="' + U('shop.html') + '">Browse products</a>' }) + '</div>';
      return;
    }
    var body = [contactStep, shippingStep, deliveryStep, function () { return reviewStep(snap); }][data.step]();
    root.innerHTML = '<h1 class="mt-2">Checkout</h1><div class="proto-note mb-3">' + icon('info') + '<span><strong>Checkout prototype.</strong> Walk through every step to see the flow. No payment is processed and no card details are requested.</span></div>' +
      '<div class="cart-layout" style="padding-top:0"><div><div class="card card--pad-lg">' + stepper() +
      '<form id="co-form" novalidate>' + body +
      '<div class="row row--between mt-4">' + (data.step > 0 ? '<button type="button" class="btn btn--ghost" data-back>' + icon('arrow-left', 'icon--sm') + 'Back</button>' : '<a class="btn btn--ghost" href="' + U('cart.html') + '">' + icon('arrow-left', 'icon--sm') + 'Back to cart</a>') +
      (data.step < 3 ? '<button type="submit" class="btn btn--dark">Continue to ' + STEPS[data.step + 1].toLowerCase() + icon('arrow-right', 'icon--sm') + '</button>' : '<button type="submit" class="btn btn--primary btn--lg" id="place">' + icon('lock') + 'Place order <span class="demo-tag">Demo</span></button>') +
      '</div></form></div></div><aside aria-label="Order summary">' + summary(snap) + '</aside></div>';
    if (focusHeading) { var h = ui.qs('#co-form h2'); h.tabIndex = -1; h.focus(); }
  }

  function validateStep(v) {
    var s = {};
    if (data.step === 0) s = { name: { label: 'Full name', rules: [['required'], ['minLength', 2]] }, email: { label: 'Email', rules: [['required'], ['email']] }, phone: { label: 'Phone number', rules: [['required'], ['phone']] } };
    if (data.step === 1) s = { address: { label: 'Street address', rules: [['required'], ['minLength', 5]] }, city: { label: 'City', rules: [['required']] }, postcode: { label: 'Postal code', rules: [['postcode']] }, country: { label: 'Country', rules: [['required']] } };
    if (data.step === 2) s = { shippingMethod: { label: 'Delivery method', rules: [['required']] } };
    if (data.step === 3) s = { paymentMethod: { label: 'Payment method', rules: [[function (x) { return x ? null : 'Choose a payment method.'; }]] }, agree: { label: 'Agreement', rules: [[function (x) { return x ? null : 'Please confirm you understand this is a prototype order.'; }]] } };
    return MKS.validate.run(v, s);
  }

  root.addEventListener('submit', function (e) {
    if (e.target.id !== 'co-form') return;
    e.preventDefault();
    var form = e.target;
    var v = ui.formValues(form);
    var r = validateStep(v);
    if (!r.valid) { ui.showErrors(form, r.errors); return; }
    if (data.step === 0) data.contact = { name: v.name, email: v.email, phone: v.phone };
    if (data.step === 1) { data.shipping = { address: v.address, city: v.city, postcode: v.postcode, country: v.country }; data.notes = v.notes; }
    if (data.step === 2) data.shippingMethod = v.shippingMethod;
    if (data.step === 3) {
      data.paymentMethod = v.paymentMethod;
      var btn = ui.qs('#place');
      ui.busy(btn, true, 'Placing order…');
      MKS.api.orders.create({ contact: data.contact, shipping: data.shipping, shippingMethod: data.shippingMethod, paymentMethod: data.paymentMethod, notes: data.notes })
        .then(function (o) { try { sessionStorage.removeItem(KEY); } catch (x) { /* ignore */ } location.href = U('checkout.html?order=' + o.id); })
        .catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
      return;
    }
    data.step++;
    saveDraft();
    render(true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  root.addEventListener('change', function (e) {
    if (e.target.name === 'shippingMethod') { data.shippingMethod = e.target.value; saveDraft(); ui.qs('aside', root).innerHTML = summary(MKS.api.cart.snapshot()); }
    if (e.target.name === 'paymentMethod') { data.paymentMethod = e.target.value; saveDraft(); }
  });
  root.addEventListener('click', function (e) {
    var g = e.target.closest('[data-goto]');
    if (g && !g.disabled) { data.step = Number(g.dataset.goto); saveDraft(); render(true); return; }
    if (e.target.closest('[data-back]')) { data.step = Math.max(0, data.step - 1); saveDraft(); render(true); }
  });

  render(false);
});
