/* Admin pricing rules: quantity tiers, size surcharges, print method × location prices,
 * setup fees/minimums, banner materials/finishing, quote rules, delivery fees, plus a live calculator.
 * Saved rules are used immediately by the storefront builder, product pages and cart.
 */
MKS.admin.page({ key: 'pricing', title: 'Pricing rules', crumb: 'Catalogue' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var r = MKS.api.pricing.rulesSync();
  var dirty = false;
  var AREAS = ['front', 'back', 'left-chest', 'left-sleeve', 'right-sleeve'];
  shell.setActions('<button type="button" class="btn btn--primary btn--sm" data-save>' + icon('save', 'icon--sm') + 'Save pricing</button>');

  function num(path, v, label, min) {
    return '<input class="input input--sm" type="number" min="' + (min == null ? 0 : min) + '" step="any" data-path="' + path + '" value="' + v + '" aria-label="' + esc(label) + '">';
  }
  function render() {
    var tierHtml = Object.keys(r.tierSets).map(function (k) {
      var set = r.tierSets[k];
      return '<div class="mt-2"><h3 class="h4">' + esc(set.label) + '</h3><table class="table edit-table table--compact"><caption class="sr-only">' + esc(set.label) + ' tiers</caption><thead><tr><th scope="col">From qty</th><th scope="col">Label</th><th scope="col">Discount %</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
        set.tiers.map(function (t, i) {
          return '<tr><td>' + num('tierSets.' + k + '.tiers.' + i + '.min', t.min, set.label + ' tier ' + (i + 1) + ' minimum quantity', 1) + '</td><td><input class="input input--sm" data-path="tierSets.' + k + '.tiers.' + i + '.label" value="' + esc(t.label) + '" aria-label="' + esc(set.label) + ' tier ' + (i + 1) + ' label"></td><td>' + num('tierSets.' + k + '.tiers.' + i + '.discountPct', t.discountPct, set.label + ' tier ' + (i + 1) + ' discount percent') + '</td>' +
            '<td>' + (i > 0 ? '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-tier="' + k + '-' + i + '" aria-label="Remove tier">' + icon('x') + '</button>' : '') + '</td></tr>';
        }).join('') + '</tbody></table><button type="button" class="btn btn--ghost btn--sm" data-add-tier="' + k + '">' + icon('plus', 'icon--sm') + 'Add tier</button></div>';
    }).join('');

    var methodRows = ['dtf', 'screen'].map(function (m) {
      var pm = r.printMethods[m];
      return '<tr><th scope="row">' + esc(pm.label) + '</th>' + AREAS.map(function (a) { return '<td>' + num('printMethods.' + m + '.areaPrices.' + a, pm.areaPrices[a] || 0, pm.label + ' ' + a + ' price') + '</td>'; }).join('') +
        '<td>' + num('printMethods.' + m + '.setupFeePerArea', pm.setupFeePerArea || 0, pm.label + ' setup fee') + '</td><td>' + num('printMethods.' + m + '.minQty', pm.minQty || 1, pm.label + ' minimum quantity', 1) + '</td></tr>';
    }).join('');

    el.innerHTML = '<div class="a-head"><p>All values are <strong>placeholders</strong> for the MKS team to replace. Saved changes apply to the storefront immediately (in this browser).</p><span class="badge badge--placeholder">Placeholder pricing</span></div>' +
      '<div class="detail"><div>' +
      '<section class="panel"><div class="panel__head"><h2>Custom-print prices per piece (' + esc(fmt.currencySymbol()) + ')</h2></div><div class="panel__body"><div class="table-wrap"><table class="table edit-table table--compact"><caption class="sr-only">Print price by method and location</caption><thead><tr><th scope="col">Method</th>' + AREAS.map(function (a) { return '<th scope="col">' + esc(r.printAreas[a].label) + '</th>'; }).join('') + '<th scope="col">Setup / location</th><th scope="col">Min qty</th></tr></thead><tbody>' + methodRows + '</tbody></table></div>' +
      '<p class="help mt-1">UV (shields) and large-format (banners) are priced through product options and banner materials below.</p></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Quantity tiers</h2></div><div class="panel__body">' + tierHtml + '</div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Size surcharges</h2></div><div class="panel__body"><div class="field-row field-row--3">' + Object.keys(r.sizeSurcharges).map(function (s) { return '<div class="field"><label class="label" for="ss-' + s + '">' + s + ' (+' + esc(fmt.currencySymbol()) + ')</label><input class="input" id="ss-' + s + '" type="number" min="0" data-path="sizeSurcharges.' + s + '" value="' + r.sizeSurcharges[s] + '"></div>'; }).join('') + '</div></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Banners</h2></div><div class="panel__body"><table class="table edit-table table--compact"><caption class="sr-only">Banner materials</caption><thead><tr><th scope="col">Material</th><th scope="col">Per sq ft</th><th scope="col">Note</th></tr></thead><tbody>' +
      Object.keys(r.banner.materials).map(function (k) { var m = r.banner.materials[k]; return '<tr><td><input class="input input--sm" data-path="banner.materials.' + k + '.label" value="' + esc(m.label) + '" aria-label="Material name"></td><td>' + num('banner.materials.' + k + '.perSqft', m.perSqft, m.label + ' price per square foot') + '</td><td><input class="input input--sm" data-path="banner.materials.' + k + '.note" value="' + esc(m.note) + '" aria-label="Note"></td></tr>'; }).join('') +
      '</tbody></table><table class="table edit-table table--compact mt-2"><caption class="sr-only">Banner finishing</caption><thead><tr><th scope="col">Finishing</th><th scope="col">Flat price per banner</th></tr></thead><tbody>' +
      Object.keys(r.banner.finishing).map(function (k) { var f = r.banner.finishing[k]; return '<tr><td>' + esc(f.label) + '</td><td>' + num('banner.finishing.' + k + '.flat', f.flat, f.label + ' price') + '</td></tr>'; }).join('') + '</tbody></table>' +
      '<div class="field mt-2" style="max-width:240px"><label class="label" for="b-min">Minimum billable sq ft</label><input class="input" id="b-min" type="number" min="0" data-path="banner.minSqft" value="' + r.banner.minSqft + '"></div></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Quotes &amp; delivery</h2></div><div class="panel__body"><div class="field-row"><div class="field"><label class="label" for="qr-q">Quote required above (pieces per line)</label><input class="input" id="qr-q" type="number" min="1" data-path="quoteRules.maxInstantQty" value="' + r.quoteRules.maxInstantQty + '"></div>' +
      '<div class="field"><label class="label" for="qr-b">Quote required for banners above (sq ft)</label><input class="input" id="qr-b" type="number" min="1" data-path="quoteRules.maxInstantBannerSqft" value="' + r.quoteRules.maxInstantBannerSqft + '"></div></div>' +
      '<table class="table edit-table table--compact mt-2"><caption class="sr-only">Delivery methods</caption><thead><tr><th scope="col">Delivery method</th><th scope="col">Fee</th><th scope="col">Customer note</th></tr></thead><tbody>' +
      r.shippingMethods.map(function (m, i) { return '<tr><td><input class="input input--sm" data-path="shippingMethods.' + i + '.label" value="' + esc(m.label) + '" aria-label="Delivery method name"></td><td>' + num('shippingMethods.' + i + '.fee', m.fee, m.label + ' fee') + '</td><td><input class="input input--sm" data-path="shippingMethods.' + i + '.note" value="' + esc(m.note) + '" aria-label="Note"></td></tr>'; }).join('') + '</tbody></table></div></section>' +
      '</div><aside><section class="panel" style="position:sticky;top:80px"><div class="panel__head"><h2>Live calculator</h2></div><div class="panel__body" id="calc"></div></section></aside></div>';
    calc();
  }

  function calc() {
    var box = ui.qs('#calc');
    var state = box.dataset.state ? JSON.parse(box.dataset.state) : { pid: 'p-classic-tee', qty: 24, method: 'dtf', areas: ['front'] };
    var p = MKS.api.catalog.productSync(state.pid);
    var cfg = { color: p.colors[0], options: MKS.pricing.defaultOptions(p), qty: state.qty, sizes: p.pricingModel === 'garment' ? { M: state.qty } : null, areas: p.customization && p.customization.mode === 'garment' ? state.areas : [], method: state.method, dimensions: { width: 6, height: 3, material: Object.keys(r.banner.materials)[0], finishing: 'eyelets' } };
    var est = MKS.pricing.estimate(p, cfg, r);
    var customGarments = ['p-classic-tee', 'p-oversized-tee', 'p-pullover-hoodie', 'p-staff-polo', 'p-dtf-transfer', 'p-flex-banner', 'p-never-give-up'];
    box.innerHTML = '<div class="field"><label class="label" for="c-p">Product</label><select class="select select--sm" id="c-p">' + customGarments.map(function (id) { var x = MKS.api.catalog.productSync(id); return x ? '<option value="' + id + '"' + (id === state.pid ? ' selected' : '') + '>' + esc(x.name) + '</option>' : ''; }).join('') + '</select></div>' +
      '<div class="field"><label class="label" for="c-q">Quantity</label><input class="input input--sm" id="c-q" type="number" min="1" value="' + state.qty + '"></div>' +
      (p.customization && p.customization.mode === 'garment' ? '<div class="field"><label class="label" for="c-m">Method</label><select class="select select--sm" id="c-m">' + p.customization.methods.map(function (m) { return '<option value="' + m + '"' + (m === state.method ? ' selected' : '') + '>' + esc(r.printMethods[m].label) + '</option>'; }).join('') + '</select></div>' +
        '<fieldset class="field"><legend class="label">Locations</legend><div class="chips">' + p.customization.areas.map(function (a) { return '<label class="chip"><input type="checkbox" data-carea="' + a + '"' + (state.areas.indexOf(a) > -1 ? ' checked' : '') + '><span class="chip__box">' + esc(r.printAreas[a].label) + '</span></label>'; }).join('') + '</div></fieldset>' : '') +
      '<hr style="margin:12px 0">' + est.lines.map(function (l) { return '<div class="summary-line small' + (l.info ? ' muted' : '') + '"><span>' + esc(l.label) + '</span><span>' + fmt.money(l.amount) + '</span></div>'; }).join('') +
      (est.tierDiscount ? '<div class="summary-line summary-line--discount small"><span>' + esc(est.tier.label) + ' (' + est.tier.discountPct + '%)</span><span>− ' + fmt.money(est.tierDiscount) + '</span></div>' : '') +
      (est.setupFees ? '<div class="summary-line small"><span>Setup fees</span><span>' + fmt.money(est.setupFees) + '</span></div>' : '') +
      '<div class="summary-total"><span>Total<br><span class="small muted">' + fmt.money(est.unitAvg) + ' / pc</span></span><strong>' + (est.valid ? fmt.money(est.total) : '—') + '</strong></div>' +
      est.errors.map(function (e) { return '<p class="error-msg mt-1">' + esc(e) + '</p>'; }).join('') +
      (est.requiresQuote ? '<p class="small mt-1"><span class="badge badge--quote">Quote required</span></p>' : '') +
      '<p class="help mt-1 mb-0">Uses the values on this page (saved or not).</p>';
    box.dataset.state = JSON.stringify(state);
  }

  function setPath(path, value) {
    var parts = path.split('.'), o = r;
    for (var i = 0; i < parts.length - 1; i++) o = o[parts[i]];
    o[parts[parts.length - 1]] = value;
  }
  el.addEventListener('input', function (e) {
    var t = e.target;
    if (t.dataset.path) { setPath(t.dataset.path, t.type === 'number' ? Number(t.value) : t.value); dirty = true; calc(); return; }
    var box = ui.qs('#calc'), st = JSON.parse(box.dataset.state);
    if (t.id === 'c-q') { st.qty = Math.max(1, parseInt(t.value, 10) || 1); box.dataset.state = JSON.stringify(st); calc(); ui.qs('#c-q').focus(); }
  });
  el.addEventListener('change', function (e) {
    var t = e.target, box = ui.qs('#calc'), st = JSON.parse(box.dataset.state);
    if (t.id === 'c-p') { st.pid = t.value; var p = MKS.api.catalog.productSync(t.value); st.method = p.customization ? p.customization.methods[0] : null; st.areas = p.customization && p.customization.areas.length ? [p.customization.areas[0]] : []; }
    else if (t.id === 'c-m') st.method = t.value;
    else if (t.dataset.carea) { if (t.checked) st.areas.push(t.dataset.carea); else st.areas = st.areas.filter(function (a) { return a !== t.dataset.carea; }); }
    else return;
    box.dataset.state = JSON.stringify(st); calc();
  });
  el.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-add-tier]'))) { var set = r.tierSets[t.dataset.addTier].tiers; var last = set[set.length - 1]; set.push({ min: last.min * 2, discountPct: last.discountPct + 5, label: 'New tier' }); dirty = true; render(); }
    if ((t = e.target.closest('[data-del-tier]'))) { var ij = t.dataset.delTier.split('-'); r.tierSets[ij[0]].tiers.splice(Number(ij[1]), 1); dirty = true; render(); }
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-save]')) return;
    var problems = [];
    Object.keys(r.tierSets).forEach(function (k) {
      var t = r.tierSets[k].tiers;
      t.sort(function (a, b) { return a.min - b.min; });
      if (t[0].min > 1) problems.push(r.tierSets[k].label + ': the first tier must start at quantity 1 or lower.');
      t.forEach(function (x) { if (x.discountPct < 0 || x.discountPct > 90) problems.push(r.tierSets[k].label + ': discounts must be between 0 and 90%.'); });
    });
    if (problems.length) { ui.toast(problems[0], { type: 'error', timeout: 6000 }); return; }
    MKS.api.pricing.save(r).then(function () { dirty = false; ui.toast('Pricing saved — the storefront uses the new rules.', { type: 'success' }); render(); });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  render();
});
