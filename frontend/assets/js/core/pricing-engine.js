/* Pricing engine — pure business rules, no DOM and no storage access.
 * Every function receives the pricing `rules` object explicitly so the same code can
 * run against mock data now and against rules returned by a Laravel API later
 * (or be ported 1:1 to App\Services\PricingService).
 *
 * All results are INDICATIVE. Final prices are confirmed by the MKS team.
 *
 * Line config shape (shared by builder, cart, quotes):
 * {
 *   color: 'black',                     // colour id (garments/shields)
 *   options: { fabric: 'heavy' },       // product option selections
 *   sizes: { S: 2, M: 5 },              // garment mode: quantity per size
 *   qty: 10,                            // non-garment modes: single quantity
 *   areas: ['front', 'back'],           // print locations
 *   method: 'dtf',                      // print method id
 *   dimensions: { width, height, material, finishing },  // banner mode
 *   personalization: { lines: [] },     // shield mode
 * }
 */
(function () {
  'use strict';

  function round(n) { return Math.round(Number(n) || 0); }

  var P = {};

  /** Total quantity for a line config. */
  P.totalQty = function (config) {
    if (config && config.sizes && Object.keys(config.sizes).length) {
      return Object.keys(config.sizes).reduce(function (s, k) { return s + (parseInt(config.sizes[k], 10) || 0); }, 0);
    }
    return Math.max(0, parseInt(config && config.qty, 10) || 0);
  };

  /** Tier for a quantity + the next tier up (for "add N more to save X%" hints). */
  P.tierFor = function (rules, tierSetId, qty) {
    var set = (rules.tierSets[tierSetId] || rules.tierSets.apparel).tiers.slice().sort(function (a, b) { return a.min - b.min; });
    var current = set[0], next = null;
    for (var i = 0; i < set.length; i++) {
      if (qty >= set[i].min) { current = set[i]; next = set[i + 1] || null; }
    }
    if (qty < set[0].min) next = set[0];
    return { tier: current, next: next, all: set };
  };

  /** Sum of option price deltas for the selected option values. */
  P.optionDelta = function (product, options) {
    options = options || {};
    return (product.options || []).reduce(function (sum, opt) {
      var sel = options[opt.id] || (opt.values[0] && opt.values[0].id);
      var v = opt.values.filter(function (x) { return x.id === sel; })[0];
      return sum + (v ? (v.priceDelta || 0) : 0);
    }, 0);
  };

  P.sizeSurcharge = function (rules, size) { return (rules.sizeSurcharges && rules.sizeSurcharges[size]) || 0; };

  /** Per-unit print cost for a method + set of areas. */
  P.printPerUnit = function (rules, method, areas) {
    var m = rules.printMethods[method];
    if (!m) return 0;
    return (areas || []).reduce(function (s, a) { return s + (m.areaPrices[a] || 0); }, 0);
  };

  /** Default option selections (first value of each option). */
  P.defaultOptions = function (product) {
    var o = {};
    (product.options || []).forEach(function (opt) { if (opt.values[0]) o[opt.id] = opt.values[0].id; });
    return o;
  };

  /** "From" price shown on cards: cheapest unit before print/tier. */
  P.fromPrice = function (product, rules) {
    var pm = product.customization && product.customization.mode;
    if (pm === 'transfers') {
      var bands = rules.printOnly.transfers.sizeBands;
      return { amount: Math.min.apply(null, bands.map(function (b) { return b.price; })), unit: 'per piece', short: '/ pc' };
    }
    if (pm === 'meter') {
      var prices = [];
      var ppm = rules.printOnly.meter.pricePerMeter;
      Object.keys(ppm).forEach(function (m) { Object.keys(ppm[m]).forEach(function (r) { if (ppm[m][r] > 0) prices.push(Number(ppm[m][r])); }); });
      return { amount: prices.length ? Math.min.apply(null, prices) : 0, unit: 'per linear m', short: '/ linear m' };
    }
    if (product.pricingModel === 'area') {
      var mats = rules.banner.materials, min = Infinity;
      Object.keys(mats).forEach(function (k) { min = Math.min(min, mats[k].perSqft); });
      return { amount: min, unit: 'per sq ft', short: '/ sq ft' };
    }
    var minDelta = 0;
    (product.options || []).forEach(function (opt) {
      var m = Math.min.apply(null, opt.values.map(function (v) { return v.priceDelta || 0; }));
      minDelta += m;
    });
    return { amount: product.basePrice + minDelta, unit: product.customization && product.customization.mode === 'garment' ? 'blank, before print' : 'each' };
  };

  /**
   * Main estimate. Returns a full breakdown the UI can render directly.
   */
  P.estimate = function (product, config, rules) {
    config = config || {};
    // Print-only products (no garment) have their own rules
    var pm = product.customization && product.customization.mode;
    if (pm === 'transfers') return MKS.printPricing.transfer(product, config, rules);
    if (pm === 'meter') return MKS.printPricing.meter(product, config, rules);
    var out = {
      qty: P.totalQty(config), lines: [], perUnit: [], setupFees: 0, gross: 0, tierDiscount: 0,
      total: 0, unitAvg: 0, tier: null, nextTier: null, requiresQuote: false, quoteReasons: [],
      errors: [], warnings: [], requiresArtworkApproval: !!product.customization
    };
    var qr = rules.quoteRules || {};
    var custom = product.customization;
    var mode = custom ? custom.mode : (product.pricingModel === 'garment' ? 'garment-standard' : 'variant-standard');
    var optDelta = P.optionDelta(product, config.options);

    if (out.qty <= 0) out.errors.push('Enter a quantity of at least 1.');
    if (product.limits && product.limits.min > 1 && out.qty > 0 && out.qty < product.limits.min) {
      out.errors.push('Minimum order for this product is ' + product.limits.min + ' pieces.');
    }

    // --- garment-based lines (custom or standard) ---
    if (mode === 'garment' || mode === 'garment-standard') {
      var unitBase = product.basePrice + optDelta;
      var garments = 0;
      var sizes = config.sizes || {};
      var surchargeTotal = 0;
      Object.keys(sizes).forEach(function (s) {
        var q = parseInt(sizes[s], 10) || 0;
        if (!q) return;
        var sur = P.sizeSurcharge(rules, s);
        surchargeTotal += sur * q;
        garments += (unitBase + sur) * q;
      });
      if (!Object.keys(sizes).length && config.qty) garments = unitBase * out.qty;
      out.lines.push({ label: (mode === 'garment' ? 'Garments' : 'Items') + ' × ' + out.qty, amount: garments });
      out.perUnit.push({ label: mode === 'garment' ? 'Garment' : 'Item', amount: unitBase });
      if (optDelta) out.perUnit.push({ label: 'Option upgrade (incl. above)', amount: optDelta, info: true });
      if (surchargeTotal) out.lines.push({ label: 'Larger size surcharge (incl. above)', amount: surchargeTotal, info: true });
      out.gross += garments;

      if (mode === 'garment') {
        var areas = config.areas || [];
        var method = config.method || (custom.methods && custom.methods[0]);
        var m = rules.printMethods[method];
        if (!areas.length) out.errors.push('Choose at least one print location.');
        if (!m) out.errors.push('Choose a print method.');
        if (m) {
          var ppu = P.printPerUnit(rules, method, areas);
          if (ppu) {
            out.perUnit.push({ label: m.short + ' print × ' + areas.length + (areas.length === 1 ? ' location' : ' locations'), amount: ppu });
            out.lines.push({ label: m.label + ' (' + areas.length + ' × ' + out.qty + ')', amount: ppu * out.qty });
            out.gross += ppu * out.qty;
          }
          if (m.setupFeePerArea && areas.length) {
            out.setupFees = m.setupFeePerArea * areas.length;
          }
          if (m.minQty > 1 && out.qty > 0 && out.qty < m.minQty) {
            out.errors.push(m.label + ' needs at least ' + m.minQty + ' pieces. Increase the quantity or choose DTF.');
          }
        }
      }
    }

    // --- sheet / fixed / shield / standard variant lines ---
    if (mode === 'sheet' || mode === 'fixed' || mode === 'shield' || mode === 'variant-standard') {
      var unit = product.basePrice + optDelta;
      out.perUnit.push({ label: 'Unit price', amount: unit });
      out.lines.push({ label: 'Items × ' + out.qty, amount: unit * out.qty });
      out.gross += unit * out.qty;
      if (mode === 'shield' && config.personalization) {
        var extra = Math.max(0, (config.personalization.lines || []).filter(Boolean).length - 1) * (rules.shield.extraLinePrice || 0);
        if (extra) { out.lines.push({ label: 'Extra text lines', amount: extra * out.qty }); out.gross += extra * out.qty; }
      }
    }

    // --- banners priced by area ---
    if (mode === 'dimensions') {
      var d = config.dimensions || {};
      var w = parseFloat(d.width) || 0, h = parseFloat(d.height) || 0;
      var mat = rules.banner.materials[d.material] || null;
      var fin = rules.banner.finishing[d.finishing || 'none'] || { flat: 0, label: 'None' };
      if (w <= 0 || h <= 0) out.errors.push('Enter the banner width and height in feet.');
      if (!mat) out.errors.push('Choose a banner material.');
      var sqft = w * h;
      var billable = Math.max(sqft, rules.banner.minSqft || 0);
      if (mat && w > 0 && h > 0) {
        var perPiece = billable * mat.perSqft + fin.flat;
        out.perUnit.push({ label: mat.label + ' — ' + (Math.round(billable * 10) / 10) + ' sq ft × ' + MKS.fmt.money(mat.perSqft), amount: billable * mat.perSqft });
        if (fin.flat) out.perUnit.push({ label: fin.label, amount: fin.flat });
        out.lines.push({ label: 'Banners × ' + out.qty, amount: perPiece * out.qty });
        out.gross += perPiece * out.qty;
        if (sqft < (rules.banner.minSqft || 0)) out.warnings.push('Minimum billable size is ' + rules.banner.minSqft + ' sq ft.');
        if (qr.maxInstantBannerSqft && sqft > qr.maxInstantBannerSqft) {
          out.requiresQuote = true;
          out.quoteReasons.push('Banners over ' + qr.maxInstantBannerSqft + ' sq ft are quoted individually.');
        }
      }
      out.sqft = sqft;
    }

    // --- quantity tier ---
    var t = P.tierFor(rules, product.tierSet, out.qty);
    out.tier = t.tier;
    if (t.tier && t.tier.discountPct && out.gross) {
      out.tierDiscount = round(out.gross * t.tier.discountPct / 100);
    }
    if (t.next && out.qty > 0) {
      out.nextTier = { min: t.next.min, discountPct: t.next.discountPct, needed: t.next.min - out.qty, label: t.next.label };
    }

    // --- quote rules ---
    if (qr.maxInstantQty && out.qty > qr.maxInstantQty) {
      out.requiresQuote = true;
      out.quoteReasons.push('Orders above ' + qr.maxInstantQty + ' pieces are priced by quote.');
    }
    var opts = config.options || {};
    Object.keys(opts).forEach(function (k) {
      if ((qr.quoteOnlyOptionIds || []).indexOf(opts[k]) > -1) {
        out.requiresQuote = true;
        out.quoteReasons.push('This option is priced by quote.');
      }
    });
    if (product.availability === 'quote_only') {
      out.requiresQuote = true;
      out.quoteReasons.push('This product is priced by quote.');
    }

    out.gross = round(out.gross);
    out.total = round(out.gross - out.tierDiscount + out.setupFees);
    out.unitAvg = out.qty ? round(out.total / out.qty) : 0;
    out.valid = out.errors.length === 0;
    return out;
  };

  /** Rows for the product page bulk-pricing table. */
  P.tierTable = function (product, rules, config) {
    var pm = product.customization && product.customization.mode;
    if (pm === 'transfers' || pm === 'meter') {
      var d = MKS.printPricing.defaults(rules);
      var isM = pm === 'meter';
      var setId = isM ? rules.printOnly.meter.tierSet : rules.printOnly.transfers.tierSet;
      var unitPrice = isM ? (MKS.printPricing.pricePerMeter(rules, d.meterMaterial, d.rollWidth) || 0) : Math.min.apply(null, rules.printOnly.transfers.sizeBands.map(function (b) { return b.price; }));
      var ts = (rules.tierSets[setId] || { tiers: [] }).tiers;
      return ts.map(function (t, i) {
        var nx = ts[i + 1];
        return { range: (isM ? t.min + (nx ? '–' + nx.min : '+') + ' m' : t.min + (nx ? '–' + (nx.min - 1) : '+')), min: t.min, discountPct: t.discountPct, label: t.label, unit: round(unitPrice * (1 - t.discountPct / 100)) };
      });
    }
    var base = P.estimate(product, Object.assign({}, config, { sizes: null, qty: 1 }), rules);
    var unit = base.gross; // single-unit gross (incl. default print for custom)
    var tiers = (rules.tierSets[product.tierSet] || rules.tierSets.apparel).tiers;
    return tiers.map(function (t, i) {
      var next = tiers[i + 1];
      return {
        range: next ? t.min + '–' + (next.min - 1) : t.min + '+',
        min: t.min, discountPct: t.discountPct, label: t.label,
        unit: round(unit * (1 - t.discountPct / 100))
      };
    });
  };

  /** Coupon rules. coupon: { code, type: 'percent'|'fixed', value, minSubtotal, active, expiresAt } */
  P.applyCoupon = function (coupon, subtotal, now) {
    if (!coupon) return { ok: false, message: 'Coupon not found.' };
    if (!coupon.active) return { ok: false, message: 'This coupon is not active.' };
    if (coupon.expiresAt && new Date(coupon.expiresAt) < (now || new Date())) return { ok: false, message: 'This coupon has expired.' };
    if (coupon.minSubtotal && subtotal < coupon.minSubtotal) {
      return { ok: false, message: 'Spend at least ' + MKS.fmt.money(coupon.minSubtotal) + ' to use this coupon.' };
    }
    var amount = coupon.type === 'percent' ? round(subtotal * coupon.value / 100) : Math.min(subtotal, coupon.value);
    return { ok: true, amount: amount, message: coupon.code + ' applied.' };
  };

  /**
   * Cart totals. Items flagged requiresQuote are excluded from the payable subtotal.
   */
  P.cartTotals = function (items, opts, rules) {
    opts = opts || {};
    var orderable = items.filter(function (i) { return !i.requiresQuote; });
    var quoteItems = items.filter(function (i) { return i.requiresQuote; });
    var subtotal = orderable.reduce(function (s, i) { return s + (i.lineTotal || 0); }, 0);
    var couponResult = opts.coupon ? P.applyCoupon(opts.coupon, subtotal, opts.now) : null;
    var discount = couponResult && couponResult.ok ? couponResult.amount : 0;
    var ship = null;
    if (opts.shippingMethodId) {
      ship = (rules.shippingMethods || []).filter(function (m) { return m.id === opts.shippingMethodId; })[0] || null;
    }
    var shipping = ship ? ship.fee : 0;
    return {
      itemCount: items.reduce(function (s, i) { return s + P.countUnits(i); }, 0),
      orderableCount: orderable.length, quoteCount: quoteItems.length,
      artworkCount: orderable.filter(function (i) { return i.requiresArtworkApproval; }).length,
      subtotal: subtotal, discount: discount, coupon: couponResult,
      shipping: shipping, shippingKnown: !!ship,
      total: Math.max(0, subtotal - discount + shipping)
    };
  };

  /** Count for badges/headers: garments and ready-made pieces count individually; a print-only line
   *  (transfers by quantity, by-the-metre) or a quoted job counts as 1 cart item. */
  P.countUnits = function (item) {
    if (item.unit === 'm' || item.unit === 'job' || item.orderType === 'transfer' || item.orderType === 'service') return 1;
    return item.qty || 0;
  };

  /** Stock status for a product (optionally for a specific colour/size or variant key). */
  P.stockStatus = function (product, key, threshold) {
    threshold = threshold == null ? 5 : threshold;
    if (product.availability === 'made_to_order' || product.availability === 'quote_only') return product.availability;
    var inv = product.inventory || {};
    if (key) {
      if (!(key in inv)) return product.purchaseType === 'custom' ? 'made_to_order' : 'in_stock';
      var n = inv[key];
      if (n <= 0) return product.purchaseType === 'custom' ? 'made_to_order' : 'out_of_stock';
      return n <= threshold ? 'low_stock' : 'in_stock';
    }
    var keys = Object.keys(inv);
    if (!keys.length) return product.purchaseType === 'custom' ? 'made_to_order' : 'in_stock';
    var total = keys.reduce(function (s, k) { return s + Math.max(0, inv[k]); }, 0);
    if (product.purchaseType === 'custom') return 'made_to_order';
    if (total <= 0) return 'out_of_stock';
    return total <= threshold * 3 ? 'low_stock' : 'in_stock';
  };

  MKS.pricing = P;
})();
