/* Print-only pricing rules — pure functions, no DOM, no storage.
 * Two ordering units:
 *   - PIECES:        DTF transfers / print stickers ordered by quantity, priced by size band.
 *   - LINEAR METRES: printing by the metre at a chosen roll width. 1 linear metre = 1 m of roll
 *                    length at that width (NOT a square metre).
 * Rules come from rules.printOnly (see data/pricing.js). Laravel: App\Services\PrintPricingService
 * should re-run exactly these calculations on the server before accepting an order.
 *
 * We never infer how many designs fit on a roll, or how long a roll must be, from uploaded
 * images. When fit/arrangement needs a person, the result is flagged `layoutReview`.
 */
(function () {
  'use strict';
  var CM_PER_IN = 2.54;
  function round(n) { return Math.round(Number(n) || 0); }
  function num(v) { var n = parseFloat(v); return isFinite(n) ? n : 0; }
  function cfg(rules) { return rules.printOnly; }

  var PP = {
    CM_PER_IN: CM_PER_IN,

    toCm: function (v, unit) { return unit === 'in' ? num(v) * CM_PER_IN : num(v); },
    fromCm: function (cm, unit) { return unit === 'in' ? cm / CM_PER_IN : cm; },
    /** "21 × 29.7 cm" */
    dimText: function (w, h, unit) {
      function f(x) { return String(Math.round(num(x) * 10) / 10); }
      return f(w) + ' × ' + f(h) + ' ' + (unit || 'cm');
    },
    /** "58 cm (22.8 in)" */
    widthText: function (cm) { return cm + ' cm (' + (Math.round(cm / CM_PER_IN * 10) / 10) + ' in)'; },
    lengthText: function (m) { return (Math.round(num(m) * 100) / 100) + ' linear m'; },

    materials: function (rules, scope) {
      return cfg(rules).materials.filter(function (m) { return m.active && (scope === 'meter' ? m.forMeter : m.forPieces); });
    },
    material: function (rules, id) { return cfg(rules).materials.filter(function (m) { return m.id === id; })[0] || null; },
    rollWidths: function (rules) { return cfg(rules).meter.rollWidths.filter(function (r) { return r.active; }); },
    rollWidth: function (rules, id) { return cfg(rules).meter.rollWidths.filter(function (r) { return r.id === id; })[0] || null; },
    pricePerMeter: function (rules, materialId, rollId) {
      var row = cfg(rules).meter.pricePerMeter[materialId] || {};
      return row[rollId] == null || row[rollId] === '' ? null : num(row[rollId]);
    },

    /** Smallest size band a design fits in (rotation allowed). Sizes in cm. */
    bandFor: function (rules, wCm, hCm) {
      var bands = cfg(rules).transfers.sizeBands.slice().sort(function (a, b) { return a.maxW * a.maxH - b.maxW * b.maxH; });
      for (var i = 0; i < bands.length; i++) {
        var b = bands[i];
        if ((wCm <= b.maxW + 1e-9 && hCm <= b.maxH + 1e-9) || (hCm <= b.maxW + 1e-9 && wCm <= b.maxH + 1e-9)) return b;
      }
      return null;
    },

    /** Validate a length against min / increment / decimal rules. Returns an error string or null. */
    lengthError: function (rules, length) {
      var m = cfg(rules).meter, L = num(length);
      if (!(L > 0)) return 'Enter the length you need in linear metres.';
      if (!m.allowDecimal && Math.round(L) !== L) return 'Length must be a whole number of metres.';
      if (L < m.minLength - 1e-9) return 'Minimum length is ' + m.minLength + ' linear m.';
      var steps = L / m.lengthStep;
      if (Math.abs(steps - Math.round(steps)) > 1e-6) return 'Length must be in steps of ' + m.lengthStep + ' m (e.g. ' + (m.minLength + m.lengthStep).toFixed(String(m.lengthStep).split('.')[1] ? String(m.lengthStep).split('.')[1].length : 0) + ').';
      return null;
    },

    blankEstimate: function (orderType, unit) {
      return { orderType: orderType, unit: unit, qty: 0, lines: [], perUnit: [], setupFees: 0, gross: 0, tierDiscount: 0, total: 0,
        unitAvg: 0, tier: null, nextTier: null, requiresQuote: false, quoteReasons: [], layoutReview: false,
        errors: [], warnings: [], requiresArtworkApproval: true, priced: true };
    },

    /**
     * DTF transfers / print stickers — ONE design line.
     * config: { material, design: { name, ref, width, height, unit }, qty }
     */
    transfer: function (product, config, rules) {
      var t = cfg(rules).transfers;
      var out = PP.blankEstimate('transfer', 'pcs');
      config = config || {};
      var d = config.design || {};
      var unit = d.unit || cfg(rules).dimensionUnit;
      var qty = parseInt(config.qty, 10) || 0;
      out.qty = qty;
      var mat = PP.material(rules, config.material);
      if (!mat || !mat.active || !mat.forPieces) out.errors.push('Choose a print material.');
      if (!(num(d.width) > 0) || !(num(d.height) > 0)) out.errors.push('Enter the print width and height (' + unit + ').');
      if (qty < (t.minQtyPerDesign || 1)) out.errors.push('Minimum quantity is ' + (t.minQtyPerDesign || 1) + ' per design.');
      if (qty && t.qtyStep > 1 && qty % t.qtyStep) out.errors.push('Quantity must be in multiples of ' + t.qtyStep + '.');
      if (out.errors.length) { out.valid = false; return out; }

      var wCm = PP.toCm(d.width, unit), hCm = PP.toCm(d.height, unit);
      var band = PP.bandFor(rules, wCm, hCm);
      out.sizeCm = { w: wCm, h: hCm };
      if (!band) {
        out.layoutReview = true; out.requiresQuote = true; out.priced = false;
        out.quoteReasons.push('Layout review required — ' + PP.dimText(d.width, d.height, unit) + ' is larger than the biggest configured size band.');
        out.valid = true;
        return out;
      }
      out.band = band;
      var unitPrice = round(band.price * (mat.pieceMultiplier || 1));
      out.perUnit.push({ label: 'Size band: ' + band.label + ' (up to ' + PP.dimText(band.maxW, band.maxH, 'cm') + ')', amount: band.price });
      if ((mat.pieceMultiplier || 1) !== 1) out.perUnit.push({ label: mat.label + ' (× ' + mat.pieceMultiplier + ')', amount: unitPrice - band.price });
      out.lines.push({ label: qty + ' pcs × ' + MKS.fmt.money(unitPrice), amount: unitPrice * qty });
      out.gross = unitPrice * qty;

      var tf = MKS.pricing.tierFor(rules, t.tierSet || 'dtf', qty);
      out.tier = tf.tier;
      if (tf.tier && tf.tier.discountPct) out.tierDiscount = round(out.gross * tf.tier.discountPct / 100);
      if (tf.next) out.nextTier = { min: tf.next.min, discountPct: tf.next.discountPct, needed: tf.next.min - qty, label: tf.next.label, unit: 'pcs' };
      if (t.maxInstantQtyPerDesign && qty > t.maxInstantQtyPerDesign) { out.requiresQuote = true; out.quoteReasons.push('More than ' + t.maxInstantQtyPerDesign + ' pieces of one design are priced by quote.'); }
      out.total = round(out.gross - out.tierDiscount);
      out.unitAvg = qty ? Math.round(out.total / qty * 100) / 100 : 0;
      out.valid = true;
      return out;
    },

    /**
     * Printing by the metre.
     * config: { material, rollWidth, length, artworkMode: 'gang'|'individual',
     *           designs: [{ name, width, height, unit, repeat }], arrangement: bool }
     * In 'individual' mode the length is the customer's ESTIMATE; staff confirm it (layout review).
     */
    meter: function (product, config, rules) {
      var m = cfg(rules).meter;
      var out = PP.blankEstimate('meter', 'm');
      config = config || {};
      var mode = config.artworkMode === 'individual' ? 'individual' : 'gang';
      var mat = PP.material(rules, config.material);
      var roll = PP.rollWidth(rules, config.rollWidth);
      var L = num(config.length);
      out.qty = L;
      out.artworkMode = mode;
      if (!mat || !mat.active || !mat.forMeter) out.errors.push('Choose a print material.');
      if (!roll || !roll.active) out.errors.push('Choose a roll width.');
      var ppm = mat && roll ? PP.pricePerMeter(rules, mat.id, roll.id) : null;
      if (mat && roll && ppm == null) out.errors.push(mat.label + ' is not offered on the ' + PP.widthText(roll.widthCm) + ' roll.');

      if (mode === 'individual') {
        var designs = (config.designs || []).filter(Boolean);
        if (!designs.length) out.errors.push('Add at least one design.');
        designs.forEach(function (d, i) {
          if (!(num(d.width) > 0) || !(num(d.height) > 0)) out.errors.push('Design ' + (i + 1) + ': enter its width and height.');
          if (!(parseInt(d.repeat, 10) > 0)) out.errors.push('Design ' + (i + 1) + ': enter how many copies you need.');
          if (roll && num(d.width) > 0 && num(d.height) > 0) {
            var wCm = PP.toCm(d.width, d.unit), hCm = PP.toCm(d.height, d.unit);
            if (Math.min(wCm, hCm) > roll.widthCm) out.errors.push('Design ' + (i + 1) + ' is wider than the ' + roll.widthCm + ' cm roll in both directions.');
          }
        });
        out.layoutReview = true; out.requiresQuote = true;
        out.quoteReasons.push('Layout review required — our team arranges your designs and confirms the length before pricing is final.');
        if (L > 0) { var le = PP.lengthError(rules, L); if (le) out.errors.push(le); }
        else out.priced = false;
      } else {
        var lenErr = PP.lengthError(rules, L);
        if (lenErr) out.errors.push(lenErr);
      }
      if (out.errors.length) { out.valid = false; return out; }

      if (config.arrangement && m.arrangement.enabled) {
        var nDesigns = mode === 'individual' ? (config.designs || []).length : 0;
        out.setupFees = round(m.arrangement.flatFee + m.arrangement.perDesignFee * nDesigns);
        out.layoutReview = true;
        if (mode === 'gang') { out.requiresQuote = true; out.quoteReasons.push('Layout review required — you asked our team to check and adjust your gang sheet.'); }
      }
      if (out.priced && L > 0) {
        out.perUnit.push({ label: mat.label + ', ' + PP.widthText(roll.widthCm) + ' roll', amount: ppm, unitLabel: 'per linear m' });
        out.lines.push({ label: PP.lengthText(L) + ' × ' + MKS.fmt.money(ppm) + (mode === 'individual' ? ' (your estimate)' : ''), amount: ppm * L });
        out.gross = round(ppm * L);
        var tf = MKS.pricing.tierFor(rules, m.tierSet || 'meter', L);
        out.tier = tf.tier;
        if (tf.tier && tf.tier.discountPct) out.tierDiscount = round(out.gross * tf.tier.discountPct / 100);
        if (tf.next && L >= tf.tier.min) out.nextTier = { min: tf.next.min, discountPct: tf.next.discountPct, needed: Math.round((tf.next.min - L) * 100) / 100, label: tf.next.label, unit: 'm' };
      }
      if (out.setupFees) out.lines.push({ label: m.arrangement.label, amount: out.setupFees });
      if (m.maxInstantLength && L > m.maxInstantLength) { out.requiresQuote = true; out.quoteReasons.push('Runs longer than ' + m.maxInstantLength + ' linear m are priced by quote.'); }
      out.total = round(out.gross - out.tierDiscount + out.setupFees);
      out.unitAvg = L ? round((out.total - out.setupFees) / L) : 0;
      out.ppm = ppm;
      out.valid = true;
      return out;
    },

    /** Indicative totals for several transfer designs entered together in the builder. */
    transferBatch: function (product, designs, rules) {
      var lines = designs.map(function (d) { return PP.transfer(product, d, rules); });
      return {
        lines: lines,
        qty: lines.reduce(function (s, e) { return s + e.qty; }, 0),
        total: lines.reduce(function (s, e) { return s + (e.valid ? e.total : 0); }, 0),
        discount: lines.reduce(function (s, e) { return s + (e.valid ? e.tierDiscount : 0); }, 0),
        valid: lines.length > 0 && lines.every(function (e) { return e.valid; }),
        anyReview: lines.some(function (e) { return e.layoutReview || e.requiresQuote; })
      };
    },

    defaults: function (rules) {
      var mats = PP.materials(rules, 'pieces'), mm = PP.materials(rules, 'meter'), rolls = PP.rollWidths(rules);
      return { pieceMaterial: mats[0] ? mats[0].id : null, meterMaterial: mm[0] ? mm[0].id : null, rollWidth: rolls[0] ? rolls[0].id : null, unit: cfg(rules).dimensionUnit };
    }
  };

  MKS.printPricing = PP;
})();
