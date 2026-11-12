/* Admin → Print services: configure print-only ordering (no garment).
 * Ordering units (pieces / linear metres), materials, size bands, roll widths, price per linear metre,
 * minimums & increments, quantity/length tiers and artwork arrangement charges, with live calculators.
 * Saved into pricing.printOnly (+ tierSets.dtf / tierSets.meter). All values are placeholders.
 * Laravel: print_materials, print_size_bands, roll_widths, meter_prices, pricing_tiers, settings.
 */
MKS.admin.page({ key: 'print-services', title: 'Print services', crumb: 'Catalogue' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, PP = MKS.printPricing;
  var r = MKS.api.pricing.rulesSync();
  var po = r.printOnly;
  var dirty = false;
  var calcT = { material: po.materials[0].id, w: 10, h: 10, unit: po.dimensionUnit, qty: 100 };
  var calcM = { material: po.materials[0].id, rollWidth: po.meter.rollWidths[0] ? po.meter.rollWidths[0].id : null, length: 2.5, arrangement: false, designs: 0 };
  shell.setActions('<button type="button" class="btn btn--primary btn--sm" data-save>' + icon('save', 'icon--sm') + 'Save print services</button>');

  function inp(path, v, label, type, extra) {
    if (type === 'checkbox') return '<input type="checkbox" data-path="' + path + '"' + (v ? ' checked' : '') + ' aria-label="' + esc(label) + '">';
    return '<input class="input input--sm" ' + (type === 'number' ? 'type="number" step="any" min="0"' : '') + ' data-path="' + path + '" value="' + esc(v == null ? '' : v) + '" aria-label="' + esc(label) + '"' + (extra || '') + '>';
  }
  function tierEditor(setId, unitLabel) {
    var set = r.tierSets[setId];
    return '<table class="table edit-table table--compact"><caption class="sr-only">' + esc(set.label) + '</caption><thead><tr><th scope="col">From (' + unitLabel + ')</th><th scope="col">Label</th><th scope="col">Discount %</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
      set.tiers.map(function (t, i) {
        return '<tr><td>' + inp('tierSets.' + setId + '.tiers.' + i + '.min', t.min, set.label + ' tier ' + (i + 1) + ' from', 'number') + '</td><td>' + inp('tierSets.' + setId + '.tiers.' + i + '.label', t.label, 'Tier label') + '</td><td>' + inp('tierSets.' + setId + '.tiers.' + i + '.discountPct', t.discountPct, 'Discount percent', 'number') + '</td>' +
          '<td>' + (i ? '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-tier="' + setId + '-' + i + '" aria-label="Remove tier">' + icon('x') + '</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table><button type="button" class="btn btn--ghost btn--sm" data-add-tier="' + setId + '">' + icon('plus', 'icon--sm') + 'Add tier</button>';
  }

  function render() {
    var m = po.meter, t = po.transfers;
    var meterMats = po.materials.filter(function (x) { return x.forMeter; });
    el.innerHTML = '<div class="a-head"><p>Print-only orders have <strong>no garment</strong> and never use garment stock. All values are <strong>placeholders</strong> — saved changes apply to the storefront builder, cart and quotes in this browser.</p><span class="badge badge--placeholder">Placeholder pricing</span></div>' +
      '<div class="detail"><div>' +

      '<section class="panel"><div class="panel__head"><h2>Ordering units</h2></div><div class="panel__body"><div class="options" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">' +
      '<label class="option"><input type="checkbox" data-path="printOnly.paths.transfers"' + (po.paths.transfers ? ' checked' : '') + '><span class="option__box"><span class="option__check"></span><span><span class="option__title">Pieces</span><span class="option__meta">DTF transfers / print stickers ordered by quantity per design</span></span></span></label>' +
      '<label class="option"><input type="checkbox" data-path="printOnly.paths.meter"' + (po.paths.meter ? ' checked' : '') + '><span class="option__box"><span class="option__check"></span><span><span class="option__title">Linear metres</span><span class="option__meta">Printing by the metre at a chosen roll width</span></span></span></label></div>' +
      '<div class="field mt-2" style="max-width:320px"><label class="label" for="ps-unit">Units customers enter design sizes in</label><select class="select" id="ps-unit" data-path="printOnly.dimensionUnit"><option value="cm"' + (po.dimensionUnit === 'cm' ? ' selected' : '') + '>Centimetres (cm)</option><option value="in"' + (po.dimensionUnit === 'in' ? ' selected' : '') + '>Inches (in)</option></select><p class="help">Size bands and roll widths are always stored in cm.</p></div></div></section>' +

      '<section class="panel"><div class="panel__head"><h2>Printing materials</h2><button type="button" class="btn btn--ghost btn--sm" data-add-mat>' + icon('plus', 'icon--sm') + 'Add material</button></div><div class="panel__body"><div class="table-wrap"><table class="table edit-table table--compact mat-table"><caption class="sr-only">Materials</caption><thead><tr><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Adhesive</th><th scope="col">Pieces</th><th scope="col">Metres</th><th scope="col">Piece price ×</th><th scope="col">Active</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
      po.materials.map(function (x, i) {
        var p = 'printOnly.materials.' + i + '.';
        return '<tr><td>' + inp(p + 'label', x.label, 'Material name') + '<span class="sub small muted">' + esc(x.id) + '</span></td><td><select class="select select--sm" data-path="' + p + 'kind" aria-label="Type"><option value="transfer"' + (x.kind === 'transfer' ? ' selected' : '') + '>Transfer</option><option value="sticker"' + (x.kind === 'sticker' ? ' selected' : '') + '>Print sticker</option></select></td>' +
          '<td class="text-center">' + inp(p + 'adhesive', x.adhesive, 'Self-adhesive', 'checkbox') + '</td><td class="text-center">' + inp(p + 'forPieces', x.forPieces, 'Sold by pieces', 'checkbox') + '</td><td class="text-center">' + inp(p + 'forMeter', x.forMeter, 'Sold by metre', 'checkbox') + '</td>' +
          '<td>' + inp(p + 'pieceMultiplier', x.pieceMultiplier, 'Piece price multiplier', 'number') + '</td><td class="text-center">' + inp(p + 'active', x.active, 'Active', 'checkbox') + '</td>' +
          '<td>' + (po.materials.length > 1 ? '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-mat="' + i + '" aria-label="Remove ' + esc(x.label) + '">' + icon('trash') + '</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div><p class="help mt-1 mb-0">Only materials marked <strong>adhesive</strong> are described to customers as self-adhesive stickers.</p>' +
      po.materials.map(function (x, i) { return '<div class="field mt-1"><label class="label small" for="mn-' + i + '">Customer note — ' + esc(x.label) + '</label><input class="input input--sm" id="mn-' + i + '" data-path="printOnly.materials.' + i + '.note" value="' + esc(x.note) + '"></div>'; }).join('') + '</div></section>' +

      '<section class="panel"><div class="panel__head"><h2>Pieces — size bands &amp; per-piece prices</h2><button type="button" class="btn btn--ghost btn--sm" data-add-band>' + icon('plus', 'icon--sm') + 'Add band</button></div><div class="panel__body"><div class="table-wrap"><table class="table edit-table table--compact"><caption class="sr-only">Size bands</caption><thead><tr><th scope="col">Band</th><th scope="col">Max width (cm)</th><th scope="col">Max height (cm)</th><th scope="col">Price per piece (' + esc(fmt.currencySymbol()) + ')</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
      t.sizeBands.map(function (b, i) {
        var p = 'printOnly.transfers.sizeBands.' + i + '.';
        return '<tr><td>' + inp(p + 'label', b.label, 'Band name') + '</td><td>' + inp(p + 'maxW', b.maxW, 'Max width cm', 'number') + '</td><td>' + inp(p + 'maxH', b.maxH, 'Max height cm', 'number') + '</td><td>' + inp(p + 'price', b.price, 'Price per piece', 'number') + '</td><td>' + (t.sizeBands.length > 1 ? '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-band="' + i + '" aria-label="Remove band">' + icon('x') + '</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div><p class="help mt-1">A design uses the smallest band it fits (rotation allowed). Designs bigger than the largest band are flagged “Layout review required”.</p>' +
      '<div class="field-row field-row--3"><div class="field"><label class="label" for="ps-minq">Minimum pieces per design</label><input class="input" id="ps-minq" type="number" min="1" data-path="printOnly.transfers.minQtyPerDesign" value="' + t.minQtyPerDesign + '"></div>' +
      '<div class="field"><label class="label" for="ps-step">Quantity increment</label><input class="input" id="ps-step" type="number" min="1" data-path="printOnly.transfers.qtyStep" value="' + t.qtyStep + '"></div>' +
      '<div class="field"><label class="label" for="ps-maxq">Quote above (pcs per design)</label><input class="input" id="ps-maxq" type="number" min="1" data-path="printOnly.transfers.maxInstantQtyPerDesign" value="' + t.maxInstantQtyPerDesign + '"></div></div>' +
      '<h3 class="h4 mt-3">Quantity discounts (per design, pieces)</h3>' + tierEditor('dtf', 'pcs') + '</div></section>' +

      '<section class="panel"><div class="panel__head"><h2>Linear metres — roll widths &amp; prices</h2><button type="button" class="btn btn--ghost btn--sm" data-add-roll>' + icon('plus', 'icon--sm') + 'Add roll width</button></div><div class="panel__body">' +
      '<p class="unit-note">' + icon('info', 'icon--sm') + ' A linear metre is 1 m of roll <strong>length</strong> at the roll width — not a square metre.</p>' +
      '<div class="table-wrap"><table class="table edit-table table--compact"><caption class="sr-only">Roll widths</caption><thead><tr><th scope="col">Roll</th><th scope="col">Width (cm)</th><th scope="col">Active</th>' + meterMats.map(function (x) { return '<th scope="col">' + esc(x.label) + ' (' + esc(fmt.currencySymbol()) + ' / linear m)</th>'; }).join('') + '<th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
      m.rollWidths.map(function (rw, i) {
        var p = 'printOnly.meter.rollWidths.' + i + '.';
        return '<tr><td>' + inp(p + 'label', rw.label, 'Roll name') + '</td><td>' + inp(p + 'widthCm', rw.widthCm, 'Width cm', 'number') + '</td><td class="text-center">' + inp(p + 'active', rw.active, 'Active', 'checkbox') + '</td>' +
          meterMats.map(function (x) { var row = m.pricePerMeter[x.id] || {}; return '<td>' + inp('printOnly.meter.pricePerMeter.' + x.id + '.' + rw.id, row[rw.id] == null ? '' : row[rw.id], x.label + ' price per linear metre on ' + rw.label, 'number', ' placeholder="Not offered"') + '</td>'; }).join('') +
          '<td>' + (m.rollWidths.length > 1 ? '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-roll="' + i + '" aria-label="Remove roll width">' + icon('x') + '</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div><p class="help mt-1">Leave a price empty if that material is not offered on that roll.</p>' +
      '<div class="field-row field-row--3"><div class="field"><label class="label" for="ps-minl">Minimum length (linear m)</label><input class="input" id="ps-minl" type="number" step="any" min="0.1" data-path="printOnly.meter.minLength" value="' + m.minLength + '"></div>' +
      '<div class="field"><label class="label" for="ps-lstep">Length increment (m)</label><input class="input" id="ps-lstep" type="number" step="any" min="0.01" data-path="printOnly.meter.lengthStep" value="' + m.lengthStep + '"></div>' +
      '<div class="field"><label class="label" for="ps-maxl">Quote above (linear m)</label><input class="input" id="ps-maxl" type="number" step="any" min="1" data-path="printOnly.meter.maxInstantLength" value="' + m.maxInstantLength + '"></div></div>' +
      '<label class="check mt-2"><input type="checkbox" data-path="printOnly.meter.allowDecimal"' + (m.allowDecimal ? ' checked' : '') + '><span>Allow decimal lengths (e.g. 2.5 m)</span></label>' +
      '<h3 class="h4 mt-3">Length tiers (linear metres)</h3>' + tierEditor('meter', 'm') +
      '<h3 class="h4 mt-3">Artwork arrangement service</h3><label class="check"><input type="checkbox" data-path="printOnly.meter.arrangement.enabled"' + (m.arrangement.enabled ? ' checked' : '') + '><span>Offer arrangement (always triggers a layout review)</span></label>' +
      '<div class="field-row field-row--3 mt-1"><div class="field"><label class="label" for="ps-al">Label</label><input class="input" id="ps-al" data-path="printOnly.meter.arrangement.label" value="' + esc(m.arrangement.label) + '"></div>' +
      '<div class="field"><label class="label" for="ps-af">Flat charge (' + esc(fmt.currencySymbol()) + ')</label><input class="input" id="ps-af" type="number" min="0" data-path="printOnly.meter.arrangement.flatFee" value="' + m.arrangement.flatFee + '"></div>' +
      '<div class="field"><label class="label" for="ps-ad">Per design (' + esc(fmt.currencySymbol()) + ')</label><input class="input" id="ps-ad" type="number" min="0" data-path="printOnly.meter.arrangement.perDesignFee" value="' + m.arrangement.perDesignFee + '"></div></div></div></section>' +

      '</div><aside><section class="panel" style="position:sticky;top:80px"><div class="panel__head"><h2>Live calculators</h2></div><div class="panel__body" id="ps-calc"></div></section></aside></div>';
    calc();
  }

  function calc() {
    var box = ui.qs('#ps-calc');
    if (!box) return;
    var prodT = MKS.api.catalog.productSync('p-dtf-transfer'), prodM = MKS.api.catalog.productSync('p-dtf-gang');
    var eT = MKS.printPricing.transfer(prodT, { material: calcT.material, design: { name: 'Calc', width: calcT.w, height: calcT.h, unit: po.dimensionUnit }, qty: calcT.qty }, r);
    var designs = []; for (var i = 0; i < calcM.designs; i++) designs.push({ name: 'D' + i, width: 10, height: 10, unit: 'cm', repeat: 1 });
    var eM = MKS.printPricing.meter(prodM, { material: calcM.material, rollWidth: calcM.rollWidth, length: calcM.length, artworkMode: calcM.designs ? 'individual' : 'gang', designs: designs, arrangement: calcM.arrangement }, r);
    function res(e, unit) {
      if (!e.valid) return e.errors.map(function (x) { return '<p class="error-msg">' + esc(x) + '</p>'; }).join('');
      return e.lines.map(function (l) { return '<div class="summary-line small"><span>' + esc(l.label) + '</span><span>' + fmt.money(l.amount) + '</span></div>'; }).join('') +
        (e.tierDiscount ? '<div class="summary-line summary-line--discount small"><span>' + esc(e.tier.label) + ' (' + e.tier.discountPct + '%)</span><span>− ' + fmt.money(e.tierDiscount) + '</span></div>' : '') +
        '<div class="summary-line"><strong>Total</strong><strong>' + (e.priced === false || (e.layoutReview && unit === 'pcs') ? 'Layout review' : fmt.money(e.total)) + '</strong></div>' +
        (e.quoteReasons.length ? '<p class="small mb-0">' + icon('clipboard', 'icon--sm') + ' ' + esc(e.quoteReasons.join(' ')) + '</p>' : '');
    }
    var matOpts = function (scope, cur) { return po.materials.filter(function (x) { return scope === 'm' ? x.forMeter : x.forPieces; }).map(function (x) { return '<option value="' + x.id + '"' + (x.id === cur ? ' selected' : '') + '>' + esc(x.label) + '</option>'; }).join(''); };
    box.innerHTML = '<h3 class="h4">Pieces</h3><div class="field"><label class="label small" for="ct-m">Material</label><select class="select select--sm" id="ct-m" data-ct="material">' + matOpts('p', calcT.material) + '</select></div>' +
      '<div class="field-row field-row--3" style="grid-template-columns:1fr 1fr 1fr"><div class="field"><label class="label small" for="ct-w">W (' + po.dimensionUnit + ')</label><input class="input input--sm" id="ct-w" type="number" data-ct="w" value="' + calcT.w + '"></div><div class="field"><label class="label small" for="ct-h">H (' + po.dimensionUnit + ')</label><input class="input input--sm" id="ct-h" type="number" data-ct="h" value="' + calcT.h + '"></div><div class="field"><label class="label small" for="ct-q">Pcs</label><input class="input input--sm" id="ct-q" type="number" data-ct="qty" value="' + calcT.qty + '"></div></div>' +
      (eT.band ? '<p class="small mb-1">Band: <strong>' + esc(eT.band.label) + '</strong></p>' : '') + res(eT, 'pcs') +
      '<hr><h3 class="h4">Linear metres</h3><div class="field"><label class="label small" for="cm-m">Material</label><select class="select select--sm" id="cm-m" data-cm="material">' + matOpts('m', calcM.material) + '</select></div>' +
      '<div class="field"><label class="label small" for="cm-r">Roll width</label><select class="select select--sm" id="cm-r" data-cm="rollWidth">' + po.meter.rollWidths.map(function (rw) { return '<option value="' + rw.id + '"' + (rw.id === calcM.rollWidth ? ' selected' : '') + '>' + esc(rw.label + ' ' + rw.widthCm + ' cm') + '</option>'; }).join('') + '</select></div>' +
      '<div class="field-row" style="grid-template-columns:1fr 1fr"><div class="field"><label class="label small" for="cm-l">Length (m)</label><input class="input input--sm" id="cm-l" type="number" step="any" data-cm="length" value="' + calcM.length + '"></div><div class="field"><label class="label small" for="cm-d">Individual designs</label><input class="input input--sm" id="cm-d" type="number" min="0" data-cm="designs" value="' + calcM.designs + '"></div></div>' +
      '<label class="check small mt-1"><input type="checkbox" data-cm="arrangement"' + (calcM.arrangement ? ' checked' : '') + '><span>Arrangement service</span></label>' + res(eM, 'm') +
      '<p class="help mt-1 mb-0">Uses the values on this page, saved or not.</p>';
  }

  function setPath(path, value) {
    var parts = path.split('.'), o = r;
    for (var i = 0; i < parts.length - 1; i++) { if (o[parts[i]] == null) o[parts[i]] = {}; o = o[parts[i]]; }
    o[parts[parts.length - 1]] = value;
  }
  function onField(t) {
    if (!t.dataset.path) return false;
    var v = t.type === 'checkbox' ? t.checked : t.type === 'number' ? (t.value === '' ? null : Number(t.value)) : t.value;
    setPath(t.dataset.path, v);
    if (/pricePerMeter/.test(t.dataset.path) && v == null) { var p = t.dataset.path.split('.'); delete r.printOnly.meter.pricePerMeter[p[3]][p[4]]; }
    dirty = true;
    return true;
  }
  el.addEventListener('input', function (e) {
    var t = e.target;
    if (t.dataset.ct) { calcT[t.dataset.ct] = t.type === 'number' ? Number(t.value) : t.value; calc(); ui.qs('#' + t.id).focus(); return; }
    if (t.dataset.cm && t.type !== 'checkbox') { calcM[t.dataset.cm] = t.type === 'number' ? Number(t.value) : t.value; calc(); ui.qs('#' + t.id).focus(); return; }
    if (t.type !== 'checkbox' && t.tagName !== 'SELECT' && onField(t)) calc();
  });
  el.addEventListener('change', function (e) {
    var t = e.target;
    if (t.dataset.ct && t.tagName === 'SELECT') { calcT.material = t.value; calc(); return; }
    if (t.dataset.cm) { calcM[t.dataset.cm] = t.type === 'checkbox' ? t.checked : t.tagName === 'SELECT' ? t.value : Number(t.value); calc(); return; }
    if ((t.type === 'checkbox' || t.tagName === 'SELECT') && onField(t)) { if (t.id === 'ps-unit' || /forMeter|forPieces/.test(t.dataset.path)) render(); else calc(); }
  });
  el.addEventListener('click', function (e) {
    var b;
    if (e.target.closest('[data-add-mat]')) {
      var id = 'mat-' + Date.now().toString(36).slice(-4);
      po.materials.push({ id: id, label: 'New material', kind: 'transfer', adhesive: false, active: false, forPieces: true, forMeter: true, pieceMultiplier: 1, note: '' });
      po.meter.pricePerMeter[id] = {};
      dirty = true; render(); return;
    }
    if ((b = e.target.closest('[data-del-mat]'))) { var mm = po.materials.splice(Number(b.dataset.delMat), 1)[0]; delete po.meter.pricePerMeter[mm.id]; dirty = true; render(); return; }
    if (e.target.closest('[data-add-band]')) { var last = po.transfers.sizeBands[po.transfers.sizeBands.length - 1]; po.transfers.sizeBands.push({ id: 'b' + Date.now().toString(36).slice(-4), label: 'New band', maxW: last.maxW + 10, maxH: last.maxH + 10, price: last.price + 100 }); dirty = true; render(); return; }
    if ((b = e.target.closest('[data-del-band]'))) { po.transfers.sizeBands.splice(Number(b.dataset.delBand), 1); dirty = true; render(); return; }
    if (e.target.closest('[data-add-roll]')) { po.meter.rollWidths.push({ id: 'rw' + Date.now().toString(36).slice(-4), label: 'New roll', widthCm: 40, active: false }); dirty = true; render(); return; }
    if ((b = e.target.closest('[data-del-roll]'))) {
      var rw = po.meter.rollWidths.splice(Number(b.dataset.delRoll), 1)[0];
      Object.keys(po.meter.pricePerMeter).forEach(function (k) { delete po.meter.pricePerMeter[k][rw.id]; });
      if (calcM.rollWidth === rw.id) calcM.rollWidth = po.meter.rollWidths[0].id;
      dirty = true; render(); return;
    }
    if ((b = e.target.closest('[data-add-tier]'))) { var ts = r.tierSets[b.dataset.addTier].tiers, lt = ts[ts.length - 1]; ts.push({ min: lt.min ? lt.min * 2 : 10, discountPct: Math.min(90, lt.discountPct + 5), label: 'New tier' }); dirty = true; render(); return; }
    if ((b = e.target.closest('[data-del-tier]'))) { var ij = b.dataset.delTier.split('-'); r.tierSets[ij[0]].tiers.splice(Number(ij[1]), 1); dirty = true; render(); }
  });

  function validate() {
    var p = [];
    if (!po.materials.some(function (m) { return m.active; })) p.push('Keep at least one active material.');
    po.transfers.sizeBands.forEach(function (b) { if (!(b.maxW > 0 && b.maxH > 0)) p.push('Band “' + b.label + '” needs a width and height above 0.'); if (!(b.price >= 0)) p.push('Band “' + b.label + '” needs a price.'); });
    po.meter.rollWidths.forEach(function (rw) { if (!(rw.widthCm > 0)) p.push('Roll “' + rw.label + '” needs a width above 0.'); });
    if (po.paths.meter && !po.meter.rollWidths.some(function (rw) { return rw.active; })) p.push('Printing by the metre needs at least one active roll width.');
    if (!(po.meter.minLength > 0)) p.push('Minimum length must be above 0.');
    if (!(po.meter.lengthStep > 0)) p.push('Length increment must be above 0.');
    if (!(po.transfers.minQtyPerDesign >= 1) || !(po.transfers.qtyStep >= 1)) p.push('Minimum pieces and quantity increment must be at least 1.');
    ['dtf', 'meter'].forEach(function (k) {
      var ts = r.tierSets[k].tiers; ts.sort(function (a, b) { return a.min - b.min; });
      if (ts[0].min > (k === 'meter' ? po.meter.minLength : 1)) p.push(r.tierSets[k].label + ': the first tier must start at or below the minimum.');
      ts.forEach(function (x) { if (x.discountPct < 0 || x.discountPct > 90) p.push(r.tierSets[k].label + ': discounts must be 0–90%.'); });
    });
    return p;
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-save]')) return;
    var problems = validate();
    if (problems.length) { ui.toast(problems[0], { type: 'error', timeout: 6000 }); return; }
    MKS.api.pricing.save(r).then(function () { dirty = false; ui.toast('Print services saved — the builder uses the new settings.', { type: 'success' }); render(); });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  render();
});
