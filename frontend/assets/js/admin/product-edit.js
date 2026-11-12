/* Admin product editor: general, variants & options, images, inventory, pricing, customisation.
 * Saves to the same store the storefront reads, so edits appear on the site immediately.
 */
MKS.admin.page({ key: 'products', title: 'Edit product', crumb: 'Catalogue / Products' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon;
  var id = ui.param('id');
  var rules = MKS.api.pricing.rulesSync();
  var cats = MKS.api.catalog.categoriesSync();
  var ALL_SIZES = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'];
  var PHOTOS = ['dtf-heat-press.jpg', 'studio-rack-tees.jpg', 'dtf-printer-studio.jpg', 'ready-design-tees.jpg', 'folded-brand-tees.jpg'];
  var TABS = [['general', 'General'], ['variants', 'Variants & options'], ['images', 'Images'], ['inventory', 'Inventory'], ['pricing', 'Pricing'], ['custom', 'Customisation']];
  var tab = 'general';
  var p, dirty = false;

  function blank() {
    return { id: null, slug: '', name: '', categoryId: cats[0].id, purchaseType: 'custom', pricingModel: 'garment', basePrice: 0, tierSet: 'apparel', status: 'draft', featured: false,
      summary: '', description: '', badges: [], colors: ['white', 'black'], sizes: ['S', 'M', 'L', 'XL'], options: [],
      customization: { mode: 'garment', mockup: 'tee', areas: ['front', 'back'], methods: ['dtf'] }, limits: { min: 1, bulkFrom: 12 }, inventory: {}, specs: [], photos: [], uploads: [] };
  }
  function isGarment() { return p.pricingModel === 'garment'; }

  function tabGeneral() {
    return '<div class="field-row"><div class="field"><label class="label" for="pe-name">Product name <span class="req">*</span></label><input class="input" id="pe-name" data-path="name" name="name" value="' + esc(p.name) + '"></div>' +
      '<div class="field"><label class="label" for="pe-slug">URL slug</label><input class="input" id="pe-slug" data-path="slug" name="slug" value="' + esc(p.slug) + '" placeholder="auto from name"><p class="help">/product.html?slug=' + esc(p.slug || '…') + '</p></div></div>' +
      '<div class="field-row field-row--3"><div class="field"><label class="label" for="pe-cat">Category</label><select class="select" id="pe-cat" data-path="categoryId">' + cats.map(function (c) { return '<option value="' + c.id + '"' + (c.id === p.categoryId ? ' selected' : '') + '>' + esc(c.name) + '</option>'; }).join('') + '</select></div>' +
      '<div class="field"><label class="label" for="pe-status">Status</label><select class="select" id="pe-status" data-path="status">' + ['active', 'draft', 'archived'].map(function (s) { return '<option' + (s === p.status ? ' selected' : '') + '>' + s + '</option>'; }).join('') + '</select></div>' +
      '<div class="field"><label class="label" for="pe-avail">Availability label</label><select class="select" id="pe-avail" data-path="availability"><option value="">Automatic (from stock)</option><option value="made_to_order"' + (p.availability === 'made_to_order' ? ' selected' : '') + '>Made to order</option><option value="quote_only"' + (p.availability === 'quote_only' ? ' selected' : '') + '>Quote only</option></select></div></div>' +
      '<fieldset class="mt-2"><legend class="label mb-1">Purchase path</legend><div class="options">' +
      '<label class="option"><input type="radio" name="ptype" value="standard"' + (p.purchaseType === 'standard' ? ' checked' : '') + '><span class="option__box"><span class="option__check"></span><span><span class="option__title">Standard product</span><span class="option__meta">Pick variant and add to cart. No artwork.</span></span></span></label>' +
      '<label class="option"><input type="radio" name="ptype" value="custom"' + (p.purchaseType === 'custom' ? ' checked' : '') + '><span class="option__box"><span class="option__check"></span><span><span class="option__title">Custom-print product</span><span class="option__meta">Opens in the design builder; needs artwork approval.</span></span></span></label></div></fieldset>' +
      '<div class="field"><label class="label" for="pe-summary">Short summary</label><input class="input" id="pe-summary" data-path="summary" maxlength="160" value="' + esc(p.summary) + '"></div>' +
      '<div class="field"><label class="label" for="pe-desc">Description</label><textarea class="textarea" id="pe-desc" data-path="description">' + esc(p.description) + '</textarea></div>' +
      '<div class="field-row field-row--3"><div class="field"><label class="label" for="pe-badges">Badges <span class="opt">comma separated</span></label><input class="input" id="pe-badges" data-list="badges" value="' + esc((p.badges || []).join(', ')) + '"></div>' +
      '<div class="field"><label class="label" for="pe-min">Minimum order qty</label><input class="input" type="number" min="1" id="pe-min" data-path="limits.min" value="' + p.limits.min + '"></div>' +
      '<div class="field"><label class="label" for="pe-bulk">Bulk pricing from</label><input class="input" type="number" min="1" id="pe-bulk" data-path="limits.bulkFrom" value="' + p.limits.bulkFrom + '"></div></div>' +
      '<label class="check mt-2"><input type="checkbox" data-path="featured"' + (p.featured ? ' checked' : '') + '><span>Featured product (eligible for homepage)</span></label>';
  }

  function tabVariants() {
    var palette = MKS.data.colors;
    var html = '<fieldset><legend class="label mb-1">Pricing model</legend><div class="options">' + [['garment', 'Garment (colours × sizes)'], ['variant', 'Option-based (e.g. size, sheet)'], ['area', 'Area (banners, per sq ft)']].map(function (m) {
      return '<label class="option"><input type="radio" name="pmodel" value="' + m[0] + '"' + (p.pricingModel === m[0] ? ' checked' : '') + '><span class="option__box"><span class="option__check"></span><span class="option__title">' + m[1] + '</span></span></label>';
    }).join('') + '</div></fieldset>';
    html += '<fieldset class="mt-3"><legend class="label mb-1">Colours</legend><div class="swatches">' + Object.keys(palette).map(function (c) {
      return '<label class="swatch" title="' + esc(palette[c].name) + '"><input type="checkbox" data-color="' + c + '"' + (p.colors.indexOf(c) > -1 ? ' checked' : '') + ' aria-label="' + esc(palette[c].name) + '"><span class="swatch__chip" style="background:' + palette[c].hex + '"></span></label>';
    }).join('') + '</div><p class="help">' + p.colors.length + ' selected: ' + esc(p.colors.map(ui.colorName).join(', ') || 'none') + '. The colour palette is shared (Laravel: colors table).</p></fieldset>';
    if (isGarment()) {
      html += '<fieldset class="mt-3"><legend class="label mb-1">Sizes</legend><div class="chips">' + ALL_SIZES.concat(p.sizes.filter(function (s) { return ALL_SIZES.indexOf(s) === -1; })).map(function (s) {
        return '<label class="chip"><input type="checkbox" data-size="' + esc(s) + '"' + (p.sizes.indexOf(s) > -1 ? ' checked' : '') + '><span class="chip__box">' + esc(s) + '</span></label>';
      }).join('') + '</div><div class="input-group mt-2" style="max-width:320px"><label class="sr-only" for="new-size">Add a size</label><input class="input input--sm" id="new-size" placeholder="Add size, e.g. 4XL"><button type="button" class="btn btn--outline btn--sm" data-add-size>Add</button></div><p class="help">Surcharges for larger sizes are set in Pricing rules.</p></fieldset>';
    }
    html += '<h3 class="h4 mt-3">Options</h3><p class="help">Option values can add to the base price (e.g. heavyweight fabric, bigger shield).</p>' +
      (p.options || []).map(function (o, oi) {
        return '<div class="card card--flat mt-2"><div class="row row--between mb-1"><div class="field" style="flex:1"><label class="label" for="og-' + oi + '">Option name</label><input class="input input--sm" id="og-' + oi + '" data-opt="' + oi + '" data-ok="label" value="' + esc(o.label) + '"></div><button type="button" class="btn btn--ghost btn--sm" data-del-opt="' + oi + '">' + icon('trash', 'icon--sm') + 'Remove option</button></div>' +
          '<table class="table edit-table table--compact"><caption class="sr-only">Values for ' + esc(o.label) + '</caption><thead><tr><th scope="col">Value</th><th scope="col" style="width:150px">Price +/- (' + esc(fmt.currencySymbol()) + ')</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
          o.values.map(function (v, vi) {
            return '<tr><td><label class="sr-only" for="ov-' + oi + '-' + vi + '">Value</label><input class="input input--sm" id="ov-' + oi + '-' + vi + '" data-opt="' + oi + '" data-val="' + vi + '" data-vk="label" value="' + esc(v.label) + '"></td><td><label class="sr-only" for="od-' + oi + '-' + vi + '">Price change</label><input class="input input--sm" type="number" id="od-' + oi + '-' + vi + '" data-opt="' + oi + '" data-val="' + vi + '" data-vk="priceDelta" value="' + (v.priceDelta || 0) + '"></td><td><button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-val="' + oi + '-' + vi + '" aria-label="Remove value">' + icon('x') + '</button></td></tr>';
          }).join('') + '</tbody></table><button type="button" class="btn btn--ghost btn--sm mt-1" data-add-val="' + oi + '">' + icon('plus', 'icon--sm') + 'Add value</button></div>';
      }).join('') + '<button type="button" class="btn btn--outline btn--sm mt-2" data-add-opt>' + icon('plus', 'icon--sm') + 'Add option</button>';
    return html;
  }

  function tabImages() {
    var spec = MKS.mockup.forProduct(p);
    return '<div class="grid-2"><div><h3 class="h4">Generated mockup</h3><div class="stage" style="max-width:320px">' + MKS.mockup.render(spec) + '</div><p class="help mt-1">Mockups follow the product’s first colour and customisation settings. Replace with real photography later.</p></div>' +
      '<div><h3 class="h4">Studio photos</h3><div class="options" style="grid-template-columns:1fr 1fr">' + PHOTOS.map(function (ph) {
        return '<label class="option"><input type="checkbox" data-photo="' + ph + '"' + ((p.photos || []).indexOf(ph) > -1 ? ' checked' : '') + '><span class="option__box" style="flex-direction:column"><img src="../assets/img/photos/' + ph + '" alt="" style="border-radius:8px;aspect-ratio:4/3;object-fit:cover;width:100%"><span class="small">' + esc(ph) + '</span></span></label>';
      }).join('') + '</div>' +
      '<h3 class="h4 mt-3">Upload images</h3><div class="dropzone"><label for="pe-up"><strong>Add product images</strong></label><p class="help mb-0">Preview only — not uploaded in this prototype.</p><input id="pe-up" type="file" accept="image/*" multiple></div><div class="file-list" id="pe-uploads">' + (p.uploads || []).map(function (u, i) { return ui.fileItem(u, 'data-del-up="' + i + '"'); }).join('') + '</div></div></div>';
  }

  function tabInventory() {
    var th = MKS.data.statuses.lowStockThreshold;
    function cell(key, label) {
      var n = p.inventory[key] == null ? '' : p.inventory[key];
      var cls = n === '' ? '' : (n === 0 ? ' out' : (n <= th ? ' low' : ''));
      return '<input class="input input--sm stock-input' + cls + '" type="number" min="0" data-inv="' + esc(key) + '" value="' + n + '" aria-label="Stock for ' + esc(label) + '">';
    }
    var intro = '<p class="help">' + (p.purchaseType === 'custom' ? 'For custom products, track blank garment/material stock.' : 'Units available to sell.') + ' Low stock at ≤ ' + th + ' (set in Settings). Leave empty for “not tracked”.</p>';
    if (isGarment()) {
      if (!p.colors.length || !p.sizes.length) return intro + '<p class="alert alert--warn">' + icon('info') + 'Choose colours and sizes first (Variants tab).</p>';
      return intro + '<div class="table-wrap"><table class="table table--compact"><caption class="sr-only">Stock by colour and size</caption><thead><tr><th scope="col">Colour</th>' + p.sizes.map(function (s) { return '<th scope="col" class="num">' + esc(s) + '</th>'; }).join('') + '</tr></thead><tbody>' +
        p.colors.map(function (c) { return '<tr><th scope="row"><span class="color-dot" style="background:' + MKS.mockup.hex(c) + '"></span> ' + esc(ui.colorName(c)) + '</th>' + p.sizes.map(function (s) { return '<td class="num">' + cell(c + '|' + s, ui.colorName(c) + ' ' + s) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
    }
    var opt = (p.options || [])[0];
    if (!opt) return intro + '<p class="muted">This product has no options to track stock against.</p>';
    return intro + '<div class="table-wrap"><table class="table table--compact"><caption class="sr-only">Stock by ' + esc(opt.label) + '</caption><thead><tr><th scope="col">' + esc(opt.label) + '</th><th scope="col" class="num">Stock</th></tr></thead><tbody>' +
      opt.values.map(function (v) { return '<tr><td>' + esc(v.label) + '</td><td class="num">' + cell(v.id, v.label) + '</td></tr>'; }).join('') + '</tbody></table></div>';
  }

  function tabPricing() {
    var tiers = (rules.tierSets[p.tierSet] || rules.tierSets.apparel).tiers;
    var ex = MKS.pricing.tierTable(p, rules, { areas: p.customization && p.customization.areas.length ? [p.customization.areas[0]] : [], method: p.customization ? p.customization.methods[0] : null });
    return '<div class="field-row"><div class="field"><label class="label" for="pe-base">' + (p.pricingModel === 'area' ? 'Base price (not used — banners price per sq ft)' : 'Base price per unit') + ' (' + esc(fmt.currencySymbol()) + ')</label><input class="input" type="number" min="0" id="pe-base" data-path="basePrice" value="' + p.basePrice + '"><p class="help">Placeholder — editable. Garment price before print for custom products.</p></div>' +
      '<div class="field"><label class="label" for="pe-tier">Quantity tier set</label><select class="select" id="pe-tier" data-path="tierSet">' + Object.keys(rules.tierSets).map(function (k) { return '<option value="' + k + '"' + (p.tierSet === k ? ' selected' : '') + '>' + esc(rules.tierSets[k].label) + '</option>'; }).join('') + '</select><p class="help">Edit tiers in <a href="pricing.html">Pricing rules</a>.</p></div></div>' +
      '<h3 class="h4 mt-3">Price preview</h3><div class="table-wrap"><table class="table table--compact" id="pe-preview"><caption class="sr-only">Price per unit by tier</caption><thead><tr><th scope="col">Quantity</th><th scope="col">Tier</th><th scope="col" class="num">Discount</th><th scope="col" class="num">Unit (incl. first print location)</th></tr></thead><tbody>' +
      ex.map(function (r, i) { return '<tr><td>' + r.range + '</td><td>' + esc(tiers[i] ? tiers[i].label : r.label) + '</td><td class="num">' + r.discountPct + '%</td><td class="num">' + fmt.money(r.unit) + '</td></tr>'; }).join('') + '</tbody></table></div>' +
      '<h3 class="h4 mt-3">Specifications</h3><table class="table edit-table table--compact"><caption class="sr-only">Specifications</caption><thead><tr><th scope="col">Label</th><th scope="col">Value</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead><tbody>' +
      (p.specs || []).map(function (s, i) { return '<tr><td><label class="sr-only" for="sp-l-' + i + '">Label</label><input class="input input--sm" id="sp-l-' + i + '" data-spec="' + i + '" data-si="0" value="' + esc(s[0]) + '"></td><td><label class="sr-only" for="sp-v-' + i + '">Value</label><input class="input input--sm" id="sp-v-' + i + '" data-spec="' + i + '" data-si="1" value="' + esc(s[1]) + '"></td><td><button type="button" class="btn btn--ghost btn--icon btn--sm" data-del-spec="' + i + '" aria-label="Remove spec">' + icon('x') + '</button></td></tr>'; }).join('') +
      '</tbody></table><button type="button" class="btn btn--ghost btn--sm mt-1" data-add-spec>' + icon('plus', 'icon--sm') + 'Add specification</button>';
  }

  function tabCustom() {
    if (p.purchaseType !== 'custom') return '<div class="alert alert--info">' + icon('info') + '<span>This is a standard product. Switch the purchase path to “Custom-print product” on the General tab to configure the builder.</span></div>';
    var c = p.customization;
    return '<div class="field-row"><div class="field"><label class="label" for="pe-mode">Builder mode</label><select class="select" id="pe-mode" data-path="customization.mode">' + [['garment', 'Garment — sizes, locations, method'], ['transfers', 'Print only — transfers / stickers by piece (Print services)'], ['meter', 'Print only — by the linear metre (Print services)'], ['sheet', 'Transfer sheet — size/length + qty'], ['dimensions', 'Banner — width × height'], ['fixed', 'Fixed item — option + qty'], ['shield', 'Shield — size + text + logo']].map(function (m) { return '<option value="' + m[0] + '"' + (c.mode === m[0] ? ' selected' : '') + '>' + m[1] + '</option>'; }).join('') + '</select></div>' +
      '<div class="field"><label class="label" for="pe-mock">Mockup</label><select class="select" id="pe-mock" data-path="customization.mockup">' + ['tee', 'hoodie', 'sweatshirt', 'polo', 'sheet', 'banner', 'rollup', 'shield'].map(function (k) { return '<option' + (c.mockup === k ? ' selected' : '') + '>' + k + '</option>'; }).join('') + '</select></div></div>' +
      (c.mode === 'garment' ? '<fieldset class="mt-2"><legend class="label mb-1">Allowed print locations</legend><div class="chips">' + Object.keys(rules.printAreas).filter(function (a) { return a !== 'shield-face'; }).map(function (a) { return '<label class="chip"><input type="checkbox" data-area="' + a + '"' + (c.areas.indexOf(a) > -1 ? ' checked' : '') + '><span class="chip__box">' + esc(rules.printAreas[a].label) + '</span></label>'; }).join('') + '</div></fieldset>' : '') +
      '<fieldset class="mt-2"><legend class="label mb-1">Allowed printing methods</legend><div class="chips">' + Object.keys(rules.printMethods).map(function (m) { return '<label class="chip"><input type="checkbox" data-method="' + m + '"' + (c.methods.indexOf(m) > -1 ? ' checked' : '') + '><span class="chip__box">' + esc(rules.printMethods[m].label) + '</span></label>'; }).join('') + '</div></fieldset>' +
      '<p class="help mt-2">The builder only shows the locations and methods selected here. <a href="' + ui.customizeUrl(p) + '" target="_blank" rel="noopener">Open in builder</a> after saving.</p>';
  }

  var RENDER = { general: tabGeneral, variants: tabVariants, images: tabImages, inventory: tabInventory, pricing: tabPricing, custom: tabCustom };

  function render() {
    el.innerHTML = '<form id="pe-form" novalidate><div class="tabs" role="tablist" aria-label="Product sections">' + TABS.map(function (t) { return '<button type="button" class="tab" role="tab" id="tab-' + t[0] + '" aria-controls="panel-' + t[0] + '" aria-selected="' + (tab === t[0]) + '" tabindex="' + (tab === t[0] ? 0 : -1) + '" data-tab="' + t[0] + '">' + t[1] + '</button>'; }).join('') + '</div>' +
      '<div class="detail"><section class="panel" role="tabpanel" id="panel-' + tab + '" aria-labelledby="tab-' + tab + '"><div class="panel__body">' + RENDER[tab]() + '</div></section>' +
      '<aside><section class="panel"><div class="panel__head"><h2>Preview</h2>' + ui.typeBadge(p.purchaseType) + '</div><div class="panel__body"><div style="aspect-ratio:1;background:var(--cream-100);border-radius:12px;padding:8%">' + MKS.mockup.render(MKS.mockup.forProduct(p)) + '</div><p class="mt-2 mb-0"><strong>' + esc(p.name || 'Untitled product') + '</strong><br><span class="small muted">From ' + fmt.money(MKS.pricing.fromPrice(p, rules).amount) + ' · ' + esc(p.status) + '</span></p></div></section>' +
      '<div class="panel mt-2"><div class="panel__body"><button type="submit" class="btn btn--primary btn--block">' + icon('save') + 'Save product</button>' + (p.id ? '<a class="btn btn--ghost btn--block btn--sm mt-1" href="../product.html?slug=' + esc(p.slug) + '" target="_blank" rel="noopener">View on storefront ' + icon('external', 'icon--sm') + '</a>' : '') + '<p class="help mt-1 mb-0" id="dirty-note">' + (dirty ? 'Unsaved changes.' : 'All changes saved.') + '</p></div></div></aside></div></form>';
  }

  function setPath(path, value) {
    var parts = path.split('.'), o = p;
    for (var i = 0; i < parts.length - 1; i++) o = o[parts[i]];
    o[parts[parts.length - 1]] = value;
  }
  function markDirty() { dirty = true; var n = ui.qs('#dirty-note'); if (n) n.textContent = 'Unsaved changes.'; }

  el.addEventListener('input', function (e) {
    var t = e.target;
    if (t.dataset.path) setPath(t.dataset.path, t.type === 'number' ? Number(t.value) : t.type === 'checkbox' ? t.checked : t.value);
    if (t.dataset.list) p[t.dataset.list] = t.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    if (t.dataset.opt != null && t.dataset.ok) p.options[Number(t.dataset.opt)].label = t.value;
    if (t.dataset.opt != null && t.dataset.vk) { var v = p.options[Number(t.dataset.opt)].values[Number(t.dataset.val)]; v[t.dataset.vk] = t.dataset.vk === 'priceDelta' ? Number(t.value) : t.value; if (t.dataset.vk === 'label' && !v.fixedId) v.id = v.id || MKS.fmt.slugify(t.value); }
    if (t.dataset.inv) { if (t.value === '') delete p.inventory[t.dataset.inv]; else p.inventory[t.dataset.inv] = Math.max(0, parseInt(t.value, 10) || 0); var th = MKS.data.statuses.lowStockThreshold; t.classList.toggle('out', t.value !== '' && Number(t.value) === 0); t.classList.toggle('low', Number(t.value) > 0 && Number(t.value) <= th); }
    if (t.dataset.spec != null) p.specs[Number(t.dataset.spec)][Number(t.dataset.si)] = t.value;
    markDirty();
  });
  el.addEventListener('change', function (e) {
    var t = e.target, rerender = false;
    if (t.name === 'ptype') { p.purchaseType = t.value; if (t.value === 'custom' && !p.customization) p.customization = { mode: isGarment() ? 'garment' : 'fixed', mockup: 'tee', areas: ['front'], methods: ['dtf'] }; if (t.value === 'standard') p.customization = null; rerender = true; }
    if (t.name === 'pmodel') { p.pricingModel = t.value; rerender = true; }
    if (t.dataset.color) { if (t.checked) p.colors.push(t.dataset.color); else p.colors = p.colors.filter(function (c) { return c !== t.dataset.color; }); rerender = true; }
    if (t.dataset.size) { if (t.checked) p.sizes.push(t.dataset.size); else p.sizes = p.sizes.filter(function (s) { return s !== t.dataset.size; }); p.sizes.sort(function (a, b) { return ALL_SIZES.indexOf(a) - ALL_SIZES.indexOf(b); }); }
    if (t.dataset.photo) { p.photos = p.photos || []; if (t.checked) p.photos.push(t.dataset.photo); else p.photos = p.photos.filter(function (x) { return x !== t.dataset.photo; }); }
    if (t.dataset.area) { var a = p.customization.areas; if (t.checked) a.push(t.dataset.area); else p.customization.areas = a.filter(function (x) { return x !== t.dataset.area; }); }
    if (t.dataset.method) { var m = p.customization.methods; if (t.checked) m.push(t.dataset.method); else p.customization.methods = m.filter(function (x) { return x !== t.dataset.method; }); }
    if (t.id === 'pe-mode' || t.id === 'pe-mock' || t.id === 'pe-tier' || t.id === 'pe-cat') rerender = true;
    if (t.id === 'pe-up') {
      Promise.all(Array.prototype.map.call(t.files, function (f) { return ui.readArtwork(f).catch(function (err) { ui.toast(err.message, { type: 'error' }); return null; }); })).then(function (list) {
        p.uploads = (p.uploads || []).concat(list.filter(Boolean)); markDirty(); render();
      });
      return;
    }
    markDirty();
    if (rerender) render();
  });
  el.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tab]');
    if (t) { tab = t.dataset.tab; render(); ui.qs('#tab-' + tab).focus(); return; }
    if (e.target.closest('[data-add-size]')) { var v = ui.qs('#new-size').value.trim().toUpperCase(); if (v && p.sizes.indexOf(v) === -1) { p.sizes.push(v); markDirty(); render(); } return; }
    if (e.target.closest('[data-add-opt]')) { p.options.push({ id: 'opt' + (p.options.length + 1), label: 'New option', values: [{ id: 'v1', label: 'Value 1', priceDelta: 0 }] }); markDirty(); render(); return; }
    if ((t = e.target.closest('[data-del-opt]'))) { p.options.splice(Number(t.dataset.delOpt), 1); markDirty(); render(); return; }
    if ((t = e.target.closest('[data-add-val]'))) { var o = p.options[Number(t.dataset.addVal)]; o.values.push({ id: 'v' + (o.values.length + 1) + Date.now().toString(36).slice(-3), label: 'New value', priceDelta: 0 }); markDirty(); render(); return; }
    if ((t = e.target.closest('[data-del-val]'))) { var ij = t.dataset.delVal.split('-'); var oo = p.options[Number(ij[0])]; if (oo.values.length > 1) { oo.values.splice(Number(ij[1]), 1); markDirty(); render(); } else ui.toast('An option needs at least one value.', { type: 'error' }); return; }
    if ((t = e.target.closest('[data-del-up]'))) { p.uploads.splice(Number(t.dataset.delUp), 1); markDirty(); render(); return; }
    if (e.target.closest('[data-add-spec]')) { p.specs.push(['', '']); markDirty(); render(); return; }
    if ((t = e.target.closest('[data-del-spec]'))) { p.specs.splice(Number(t.dataset.delSpec), 1); markDirty(); render(); }
  });
  el.addEventListener('keydown', function (e) {
    var t = e.target.closest('[role=tab]');
    if (!t || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
    var i = TABS.findIndex(function (x) { return x[0] === tab; });
    tab = TABS[(i + (e.key === 'ArrowRight' ? 1 : -1) + TABS.length) % TABS.length][0];
    render(); ui.qs('#tab-' + tab).focus();
  });
  el.addEventListener('submit', function (e) {
    e.preventDefault();
    var errs = [];
    if (!p.name.trim()) errs.push(['general', 'Product name is required.']);
    if (!(p.basePrice >= 0)) errs.push(['pricing', 'Base price must be 0 or more.']);
    if (isGarment() && !p.sizes.length) errs.push(['variants', 'Choose at least one size.']);
    if (isGarment() && !p.colors.length) errs.push(['variants', 'Choose at least one colour.']);
    if (p.customization && p.customization.mode === 'garment' && !p.customization.areas.length) errs.push(['custom', 'Choose at least one print location.']);
    if (p.customization && !p.customization.methods.length) errs.push(['custom', 'Choose at least one printing method.']);
    if (!(p.limits.min >= 1)) errs.push(['general', 'Minimum order must be at least 1.']);
    if (errs.length) {
      tab = errs[0][0]; render();
      ui.qs('.panel__body').insertAdjacentHTML('afterbegin', '<div class="alert alert--danger mb-2" role="alert" tabindex="-1" id="pe-errs">' + icon('alert') + '<div><strong>Can’t save yet:</strong><ul class="mb-0">' + errs.map(function (x) { return '<li>' + esc(x[1]) + ' <span class="muted">(' + esc(TABS.filter(function (t) { return t[0] === x[0]; })[0][1]) + ')</span></li>'; }).join('') + '</ul></div></div>');
      ui.qs('#pe-errs').focus();
      return;
    }
    var btn = e.target.querySelector('[type=submit]');
    ui.busy(btn, true, 'Saving…');
    MKS.api.catalog.saveProduct(MKS.clone(p)).then(function (saved) {
      dirty = false;
      p.id = saved.id; p.slug = saved.slug;
      history.replaceState(null, '', 'product-edit.html?id=' + saved.id);
      shell.setTitle(saved.name);
      ui.toast('Product saved — the storefront uses the new values.', { type: 'success' });
      render();
    }).catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  function start(prod) {
    p = prod;
    p.options = p.options || []; p.specs = p.specs || []; p.inventory = p.inventory || {}; p.photos = p.photos || []; p.limits = p.limits || { min: 1, bulkFrom: 12 };
    if (!p.pricingModel) p.pricingModel = 'garment';
    shell.setTitle(p.id ? p.name : 'New product');
    shell.setActions('<a class="btn btn--ghost btn--sm" href="products.html">' + icon('arrow-left', 'icon--sm') + 'Products</a>');
    if (ui.param('tab') && RENDER[ui.param('tab')]) tab = ui.param('tab');
    render();
  }
  if (id) {
    MKS.api.catalog.adminProducts().then(function (list) {
      var found = list.filter(function (x) { return x.id === id; })[0];
      if (!found) { el.innerHTML = ui.emptyState({ icon: 'shirt', title: 'Product not found', actions: '<a class="btn btn--dark" href="products.html">Back to products</a>' }); return; }
      ['category', 'from', 'stockStatus', 'colorList', 'bulkFriendly', 'stockTotal'].forEach(function (k) { delete found[k]; });
      start(found);
    });
  } else start(blank());
});
