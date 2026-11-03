/* Custom printing builder.
 * URL params: ?product=slug  ?color=id  ?design=savedDesignId  ?cartItem=cartLineId
 * Only options that apply to the selected product are rendered (driven by product.customization.mode):
 *   garment    → colour, options, quantity per size, print locations, method, artwork per location
 *   sheet      → transfer size/length, quantity, artwork
 *   dimensions → width × height, material, finishing, quantity, artwork
 *   fixed      → size option, quantity, artwork
 *   shield     → size, personalised text lines, quantity, logo artwork
 */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url;
  var form = ui.qs('#builder-form');
  var stage = ui.qs('#stage');
  var rules = MKS.api.pricing.rulesSync();
  var products = [];
  var product = null;
  var state = null;
  var editingCartId = ui.param('cartItem');
  var dirty = false;

  function blankState(p, keep) {
    keep = keep || {};
    var c = p.customization;
    var s = {
      productId: p.id, color: p.colors.indexOf(keep.color) > -1 ? keep.color : (p.colors[0] || null),
      options: MKS.pricing.defaultOptions(p), sizes: {}, qty: 1,
      areas: [], method: c.methods[0], dimensions: { width: 6, height: 3, material: 'standard-flex', finishing: 'eyelets' },
      personalization: { lines: ['', '', ''] }, art: {}, artworkLater: false, notes: keep.notes || '',
      view: 'front', activeArea: null, designId: null, designName: ''
    };
    if (c.mode === 'garment') {
      s.areas = (keep.areas || []).filter(function (a) { return c.areas.indexOf(a) > -1; });
      if (!s.areas.length) s.areas = [c.areas[0]];
      if (keep.method && c.methods.indexOf(keep.method) > -1) s.method = keep.method;
      var sizes = {};
      Object.keys(keep.sizes || {}).forEach(function (k) { if (p.sizes.indexOf(k) > -1) sizes[k] = keep.sizes[k]; });
      if (!Object.keys(sizes).length) sizes[p.sizes[Math.min(2, p.sizes.length - 1)]] = 1;
      s.sizes = sizes;
      Object.keys(keep.art || {}).forEach(function (a) { if (s.areas.indexOf(a) > -1) s.art[a] = keep.art[a]; });
    } else {
      var key = artAreasFor(p, s)[0];
      var carried = keep.art && (keep.art[key] || keep.art.main || keep.art.front);
      if (carried) s.art[key] = carried;
      s.qty = keep.qty || 1;
    }
    s.activeArea = artAreasFor(p, s)[0] || null;
    return s;
  }
  function artAreasFor(p, s) {
    var mode = p.customization.mode;
    if (mode === 'garment') return s.areas.slice();
    if (mode === 'shield') return ['shield-face'];
    return ['main'];
  }
  function areaLabel(a) {
    if (a === 'main') return product.customization.mode === 'dimensions' ? 'Banner artwork' : product.customization.mode === 'sheet' ? 'Transfer artwork' : 'Artwork';
    if (a === 'shield-face') return 'Logo / artwork';
    return (rules.printAreas[a] || { label: a }).label + ' artwork';
  }
  function config() {
    var mode = product.customization.mode;
    var c = { color: product.colors.length ? state.color : null, options: MKS.clone(state.options) };
    if (mode === 'garment') {
      c.sizes = {};
      Object.keys(state.sizes).forEach(function (k) { if (state.sizes[k] > 0) c.sizes[k] = state.sizes[k]; });
      c.areas = state.areas.slice(); c.method = state.method;
    } else c.qty = state.qty;
    if (mode === 'dimensions') { c.dimensions = MKS.clone(state.dimensions); c.method = 'large-format'; }
    if (mode === 'shield') { c.personalization = { lines: state.personalization.lines.filter(function (l) { return l.trim(); }) }; c.method = 'uv'; }
    return c;
  }
  function artList() {
    return artAreasFor(product, state).filter(function (a) { return state.art[a]; }).map(function (a) {
      var f = state.art[a];
      return { area: a, fileName: f.fileName, fileSize: f.fileSize, type: f.type, preview: f.preview, scale: f.scale, offsetY: f.offsetY };
    });
  }

  /* ---------------- rendering ---------------- */
  function step(n, title, sub, body, id) {
    return '<section class="builder-step"' + (id ? ' id="' + id + '"' : '') + ' aria-labelledby="st-' + n + '"><div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">' + n + '</span><div><h2 id="st-' + n + '">' + title + '</h2>' + (sub ? '<p>' + sub + '</p>' : '') + '</div></div>' + body + '</section>';
  }

  function renderForm() {
    var c = product.customization, mode = c.mode, n = 0, html = '';
    // 1. product
    html += step(++n, 'Product', 'Switching keeps compatible choices.',
      '<div class="options" role="radiogroup" aria-label="Product">' + products.map(function (p) {
        return '<label class="option"><input type="radio" name="product" value="' + p.id + '"' + (p.id === product.id ? ' checked' : '') + '><span class="option__box"><span style="width:44px;height:44px;flex:none">' + MKS.mockup.render(MKS.mockup.forProduct(p)) + '</span><span><span class="option__title">' + esc(p.name) + '</span><span class="option__meta">from ' + fmt.money(p.from.amount) + (p.from.unit === 'per sq ft' ? ' / sq ft' : '') + '</span></span></span></label>';
      }).join('') + '</div><p class="help mt-1"><a href="' + U('product.html?slug=' + product.slug) + '">Product details &amp; specs →</a></p>');

    // colour
    if (mode === 'garment' && product.colors.length) {
      html += step(++n, 'Garment colour', '<span data-color-name>' + esc(ui.colorName(state.color)) + '</span>',
        '<div class="swatches" role="radiogroup" aria-label="Garment colour">' + product.colorList.map(function (col) {
          return '<label class="swatch" title="' + esc(col.name) + '"><input type="radio" name="color" value="' + col.id + '" aria-label="' + esc(col.name) + '"' + (col.id === state.color ? ' checked' : '') + '><span class="swatch__chip" style="background:' + col.hex + '"></span></label>';
        }).join('') + '</div>');
    }

    // options (fabric / sheet size / length / shield size / standee size)
    (product.options || []).forEach(function (o) {
      html += step(++n, esc(o.label), null, '<div class="options" role="radiogroup" aria-label="' + esc(o.label) + '">' + o.values.map(function (v) {
        var quote = (rules.quoteRules.quoteOnlyOptionIds || []).indexOf(v.id) > -1;
        return '<label class="option"><input type="radio" name="opt-' + o.id + '" data-option="' + o.id + '" value="' + v.id + '"' + (state.options[o.id] === v.id ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(v.label) + '</span>' + (quote ? '<span class="option__meta">Priced by quote</span>' : '') + '</span><span class="option__price">' + (v.priceDelta ? '+' + fmt.money(v.priceDelta) : 'Base') + '</span></span></label>';
      }).join('') + '</div>');
    });

    // banner dimensions
    if (mode === 'dimensions') {
      var mats = rules.banner.materials, fins = rules.banner.finishing;
      html += step(++n, 'Size & material', 'Enter the finished size in feet.',
        '<div class="field-row"><div class="field"><label class="label" for="dim-w">Width (ft) <span class="req">*</span></label><input class="input" id="dim-w" name="dim-width" type="number" min="0.5" step="0.5" inputmode="decimal" value="' + state.dimensions.width + '"></div>' +
        '<div class="field"><label class="label" for="dim-h">Height (ft) <span class="req">*</span></label><input class="input" id="dim-h" name="dim-height" type="number" min="0.5" step="0.5" inputmode="decimal" value="' + state.dimensions.height + '"></div></div>' +
        '<p class="help mt-1" id="dim-area"></p>' +
        '<fieldset class="mt-2"><legend class="label mb-1">Material</legend><div class="options">' + Object.keys(mats).map(function (k) {
          return '<label class="option"><input type="radio" name="dim-material" value="' + k + '"' + (state.dimensions.material === k ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(mats[k].label) + '</span><span class="option__meta">' + esc(mats[k].note) + '</span></span><span class="option__price">' + fmt.money(mats[k].perSqft) + '/sq ft</span></span></label>';
        }).join('') + '</div></fieldset>' +
        '<fieldset class="mt-2"><legend class="label mb-1">Finishing</legend><div class="options">' + Object.keys(fins).map(function (k) {
          return '<label class="option"><input type="radio" name="dim-finishing" value="' + k + '"' + (state.dimensions.finishing === k ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span class="option__title">' + esc(fins[k].label) + '</span><span class="option__price">' + (fins[k].flat ? '+' + fmt.money(fins[k].flat) : '—') + '</span></span></label>';
        }).join('') + '</div></fieldset>');
    }

    // shield text
    if (mode === 'shield') {
      html += step(++n, 'Personalised text', 'Up to 3 short lines, printed under the logo.',
        state.personalization.lines.map(function (l, i) {
          return '<div class="field"><label class="label" for="pl-' + i + '">Line ' + (i + 1) + (i === 0 ? ' <span class="opt">(e.g. recipient or award name)</span>' : ' <span class="opt">optional</span>') + '</label><input class="input" id="pl-' + i + '" name="pl-' + i + '" maxlength="26" value="' + esc(l) + '"></div>';
        }).join(''));
    }

    // quantity
    if (mode === 'garment') {
      html += step(++n, 'Quantity by size', 'Mix sizes in one order — the bulk tier uses the total.',
        '<div class="size-grid">' + product.sizes.map(function (s) {
          var q = state.sizes[s] || 0;
          var blank = product.inventory ? product.inventory[state.color + '|' + s] : null;
          var hint = blank === 0 ? 'Restock needed' : (blank != null && blank <= MKS.data.statuses.lowStockThreshold ? 'Low blank stock' : '');
          return '<div class="size-cell' + (q ? ' has-qty' : '') + '"><label for="sz-' + s + '">' + s + '</label><small>' + (rules.sizeSurcharges[s] ? '+' + fmt.money(rules.sizeSurcharges[s]) : '&nbsp;') + '</small><input id="sz-' + s + '" type="number" min="0" max="5000" inputmode="numeric" name="size-' + s + '" value="' + (q || '') + '" placeholder="0" aria-describedby="sz-h-' + s + '"><small id="sz-h-' + s + '">' + hint + '</small></div>';
        }).join('') + '</div><p class="mt-2 mb-0"><strong>Total: <span data-total-qty>0</span> pieces</strong> <span class="small muted" data-min-note></span></p>' +
        '<p class="help">Blank stock hints are sample data. Low stock may add time — the team confirms when reviewing your order.</p>', 'step-qty');
    } else {
      html += step(++n, 'Quantity', product.limits.bulkFrom ? 'Bulk pricing from ' + product.limits.bulkFrom + '+.' : '',
        '<div class="row">' + ui.qtyStepper({ id: 'b-qty', name: 'qty', value: state.qty, min: 1, max: 10000 }) + '<span class="small muted">pieces</span></div>', 'step-qty');
    }

    // print locations + method (garments)
    if (mode === 'garment') {
      var m = rules.printMethods[state.method];
      html += step(++n, 'Print locations', 'Choose one or more. Each location has its own artwork.',
        '<fieldset data-error-for="areas"><legend class="sr-only">Print locations</legend><div class="options">' + c.areas.map(function (a) {
          var price = m && m.areaPrices[a] != null ? m.areaPrices[a] : null;
          return '<label class="option"><input type="checkbox" name="area" value="' + a + '"' + (state.areas.indexOf(a) > -1 ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(rules.printAreas[a].label) + '</span><span class="option__meta">' + esc(rules.printAreas[a].maxSize) + '</span></span><span class="option__price">' + (price != null ? '+' + fmt.money(price) + '/pc' : '') + '</span></span></label>';
        }).join('') + '</div></fieldset>');
      html += step(++n, 'Printing method', c.methods.length > 1 ? 'Only methods available for this product are shown.' : 'Available method for this product.',
        '<div class="options" role="radiogroup" aria-label="Printing method">' + c.methods.map(function (k) {
          var pm = rules.printMethods[k];
          return '<label class="option"><input type="radio" name="method" value="' + k + '"' + (state.method === k ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(pm.label) + '</span><span class="option__meta">' + esc(pm.description) + (pm.minQty > 1 ? ' Min ' + pm.minQty + ' pcs.' : '') + (pm.setupFeePerArea ? ' Setup ' + fmt.money(pm.setupFeePerArea) + ' per location.' : '') + '</span></span></span></label>';
        }).join('') + '</div>');
    }

    // artwork
    html += step(++n, 'Artwork', 'Upload a file for each location. PNG with a transparent background works best.', '<div id="art-areas"></div>' +
      '<label class="check mt-2"><input type="checkbox" name="artworkLater"' + (state.artworkLater ? ' checked' : '') + '><span>I’ll send artwork later — the MKS team will contact me after I order.</span></label>' + ui.uploadNotice, 'step-art');

    // notes
    html += step(++n, 'Notes for the team', 'Optional',
      '<div class="field"><label class="label" for="b-notes">Special instructions <span class="opt">optional</span></label><textarea class="textarea" id="b-notes" name="notes" maxlength="800" placeholder="E.g. print size, colours to match, names and numbers, deadline…">' + esc(state.notes) + '</textarea><p class="help"><span data-notes-count>' + state.notes.length + '</span>/800</p></div>');

    html += '<div class="summary mt-3" id="summary-mobile"></div>';
    form.innerHTML = html;
    renderArt();
    updateAll();
  }

  function renderArt() {
    var areas = artAreasFor(product, state);
    var box = ui.qs('#art-areas');
    if (!areas.length) { box.innerHTML = '<p class="alert alert--warn">' + icon('alert') + 'Choose at least one print location first.</p>'; return; }
    box.innerHTML = areas.map(function (a) {
      var f = state.art[a];
      var inputId = 'art-' + a;
      var head = '<div class="area-art__head"><strong>' + esc(areaLabel(a)) + '</strong>' +
        (f ? '<span class="badge badge--success">' + icon('check') + 'Added</span>' : (state.artworkLater ? '<span class="badge badge--muted">Sending later</span>' : '<span class="badge badge--warn">Needed</span>')) + '</div>';
      if (!f) {
        return '<div class="area-art" data-error-for="art-' + a + '">' + head + '<div class="dropzone"><div class="dropzone__icon">' + icon('upload') + '</div>' +
          '<label for="' + inputId + '"><strong>Choose a file</strong> or drag it here</label><p class="help mb-0">PNG, JPG, SVG, WEBP, PDF, AI or PSD · up to 25 MB</p>' +
          '<input id="' + inputId + '" type="file" data-art-input="' + a + '" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf" aria-label="Upload ' + esc(areaLabel(a)) + '"></div></div>';
      }
      var scale = Math.round((f.scale != null ? f.scale : 0.9) * 100);
      return '<div class="area-art" data-error-for="art-' + a + '">' + head + ui.fileItem(f, 'data-art-remove="' + a + '"') +
        (f.preview ? '<div class="range-row"><label for="sc-' + a + '">Print size</label><input id="sc-' + a + '" type="range" min="30" max="100" step="5" value="' + scale + '" data-art-scale="' + a + '"><output for="sc-' + a + '">' + scale + '%</output></div>' +
          '<div class="range-row"><label for="oy-' + a + '">Position</label><input id="oy-' + a + '" type="range" min="0" max="50" step="2" value="' + (f.offsetY || 0) + '" data-art-y="' + a + '" aria-valuetext="' + (f.offsetY || 0) + '% from top of print area"><output for="oy-' + a + '">' + (f.offsetY ? f.offsetY + '%' : 'Top') + '</output></div>' +
          '<div class="nudge"><button type="button" class="btn btn--ghost btn--sm" data-art-show="' + a + '">' + icon('eye', 'icon--sm') + 'Show on preview</button><button type="button" class="btn btn--ghost btn--sm" data-art-replace="' + a + '">' + icon('refresh', 'icon--sm') + 'Replace file</button></div>'
          : '<p class="help mt-1">No preview for this file type — the team will check it and send a proof.</p><div class="nudge"><button type="button" class="btn btn--ghost btn--sm" data-art-replace="' + a + '">' + icon('refresh', 'icon--sm') + 'Replace file</button></div>') +
        '<input type="file" hidden data-art-input="' + a + '" id="' + inputId + '" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf"></div>';
    }).join('');
  }

  function renderStage() {
    var kind = product.customization.mockup;
    var areas = artAreasFor(product, state);
    var artMap = {};
    areas.forEach(function (a) { var f = state.art[a]; if (f && f.preview) artMap[a] = { src: f.preview, scale: f.scale, offsetY: f.offsetY }; });
    var viewAreas = areas.filter(function (a) { return MKS.mockup.viewForArea(kind, a) === state.view || a === 'main' || a === 'shield-face'; });
    var spec = {
      kind: kind, color: state.color || (product.colors[0]) || 'white', view: state.view, art: artMap,
      areas: viewAreas, activeArea: state.activeArea,
      dims: state.dimensions, lines: product.customization.mode === 'shield' ? state.personalization.lines : null,
      label: product.name + ' preview, ' + state.view + ' view'
    };
    var hasBack = MKS.mockup.hasBack(kind);
    stage.innerHTML = MKS.mockup.render(spec) +
      '<div class="stage__toolbar">' + (hasBack ? '<div class="seg" role="group" aria-label="Preview side"><button type="button" data-view="front" aria-pressed="' + (state.view === 'front') + '">Front</button><button type="button" data-view="back" aria-pressed="' + (state.view === 'back') + '">Back</button></div>' : '<span></span>') +
      '<span class="badge badge--placeholder" style="background:#fff">Preview only</span></div>' +
      '<p class="stage__hint">' + (Object.keys(artMap).length ? 'Dashed boxes show print areas. Final placement is confirmed on your proof.' : 'Upload artwork to see it on the ' + (kind === 'banner' ? 'banner' : kind === 'shield' ? 'shield' : kind === 'sheet' ? 'transfer sheet' : 'garment') + '.') + '</p>';
  }

  function summaryHtml(est) {
    var c = config();
    var mode = product.customization.mode;
    var arts = artAreasFor(product, state);
    var missing = arts.filter(function (a) { return !state.art[a]; });
    var lines = '<div class="summary-line"><span><strong>' + esc(product.name) + '</strong></span><span></span></div>' +
      '<p class="small muted mb-1">' + esc(ui.lineSummary({ productId: product.id, config: c })) + (mode === 'garment' && ui.sizesText(c.sizes) ? '<br>' + esc(ui.sizesText(c.sizes)) : '') + '</p>';
    est.lines.forEach(function (l) { lines += '<div class="summary-line' + (l.info ? ' muted small' : '') + '"><span>' + esc(l.label) + '</span><span>' + fmt.money(l.amount) + '</span></div>'; });
    if (est.tierDiscount) lines += '<div class="summary-line summary-line--discount"><span>Quantity tier: ' + esc(est.tier.label) + ' (' + est.tier.discountPct + '%)</span><span>− ' + fmt.money(est.tierDiscount) + '</span></div>';
    if (est.setupFees) lines += '<div class="summary-line"><span>Screen setup (' + c.areas.length + ' location' + (c.areas.length > 1 ? 's' : '') + ')</span><span>' + fmt.money(est.setupFees) + '</span></div>';
    var alerts = '';
    est.errors.forEach(function (e) { alerts += '<div class="alert alert--danger mt-1">' + icon('alert') + '<span>' + esc(e) + '</span></div>'; });
    est.warnings.forEach(function (w) { alerts += '<div class="alert alert--warn mt-1">' + icon('info') + '<span>' + esc(w) + '</span></div>'; });
    if (est.requiresQuote) alerts += '<div class="alert alert--warn mt-1">' + icon('clipboard') + '<span><strong>Quote required.</strong> ' + esc(est.quoteReasons.join(' ')) + ' You can still add it to your cart — it will be sent as a quote request instead of going to checkout.</span></div>';
    if (est.nextTier && est.valid) alerts += '<div class="tier-hint mt-1">' + icon('zap') + '<span>Add <strong>' + est.nextTier.needed + ' more</strong> to reach the ' + esc(est.nextTier.label.toLowerCase()) + ' tier (' + est.nextTier.discountPct + '% off).</span></div>';
    alerts += '<p class="small mt-1 mb-0">' + icon('image', 'icon--sm') + ' Artwork: ' + (missing.length ? (state.artworkLater ? 'sending later' : '<strong>' + missing.length + ' of ' + arts.length + ' still needed</strong>') : 'all ' + arts.length + ' added') + ' · proof sent before printing.</p>';

    return '<h2 class="card__title">Order summary <span class="badge badge--placeholder">Indicative</span></h2>' + lines +
      '<div class="summary-total"><span>Total<br><span class="small muted">' + (est.qty ? fmt.money(est.unitAvg) + ' avg per piece' : '') + '</span></span><strong>' + (est.valid ? fmt.money(est.total) : '—') + '</strong></div>' +
      alerts +
      '<div class="mt-2"><button type="button" class="btn btn--primary btn--block" data-action="cart">' + icon('cart') + (editingCartId ? 'Update cart item' : 'Add to cart') + '</button>' +
      '<div class="row mt-1" style="gap:8px"><button type="button" class="btn btn--outline btn--sm" style="flex:1" data-action="quote">' + icon('clipboard', 'icon--sm') + 'Request a quote</button><button type="button" class="btn btn--outline btn--sm" style="flex:1" data-action="save">' + icon('save', 'icon--sm') + (state.designId ? 'Update design' : 'Save design') + '</button></div></div>' +
      '<p class="help mt-2 mb-0">Prices are placeholder estimates for review. Final price and timeframe are confirmed after artwork review. Taxes, if any, shown on invoice.</p>';
  }

  function updateAll() {
    var est = MKS.api.pricing.estimate(product, config());
    renderStage();
    var html = summaryHtml(est);
    ui.qs('#summary-desktop').innerHTML = html;
    var sm = ui.qs('#summary-mobile'); if (sm) sm.innerHTML = html;
    ui.qs('#mb-total').textContent = est.valid ? fmt.money(est.total) : '—';
    ui.qs('#mobile-bar').hidden = false;
    var tq = ui.qs('[data-total-qty]'); if (tq) tq.textContent = est.qty;
    var mn = ui.qs('[data-min-note]');
    if (mn) { var pm = rules.printMethods[state.method]; mn.textContent = pm && pm.minQty > 1 ? '(' + pm.label + ' minimum ' + pm.minQty + ')' : ''; }
    var da = ui.qs('#dim-area');
    if (da) da.textContent = est.sqft ? 'Area: ' + (Math.round(est.sqft * 10) / 10) + ' sq ft per banner' + (est.sqft < rules.banner.minSqft ? ' (billed as ' + rules.banner.minSqft + ' sq ft minimum)' : '') : '';
    ui.qsa('.size-cell').forEach(function (cell) { var inp = cell.querySelector('input'); cell.classList.toggle('has-qty', Number(inp.value) > 0); });
    return est;
  }

  /* ---------------- events ---------------- */
  form.addEventListener('change', function (e) {
    var t = e.target;
    dirty = true;
    if (t.name === 'product') { switchProduct(t.value); return; }
    if (t.name === 'color') { state.color = t.value; ui.qs('[data-color-name]').textContent = ui.colorName(t.value); refreshSizeHints(); updateAll(); return; }
    if (t.dataset.option) { state.options[t.dataset.option] = t.value; updateAll(); return; }
    if (t.name === 'area') {
      if (t.checked) { state.areas.push(t.value); state.activeArea = t.value; state.view = MKS.mockup.viewForArea(product.customization.mockup, t.value); }
      else { state.areas = state.areas.filter(function (a) { return a !== t.value; }); delete state.art[t.value]; if (state.activeArea === t.value) state.activeArea = state.areas[0] || null; }
      var order = product.customization.areas; state.areas.sort(function (a, b) { return order.indexOf(a) - order.indexOf(b); });
      renderArt(); updateAll(); return;
    }
    if (t.name === 'method') { state.method = t.value; renderPriceHints(); updateAll(); return; }
    if (t.name === 'dim-material') { state.dimensions.material = t.value; updateAll(); return; }
    if (t.name === 'dim-finishing') { state.dimensions.finishing = t.value; updateAll(); return; }
    if (t.name === 'artworkLater') { state.artworkLater = t.checked; renderArt(); updateAll(); return; }
    if (t.dataset.artInput) { handleFile(t.dataset.artInput, t.files && t.files[0]); return; }
  });
  form.addEventListener('input', function (e) {
    var t = e.target;
    dirty = true;
    if (t.name && t.name.indexOf('size-') === 0) { var v = Math.max(0, Math.min(5000, parseInt(t.value, 10) || 0)); state.sizes[t.name.slice(5)] = v; updateAll(); return; }
    if (t.name === 'qty') { state.qty = Math.max(1, parseInt(t.value, 10) || 1); updateAll(); return; }
    if (t.name === 'dim-width' || t.name === 'dim-height') { state.dimensions[t.name.slice(4)] = t.value; updateAll(); return; }
    if (/^pl-\d$/.test(t.name)) { state.personalization.lines[Number(t.name.slice(3))] = t.value; updateAll(); return; }
    if (t.name === 'notes') { state.notes = t.value; ui.qs('[data-notes-count]').textContent = t.value.length; return; }
    if (t.dataset.artScale) { state.art[t.dataset.artScale].scale = Number(t.value) / 100; t.nextElementSibling.textContent = t.value + '%'; state.activeArea = t.dataset.artScale; showArea(t.dataset.artScale); return; }
    if (t.dataset.artY) { state.art[t.dataset.artY].offsetY = Number(t.value); t.nextElementSibling.textContent = Number(t.value) ? t.value + '%' : 'Top'; state.activeArea = t.dataset.artY; showArea(t.dataset.artY); return; }
  });
  form.addEventListener('click', function (e) {
    var rm = e.target.closest('[data-art-remove]');
    if (rm) { var a = rm.dataset.artRemove; var old = state.art[a]; delete state.art[a]; renderArt(); updateAll(); ui.toast('Artwork removed.', { action: { label: 'Undo', onClick: function () { state.art[a] = old; renderArt(); updateAll(); } } }); var inp = ui.qs('#art-' + a); if (inp) inp.focus(); return; }
    var rp = e.target.closest('[data-art-replace]');
    if (rp) { ui.qs('#art-' + rp.dataset.artReplace).click(); return; }
    var sh = e.target.closest('[data-art-show]');
    if (sh) { state.activeArea = sh.dataset.artShow; showArea(sh.dataset.artShow); stage.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  });
  stage.addEventListener('click', function (e) {
    var v = e.target.closest('[data-view]');
    if (v) { state.view = v.dataset.view; renderStage(); ui.qs('[data-view="' + state.view + '"]', stage).focus(); }
  });
  function showArea(a) { state.view = MKS.mockup.viewForArea(product.customization.mockup, a); updateAll(); }
  function refreshSizeHints() {
    product.sizes.forEach(function (s) {
      var el = ui.qs('#sz-h-' + s); if (!el) return;
      var blank = product.inventory ? product.inventory[state.color + '|' + s] : null;
      el.textContent = blank === 0 ? 'Restock needed' : (blank != null && blank <= MKS.data.statuses.lowStockThreshold ? 'Low blank stock' : '');
    });
  }
  function renderPriceHints() {
    var m = rules.printMethods[state.method];
    ui.qsa('input[name=area]', form).forEach(function (inp) {
      var p = inp.parentNode.querySelector('.option__price');
      p.textContent = m && m.areaPrices[inp.value] != null ? '+' + fmt.money(m.areaPrices[inp.value]) + '/pc' : '';
    });
  }

  function handleFile(area, file) {
    if (!file) return;
    var box = ui.qs('[data-error-for="art-' + area + '"]');
    var dz = box && box.querySelector('.dropzone');
    if (dz) dz.innerHTML = '<div class="loading-block" style="padding:12px"><span class="spinner"></span>Preparing preview…</div>';
    ui.readArtwork(file).then(function (meta) {
      meta.scale = product.customization.mode === 'garment' && (area.indexOf('sleeve') > -1 || area === 'left-chest') ? 1 : 0.9;
      meta.offsetY = 0;
      state.art[area] = meta;
      state.activeArea = area;
      state.view = MKS.mockup.viewForArea(product.customization.mockup, area);
      renderArt(); updateAll();
      ui.toast('“' + meta.fileName + '” added to ' + areaLabel(area).toLowerCase() + '.', { type: 'success' });
      var focusEl = ui.qs('#sc-' + area) || ui.qs('[data-art-remove="' + area + '"]'); if (focusEl) focusEl.focus();
    }).catch(function (err) {
      renderArt();
      var b = ui.qs('[data-error-for="art-' + area + '"]');
      if (b) b.insertAdjacentHTML('beforeend', '<p class="error-msg" role="alert">' + esc(err.message) + '</p>');
    });
  }

  function switchProduct(id) {
    var p = products.filter(function (x) { return x.id === id; })[0];
    if (!p) return;
    var keep = { color: state.color, sizes: state.sizes, areas: state.areas, method: state.method, art: state.art, notes: state.notes, qty: MKS.pricing.totalQty(config()) || 1 };
    product = p;
    state = blankState(p, keep);
    history.replaceState(null, '', location.pathname + '?product=' + p.slug);
    renderForm();
    ui.qs('input[name=product][value="' + id + '"]').focus();
  }

  /* ---------------- actions ---------------- */
  function validateForCart() {
    var est = MKS.api.pricing.estimate(product, config());
    var errors = [];
    est.errors.forEach(function (e) { errors.push(e); });
    var missing = artAreasFor(product, state).filter(function (a) { return !state.art[a]; });
    if (missing.length && !state.artworkLater) errors.push('Add artwork for ' + missing.map(function (a) { return areaLabel(a).replace(' artwork', ''); }).join(', ') + ' — or tick “I’ll send artwork later”.');
    if (product.customization.mode === 'shield' && !state.personalization.lines[0].trim() && !state.art['shield-face']) errors.push('Add a logo or at least one line of text for the shield.');
    return { est: est, errors: errors, missing: missing };
  }
  function showBuilderErrors(errors, missing) {
    var banner = ui.qs('#builder-banner');
    banner.innerHTML = '<div class="alert alert--danger mt-3" role="alert" tabindex="-1">' + icon('alert') + '<div><strong>A few things need attention:</strong><ul class="mb-0">' + errors.map(function (e) { return '<li>' + esc(e) + '</li>'; }).join('') + '</ul></div></div>';
    ui.qsa('.area-art', form).forEach(function (b) { b.classList.remove('is-invalid'); });
    (missing || []).forEach(function (a) { var b = ui.qs('[data-error-for="art-' + a + '"]'); if (b && !state.artworkLater) b.style.borderColor = 'var(--danger)'; });
    var al = banner.firstChild; al.scrollIntoView({ behavior: 'smooth', block: 'center' }); al.focus({ preventScroll: true });
  }
  function payload() {
    return { productId: product.id, config: config(), artwork: artList(), artworkLater: state.artworkLater, notes: state.notes, designId: state.designId };
  }
  function designRecord(name) {
    return { id: state.designId, name: name || state.designName, productId: product.id, productName: product.name, state: MKS.clone(state), config: config(), mockup: { kind: product.customization.mockup, color: state.color || product.colors[0] || 'white' } };
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-action]');
    if (!b) return;
    var act = b.dataset.action;
    ui.qs('#builder-banner').innerHTML = '';
    if (act === 'cart') {
      var v = validateForCart();
      if (v.errors.length) { showBuilderErrors(v.errors, v.missing); return; }
      ui.busy(b, true, editingCartId ? 'Updating…' : 'Adding…');
      var p = payload();
      var call = editingCartId ? MKS.api.cart.update(editingCartId, { config: p.config, artwork: p.artwork, artworkLater: p.artworkLater, notes: p.notes }) : MKS.api.cart.add(p);
      call.then(function () {
        dirty = false;
        if (editingCartId) { location.href = U('cart.html?updated=1'); return; }
        ui.busy(b, false);
        ui.modal({
          title: 'Added to your cart',
          body: '<div class="row" style="flex-wrap:nowrap;align-items:flex-start"><span style="width:84px;flex:none" class="cart-item__img">' + stage.querySelector('svg').outerHTML + '</span><div><p class="mb-1"><strong>' + esc(product.name) + '</strong> — ' + fmt.plural(v.est.qty, 'piece') + ', ' + fmt.money(v.est.total) + ' (indicative).</p>' +
            (v.est.requiresQuote ? '<p class="small mb-1">This item needs a quote, so it will be sent as a quote request from your cart.</p>' : '<p class="small mb-1">Artwork will be checked and a proof sent before printing.</p>') + '</div></div>',
          footer: [
            { label: 'Design another', className: 'btn--ghost', onClick: function (m) { m.close(); state = blankState(product, { color: state.color }); renderForm(); window.scrollTo({ top: 0, behavior: 'smooth' }); } },
            { label: 'Go to cart', className: 'btn--primary', onClick: function () { location.href = U('cart.html'); } }
          ]
        });
      }).catch(function (err) { ui.busy(b, false); showBuilderErrors([err.message]); });
    }
    if (act === 'save') {
      var defName = state.designName || (product.name + (state.color ? ' — ' + ui.colorName(state.color) : '') + ' (' + fmt.date(new Date()) + ')');
      ui.modal({
        title: state.designId ? 'Update saved design' : 'Save this design',
        body: '<form id="save-form" novalidate><div class="field"><label class="label" for="dz-name">Design name <span class="req">*</span></label><input class="input" id="dz-name" name="name" maxlength="80" value="' + esc(defName) + '"></div><p class="help mt-1">Saved designs are kept in this browser (prototype) and appear in My account → Saved designs.</p></form>',
        footer: [{ label: 'Cancel', className: 'btn--ghost' }, { label: 'Save design', className: 'btn--primary', onClick: function (mm, btn) {
          var f = ui.qs('#save-form'), name = ui.qs('#dz-name').value.trim();
          var r = MKS.validate.run({ name: name }, { name: { label: 'Design name', rules: [['required'], ['maxLength', 80]] } });
          if (!r.valid) { ui.showErrors(f, r.errors, { summary: false }); return; }
          ui.busy(btn, true, 'Saving…');
          MKS.api.designs.save(designRecord(name)).then(function (d) {
            state.designId = d.id; state.designName = d.name; dirty = false;
            var qs = new URLSearchParams(location.search); qs.set('design', d.id); qs.delete('product');
            history.replaceState(null, '', location.pathname + '?' + qs.toString());
            mm.close(); updateAll();
            ui.toast('Design saved.', { type: 'success', action: { label: 'View saved designs', href: U('account.html#designs') } });
          }).catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
        } }]
      });
    }
    if (act === 'quote') {
      ui.busy(b, true, 'Preparing…');
      MKS.api.designs.save(designRecord(state.designName || (product.name + ' — quote request'))).then(function (d) {
        dirty = false;
        location.href = U('bulk-order.html?design=' + d.id);
      }).catch(function (err) { ui.busy(b, false); ui.toast(err.message, { type: 'error' }); });
    }
  });

  window.addEventListener('beforeunload', function (e) {
    if (dirty && state && Object.keys(state.art).length) { e.preventDefault(); e.returnValue = ''; }
  });

  /* ---------------- ordering paths ---------------- */
  var PATHS = [
    { id: 'garment', label: 'Printed garments', short: 'T-shirts & more', icon: 'shirt' },
    { id: 'transfers', label: 'Prints only — by quantity', short: 'Transfers / stickers', icon: 'layers' },
    { id: 'meter', label: 'Printing by the metre', short: 'Linear metres', icon: 'ruler' }
  ];
  function isPrintOnly(p) { return !!(p && p.customization && (p.customization.mode === 'transfers' || p.customization.mode === 'meter')); }
  function enabledPaths() {
    var po = rules.printOnly.paths;
    return PATHS.filter(function (p) { return p.id === 'garment' || po[p.id]; });
  }
  function pathTabs(current) {
    return '<nav class="path-switch" aria-label="What would you like to order?">' + enabledPaths().map(function (p) {
      return '<a class="path-tab" href="' + U('customize.html?path=' + p.id) + '"' + (p.id === current ? ' aria-current="page"' : '') + '>' + icon(p.icon) + esc(p.label) + '</a>';
    }).join('') + '</nav>';
  }
  function setHero(path) {
    var h = ui.qs('.page-hero h1'), p = ui.qs('.page-hero p:not(.breadcrumbs)');
    var copy = {
      garment: ['Design your print', 'Choose a garment or product, its colour and sizes, add your artwork and see an indicative price. The MKS team checks every file and sends a proof before printing.'],
      transfers: ['Order prints only', 'DTF transfers / print stickers by the piece — no garment needed. Upload each design, enter its print size and quantity, and see the indicative price per design.'],
      meter: ['Printing by the metre', 'Order printing in linear metres at a chosen roll width. Upload a prepared gang sheet, or individual designs for our team to arrange.'],
      choose: ['What would you like to order?', 'Buy garments with your print, order prints only by the piece, or order printing by the linear metre.']
    }[path];
    if (h) h.textContent = copy[0];
    if (p) p.textContent = copy[1];
    var crumb = ui.qs('.page-hero [aria-current=page]'); if (crumb && path !== 'choose') crumb.textContent = copy[0];
  }
  function showChooser() {
    setHero('choose');
    document.title = 'Choose how to order | MKS Fashion';
    ui.qs('#mobile-bar').hidden = true;
    var builder = ui.qs('#builder');
    builder.className = '';
    var art = {
      garment: MKS.mockup.render({ kind: 'tee', color: 'black', graphic: 'your-design', label: '' }),
      transfers: MKS.mockup.render({ kind: 'sheet', color: 'clear', graphic: 'gang', label: '' }),
      meter: MKS.mockup.render({ kind: 'rollup', color: 'white', graphic: 'rollup', label: '' })
    };
    var cards = {
      garment: ['Buy a T-shirt with custom printing', 'We supply the garment and print your artwork on it.', ['Choose tees, hoodies, polos (plus banners & shields)', 'Pick colour, sizes and quantity per size', 'Choose print locations and method', 'Proof before printing'], 'Design a printed garment'],
      transfers: ['Order prints only — DTF transfers / print stickers', 'You have the garments or products; we print your artwork. No shirt, colour or size needed.', ['Upload one or many designs', 'Enter print width × height (' + rules.printOnly.dimensionUnit + ')', 'Order pieces per design with quantity discounts', 'Heat transfers, or self-adhesive print stickers where configured'], 'Order transfers by quantity'],
      meter: ['Order printing by the metre', 'Pay per linear metre at a chosen roll width — ideal for gang sheets and production runs.', ['Choose material and roll width', 'Upload a prepared gang sheet and the length', 'Or send individual designs for arrangement (layout review)', 'Length tiers for longer runs'], 'Order by linear metre']
    };
    builder.innerHTML = '<div class="path-choices">' + enabledPaths().map(function (p) {
      var c = cards[p.id];
      return '<a class="path-choice" href="' + U('customize.html?path=' + p.id) + '"><div class="path-choice__art" aria-hidden="true">' + art[p.id] + '</div>' +
        '<span class="badge ' + (p.id === 'garment' ? 'badge--custom' : 'badge--dark') + '" style="align-self:flex-start">' + icon(p.icon) + esc(p.id === 'garment' ? 'Garment + print' : 'Prints only') + '</span>' +
        '<h2>' + esc(c[0]) + '</h2><p>' + esc(c[1]) + '</p><ul>' + c[2].map(function (x) { return '<li>' + icon('check', 'icon--sm') + '<span>' + esc(x) + '</span></li>'; }).join('') + '</ul>' +
        '<span class="arrow-link">' + esc(c[3]) + ' ' + icon('arrow-right', 'icon--sm') + '</span></a>';
    }).join('') + '</div>';
  }

  /* ---------------- boot ---------------- */
  MKS.api.catalog.customizable().then(function (list) {
    var printProducts = list.filter(isPrintOnly);
    products = list.filter(function (p) { return !isPrintOnly(p); });
    var designId = ui.param('design');
    var path = ui.param('path');
    var editItem = editingCartId ? MKS.api.cart.snapshot().items.filter(function (i) { return i.id === editingCartId; })[0] : null;
    if (editItem && (editItem.orderType === 'transfer' || editItem.orderType === 'meter')) path = editItem.orderType === 'meter' ? 'meter' : 'transfers';
    var slugP = ui.param('product') ? list.filter(function (x) { return x.slug === ui.param('product'); })[0] : null;
    if (!path && slugP) path = isPrintOnly(slugP) ? (slugP.customization.mode === 'meter' ? 'meter' : 'transfers') : 'garment';
    if (!path && (designId || editItem)) path = 'garment';
    if (path && !enabledPaths().some(function (p) { return p.id === path; })) { ui.toast('That ordering option is not available right now.', { type: 'error' }); path = null; }
    ui.qs('#path-switch').innerHTML = pathTabs(path);
    if (!path) { showChooser(); return; }
    setHero(path);

    if (path === 'transfers' || path === 'meter') {
      document.title = (path === 'meter' ? 'Printing by the metre' : 'Prints only — DTF transfers / print stickers') + ' | MKS Fashion';
      ui.qs('#mobile-bar').remove();
      var pp = printProducts.filter(function (p) { return p.customization.mode === path; })[0];
      if (!pp) { ui.qs('#builder').innerHTML = ui.errorState('This print service is not configured.'); return; }
      if (editItem) ui.qs('#builder-banner').innerHTML = '<div class="alert alert--info mt-3">' + icon('edit') + '<span>You are editing an item in your cart. <a href="' + U('cart.html') + '">Back to cart</a></span></div>';
      MKS.printBuilder.mount({ path: path, product: pp, root: ui.qs('#builder'), banner: ui.qs('#builder-banner'), cartItem: editItem || null });
      return;
    }
    list = products;
    function start(p, s) {
      product = p;
      state = s || blankState(p, { color: ui.param('color') });
      renderForm();
    }
    if (editingCartId) {
      var snap = MKS.api.cart.snapshot();
      var item = snap.items.filter(function (i) { return i.id === editingCartId; })[0];
      var p = item && list.filter(function (x) { return x.id === item.productId; })[0];
      if (!p) { editingCartId = null; ui.toast('That cart item could not be found.', { type: 'error' }); return start(list[0]); }
      var art = {};
      (item.artwork || []).forEach(function (f) { art[f.area] = f; });
      var s = blankState(p, { color: item.config.color, sizes: item.config.sizes, areas: item.config.areas, method: item.config.method, art: art, notes: item.notes, qty: item.qty });
      s.options = item.config.options || s.options;
      if (item.config.dimensions) s.dimensions = item.config.dimensions;
      if (item.config.personalization) s.personalization.lines = (item.config.personalization.lines || []).concat(['', '', '']).slice(0, 3);
      s.artworkLater = item.artworkLater;
      ui.qs('#builder-banner').innerHTML = '<div class="alert alert--info mt-3">' + icon('edit') + '<span>You are editing an item in your cart. <a href="' + U('cart.html') + '">Back to cart</a></span></div>';
      return start(p, s);
    }
    if (designId) {
      return MKS.api.designs.get(designId).then(function (d) {
        var p = list.filter(function (x) { return x.id === d.productId; })[0];
        if (!p) throw new Error('missing');
        var s = Object.assign(blankState(p), d.state);
        s.designId = d.id; s.designName = d.name;
        ui.qs('#builder-banner').innerHTML = '<div class="alert alert--info mt-3">' + icon('save') + '<span>Loaded saved design <strong>' + esc(d.name) + '</strong>. Changes are saved when you choose “Update design”.</span></div>';
        start(p, s);
      }).catch(function () { ui.toast('Saved design not found — starting a new design.', { type: 'error' }); start(list[0]); });
    }
    var slug = ui.param('product');
    var chosen = list.filter(function (x) { return x.slug === slug; })[0];
    if (slug && !chosen) ui.toast('That product can’t be customised — showing the classic tee instead.');
    start(chosen || list[0]);
  }).catch(function (e) { stage.innerHTML = ui.errorState(e.message); });
});
