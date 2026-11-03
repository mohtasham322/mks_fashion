/* MKS mock API — the ONLY data access layer used by pages.
 * Every method returns a Promise and mirrors a future Laravel endpoint
 * (noted above each method). To go live, replace the body of each method with
 * a fetch() call to the route shown; page code does not change.
 *
 * Server-side rules are simulated here: prices are always recalculated from the
 * product + config (never trusted from the page), stock is decremented on order,
 * artwork records are created for custom items, etc.
 */
(function () {
  'use strict';
  var S = MKS.store;
  var P = MKS.pricing;
  var clone = MKS.clone;

  function delay(value, ms) {
    var l = MKS.config.latency;
    var t = ms != null ? ms : l.min + Math.random() * (l.max - l.min);
    return new Promise(function (resolve) { setTimeout(function () { resolve(clone(value)); }, t); });
  }
  function fail(message, ms) {
    return new Promise(function (resolve, reject) { setTimeout(function () { reject(new Error(message)); }, ms || 200); });
  }
  function now() { return new Date().toISOString(); }
  function emit(name, detail) {
    try { document.dispatchEvent(new CustomEvent(name, { detail: detail })); } catch (e) { /* old browsers */ }
  }
  function rules() { return S.get('pricing', MKS.data.pricing); }
  function settings() { return S.get('settings', {}); }

  /* ---------------- Catalog helpers ---------------- */
  function categories() { return S.get('categories', []).slice().sort(function (a, b) { return a.sort - b.sort; }); }
  function categoryById(id) { return categories().filter(function (c) { return c.id === id; })[0] || null; }

  function decorate(p) {
    if (!p) return null;
    var d = clone(p);
    var cat = categoryById(p.categoryId);
    d.category = cat ? { id: cat.id, slug: cat.slug, name: cat.name } : null;
    d.from = P.fromPrice(p, rules());
    d.stockStatus = P.stockStatus(p, null, settings().lowStockThreshold);
    d.colorList = (p.colors || []).map(function (c) { return Object.assign({ id: c }, MKS.data.colors[c] || { name: c, hex: '#ccc' }); });
    d.bulkFriendly = !!(p.limits && p.limits.bulkFrom);
    d.stockTotal = Object.keys(p.inventory || {}).reduce(function (s, k) { return s + Math.max(0, p.inventory[k]); }, 0);
    return d;
  }
  function productsRaw() { return S.get('products', []); }
  function findProduct(idOrSlug) {
    return productsRaw().filter(function (p) { return p.id === idOrSlug || p.slug === idOrSlug; })[0] || null;
  }
  function matches(p, q) {
    if (!q) return true;
    var cat = categoryById(p.categoryId);
    var hay = [p.name, p.summary, p.description, cat && cat.name, (p.badges || []).join(' '),
      (p.colors || []).map(function (c) { return (MKS.data.colors[c] || {}).name; }).join(' '),
      p.purchaseType === 'custom' ? 'custom print printing personalised' : 'ready stock design'].join(' ').toLowerCase();
    return q.toLowerCase().split(/\s+/).filter(Boolean).every(function (t) { return hay.indexOf(t) > -1; });
  }

  /* ---------------- Cart helpers ---------------- */
  function getCart() { return S.get('cart', { items: [], couponCode: null, updatedAt: null }); }
  function saveCart(cart) { cart.updatedAt = now(); S.set('cart', cart); emit('mks:cart', { count: cartCount(cart) }); return cart; }
  function cartCount(cart) { return (cart || getCart()).items.reduce(function (s, i) { return s + P.countUnits(i); }, 0); }

  /** Server-style line builder: recompute price from product + config. */
  function buildLine(product, payload) {
    var config = clone(payload.config || {});
    if (!config.options || !Object.keys(config.options).length) config.options = P.defaultOptions(product);
    var est = P.estimate(product, config, rules());
    if (!est.valid) {
      var err = new Error(est.errors[0]); err.errors = est.errors; throw err;
    }
    var artwork = (payload.artwork || []).map(function (a) {
      // Print-only artwork keeps its print specification (design name/ref, size, unit, quantity)
      return { area: a.area, fileName: a.fileName, fileSize: a.fileSize, type: a.type, preview: a.preview || null, scale: a.scale, offsetY: a.offsetY,
        kind: a.kind || null, designName: a.designName || null, ref: a.ref || null, width: a.width || null, height: a.height || null, dimUnit: a.dimUnit || null, qty: a.qty || null };
    });
    var orderType = orderTypeOf(product);
    var artMap = {};
    var printOnly = orderType === 'transfer' || orderType === 'meter';
    artwork.forEach(function (a) {
      if (!a.preview) return;
      if (printOnly) { if (!artMap.main) artMap.main = { src: a.preview, scale: 0.9 }; } // print-only: first design on the sheet mockup
      else artMap[a.area] = { src: a.preview, scale: a.scale, offsetY: a.offsetY };
    });
    return {
      id: payload.id || MKS.uid('ci'),
      productId: product.id, slug: product.slug, name: product.name,
      purchaseType: product.purchaseType, categoryId: product.categoryId,
      orderType: orderType, unit: est.unit || 'pcs', batchId: payload.batchId || null,
      config: config, qty: est.qty,
      unitPrice: est.unitAvg, lineTotal: est.total, priced: est.priced !== false,
      breakdown: { lines: est.lines, perUnit: est.perUnit, setupFees: est.setupFees, tierDiscount: est.tierDiscount, tier: est.tier, band: est.band || null, ppm: est.ppm || null },
      requiresQuote: est.requiresQuote, quoteReasons: est.quoteReasons, layoutReview: !!est.layoutReview,
      requiresArtworkApproval: est.requiresArtworkApproval,
      artwork: artwork, artworkLater: !!payload.artworkLater && product.purchaseType === 'custom',
      notes: payload.notes || '', designId: payload.designId || null,
      mockup: { kind: (product.customization && product.customization.mockup) || (product.graphic !== undefined ? 'tee' : mockKind(product)), color: config.color || (product.colors || [])[0] || 'white', graphic: product.graphic || null, art: artMap },
      addedAt: payload.addedAt || now()
    };
  }
  function orderTypeOf(p) {
    if (p.purchaseType === 'standard') return 'standard';
    var mode = p.customization && p.customization.mode;
    if (mode === 'transfers') return 'transfer';
    if (mode === 'meter') return 'meter';
    return 'custom';
  }
  function mockKind(p) {
    if (p.categoryId === 'cat-shields') return 'shield';
    if (p.categoryId === 'cat-banners') return 'banner';
    if (p.categoryId === 'cat-dtf') return 'sheet';
    return 'tee';
  }
  function sameStandardLine(a, b) {
    return a.purchaseType === 'standard' && a.productId === b.productId &&
      JSON.stringify(a.config.options || {}) === JSON.stringify(b.config.options || {}) &&
      a.config.color === b.config.color &&
      JSON.stringify(Object.keys(a.config.sizes || {})) === JSON.stringify(Object.keys(b.config.sizes || {}));
  }

  /* ---------------- Customer session ---------------- */
  function session() { return S.get('session', { customerId: 'c-demo', signedIn: true }); }
  function currentCustomer() {
    var s = session();
    if (!s.signedIn) return null;
    return S.col('customers').find(s.customerId);
  }

  // New orders always start in "Order review"; artwork approval is tracked separately.
  function orderStatusForItems() { return 'pending_review'; }

  var api = {};

  /* ======================= CATALOG ======================= */
  api.catalog = {
    // GET /api/categories
    categories: function () {
      var prods = productsRaw();
      return delay(categories().filter(function (c) { return c.status === 'active'; }).map(function (c) {
        var cc = clone(c);
        cc.productCount = prods.filter(function (p) { return p.categoryId === c.id && p.status === 'active'; }).length;
        return cc;
      }));
    },
    categoriesSync: function () { return clone(categories()); },
    // GET /api/categories/{slug}
    category: function (slug) {
      var c = categories().filter(function (x) { return x.slug === slug; })[0];
      return c ? delay(c) : fail('Category not found');
    },
    // GET /api/products?q=&category=&type=&availability[]=&colors[]=&sizes[]=&min=&max=&sort=&page=
    products: function (query) {
      query = query || {};
      var list = productsRaw().filter(function (p) { return query.includeInactive || p.status === 'active'; });
      var cats = query.category ? [].concat(query.category) : [];
      var catIds = cats.map(function (slug) { var c = categories().filter(function (x) { return x.slug === slug || x.id === slug; })[0]; return c ? c.id : slug; });
      list = list.filter(function (p) { return matches(p, query.q); });
      var decorated = list.map(decorate);

      // Facets: counted on the search-filtered set (before other filters)
      var facets = { categories: {}, types: { custom: 0, standard: 0 }, colors: {}, sizes: {}, availability: {} };
      decorated.forEach(function (p) {
        facets.categories[p.category ? p.category.slug : '?'] = (facets.categories[p.category ? p.category.slug : '?'] || 0) + 1;
        facets.types[p.purchaseType]++;
        (p.colors || []).forEach(function (c) { facets.colors[c] = (facets.colors[c] || 0) + 1; });
        (p.sizes || []).forEach(function (s) { facets.sizes[s] = (facets.sizes[s] || 0) + 1; });
        facets.availability[p.stockStatus] = (facets.availability[p.stockStatus] || 0) + 1;
      });

      decorated = decorated.filter(function (p) {
        if (catIds.length && catIds.indexOf(p.categoryId) === -1) return false;
        if (query.type && p.purchaseType !== query.type) return false;
        if (query.availability && query.availability.length && query.availability.indexOf(p.stockStatus) === -1) return false;
        if (query.colors && query.colors.length && !query.colors.some(function (c) { return (p.colors || []).indexOf(c) > -1; })) return false;
        if (query.sizes && query.sizes.length && !query.sizes.some(function (s) { return (p.sizes || []).indexOf(s) > -1; })) return false;
        if (query.min && p.from.amount < Number(query.min)) return false;
        if (query.max && p.from.amount > Number(query.max)) return false;
        if (query.featured && !p.featured) return false;
        return true;
      });

      var sort = query.sort || 'featured';
      decorated.sort(function (a, b) {
        if (sort === 'price-asc') return a.from.amount - b.from.amount;
        if (sort === 'price-desc') return b.from.amount - a.from.amount;
        if (sort === 'newest') return new Date(b.createdAt) - new Date(a.createdAt);
        if (sort === 'name') return a.name.localeCompare(b.name);
        return (b.featured ? 1 : 0) - (a.featured ? 1 : 0) || new Date(b.createdAt) - new Date(a.createdAt);
      });

      var pageSize = query.pageSize || MKS.config.pageSize;
      var page = Math.max(1, parseInt(query.page, 10) || 1);
      var total = decorated.length;
      var items = query.all ? decorated : decorated.slice(0, page * pageSize); // "load more" returns cumulative results
      return delay({ items: items, total: total, page: page, pages: Math.max(1, Math.ceil(total / pageSize)), pageSize: pageSize, facets: facets });
    },
    // GET /api/products/{slug}
    product: function (slug) {
      var p = findProduct(slug);
      return p && (p.status === 'active' || p.status === 'draft') ? delay(decorate(p)) : fail('Product not found');
    },
    productSync: function (idOrSlug) { return decorate(findProduct(idOrSlug)); },
    // GET /api/products/{slug}/related
    related: function (product, n) {
      var list = productsRaw().filter(function (p) { return p.status === 'active' && p.id !== product.id; });
      list.sort(function (a, b) {
        var sa = (a.categoryId === product.categoryId ? 2 : 0) + (a.purchaseType === product.purchaseType ? 1 : 0);
        var sb = (b.categoryId === product.categoryId ? 2 : 0) + (b.purchaseType === product.purchaseType ? 1 : 0);
        return sb - sa;
      });
      return delay(list.slice(0, n || 4).map(decorate));
    },
    // GET /api/search/suggest?q=
    suggest: function (q) {
      var items = productsRaw().filter(function (p) { return p.status === 'active' && matches(p, q); }).slice(0, 6).map(decorate);
      var cats = categories().filter(function (c) { return q && c.name.toLowerCase().indexOf(q.toLowerCase()) > -1; });
      return delay({ products: items, categories: cats }, 120);
    },
    customizable: function () {
      return delay(productsRaw().filter(function (p) { return p.status === 'active' && p.customization; }).map(decorate));
    },

    /* --- admin --- */
    // GET /admin/api/products
    adminProducts: function () { return delay(productsRaw().map(decorate)); },
    // POST|PUT /admin/api/products/{id}
    saveProduct: function (product) {
      var list = productsRaw();
      if (!product.name || !product.name.trim()) return fail('Product name is required.');
      product.slug = product.slug || MKS.fmt.slugify(product.name);
      var clash = list.filter(function (p) { return p.slug === product.slug && p.id !== product.id; })[0];
      if (clash) return fail('Another product already uses the URL “' + product.slug + '”.');
      if (product.id && list.some(function (p) { return p.id === product.id; })) {
        S.col('products').update(product.id, product);
      } else {
        product.id = product.id || MKS.uid('p');
        product.createdAt = now();
        S.col('products').insert(product);
      }
      return delay(decorate(product));
    },
    // DELETE /admin/api/products/{id}  (soft: archive)
    archiveProduct: function (id, archived) {
      S.col('products').update(id, { status: archived ? 'archived' : 'active' });
      return delay(true);
    },
    duplicateProduct: function (id) {
      var p = clone(findProduct(id));
      p.id = MKS.uid('p'); p.name += ' (copy)'; p.slug = MKS.fmt.slugify(p.name) + '-' + p.id.slice(-4); p.status = 'draft'; p.featured = false; p.createdAt = now();
      S.col('products').insert(p);
      return delay(decorate(p));
    },
    // PATCH /admin/api/inventory
    setStock: function (productId, key, qty) {
      var updated = S.col('products').update(productId, function (p) { p.inventory = p.inventory || {}; p.inventory[key] = Math.max(0, parseInt(qty, 10) || 0); return p; });
      return delay(decorate(updated), 80);
    },
    // POST|PUT /admin/api/categories
    saveCategory: function (cat) {
      if (!cat.name || !cat.name.trim()) return fail('Category name is required.');
      cat.slug = cat.slug || MKS.fmt.slugify(cat.name);
      var list = categories();
      if (list.some(function (c) { return c.slug === cat.slug && c.id !== cat.id; })) return fail('Slug already in use.');
      if (cat.id && list.some(function (c) { return c.id === cat.id; })) S.col('categories').update(cat.id, cat);
      else { cat.id = MKS.uid('cat'); cat.sort = list.length + 1; cat.status = cat.status || 'active'; S.col('categories').insert(cat); }
      return delay(cat);
    },
    deleteCategory: function (id) {
      var inUse = productsRaw().filter(function (p) { return p.categoryId === id; }).length;
      if (inUse) return fail('Move or archive the ' + inUse + ' product(s) in this category first.');
      S.col('categories').remove(id);
      return delay(true);
    }
  };

  /* ======================= PRICING ======================= */
  api.pricing = {
    // GET /api/pricing-rules
    rules: function () { return delay(rules(), 60); },
    rulesSync: function () { return clone(rules()); },
    // PUT /admin/api/pricing-rules
    save: function (r) { S.set('pricing', r); return delay(r); },
    /** Synchronous indicative estimate for live UI (same rules the server would use). */
    estimate: function (product, config) { return P.estimate(product, config, rules()); },
    tierTable: function (product, config) { return P.tierTable(product, rules(), config); }
  };

  /* ======================= CART ======================= */
  api.cart = {
    // GET /api/cart
    get: function () { return delay(api.cart.snapshot(), 120); },
    snapshot: function (shippingMethodId) {
      var cart = getCart();
      var coupon = cart.couponCode ? S.col('discounts').where(function (d) { return d.code === cart.couponCode; })[0] : null;
      var totals = P.cartTotals(cart.items, { coupon: coupon, shippingMethodId: shippingMethodId }, rules());
      if (cart.couponCode && totals.coupon && !totals.coupon.ok) totals.couponError = totals.coupon.message;
      return { items: cart.items, couponCode: cart.couponCode, totals: totals };
    },
    count: function () { return cartCount(); },
    // POST /api/cart/items
    add: function (payload) {
      var product = findProduct(payload.productId);
      if (!product || product.status !== 'active') return fail('This product is no longer available.');
      var line;
      try { line = buildLine(product, payload); } catch (e) { return fail(e.message); }
      // Standard stock check
      if (product.purchaseType === 'standard' && product.inventory && Object.keys(product.inventory).length) {
        var key = stockKey(product, line.config);
        if (key && product.inventory[key] != null && product.inventory[key] < line.qty) {
          return fail(product.inventory[key] <= 0 ? 'Sorry, this option is out of stock.' : 'Only ' + product.inventory[key] + ' left in this option.');
        }
      }
      var cart = getCart();
      var existing = product.purchaseType === 'standard' ? cart.items.filter(function (i) { return sameStandardLine(i, line); })[0] : null;
      if (existing) {
        var sizes = existing.config.sizes || {};
        Object.keys(line.config.sizes || {}).forEach(function (s) { sizes[s] = (sizes[s] || 0) + line.config.sizes[s]; });
        existing.config.sizes = sizes;
        if (!Object.keys(sizes).length) existing.config.qty = (existing.config.qty || 0) + line.qty;
        var rebuilt = buildLine(product, { id: existing.id, config: existing.config, addedAt: existing.addedAt });
        cart.items = cart.items.map(function (i) { return i.id === existing.id ? rebuilt : i; });
        line = rebuilt;
      } else {
        cart.items.push(line);
      }
      try { saveCart(cart); } catch (e) { return fail(e.message); }
      return delay({ item: line, count: cartCount(cart) }, 250);
    },
    // POST /api/cart/items/batch — several designs added together; each design stays its own line.
    // All lines are validated first; nothing is added if any line is invalid.
    addMany: function (payloads) {
      var batchId = MKS.uid('batch');
      var lines = [];
      for (var i = 0; i < payloads.length; i++) {
        var product = findProduct(payloads[i].productId);
        if (!product || product.status !== 'active') return fail('This product is no longer available.');
        try { lines.push(buildLine(product, Object.assign({ batchId: batchId }, payloads[i]))); }
        catch (e) { return fail('Design ' + (i + 1) + ': ' + e.message); }
      }
      var cart = getCart();
      cart.items = cart.items.concat(lines);
      try { saveCart(cart); } catch (e) { return fail(e.message); }
      return delay({ items: lines, count: cartCount(cart) }, 300);
    },
    // PATCH /api/cart/items/{id}
    update: function (id, patch) {
      var cart = getCart();
      var item = cart.items.filter(function (i) { return i.id === id; })[0];
      if (!item) return fail('Item not found in cart.');
      if (item.orderType === 'quote') return fail('Quoted jobs can’t be edited in the cart — remove it and ask for a revised quote.');
      var product = findProduct(item.productId);
      if (!product) return fail('This product is no longer available.');
      var config = Object.assign({}, item.config, patch.config || {});
      var rebuilt;
      try {
        rebuilt = buildLine(product, { id: item.id, batchId: item.batchId, config: config, artwork: patch.artwork || item.artwork, artworkLater: patch.artworkLater != null ? patch.artworkLater : item.artworkLater, notes: patch.notes != null ? patch.notes : item.notes, designId: item.designId, addedAt: item.addedAt });
      } catch (e) { return fail(e.message); }
      if (product.purchaseType === 'standard') {
        var key = stockKey(product, rebuilt.config);
        if (key && product.inventory[key] != null && product.inventory[key] < rebuilt.qty) {
          return fail(product.inventory[key] <= 0 ? 'That option is out of stock.' : 'Only ' + product.inventory[key] + ' available in that option.');
        }
      }
      cart.items = cart.items.map(function (i) { return i.id === id ? rebuilt : i; });
      saveCart(cart);
      return delay(rebuilt, 150);
    },
    // DELETE /api/cart/items/{id}
    remove: function (id) {
      var cart = getCart();
      var idx = -1, removed = null;
      cart.items.forEach(function (i, n) { if (i.id === id) { idx = n; removed = i; } });
      cart.items = cart.items.filter(function (i) { return i.id !== id; });
      saveCart(cart);
      return delay({ item: removed, index: idx }, 120);
    },
    restore: function (item, index) {
      var cart = getCart();
      cart.items.splice(Math.max(0, index), 0, item);
      saveCart(cart);
      return delay(true, 60);
    },
    clearItems: function (ids) {
      var cart = getCart();
      cart.items = cart.items.filter(function (i) { return ids.indexOf(i.id) === -1; });
      if (!cart.items.length) cart.couponCode = null;
      saveCart(cart);
      return delay(true, 60);
    },
    // POST /api/cart/coupon
    applyCoupon: function (code) {
      code = String(code || '').trim().toUpperCase();
      if (!code) return fail('Enter a coupon code.');
      var coupon = S.col('discounts').where(function (d) { return d.code === code; })[0];
      var snap = api.cart.snapshot();
      var res = P.applyCoupon(coupon, snap.totals.subtotal);
      if (!coupon) return fail('We couldn’t find the code “' + code + '”.');
      if (!res.ok) return fail(res.message);
      var cart = getCart(); cart.couponCode = code; saveCart(cart);
      return delay(api.cart.snapshot());
    },
    removeCoupon: function () { var cart = getCart(); cart.couponCode = null; saveCart(cart); return delay(api.cart.snapshot(), 80); }
  };

  function stockKey(product, config) {
    if (product.pricingModel === 'garment') {
      var size = Object.keys(config.sizes || {})[0];
      return config.color && size ? config.color + '|' + size : null;
    }
    var optId = (product.options || [])[0];
    return optId ? (config.options || {})[optId.id] : null;
  }
  api.stockKey = stockKey;

  /* ======================= SAVED DESIGNS ======================= */
  api.designs = {
    // GET /api/designs
    list: function () { return delay(S.get('designs', []).slice().sort(function (a, b) { return new Date(b.updatedAt) - new Date(a.updatedAt); })); },
    // GET /api/designs/{id}
    get: function (id) { var d = S.get('designs', []).filter(function (x) { return x.id === id; })[0]; return d ? delay(d, 100) : fail('Saved design not found.'); },
    // POST|PUT /api/designs
    save: function (design) {
      var list = S.get('designs', []);
      design.updatedAt = now();
      if (design.id && list.some(function (d) { return d.id === design.id; })) {
        list = list.map(function (d) { return d.id === design.id ? design : d; });
      } else { design.id = MKS.uid('dz'); design.createdAt = now(); list.unshift(design); }
      try { S.set('designs', list); } catch (e) { return fail(e.message); }
      return delay(design, 250);
    },
    // DELETE /api/designs/{id}
    remove: function (id) { S.set('designs', S.get('designs', []).filter(function (d) { return d.id !== id; })); return delay(true, 100); }
  };

  /* ======================= CUSTOMERS / SESSION ======================= */
  api.customers = {
    // GET /api/me
    current: function () { return delay(currentCustomer(), 100); },
    currentSync: function () { return currentCustomer(); },
    isSignedIn: function () { return !!session().signedIn; },
    // POST /login  (prototype: always signs in the demo customer)
    signIn: function () { S.set('session', { customerId: 'c-demo', signedIn: true }); emit('mks:session'); return delay(currentCustomer(), 350); },
    // POST /logout
    signOut: function () { S.set('session', { customerId: 'c-demo', signedIn: false }); emit('mks:session'); return delay(true, 150); },
    // PUT /api/me
    updateProfile: function (patch) {
      var c = currentCustomer(); if (!c) return fail('Not signed in.');
      return delay(S.col('customers').update(c.id, patch));
    },
    /* admin */
    // GET /admin/api/customers
    list: function (q) {
      var orders = S.get('orders', []), quotes = S.get('quotes', []);
      var list = S.get('customers', []).map(function (c) {
        var o = orders.filter(function (x) { return x.customerId === c.id; });
        var cc = clone(c);
        cc.orderCount = o.length;
        cc.totalSpent = o.filter(function (x) { return x.status !== 'cancelled'; }).reduce(function (s, x) { return s + x.totals.total; }, 0);
        cc.lastOrderAt = o.length ? o.map(function (x) { return x.createdAt; }).sort().pop() : null;
        cc.quoteCount = quotes.filter(function (x) { return x.customerId === c.id; }).length;
        return cc;
      });
      if (q) { q = q.toLowerCase(); list = list.filter(function (c) { return (c.name + ' ' + c.email + ' ' + c.company + ' ' + c.city).toLowerCase().indexOf(q) > -1; }); }
      return delay(list);
    },
    get: function (id) { var c = S.col('customers').find(id); return c ? delay(c) : fail('Customer not found'); },
    save: function (id, patch) { return delay(S.col('customers').update(id, patch)); }
  };

  function findOrCreateCustomer(contact, extra) {
    var cur = currentCustomer();
    if (cur) return cur;
    var email = String(contact.email || '').toLowerCase();
    var existing = S.col('customers').where(function (c) { return c.email.toLowerCase() === email; })[0];
    if (existing) return existing;
    var c = Object.assign({ id: MKS.uid('c'), name: contact.name, email: contact.email, phone: contact.phone, company: contact.company || '', city: contact.city || '', address: '', postcode: '', createdAt: now(), marketing: false, notes: 'Created from a guest checkout/quote (prototype).', tags: ['Guest'] }, extra || {});
    S.col('customers').insert(c);
    return c;
  }

  /* ======================= ORDERS ======================= */
  function decorateOrder(o) {
    if (!o) return null;
    var d = clone(o);
    var c = S.col('customers').find(o.customerId);
    d.customer = c ? { id: c.id, name: c.name, email: c.email, company: c.company } : null;
    d.artwork = S.get('artwork', []).filter(function (a) { return a.orderId === o.id; });
    d.artworkPending = d.artwork.filter(function (a) { return a.status !== 'approved'; }).length;
    d.items.forEach(function (i) {
      i.orderType = i.orderType || (i.purchaseType === 'standard' ? 'standard' : 'custom');
      i.unit = i.unit || 'pcs';
      i.artworkStatus = artworkSummary(d.artwork.filter(function (a) { return a.itemId === i.id; }), i.requiresArtworkApproval);
    });
    d.itemCount = d.items.reduce(function (s, i) { return s + P.countUnits(i); }, 0);
    d.artworkStatus = artworkSummary(d.artwork, d.items.some(function (i) { return i.requiresArtworkApproval; }));
    d.production = productionSummary(d.items);
    return d;
  }
  /** Roll several artwork records up to one approval status (independent of payment and production). */
  function artworkSummary(records, required) {
    if (!records.length) return required ? 'awaiting_upload' : 'not_required';
    var order = ['changes_requested', 'awaiting_upload', 'in_review', 'proof_sent'];
    for (var k = 0; k < order.length; k++) if (records.some(function (r) { return r.status === order[k]; })) return order[k];
    return 'approved';
  }
  /** Production quantities kept apart: printed garments, ready-made picks, transfer pieces, printed metres. */
  function productionSummary(items) {
    var s = { garmentPcs: 0, readyPcs: 0, transferPcs: 0, meters: 0, quotedJobs: 0, otherCustomPcs: 0 };
    items.forEach(function (i) {
      var t = i.orderType || (i.purchaseType === 'standard' ? 'standard' : 'custom');
      if (t === 'service') return;
      if (t === 'transfer') s.transferPcs += i.qty || 0;
      else if (t === 'meter') s.meters += Number(i.qty) || 0;
      else if (t === 'quote') s.quotedJobs += 1;
      else if (t === 'standard') s.readyPcs += i.qty || 0;
      else if (i.sizes) s.garmentPcs += i.qty || 0;
      else s.otherCustomPcs += i.qty || 0;
    });
    s.meters = Math.round(s.meters * 100) / 100;
    return s;
  }

  api.orders = {
    // POST /api/checkout
    create: function (payload) {
      var cart = getCart();
      var items = cart.items.filter(function (i) { return !i.requiresQuote; });
      if (!items.length) return fail('Your cart has no items ready for checkout.');
      var snap = api.cart.snapshot(payload.shippingMethod);
      var customer = findOrCreateCustomer(payload.contact);
      var st = settings();
      var num = S.nextNumber('order');
      var id = 'o-' + num;
      var orderItems = items.map(function (i, n) {
        return {
          id: 'oi-' + num + '-' + (n + 1), productId: i.productId, name: i.name, purchaseType: i.purchaseType,
          // Structured line data is preserved from builder → cart → order → production
          orderType: i.orderType || 'custom', unit: i.unit || 'pcs', config: clone(i.config), breakdown: clone(i.breakdown || null),
          quoteId: i.quoteId || null, fromQuote: i.quoteNumber || null, quoteItems: clone(i.quoteItems || null), batchId: i.batchId || null,
          color: i.config.color || null, options: i.config.options || {}, sizes: i.config.sizes || null, qty: i.qty,
          areas: i.config.areas || null, method: i.config.method || null, dimensions: i.config.dimensions || null,
          personalization: i.config.personalization || null,
          unitPrice: i.unitPrice, lineTotal: i.lineTotal, requiresArtworkApproval: i.requiresArtworkApproval,
          notes: i.notes || '', mockup: i.mockup, artworkIds: []
        };
      });
      // Create artwork records for custom lines
      var artwork = S.get('artwork', []);
      items.forEach(function (i, n) {
        if (!i.requiresArtworkApproval) return;
        var files = i.artwork && i.artwork.length ? i.artwork : [{ area: (i.config.areas || ['main'])[0], fileName: null }];
        files.forEach(function (f) {
          var aw = {
            id: MKS.uid('aw'), orderId: id, itemId: orderItems[n].id, customerId: customer.id, area: f.area,
            fileName: f.fileName, fileSize: f.fileSize || null, preview: f.preview || null,
            kind: f.kind || null, designName: f.designName || null, ref: f.ref || null, width: f.width || null, height: f.height || null, dimUnit: f.dimUnit || null, qty: f.qty || null,
            status: f.fileName ? (f.preApproved ? 'approved' : 'in_review') : 'awaiting_upload', customerNotes: i.notes || '', proofs: [],
            history: [{ status: f.fileName ? 'in_review' : 'awaiting_upload', at: now(), by: 'System' }], updatedAt: now()
          };
          artwork.push(aw);
          orderItems[n].artworkIds.push(aw.id);
        });
      });
      // Decrement stock for ready-made (standard) items only. Print-only lines (transfers, by-the-metre)
      // and quoted jobs never touch garment stock.
      items.forEach(function (i) {
        var p = findProduct(i.productId);
        if (!p || p.purchaseType !== 'standard' || (i.orderType && i.orderType !== 'standard')) return;
        var key = stockKey(p, i.config);
        if (key && p.inventory && p.inventory[key] != null) {
          S.col('products').update(p.id, function (x) { x.inventory[key] = Math.max(0, x.inventory[key] - i.qty); return x; });
        }
      });
      if (cart.couponCode && snap.totals.discount) {
        S.col('discounts').where(function (d) { return d.code === cart.couponCode; }).forEach(function (d) { S.col('discounts').update(d.id, { usageCount: (d.usageCount || 0) + 1 }); });
      }
      var order = {
        id: id, number: (st.orderPrefix || 'MKS-') + num, customerId: customer.id, createdAt: now(),
        status: orderStatusForItems(orderItems),
        paymentStatus: payload.paymentMethod === 'cod' ? 'cod' : 'transfer_pending', paymentMethod: payload.paymentMethod,
        shippingMethod: payload.shippingMethod, contact: payload.contact, shipping: payload.shipping,
        items: orderItems,
        totals: { subtotal: snap.totals.subtotal, discount: snap.totals.discount, shipping: snap.totals.shipping, total: snap.totals.total },
        couponCode: snap.totals.discount ? cart.couponCode : null,
        customerNote: payload.notes || '', internalNotes: [],
        history: [{ status: 'pending_review', at: now(), by: 'Customer', note: 'Order placed on website (prototype — no payment taken).' }],
        prototype: true
      };
      S.set('artwork', artwork);
      S.col('orders').insert(order, true);
      // Accepted quotes that were checked out become "converted"
      orderItems.forEach(function (oi) {
        if (!oi.quoteId) return;
        S.col('quotes').update(oi.quoteId, function (x) { x.status = 'converted'; x.orderId = id; x.history.push({ status: 'converted', at: now(), by: 'Customer', note: 'Checked out as order ' + order.number + '.' }); return x; });
      });
      // Remove ordered items from the cart; keep quote-only items
      cart.items = cart.items.filter(function (i) { return i.requiresQuote; });
      cart.couponCode = null;
      saveCart(cart);
      S.remove('checkout');
      return delay(decorateOrder(order), 700);
    },
    // GET /api/orders (customer) | /admin/api/orders
    list: function (filter) {
      filter = filter || {};
      var list = S.get('orders', []);
      if (filter.mine) { var c = currentCustomer(); list = c ? list.filter(function (o) { return o.customerId === c.id; }) : []; }
      if (filter.customerId) list = list.filter(function (o) { return o.customerId === filter.customerId; });
      if (filter.status) list = list.filter(function (o) { return o.status === filter.status; });
      if (filter.payment) list = list.filter(function (o) { return o.paymentStatus === filter.payment; });
      if (filter.type === 'custom') list = list.filter(function (o) { return o.items.some(function (i) { return i.purchaseType === 'custom' && ['transfer', 'meter'].indexOf(i.orderType) === -1; }); });
      if (filter.type === 'print') list = list.filter(function (o) { return o.items.some(function (i) { return i.orderType === 'transfer' || i.orderType === 'meter'; }); });
      if (filter.type === 'standard') list = list.filter(function (o) { return o.items.every(function (i) { return i.purchaseType === 'standard'; }); });
      if (filter.from) list = list.filter(function (o) { return o.createdAt >= filter.from; });
      if (filter.to) list = list.filter(function (o) { return o.createdAt.slice(0, 10) <= filter.to; });
      var out = list.map(decorateOrder);
      if (filter.q) {
        var q = filter.q.toLowerCase();
        out = out.filter(function (o) { return (o.number + ' ' + (o.customer ? o.customer.name + ' ' + o.customer.email + ' ' + o.customer.company : '') + ' ' + o.items.map(function (i) { return i.name; }).join(' ')).toLowerCase().indexOf(q) > -1; });
      }
      out.sort(function (a, b) { return new Date(b.createdAt) - new Date(a.createdAt); });
      return delay(out);
    },
    // GET /api/orders/{id}
    get: function (id) {
      var o = S.col('orders').where(function (x) { return x.id === id || x.number === id; })[0];
      return o ? delay(decorateOrder(o)) : fail('Order not found.');
    },
    // PATCH /admin/api/orders/{id}/status
    setStatus: function (id, status, note, by) {
      if (!MKS.data.statuses.order[status]) return fail('Unknown status.');
      var o = S.col('orders').update(id, function (x) {
        x.status = status;
        x.history = x.history || [];
        x.history.push({ status: status, at: now(), by: by || 'Staff (demo)', note: note || '' });
        return x;
      });
      return delay(decorateOrder(o));
    },
    setPayment: function (id, paymentStatus) {
      var o = S.col('orders').update(id, function (x) {
        x.paymentStatus = paymentStatus;
        x.history.push({ status: x.status, at: now(), by: 'Staff (demo)', note: 'Payment status set to “' + MKS.data.statuses.payment[paymentStatus].label + '”.' });
        return x;
      });
      return delay(decorateOrder(o));
    },
    // POST /admin/api/orders/{id}/notes
    addNote: function (id, text, by) {
      if (!text || !text.trim()) return fail('Write a note first.');
      var o = S.col('orders').update(id, function (x) { x.internalNotes = x.internalNotes || []; x.internalNotes.push({ by: by || 'Staff (demo)', at: now(), text: text.trim() }); return x; });
      return delay(decorateOrder(o), 150);
    },
    // POST /api/orders/{id}/reorder
    reorder: function (id) {
      var o = S.col('orders').find(id);
      if (!o) return fail('Order not found.');
      var added = 0, skipped = [];
      var cart = getCart();
      var arts = S.get('artwork', []);
      o.items.forEach(function (i) {
        var p = findProduct(i.productId);
        if (!p || p.status !== 'active' || i.fromQuote || i.orderType === 'quote') { skipped.push(i.name); return; }
        var config = i.config ? clone(i.config) : { color: i.color, options: i.options || {}, sizes: i.sizes || null, qty: i.qty, areas: i.areas || [], method: i.method, dimensions: i.dimensions, personalization: i.personalization };
        if (!config.sizes) delete config.sizes;
        var files = arts.filter(function (a) { return a.itemId === i.id; }).map(function (a) {
          return { area: a.area, fileName: a.fileName, fileSize: a.fileSize, preview: a.preview, kind: a.kind, designName: a.designName, ref: a.ref, width: a.width, height: a.height, dimUnit: a.dimUnit, qty: a.qty };
        });
        try {
          var line = buildLine(p, { config: config, artwork: files, notes: 'Reorder of ' + o.number + (i.notes ? ' — ' + i.notes : '') });
          cart.items.push(line); added++;
        } catch (e) { skipped.push(i.name); }
      });
      saveCart(cart);
      return delay({ added: added, skipped: skipped, count: cartCount(cart) }, 350);
    }
  };

  /* ======================= ARTWORK ======================= */
  function decorateArt(a) {
    var d = clone(a);
    var o = S.col('orders').find(a.orderId);
    var c = S.col('customers').find(a.customerId);
    d.orderNumber = o ? o.number : '—';
    d.customerName = c ? c.name : '—';
    var item = o ? o.items.filter(function (i) { return i.id === a.itemId; })[0] : null;
    d.itemName = item ? item.name : '';
    d.item = item || null;
    return d;
  }
  api.artwork = {
    // GET /admin/api/artwork?status=
    list: function (filter) {
      filter = filter || {};
      var list = S.get('artwork', []);
      if (filter.status) list = list.filter(function (a) { return a.status === filter.status; });
      if (filter.orderId) list = list.filter(function (a) { return a.orderId === filter.orderId; });
      if (filter.mine) { var c = currentCustomer(); list = c ? list.filter(function (a) { return a.customerId === c.id; }) : []; }
      list = list.map(decorateArt).sort(function (a, b) { return new Date(b.updatedAt) - new Date(a.updatedAt); });
      return delay(list);
    },
    get: function (id) { var a = S.col('artwork').find(id); return a ? delay(decorateArt(a)) : fail('Artwork not found.'); },
    // PATCH /api/artwork/{id}/status   (customer approve / request changes, or staff)
    setStatus: function (id, status, note, by) {
      if (!MKS.data.statuses.artwork[status]) return fail('Unknown artwork status.');
      if (status === 'changes_requested' && (!note || !note.trim())) return fail('Please describe the changes you need.');
      var a = S.col('artwork').update(id, function (x) {
        x.status = status; x.updatedAt = now();
        x.history = x.history || [];
        x.history.push({ status: status, at: now(), by: by || 'Staff (demo)', note: note || '' });
        if (note && by === 'Customer') x.customerNotes = note;
        return x;
      });
      // Artwork approval is tracked on its own and never changes the production or payment status.
      // Staff move production forward themselves (admin order / production screens show when all artwork is approved).
      emit('mks:artwork', { id: id, status: status });
      return delay(decorateArt(a));
    },
    // POST /admin/api/artwork/{id}/proofs
    addProof: function (id, proof) {
      var a = S.col('artwork').update(id, function (x) {
        x.proofs = x.proofs || [];
        x.proofs.push({ id: MKS.uid('pf'), at: now(), preview: proof.preview, fileName: proof.fileName, note: proof.note || '', by: proof.by || 'Staff (demo)' });
        return x;
      });
      return api.artwork.setStatus(a.id, 'proof_sent', proof.note || 'Proof uploaded.', proof.by || 'Staff (demo)');
    },
    // POST /api/orders/{order}/artwork   (customer uploads a late file)
    upload: function (id, file) {
      var a = S.col('artwork').update(id, function (x) {
        x.fileName = file.fileName; x.fileSize = file.fileSize; x.preview = file.preview; x.status = 'in_review'; x.updatedAt = now();
        x.history.push({ status: 'in_review', at: now(), by: 'Customer', note: 'File uploaded (prototype — kept in this browser only).' });
        return x;
      });
      return delay(decorateArt(a));
    }
  };

  /* ======================= QUOTES ======================= */
  function decorateQuote(q) {
    var d = clone(q);
    var c = q.customerId ? S.col('customers').find(q.customerId) : null;
    d.customer = c ? { id: c.id, name: c.name, email: c.email } : null;
    d.totalQty = (q.items || []).reduce(function (s, i) { return s + (i.unit === 'm' ? 0 : (i.qty || 0)); }, 0);
    d.totalMeters = Math.round((q.items || []).reduce(function (s, i) { return s + (i.unit === 'm' ? Number(i.qty) || 0 : 0); }, 0) * 100) / 100;
    d.layoutReview = !!q.layoutReview || (q.items || []).some(function (i) { return i.layoutReview || (i.config && i.config.artworkMode === 'individual'); });
    if (q.draft) {
      var sub = q.draft.lines.reduce(function (s, l) { return s + (Number(l.qty) || 0) * (Number(l.unit) || 0); }, 0);
      d.draftTotal = Math.max(0, sub - (Number(q.draft.discount) || 0) + (Number(q.draft.shipping) || 0));
      d.draftSubtotal = sub;
    }
    return d;
  }
  api.quotes = {
    // POST /api/quotes
    create: function (payload) {
      var st = settings();
      var customer = findOrCreateCustomer(payload.contact, { company: payload.contact.company || '', city: payload.contact.city || '' });
      var num = S.nextNumber('quote');
      var q = {
        id: 'q-' + num, number: (st.quotePrefix || 'Q-') + num, customerId: customer.id, createdAt: now(), status: 'new',
        contact: payload.contact, deadline: payload.deadline || null, items: payload.items || [], artwork: payload.artwork || [],
        instructions: payload.instructions || '', source: payload.source || 'website', draft: null,
        layoutReview: !!payload.layoutReview || (payload.items || []).some(function (i) { return i.layoutReview; }),
        history: [{ status: 'new', at: now(), by: 'Customer', note: (payload.layoutReview ? 'Layout review requested. ' : '') + 'Submitted from ' + (payload.source || 'website') + ' (prototype — no email sent).' }],
        internalNotes: []
      };
      try { S.col('quotes').insert(q, true); } catch (e) { return fail(e.message); }
      if (payload.cartItemIds && payload.cartItemIds.length) api.cart.clearItems(payload.cartItemIds);
      return delay(decorateQuote(q), 800);
    },
    list: function (filter) {
      filter = filter || {};
      var list = S.get('quotes', []);
      if (filter.mine) { var c = currentCustomer(); list = c ? list.filter(function (q) { return q.customerId === c.id; }) : []; }
      if (filter.customerId) list = list.filter(function (q) { return q.customerId === filter.customerId; });
      if (filter.status) list = list.filter(function (q) { return q.status === filter.status; });
      if (filter.q) { var s = filter.q.toLowerCase(); list = list.filter(function (q) { return (q.number + ' ' + q.contact.name + ' ' + (q.contact.company || '') + ' ' + q.items.map(function (i) { return i.name; }).join(' ')).toLowerCase().indexOf(s) > -1; }); }
      return delay(list.map(decorateQuote).sort(function (a, b) { return new Date(b.createdAt) - new Date(a.createdAt); }));
    },
    get: function (id) { var q = S.col('quotes').where(function (x) { return x.id === id || x.number === id; })[0]; return q ? delay(decorateQuote(q)) : fail('Quote not found.'); },
    // PUT /admin/api/quotes/{id}/draft
    saveDraft: function (id, draft) {
      var q = S.col('quotes').update(id, function (x) {
        x.draft = draft;
        if (x.status === 'new') { x.status = 'reviewing'; x.history.push({ status: 'reviewing', at: now(), by: 'Staff (demo)', note: 'Draft quote started.' }); }
        return x;
      });
      return delay(decorateQuote(q));
    },
    // PATCH /admin/api/quotes/{id}/status
    setStatus: function (id, status, note, by) {
      var q0 = S.col('quotes').find(id);
      if (status === 'quoted' && (!q0.draft || !q0.draft.lines.length)) return fail('Add at least one line to the draft quote before sending it.');
      var q = S.col('quotes').update(id, function (x) { x.status = status; x.history.push({ status: status, at: now(), by: by || 'Staff (demo)', note: note || '' }); return x; });
      return delay(decorateQuote(q));
    },
    addNote: function (id, text) {
      if (!text || !text.trim()) return fail('Write a note first.');
      var q = S.col('quotes').update(id, function (x) { x.internalNotes = x.internalNotes || []; x.internalNotes.push({ by: 'Staff (demo)', at: now(), text: text.trim() }); return x; });
      return delay(decorateQuote(q), 120);
    },
    // POST /admin/api/quotes/{id}/convert
    convert: function (id) {
      var q = S.col('quotes').find(id);
      if (!q) return fail('Quote not found.');
      if (!q.draft || !q.draft.lines.length) return fail('Create a draft quote before converting it to an order.');
      if (q.status === 'converted') return fail('This quote was already converted.');
      var st = settings();
      var num = S.nextNumber('order');
      var sub = q.draft.lines.reduce(function (s, l) { return s + (Number(l.qty) || 0) * (Number(l.unit) || 0); }, 0);
      var first = q.items[0] || {};
      var order = {
        id: 'o-' + num, number: (st.orderPrefix || 'MKS-') + num, customerId: q.customerId, createdAt: now(),
        status: 'confirmed', paymentStatus: 'unpaid', paymentMethod: 'transfer', shippingMethod: 'standard',
        contact: { name: q.contact.name, email: q.contact.email, phone: q.contact.phone },
        items: q.draft.lines.map(function (l, n) {
          // First line carries the quoted job's structured spec; extra lines are services/fees.
          var main = n === 0;
          var type = main ? (first.orderType || 'custom') : 'service';
          var unit = l.unitLabel === 'linear m' ? 'm' : (main ? (first.unit || 'pcs') : 'job');
          var cfg = main && first.config ? clone(first.config) : null;
          if (cfg && type === 'meter') cfg.length = Number(l.qty) || cfg.length;
          return { id: 'oi-' + num + '-' + (n + 1), productId: main ? first.productId : null, name: l.label, purchaseType: 'custom', fromQuote: q.number,
            orderType: type, unit: unit, config: cfg, quoteItems: main ? clone(q.items) : null,
            color: main ? first.color : null, sizes: main ? first.sizes : null, areas: main ? first.areas : null, method: main ? first.method : null,
            qty: Number(l.qty) || 1, unitPrice: Number(l.unit) || 0, lineTotal: Math.round((Number(l.qty) || 0) * (Number(l.unit) || 0)),
            requiresArtworkApproval: main, mockup: main ? first.mockup : null, artworkIds: [] };
        }),
        totals: { subtotal: sub, discount: Number(q.draft.discount) || 0, shipping: Number(q.draft.shipping) || 0, total: Math.max(0, sub - (Number(q.draft.discount) || 0) + (Number(q.draft.shipping) || 0)) },
        customerNote: q.instructions, internalNotes: [{ by: 'System', at: now(), text: 'Created from quote ' + q.number + '.' }],
        history: [{ status: 'confirmed', at: now(), by: 'Staff (demo)', note: 'Converted from quote ' + q.number + '.' }], quoteId: q.id
      };
      // Carry quote artwork over as artwork records
      var arts = S.get('artwork', []);
      (q.artwork || []).forEach(function (f) {
        var aw = { id: MKS.uid('aw'), orderId: order.id, itemId: order.items[0].id, customerId: q.customerId, area: f.designName ? 'design' : (first.areas || ['main'])[0], fileName: f.fileName, preview: f.preview || null, status: 'in_review',
          kind: f.kind || (f.designName ? 'design' : null), designName: f.designName || null, width: f.width || null, height: f.height || null, dimUnit: f.dimUnit || null, qty: f.qty || null, customerNotes: q.instructions || '', proofs: [], history: [{ status: 'in_review', at: now(), by: 'System', note: 'From quote ' + q.number }], updatedAt: now() };
        arts.push(aw); order.items[0].artworkIds.push(aw.id);
      });
      S.set('artwork', arts);
      S.col('orders').insert(order, true);
      S.col('quotes').update(id, function (x) { x.status = 'converted'; x.orderId = order.id; x.history.push({ status: 'converted', at: now(), by: 'Staff (demo)', note: 'Order ' + order.number + ' created.' }); return x; });
      return delay(decorateOrder(order), 500);
    },
    // POST /api/quotes/{id}/accept (customer)
    respond: function (id, accept) {
      return api.quotes.setStatus(id, accept ? 'accepted' : 'rejected', accept ? 'Accepted by customer in account (demo).' : 'Declined by customer in account (demo).', 'Customer');
    },
    // POST /api/quotes/{id}/cart — an ACCEPTED quote becomes one fixed-price cart line ("quoted job").
    // The price comes from the stored quote, never from the page. Delivery is chosen at checkout.
    addToCart: function (id) {
      var q = S.col('quotes').find(id);
      if (!q) return fail('Quote not found.');
      if (q.status !== 'accepted') return fail('Accept the quote before adding it to your cart.');
      var cart = getCart();
      if (cart.items.some(function (i) { return i.quoteId === q.id; })) return fail('This quote is already in your cart.');
      var sub = q.draft.lines.reduce(function (s, l) { return s + (Number(l.qty) || 0) * (Number(l.unit) || 0); }, 0);
      var total = Math.round(Math.max(0, sub - (Number(q.draft.discount) || 0)));
      var first = q.items[0] || {};
      var line = {
        id: MKS.uid('ci'), productId: first.productId || null, slug: null, name: 'Quoted job ' + q.number + ' — ' + q.items.map(function (i) { return i.name; }).join(', '),
        purchaseType: 'custom', orderType: 'quote', unit: 'job', quoteId: q.id, quoteNumber: q.number, quoteItems: clone(q.items),
        config: {}, qty: 1, unitPrice: total, lineTotal: total, priced: true,
        breakdown: { lines: q.draft.lines.map(function (l) { return { label: l.label + ' (' + l.qty + (l.unitLabel ? ' ' + l.unitLabel : '') + ' × ' + MKS.fmt.money(l.unit) + ')', amount: Math.round((Number(l.qty) || 0) * (Number(l.unit) || 0)) }; }), tierDiscount: Number(q.draft.discount) || 0, setupFees: 0 },
        requiresQuote: false, quoteReasons: [], layoutReview: false, requiresArtworkApproval: true,
        artwork: (q.artwork || []).map(function (f) { return { area: 'design', kind: f.kind || 'design', fileName: f.fileName, preview: f.preview, designName: f.designName || null, width: f.width || null, height: f.height || null, dimUnit: f.dimUnit || null, qty: f.qty || null }; }),
        artworkLater: false, notes: q.instructions || '', mockup: first.mockup || { kind: 'sheet', color: 'clear' }, addedAt: now()
      };
      cart.items.push(line);
      try { saveCart(cart); } catch (e) { return fail(e.message); }
      return delay({ item: line, count: cartCount(cart) }, 250);
    }
  };

  /* ======================= DISCOUNTS / CONTENT / SETTINGS / STAFF ======================= */
  api.discounts = {
    list: function () { return delay(S.get('discounts', [])); },
    save: function (d) {
      d.code = String(d.code || '').trim().toUpperCase();
      var err = MKS.validate.rules.code(d.code);
      if (!d.code || err) return fail(err || 'Code is required.');
      if (!(Number(d.value) > 0)) return fail('Value must be greater than 0.');
      if (d.type === 'percent' && Number(d.value) > 90) return fail('Percentage discounts are limited to 90% in this prototype.');
      if (S.get('discounts', []).some(function (x) { return x.code === d.code && x.id !== d.id; })) return fail('Code “' + d.code + '” already exists.');
      d.value = Number(d.value); d.minSubtotal = Number(d.minSubtotal) || 0;
      if (d.id && S.col('discounts').find(d.id)) S.col('discounts').update(d.id, d);
      else { d.id = MKS.uid('d'); d.usageCount = 0; S.col('discounts').insert(d); }
      return delay(d);
    },
    remove: function (id) { S.col('discounts').remove(id); return delay(true, 100); }
  };
  api.content = {
    // GET /api/content/home
    get: function () { return delay(S.get('content', {}), 80); },
    getSync: function () { return clone(S.get('content', {})); },
    // PUT /admin/api/content/home
    save: function (c) { S.set('content', c); return delay(c); }
  };
  api.settings = {
    get: function () { return delay(settings(), 60); },
    getSync: function () { return clone(settings()); },
    save: function (s) { S.set('settings', s); MKS.fmt.setCurrency(s.currencySymbol, s.currencyCode); return delay(s); }
  };
  api.staff = {
    list: function () { return delay(S.get('staff', [])); },
    save: function (m) {
      if (!m.name || !m.email) return fail('Name and email are required.');
      if (MKS.validate.rules.email(m.email)) return fail('Enter a valid email.');
      if (m.id && S.col('staff').find(m.id)) S.col('staff').update(m.id, m);
      else { m.id = MKS.uid('s'); m.status = 'invited'; m.lastActive = null; S.col('staff').insert(m); }
      return delay(m);
    },
    remove: function (id) {
      var owners = S.get('staff', []).filter(function (s) { return s.role === 'owner'; });
      var m = S.col('staff').find(id);
      if (m && m.role === 'owner' && owners.length <= 1) return fail('The store needs at least one owner.');
      S.col('staff').remove(id); return delay(true);
    }
  };

  /* ======================= ADMIN DASHBOARD ======================= */
  api.admin = {
    // GET /admin/api/dashboard
    dashboard: function () {
      var orders = S.get('orders', []), quotes = S.get('quotes', []), arts = S.get('artwork', []), prods = productsRaw();
      var t = Date.now(), day = 86400000;
      function inRange(o, from, to) { var x = new Date(o.createdAt).getTime(); return x >= t - from * day && x < t - to * day; }
      var live = orders.filter(function (o) { return o.status !== 'cancelled'; });
      var cur = live.filter(function (o) { return inRange(o, 30, 0); });
      var prev = live.filter(function (o) { return inRange(o, 60, 30); });
      var sum = function (l) { return l.reduce(function (s, o) { return s + o.totals.total; }, 0); };
      var series = [];
      for (var i = 13; i >= 0; i--) {
        var d0 = new Date(); d0.setHours(0, 0, 0, 0); d0.setDate(d0.getDate() - i);
        var d1 = new Date(d0); d1.setDate(d1.getDate() + 1);
        var dayOrders = live.filter(function (o) { var x = new Date(o.createdAt); return x >= d0 && x < d1; });
        series.push({ date: d0.toISOString(), total: sum(dayOrders), count: dayOrders.length });
      }
      var threshold = settings().lowStockThreshold || 5;
      var lowStock = [];
      prods.filter(function (p) { return p.status === 'active'; }).forEach(function (p) {
        Object.keys(p.inventory || {}).forEach(function (k) {
          if (p.inventory[k] <= threshold) lowStock.push({ productId: p.id, name: p.name, key: k, qty: p.inventory[k], purchaseType: p.purchaseType });
        });
      });
      lowStock.sort(function (a, b) { return a.qty - b.qty; });
      var statusCounts = {};
      orders.forEach(function (o) { statusCounts[o.status] = (statusCounts[o.status] || 0) + 1; });
      // Open production work, with garments / transfers / metres kept apart
      var openProduction = { garmentPcs: 0, readyPcs: 0, transferPcs: 0, meters: 0, quotedJobs: 0, otherCustomPcs: 0 };
      orders.filter(function (o) { return ['pending_review', 'confirmed', 'in_production'].indexOf(o.status) > -1; }).forEach(function (o) {
        var s = productionSummary(o.items);
        Object.keys(openProduction).forEach(function (k) { openProduction[k] += s[k]; });
      });
      openProduction.meters = Math.round(openProduction.meters * 100) / 100;
      var byProduct = {};
      cur.forEach(function (o) { o.items.forEach(function (i) { byProduct[i.name] = (byProduct[i.name] || 0) + i.lineTotal; }); });
      var top = Object.keys(byProduct).map(function (k) { return { name: k, total: byProduct[k] }; }).sort(function (a, b) { return b.total - a.total; }).slice(0, 5);
      return delay({
        sales30: sum(cur), salesPrev30: sum(prev), orders30: cur.length, ordersPrev30: prev.length,
        avgOrder: cur.length ? Math.round(sum(cur) / cur.length) : 0,
        openOrders: orders.filter(function (o) { return ['delivered', 'cancelled', 'shipped'].indexOf(o.status) === -1; }).length,
        pendingQuotes: quotes.filter(function (q) { return q.status === 'new' || q.status === 'reviewing'; }).length,
        newQuotes: quotes.filter(function (q) { return q.status === 'new'; }).length,
        artworkPending: arts.filter(function (a) { return a.status !== 'approved'; }).length,
        artworkNeedsAction: arts.filter(function (a) { return a.status === 'in_review' || a.status === 'changes_requested' || a.status === 'awaiting_upload'; }).length,
        lowStock: lowStock, series: series, statusCounts: statusCounts, topProducts: top, openProduction: openProduction,
        recentOrders: orders.slice().sort(function (a, b) { return new Date(b.createdAt) - new Date(a.createdAt); }).slice(0, 6).map(decorateOrder),
        recentQuotes: quotes.filter(function (q) { return q.status === 'new' || q.status === 'reviewing'; }).map(decorateQuote).slice(0, 5),
        artworkQueue: arts.filter(function (a) { return a.status !== 'approved'; }).map(decorateArt).slice(0, 5)
      });
    },
    counts: function () {
      return {
        quotes: S.get('quotes', []).filter(function (q) { return q.status === 'new'; }).length,
        artwork: S.get('artwork', []).filter(function (a) { return a.status === 'in_review' || a.status === 'changes_requested' || a.status === 'awaiting_upload'; }).length,
        orders: S.get('orders', []).filter(function (o) { return o.status === 'pending_review'; }).length
      };
    },
    signIn: function (email, password) {
      if (!email || !password) return fail('Enter any email and password to open the demo admin.');
      try { sessionStorage.setItem(MKS.config.storagePrefix + 'admin.signedIn', email); } catch (e) { /* ignore */ }
      return delay(true, 500);
    },
    signOut: function () { try { sessionStorage.removeItem(MKS.config.storagePrefix + 'admin.signedIn'); } catch (e) { /* ignore */ } return delay(true, 100); },
    user: function () { try { return sessionStorage.getItem(MKS.config.storagePrefix + 'admin.signedIn'); } catch (e) { return null; } }
  };

  /* ======================= PRODUCTION JOBS ======================= */
  api.production = {
    // GET /admin/api/production/jobs?type=&status=&q=
    // One job per order line (fees/services excluded), with the exact print specification and
    // the three independent statuses: production (order), payment, artwork approval (per item).
    jobs: function (filter) {
      filter = filter || {};
      var open = ['pending_review', 'confirmed', 'in_production', 'ready'];
      var jobs = [];
      S.get('orders', []).forEach(function (raw) {
        if (raw.status === 'cancelled') return;
        if (filter.status === 'open' || !filter.status) { if (open.indexOf(raw.status) === -1) return; }
        else if (filter.status !== 'all' && raw.status !== filter.status) return;
        var o = decorateOrder(raw);
        o.items.forEach(function (i) {
          if (i.orderType === 'service') return;
          if (filter.type && i.orderType !== filter.type) return;
          jobs.push({
            id: i.id, orderId: o.id, orderNumber: o.number, createdAt: o.createdAt, customer: o.customer, item: i,
            type: i.orderType, unit: i.unit, qty: i.qty,
            productionStatus: o.status, paymentStatus: o.paymentStatus, artworkStatus: i.artworkStatus,
            artwork: o.artwork.filter(function (a) { return a.itemId === i.id; })
          });
        });
      });
      if (filter.q) { var q = filter.q.toLowerCase(); jobs = jobs.filter(function (j) { return (j.orderNumber + ' ' + j.item.name + ' ' + (j.customer ? j.customer.name : '')).toLowerCase().indexOf(q) > -1; }); }
      jobs.sort(function (a, b) { return new Date(a.createdAt) - new Date(b.createdAt); });
      var summary = productionSummary(jobs.map(function (j) { return j.item; }));
      return delay({ jobs: jobs, summary: summary });
    }
  };

  /* ======================= CONTACT MESSAGES ======================= */
  api.messages = {
    // POST /api/contact
    create: function (m) {
      m.id = MKS.uid('msg'); m.createdAt = now(); m.status = 'new';
      S.col('messages').insert(m, true);
      return delay(m, 600);
    },
    list: function () { return delay(S.get('messages', [])); }
  };

  /* ======================= DEMO ======================= */
  api.demo = {
    reset: function () { S.reset(); emit('mks:cart', { count: 0 }); return delay(true, 400); },
    persistent: S.persistent
  };

  MKS.api = api;
})();
