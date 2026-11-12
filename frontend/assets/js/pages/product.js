/* Product detail: gallery, variants, sizes, quantity, indicative price, bulk table, specs, related.
 * URL: product.html?slug=classic-cotton-t-shirt
 */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url;
  var slug = ui.param('slug');
  var root = ui.qs('#pdp-root');

  MKS.api.catalog.product(slug).then(render).catch(function () {
    document.title = 'Product not found | MKS Fashion';
    root.innerHTML = '<div class="section">' + ui.emptyState({
      icon: 'search', title: 'This product isn’t available',
      text: 'It may have been removed or the link is incorrect.',
      actions: '<a class="btn btn--dark" href="' + U('shop.html') + '">Browse all products</a><a class="btn btn--outline" href="' + U('customize.html') + '">Start a custom design</a>'
    }) + '</div>';
  });

  function render(p) {
    var custom = p.purchaseType === 'custom';
    var garment = p.pricingModel === 'garment';
    var rules = MKS.api.pricing.rulesSync();
    var state = {
      color: ui.param('color') && p.colors.indexOf(ui.param('color')) > -1 ? ui.param('color') : (p.colors[0] || null),
      size: null, qty: 1, options: MKS.pricing.defaultOptions(p), view: 0
    };
    document.title = p.name + ' | MKS Fashion';
    ui.qs('#crumbs').insertAdjacentHTML('beforeend', (p.category ? '<li><a href="' + U('category.html?slug=' + p.category.slug) + '">' + esc(p.category.name) + '</a></li>' : '') + '<li aria-current="page">' + esc(p.name) + '</li>');

    var optHtml = (p.options || []).map(function (o) {
      return '<div class="pdp__section"><div class="pdp__label" id="lbl-' + o.id + '">' + esc(o.label) + '</div><div class="chips" role="radiogroup" aria-labelledby="lbl-' + o.id + '">' +
        o.values.map(function (v) {
          return '<label class="chip"><input type="radio" name="opt-' + o.id + '" value="' + v.id + '" data-option="' + o.id + '"' + (state.options[o.id] === v.id ? ' checked' : '') + '><span class="chip__box">' + esc(v.label) + (v.priceDelta ? '<small>+' + fmt.money(v.priceDelta) + '</small>' : '') + '</span></label>';
        }).join('') + '</div><p class="stock-line mt-1" data-variant-stock></p></div>';
    }).join('');

    var colorHtml = p.colorList.length && garment ? '<div class="pdp__section"><div class="pdp__label"><span id="lbl-color">Colour</span><span data-color-name>' + esc(ui.colorName(state.color)) + '</span></div><div class="swatches" role="radiogroup" aria-labelledby="lbl-color">' +
      p.colorList.map(function (c) { return '<label class="swatch" title="' + esc(c.name) + '"><input type="radio" name="color" value="' + c.id + '" aria-label="' + esc(c.name) + '"' + (c.id === state.color ? ' checked' : '') + '><span class="swatch__chip" style="background:' + c.hex + '"></span></label>'; }).join('') + '</div></div>' : '';

    var sizeHtml = garment && p.sizes.length ? '<div class="pdp__section" data-error-for="size"><div class="pdp__label"><span id="lbl-size">Size</span>' + (custom ? '<span>Mix sizes in the builder</span>' : '<a href="#specs" class="small">Size &amp; fit notes</a>') + '</div>' +
      (custom ? '<div class="chips">' + p.sizes.map(function (s) { return '<span class="chip__box" style="cursor:default">' + s + (rules.sizeSurcharges[s] ? '<small>+' + fmt.money(rules.sizeSurcharges[s]) + '</small>' : '') + '</span>'; }).join('') + '</div>'
        : '<div class="chips" role="radiogroup" aria-labelledby="lbl-size" id="size-chips"></div><p class="stock-line mt-1" id="size-stock" aria-live="polite"></p>') + '</div>' : '';

    var printMode = p.customization && (p.customization.mode === 'transfers' || p.customization.mode === 'meter') ? p.customization.mode : null;
    var buyHtml = printMode
      ? '<div class="pdp__section"><div class="alert alert--info mb-2">' + icon('layers') + '<div><strong>Prints only — no garment.</strong> ' + (printMode === 'meter'
          ? 'Ordered in <strong>linear metres</strong> (metres of roll length at the roll width you choose — not square metres). Upload a gang sheet, or individual designs for a layout review.'
          : 'Ordered in <strong>pieces</strong>. Upload each design, enter its print width × height and how many you need; each design is priced by size band with quantity discounts.') + '</div></div>' +
        '<div class="pdp__buy"><a class="btn btn--primary btn--lg" id="customize-link" href="#">' + icon(printMode === 'meter' ? 'ruler' : 'layers') + (printMode === 'meter' ? 'Order by the metre' : 'Order prints') + '</a></div>' +
        '<p class="help mt-2">You can also request a quote from the builder.</p></div>'
      : custom
      ? '<div class="pdp__section"><div class="alert alert--info mb-2">' + icon('palette') + '<div><strong>This is a custom-print product.</strong> Choose print locations, upload your artwork and mix sizes in the design builder. You’ll see an indicative price before adding to cart; the team sends a proof before printing.</div></div>' +
        '<div class="pdp__buy"><a class="btn btn--primary btn--lg" id="customize-link" href="#">' + icon('palette') + 'Customise this product</a><a class="btn btn--outline btn--lg" href="' + U('bulk-order.html?product=' + p.slug) + '">Request bulk quote</a></div>' +
        '<p class="help mt-2">' + (p.limits.min > 1 ? 'Minimum ' + p.limits.min + ' pieces. ' : 'Order from 1 piece. ') + 'Bulk pricing from ' + p.limits.bulkFrom + '+ pieces.</p></div>'
      : '<div class="pdp__section"><div class="pdp__label"><label for="pdp-qty">Quantity</label><span>Bulk pricing from ' + p.limits.bulkFrom + '+</span></div>' +
        '<form class="pdp__buy" id="buy-form" novalidate>' + ui.qtyStepper({ id: 'pdp-qty', name: 'qty', value: 1, min: 1, max: 999 }) +
        '<button type="submit" class="btn btn--primary btn--lg" id="add-btn">' + icon('cart') + 'Add to cart</button></form>' +
        '<p class="help mt-2"><a href="' + U('bulk-order.html?product=' + p.slug) + '">Need a large quantity? Request a bulk quote →</a></p></div>';

    var methods = custom ? (p.customization.methods || []).map(function (m) { return rules.printMethods[m] ? rules.printMethods[m].label : m; }).join(', ') : '';
    var infoHtml = '<div class="pdp__section"><h2 class="h4">Delivery &amp; order information</h2><ul class="info-list">' +
      '<li>' + icon('truck') + '<span>Standard delivery, express delivery or studio pickup are shown at checkout. <strong>Timeframes are confirmed by the MKS team after order review</strong>' + (custom ? ' and artwork approval' : '') + '.</span></li>' +
      (custom ? '<li>' + icon('eye') + '<span>Every custom order includes an artwork check and a proof for you to approve before printing.</span></li>' : '<li>' + icon('box') + '<span>Ready-to-buy item — no artwork needed.</span></li>') +
      '<li>' + icon('info') + '<span>Prices are indicative placeholders for this prototype. Final pricing is confirmed on your order or quote.</span></li></ul></div>';

    root.innerHTML = '<div class="pdp">' +
      '<div class="gallery" id="gallery"></div>' +
      '<div>' +
      '<div class="row" style="gap:8px">' + ui.typeBadge(p.purchaseType) + '<span data-stock-badge>' + ui.stockBadge(p.stockStatus) + '</span>' + (p.badges || []).map(function (b) { return '<span class="badge badge--dark">' + esc(b) + '</span>'; }).join('') + '</div>' +
      '<h1 class="pdp__title">' + esc(p.name) + '</h1>' +
      '<p class="muted">' + esc(p.summary) + '</p>' +
      '<div class="pdp__price" aria-live="polite"><strong id="price-main"></strong><span id="price-note" class="small muted"></span></div>' +
      '<p class="mb-0"><span class="ph-note">' + icon('info', 'icon--sm') + 'Placeholder price — editable by the MKS team</span></p>' +
      colorHtml + optHtml + sizeHtml + buyHtml +
      '<div class="pdp__section"><h2 class="h4">Bulk pricing</h2><div class="table-wrap"><table class="table table--compact"><caption class="sr-only">Price per piece by quantity</caption><thead><tr><th scope="col">Quantity</th><th scope="col">Tier</th><th scope="col" class="num">' + (printMode === 'meter' ? 'Per linear m' : 'Per piece') + (custom && garment ? ' incl. front DTF print' : '') + '</th></tr></thead><tbody id="tier-body"></tbody></table></div>' +
      '<p class="help mt-1">' + (printMode === 'meter' ? 'Length tiers by linear metres per order line, shown for the first material and roll width. Other materials and widths have their own price per metre.' : printMode ? 'Shown for the smallest size band; larger prints cost more per piece. The tier is based on the quantity of each design.' : custom ? 'Example based on one front DTF print. Screen printing, extra locations and larger sizes change the price — see the builder.' : 'The tier is based on the total quantity of this item in one order.') + '</p></div>' +
      '<div class="pdp__section"><h2 class="h4">About this product</h2><p>' + esc(p.description) + '</p></div>' +
      '<div class="pdp__section" id="specs"><h2 class="h4">Specifications</h2><div class="table-wrap"><table class="table spec-table"><tbody>' +
      (p.specs || []).map(function (s) { return '<tr><th scope="row">' + esc(s[0]) + '</th><td>' + esc(s[1]) + '</td></tr>'; }).join('') +
      (garment && p.sizes.length ? '<tr><th scope="row">Sizes</th><td>' + p.sizes.join(', ') + '</td></tr>' : '') +
      (p.colorList.length ? '<tr><th scope="row">Colours</th><td>' + p.colorList.map(function (c) { return esc(c.name); }).join(', ') + '</td></tr>' : '') +
      (methods ? '<tr><th scope="row">Print methods</th><td>' + esc(methods) + '</td></tr>' : '') +
      (custom && p.customization.areas.length ? '<tr><th scope="row">Print locations</th><td>' + esc(ui.areaText(p.customization.areas)) + '</td></tr>' : '') +
      '<tr><th scope="row">Order minimum</th><td>' + (p.limits.min > 1 ? p.limits.min + ' pieces' : '1 piece') + (custom && (p.customization.methods || []).indexOf('screen') > -1 ? ' (screen printing: ' + rules.printMethods.screen.minQty + '+)' : '') + '</td></tr>' +
      '</tbody></table></div></div>' + infoHtml +
      '</div></div>' +
      '<div class="sticky-buy" id="sticky-buy" aria-hidden="true"><div class="sticky-buy__price"><small>' + esc(p.name) + '</small><span id="sticky-price"></span></div>' +
      (custom ? '<a class="btn btn--primary" id="sticky-customize" href="#" tabindex="-1">' + (printMode ? 'Order prints' : 'Customise') + '</a>' : '<button type="button" class="btn btn--primary" id="sticky-add" tabindex="-1">Add to cart</button>') + '</div>';

    // ---------- gallery ----------
    var gallery = ui.qs('#gallery');
    function galleryItems() {
      var spec = MKS.mockup.forProduct(p, state.color);
      var items = [{ type: 'mock', spec: spec, caption: garment ? 'Front · ' + ui.colorName(state.color) : 'Mockup' }];
      if (MKS.mockup.hasBack(spec.kind)) items.push({ type: 'mock', spec: Object.assign({}, spec, { view: 'back', graphic: null }), caption: 'Back · ' + ui.colorName(state.color) });
      (p.photos || []).forEach(function (ph) { items.push({ type: 'photo', src: U('assets/img/photos/' + ph), caption: 'Studio photo — for illustration' }); });
      return items;
    }
    function drawGallery() {
      var items = galleryItems();
      if (state.view >= items.length) state.view = 0;
      var cur = items[state.view];
      var main = cur.type === 'mock' ? MKS.mockup.render(cur.spec) : '<img src="' + cur.src + '" alt="' + esc(p.name) + ' — studio photo">';
      gallery.innerHTML = '<div class="gallery__main" tabindex="0" aria-roledescription="carousel" aria-label="Product images, ' + (state.view + 1) + ' of ' + items.length + '. Use arrow keys to browse.">' + main +
        '<span class="gallery__caption">' + esc(cur.caption) + '</span>' +
        (items.length > 1 ? '<button type="button" class="btn btn--icon btn--sm gallery__nav gallery__nav--prev" data-gal="-1" aria-label="Previous image">' + icon('chevron-left') + '</button><button type="button" class="btn btn--icon btn--sm gallery__nav gallery__nav--next" data-gal="1" aria-label="Next image">' + icon('chevron-right') + '</button>' : '') +
        '</div>' + (items.length > 1 ? '<div class="gallery__thumbs" role="tablist" aria-label="Choose image">' + items.map(function (it, i) {
          return '<button type="button" class="gallery__thumb" role="tab" aria-selected="' + (i === state.view) + '" data-thumb="' + i + '" aria-label="Image ' + (i + 1) + ': ' + esc(it.caption) + '">' + (it.type === 'mock' ? MKS.mockup.render(it.spec) : '<img src="' + it.src + '" alt="" loading="lazy">') + '</button>';
        }).join('') + '</div>' : '');
    }
    gallery.addEventListener('click', function (e) {
      var n = galleryItems().length;
      var t = e.target.closest('[data-thumb]'); if (t) { state.view = Number(t.dataset.thumb); drawGallery(); ui.qs('[data-thumb="' + state.view + '"]', gallery).focus(); }
      var g = e.target.closest('[data-gal]'); if (g) { state.view = (state.view + Number(g.dataset.gal) + n) % n; drawGallery(); ui.qs('[data-gal="' + g.dataset.gal + '"]', gallery).focus(); }
    });
    gallery.addEventListener('keydown', function (e) {
      if (!e.target.classList.contains('gallery__main')) return;
      var n = galleryItems().length;
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { state.view = (state.view + (e.key === 'ArrowRight' ? 1 : -1) + n) % n; drawGallery(); ui.qs('.gallery__main', gallery).focus(); }
    });

    // ---------- stock + price ----------
    function sizeStock(size) {
      if (!p.inventory || !state.color) return null;
      var v = p.inventory[state.color + '|' + size];
      return v == null ? null : v;
    }
    function drawSizes() {
      var chips = ui.qs('#size-chips');
      if (!chips) return;
      chips.innerHTML = p.sizes.map(function (s) {
        var n = sizeStock(s), out = n === 0;
        if (out && state.size === s) state.size = null;
        return '<label class="chip"><input type="radio" name="size" value="' + s + '"' + (state.size === s ? ' checked' : '') + (out ? ' disabled' : '') + ' aria-label="' + s + (out ? ' — out of stock' : '') + '"><span class="chip__box">' + s + (rules.sizeSurcharges[s] ? '<small>+' + fmt.money(rules.sizeSurcharges[s]) + '</small>' : '') + '</span></label>';
      }).join('');
      drawStockLine();
    }
    function drawStockLine() {
      var line = ui.qs('#size-stock') || ui.qs('[data-variant-stock]');
      if (!line || custom) return;
      var n;
      if (garment) {
        if (!state.size) { var avail = p.sizes.filter(function (s) { return sizeStock(s) !== 0; }).length; line.className = 'stock-line mt-1 ' + (avail ? 'in' : 'out'); line.innerHTML = avail ? 'Select a size to see availability.' : icon('alert', 'icon--sm') + 'Out of stock in ' + esc(ui.colorName(state.color)) + ' — try another colour.'; return; }
        n = sizeStock(state.size);
      } else {
        var opt = p.options[0];
        n = opt && p.inventory ? p.inventory[state.options[opt.id]] : null;
      }
      var th = MKS.data.statuses.lowStockThreshold;
      if (n == null) { line.className = 'stock-line mt-1 in'; line.innerHTML = icon('check', 'icon--sm') + 'Available'; }
      else if (n <= 0) { line.className = 'stock-line mt-1 out'; line.innerHTML = icon('alert', 'icon--sm') + 'Out of stock'; }
      else if (n <= th) { line.className = 'stock-line mt-1 low'; line.innerHTML = icon('clock', 'icon--sm') + 'Low stock — only ' + n + ' left'; }
      else { line.className = 'stock-line mt-1 in'; line.innerHTML = icon('check', 'icon--sm') + 'In stock (sample stock level: ' + n + ')'; }
      var qty = ui.qs('#pdp-qty');
      if (qty) qty.max = n > 0 ? n : 999;
      var add = ui.qs('#add-btn');
      if (add) add.disabled = n === 0;
    }
    function config() {
      var c = { color: garment ? state.color : (p.colors[0] || null), options: state.options };
      if (garment) { c.sizes = {}; c.sizes[state.size || p.sizes[0]] = state.qty; } else c.qty = state.qty;
      if (custom && garment) { c.areas = ['front']; c.method = 'dtf'; }
      return c;
    }
    function drawPrice() {
      var est = MKS.api.pricing.estimate(p, custom && garment ? Object.assign(config(), { sizes: null, qty: 1 }) : config());
      var main = ui.qs('#price-main'), note = ui.qs('#price-note');
      if (printMode) {
        main.innerHTML = 'From ' + fmt.money(p.from.amount) + ' <small class="small muted" style="font-size:1rem">' + esc(p.from.short) + '</small>';
        note.textContent = printMode === 'meter' ? 'Indicative — depends on material, roll width and length' : 'Indicative — depends on print size, material and quantity';
      } else if (custom) {
        if (p.pricingModel === 'area') { main.innerHTML = 'From ' + fmt.money(p.from.amount) + ' <small class="small muted" style="font-size:1rem">/ sq ft</small>'; note.textContent = 'Indicative — depends on size, material and finishing'; }
        else if (garment) { main.textContent = fmt.money(est.gross); note.textContent = 'Indicative per piece with one front DTF print (garment ' + fmt.money(p.basePrice + MKS.pricing.optionDelta(p, state.options)) + ' + print)'; }
        else { main.textContent = fmt.money(est.gross); note.textContent = 'Indicative per piece, before quantity discount'; }
      } else {
        var unit = est.qty ? Math.round(est.total / est.qty) : est.gross;
        main.textContent = fmt.money(unit);
        note.textContent = est.tier && est.tier.discountPct ? 'per piece · ' + est.tier.discountPct + '% bulk tier applied' : 'per piece';
        if (est.nextTier && state.qty > 1) note.textContent += ' · add ' + est.nextTier.needed + ' more for ' + est.nextTier.discountPct + '% off';
      }
      ui.qs('#sticky-price').textContent = main.textContent;
      // tier table
      var rows = MKS.api.pricing.tierTable(p, Object.assign(config(), { sizes: null }));
      var qty = custom ? 0 : state.qty;
      ui.qs('#tier-body').innerHTML = rows.map(function (r, i) {
        var next = rows[i + 1];
        var cur = qty >= r.min && (!next || qty < next.min);
        return '<tr' + (cur ? ' class="is-current" aria-current="true"' : '') + '><td>' + r.range + '</td><td>' + esc(r.label) + (r.discountPct ? ' <span class="small muted">(' + r.discountPct + '% off)</span>' : '') + '</td><td class="num"><span class="ph">' + fmt.money(r.unit) + '</span>' + (p.pricingModel === 'area' ? ' <span class="small muted">/ sq ft</span>' : '') + '</td></tr>';
      }).join('');
      var link = ui.qs('#customize-link'), sl = ui.qs('#sticky-customize');
      var href = ui.customizeUrl(p, state.color);
      if (link) link.href = href; if (sl) sl.href = href;
    }
    function drawAll() {
      drawGallery(); drawSizes(); drawStockLine(); drawPrice();
      var cn = ui.qs('[data-color-name]'); if (cn) cn.textContent = ui.colorName(state.color);
      var status = MKS.pricing.stockStatus(p, garment && state.size ? state.color + '|' + state.size : null, MKS.data.statuses.lowStockThreshold);
      ui.qs('[data-stock-badge]').innerHTML = ui.stockBadge(status);
    }

    root.addEventListener('change', function (e) {
      var t = e.target;
      if (t.name === 'color') { state.color = t.value; state.view = 0; drawAll(); }
      else if (t.name === 'size') { state.size = t.value; drawStockLine(); drawPrice(); var err = ui.qs('[data-error-for="size"] .error-msg'); if (err) { err.remove(); ui.qs('[data-error-for="size"]').classList.remove('is-invalid'); } }
      else if (t.dataset.option) { state.options[t.dataset.option] = t.value; drawStockLine(); drawPrice(); }
      else if (t.id === 'pdp-qty') { state.qty = Math.max(1, parseInt(t.value, 10) || 1); t.value = state.qty; drawPrice(); }
    });
    root.addEventListener('input', function (e) { if (e.target.id === 'pdp-qty') { state.qty = Math.max(1, parseInt(e.target.value, 10) || 1); drawPrice(); } });

    function addToCart() {
      var form = ui.qs('#buy-form');
      if (garment && !state.size) {
        var box = ui.qs('[data-error-for="size"]');
        if (!box.querySelector('.error-msg')) {
          box.classList.add('is-invalid');
          box.insertAdjacentHTML('beforeend', '<p class="error-msg" role="alert">Choose a size before adding to cart.</p>');
        }
        var first = ui.qs('#size-chips input:not(:disabled)'); if (first) first.focus();
        ui.qs('[data-error-for="size"]').scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }
      var btn = ui.qs('#add-btn');
      ui.busy(btn, true, 'Adding…');
      MKS.api.cart.add({ productId: p.id, config: config() }).then(function (r) {
        ui.busy(btn, false);
        ui.toast(p.name + ' added to cart.', { type: 'success', action: { label: 'View cart', href: U('cart.html') } });
      }).catch(function (err) { ui.busy(btn, false); ui.toast(err.message, { type: 'error' }); });
    }
    var bf = ui.qs('#buy-form');
    if (bf) bf.addEventListener('submit', function (e) { e.preventDefault(); addToCart(); });
    var sa = ui.qs('#sticky-add');
    if (sa) sa.addEventListener('click', function () { if (garment && !state.size) { ui.qs('#size-chips').scrollIntoView({ behavior: 'smooth', block: 'center' }); } addToCart(); });

    // sticky mobile bar once the main buy area scrolls away
    var target = ui.qs('#buy-form') || ui.qs('#customize-link');
    var sticky = ui.qs('#sticky-buy');
    if ('IntersectionObserver' in window && target) {
      new IntersectionObserver(function (entries) {
        var hidden = !entries[0].isIntersecting && entries[0].boundingClientRect.top < 0;
        sticky.classList.toggle('is-visible', hidden);
        sticky.setAttribute('aria-hidden', !hidden);
        ui.qsa('a,button', sticky).forEach(function (b) { b.tabIndex = hidden ? 0 : -1; });
      }).observe(target);
    }

    drawAll();

    MKS.api.catalog.related(p, 4).then(function (list) {
      if (!list.length) return;
      ui.qs('#related-grid').innerHTML = list.map(ui.productCard).join('');
      ui.qs('#related-section').hidden = false;
    });
  }
});
