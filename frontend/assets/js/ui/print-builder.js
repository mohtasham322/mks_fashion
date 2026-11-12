/* Print-only builder (no garment): two paths
 *   'transfers' — DTF transfers / print stickers ordered by the PIECE, several designs per order
 *   'meter'     — printing by the LINEAR METRE at a chosen roll width (gang sheet or individual designs)
 * All prices come from MKS.api.pricing.estimate → core/print-pricing.js (same rules the cart re-runs).
 * Previews are illustrative only. We never infer fit or length from an uploaded image.
 * Laravel: resources/views/customize/print-only.blade.php + a small JS controller.
 */
(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, U = MKS.url, PP;

  function mount(opts) {
    PP = MKS.printPricing;
    var path = opts.path;                       // 'transfers' | 'meter'
    var product = opts.product;
    var root = opts.root;
    var rules = MKS.api.pricing.rulesSync();
    var cfg = rules.printOnly;
    var dims = cfg.dimensionUnit;
    var defs = PP.defaults(rules);
    var editingId = opts.cartItem ? opts.cartItem.id : null;
    var dirty = false;

    /* ---------------- state ---------------- */
    function newDesign() { return { uid: MKS.uid('d'), name: '', ref: '', width: '', height: '', unit: dims, qty: 100, file: null }; }
    var S = path === 'transfers'
      ? { material: defs.pieceMaterial, designs: [newDesign()], notes: '' }
      : { material: defs.meterMaterial, rollWidth: defs.rollWidth, length: cfg.meter.minLength < 1 ? 1 : cfg.meter.minLength, mode: 'gang', gangFile: null, arrangement: false,
          designs: [], notes: '' };
    if (path === 'meter') S.designs = [Object.assign(newDesign(), { qty: 10 })];

    // Load an existing cart line for editing
    if (opts.cartItem) {
      var it = opts.cartItem, c = it.config;
      if (path === 'transfers') {
        var f0 = (it.artwork || [])[0] || null;
        S.material = c.material;
        S.designs = [{ uid: MKS.uid('d'), name: c.design.name, ref: c.design.ref || '', width: c.design.width, height: c.design.height, unit: c.design.unit || dims, qty: c.qty, file: f0 }];
      } else {
        S.material = c.material; S.rollWidth = c.rollWidth; S.length = c.length || ''; S.mode = c.artworkMode || 'gang'; S.arrangement = !!c.arrangement;
        if (S.mode === 'gang') S.gangFile = (it.artwork || [])[0] || null;
        else S.designs = (c.designs || []).map(function (d, i) { return { uid: MKS.uid('d'), name: d.name, ref: '', width: d.width, height: d.height, unit: d.unit || dims, qty: d.repeat, file: (it.artwork || [])[i] || null }; });
      }
      S.notes = it.notes || '';
    }

    /* ---------------- config → engine ---------------- */
    function transferConfig(d) { return { material: S.material, design: { name: d.name.trim(), ref: d.ref.trim(), width: Number(d.width) || 0, height: Number(d.height) || 0, unit: d.unit }, qty: parseInt(d.qty, 10) || 0 }; }
    function meterConfig() {
      return { material: S.material, rollWidth: S.rollWidth, length: S.length === '' ? 0 : Number(S.length), artworkMode: S.mode, arrangement: !!S.arrangement,
        designs: S.mode === 'individual' ? S.designs.map(function (d) { return { name: d.name.trim(), width: Number(d.width) || 0, height: Number(d.height) || 0, unit: d.unit, repeat: parseInt(d.qty, 10) || 0 }; }) : [] };
    }
    function est(config) { return MKS.api.pricing.estimate(product, config); }

    /* ---------------- shared bits ---------------- */
    function step(n, title, sub, body, id) {
      return '<section class="builder-step"' + (id ? ' id="' + id + '"' : '') + ' aria-labelledby="ps-' + n + '"><div class="builder-step__head"><span class="builder-step__num" aria-hidden="true">' + n + '</span><div><h2 id="ps-' + n + '">' + title + '</h2>' + (sub ? '<p>' + sub + '</p>' : '') + '</div></div>' + body + '</section>';
    }
    function materialStep(n, scope) {
      var mats = PP.materials(rules, scope);
      return step(n, 'Print material', scope === 'meter' ? 'Price per linear metre depends on material and roll width.' : 'Choose what you want printed.',
        '<div class="options" role="radiogroup" aria-label="Print material">' + mats.map(function (m) {
          return '<label class="option"><input type="radio" name="pb-material" value="' + m.id + '"' + (S.material === m.id ? ' checked' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(m.label) + '</span><span class="option__meta">' + esc(m.note) + '</span>' +
            '<span class="option__meta">' + (m.adhesive ? '<strong>Self-adhesive print sticker</strong>' : 'Heat-applied transfer — not a sticker') + '</span></span></span></label>';
        }).join('') + '</div>');
    }
    function fileBox(d, key, label) {
      var inputId = 'pf-' + key;
      if (!d.file) {
        return '<div class="dropzone" data-error-for="file-' + key + '"><div class="dropzone__icon">' + icon('upload') + '</div><label for="' + inputId + '"><strong>' + esc(label) + '</strong> or drag it here</label>' +
          '<p class="help mb-0">PNG (transparent background recommended), JPG, SVG, WEBP, PDF, AI, PSD · up to 25 MB</p>' +
          '<input id="' + inputId + '" type="file" data-file="' + key + '" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf" aria-label="' + esc(label) + '"></div>';
      }
      return '<div data-error-for="file-' + key + '">' + ui.fileItem(d.file, 'data-remove-file="' + key + '"') + '<input id="' + inputId + '" type="file" hidden data-file="' + key + '" accept=".png,.jpg,.jpeg,.svg,.webp,.pdf,.ai,.psd,image/*,application/pdf"><button type="button" class="btn btn--ghost btn--sm mt-1" data-replace="' + key + '">' + icon('refresh', 'icon--sm') + 'Replace file</button></div>';
    }
    function sizeFields(d, key, withQty, qtyLabel) {
      var u = esc(d.unit);
      return '<div class="field-row field-row--3 mt-2">' +
        '<div class="field"><label class="label" for="w-' + key + '">Print width <span class="unit-tag">' + u + '</span> <span class="req">*</span></label><input class="input" type="number" min="0.1" step="0.1" inputmode="decimal" id="w-' + key + '" data-d="' + key + '" data-k="width" value="' + esc(d.width) + '"></div>' +
        '<div class="field"><label class="label" for="h-' + key + '">Print height <span class="unit-tag">' + u + '</span> <span class="req">*</span></label><input class="input" type="number" min="0.1" step="0.1" inputmode="decimal" id="h-' + key + '" data-d="' + key + '" data-k="height" value="' + esc(d.height) + '"></div>' +
        (withQty ? '<div class="field"><label class="label" for="q-' + key + '">' + qtyLabel + ' <span class="req">*</span></label><input class="input" type="number" min="1" step="1" inputmode="numeric" id="q-' + key + '" data-d="' + key + '" data-k="qty" value="' + esc(d.qty) + '"></div>' : '') +
        '</div>';
    }

    /* ---------------- TRANSFERS (pieces) ---------------- */
    function designCardTransfer(d, i) {
      return '<article class="design-card" data-design="' + d.uid + '" aria-labelledby="dt-' + d.uid + '">' +
        '<div class="design-card__head"><h3 id="dt-' + d.uid + '" class="h4 mb-0">Design ' + (i + 1) + (d.name ? ' · ' + esc(d.name) : '') + '</h3>' +
        (S.designs.length > 1 ? '<button type="button" class="btn btn--ghost btn--sm" data-remove-design="' + d.uid + '">' + icon('trash', 'icon--sm') + 'Remove</button>' : '') + '</div>' +
        fileBox(d, d.uid, 'Upload artwork for this design') +
        '<div class="field-row mt-2"><div class="field"><label class="label" for="n-' + d.uid + '">Design name <span class="req">*</span></label><input class="input" id="n-' + d.uid + '" data-d="' + d.uid + '" data-k="name" maxlength="60" value="' + esc(d.name) + '" placeholder="e.g. Chest logo"></div>' +
        '<div class="field"><label class="label" for="r-' + d.uid + '">Reference number <span class="opt">optional</span></label><input class="input" id="r-' + d.uid + '" data-d="' + d.uid + '" data-k="ref" maxlength="30" value="' + esc(d.ref) + '" placeholder="Your style / PO number"></div></div>' +
        sizeFields(d, d.uid, true, 'Quantity (pcs)') +
        '<div class="design-card__price" data-price="' + d.uid + '"></div></article>';
    }
    function priceBoxTransfer(d) {
      var e = est(transferConfig(d));
      if (!e.valid) return '<p class="small muted mb-0">' + esc(e.errors[0]) + '</p>';
      if (e.layoutReview) return '<div class="alert alert--warn">' + icon('clipboard') + '<span><strong>Layout review required.</strong> ' + esc(e.quoteReasons[0].replace('Layout review required — ', '')) + ' This design will be sent as a quote request.</span></div>';
      return '<div class="row row--between small"><span>' + icon('ruler', 'icon--sm') + ' Size band <strong>' + esc(e.band.label) + '</strong> (up to ' + esc(PP.dimText(e.band.maxW, e.band.maxH, 'cm')) + ')</span><span>Unit price <strong>' + fmt.money(e.gross / e.qty) + '</strong> / pc</span></div>' +
        (e.tierDiscount ? '<div class="row row--between small"><span>Quantity discount — ' + esc(e.tier.label) + ' (' + e.tier.discountPct + '%)</span><span class="text-success">−' + fmt.money(e.tierDiscount) + '</span></div>' : '') +
        '<div class="row row--between"><span class="small">' + fmt.number(e.qty) + ' pcs · ' + fmt.money(e.unitAvg) + ' avg / pc</span><strong>Subtotal ' + fmt.money(e.total) + '</strong></div>' +
        (e.nextTier ? '<p class="small muted mb-0">Add ' + e.nextTier.needed + ' more of this design for ' + e.nextTier.discountPct + '% off.</p>' : '') +
        (e.requiresQuote && !e.layoutReview ? '<p class="small mb-0">' + icon('clipboard', 'icon--sm') + ' ' + esc(e.quoteReasons.join(' ')) + '</p>' : '');
    }
    function renderTransfers() {
      var bands = cfg.transfers.sizeBands;
      return materialStep(1, 'pieces') +
        step(2, 'Designs & quantities', 'Each design has its own size and quantity, and becomes its own cart line.',
          '<p class="unit-note">' + icon('ruler', 'icon--sm') + ' Sizes are in <strong>' + (dims === 'cm' ? 'centimetres (cm)' : 'inches (in)') + '</strong>. Quantities are in <strong>pieces</strong> per design.</p>' +
          '<div id="pb-designs">' + S.designs.map(designCardTransfer).join('') + '</div>' +
          '<button type="button" class="btn btn--outline btn--sm mt-2" data-add-design>' + icon('plus', 'icon--sm') + 'Add another design</button>' +
          '<details class="faq mt-2"><summary>Size bands &amp; per-piece prices ' + icon('plus') + '</summary><div class="faq__body"><div class="table-wrap"><table class="table table--compact"><caption class="sr-only">Size bands</caption><thead><tr><th scope="col">Band</th><th scope="col">Fits up to</th><th scope="col" class="num">Per piece</th></tr></thead><tbody>' +
          bands.map(function (b) { return '<tr><td>' + esc(b.label) + '</td><td>' + esc(PP.dimText(b.maxW, b.maxH, 'cm')) + '</td><td class="num"><span class="ph">' + fmt.money(b.price) + '</span></td></tr>'; }).join('') +
          '</tbody></table></div><p class="help mt-1 mb-0">Designs fit a band in either orientation. Larger designs need a layout review. Placeholder prices; quantity discounts apply per design.</p></div></details>', 'pb-step-designs') +
        step(3, 'Special instructions', 'Optional', '<div class="field"><label class="label" for="pb-notes">Notes for the team <span class="opt">optional</span></label><textarea class="textarea" id="pb-notes" maxlength="800" placeholder="E.g. mirror the print, colour matching, packing by design…">' + esc(S.notes) + '</textarea></div>' + ui.uploadNotice);
    }

    /* ---------------- METER (linear metres) ---------------- */
    function linearDiagram() {
      return '<figure class="lm-diagram" aria-labelledby="lm-cap"><svg viewBox="0 0 320 150" role="img" aria-label="Diagram: a linear metre is one metre of roll length at the roll width">' +
        '<rect x="20" y="20" width="260" height="90" fill="#fff6ea" stroke="#023341" stroke-width="2"/><rect x="20" y="20" width="130" height="90" fill="#ffe3d1" stroke="#fd5e02" stroke-width="2" stroke-dasharray="6 4"/>' +
        '<path d="M20 125 H150" stroke="#fd5e02" stroke-width="2"/><path d="M20 120 v10 M150 120 v10" stroke="#fd5e02" stroke-width="2"/><text x="85" y="142" text-anchor="middle" font-size="12" font-family="Inter,Arial" fill="#c24a00" font-weight="700">1 linear m (length)</text>' +
        '<path d="M300 20 V110" stroke="#023341" stroke-width="2"/><path d="M295 20 h10 M295 110 h10" stroke="#023341" stroke-width="2"/><text x="292" y="70" text-anchor="end" font-size="11" font-family="Inter,Arial" fill="#023341" transform="rotate(-90 292 70)">roll width</text>' +
        '<text x="85" y="70" text-anchor="middle" font-size="12" font-family="Inter,Arial" fill="#023341">you pay for this</text><text x="215" y="70" text-anchor="middle" font-size="11" font-family="Inter,Arial" fill="#5d686e">roll continues →</text></svg>' +
        '<figcaption id="lm-cap" class="small">A <strong>linear metre</strong> is 1 metre of roll <strong>length</strong> at the roll width you choose. It is not a square metre — the width is fixed by the roll.</figcaption></figure>';
    }
    function renderMeter() {
      var rolls = PP.rollWidths(rules), m = cfg.meter;
      var stepTxt = m.allowDecimal ? 'in steps of ' + m.lengthStep + ' m' : 'whole metres only';
      var html = materialStep(1, 'meter') +
        step(2, 'Roll width', 'Configured by MKS — your gang sheet must be no wider than this.',
          '<div class="options" role="radiogroup" aria-label="Roll width">' + rolls.map(function (r) {
            var ppm = PP.pricePerMeter(rules, S.material, r.id);
            return '<label class="option"><input type="radio" name="pb-roll" value="' + r.id + '"' + (S.rollWidth === r.id ? ' checked' : '') + (ppm == null ? ' disabled' : '') + '><span class="option__box"><span class="option__check" aria-hidden="true"></span><span><span class="option__title">' + esc(r.label) + ' — ' + esc(PP.widthText(r.widthCm)) + '</span><span class="option__meta">' + (ppm == null ? 'Not available for this material' : '<strong><span class="ph">' + fmt.money(ppm) + '</span> per linear m</strong> · printable width ' + r.widthCm + ' cm') + '</span></span></span></label>';
          }).join('') + '</div>' + linearDiagram());
      html += step(3, 'Artwork', 'Send a ready gang sheet, or individual designs for our team to arrange.',
        '<div class="seg seg--block mb-2" role="group" aria-label="Artwork type"><button type="button" data-mode="gang" aria-pressed="' + (S.mode === 'gang') + '">' + icon('file', 'icon--sm') + ' Prepared gang sheet</button><button type="button" data-mode="individual" aria-pressed="' + (S.mode === 'individual') + '">' + icon('layers', 'icon--sm') + ' Individual designs</button></div>' +
        (S.mode === 'gang' ? gangSection(stepTxt) : individualSection(stepTxt)), 'pb-step-art');
      html += step(4, 'Special instructions', 'Optional', '<div class="field"><label class="label" for="pb-notes">Notes for the team <span class="opt">optional</span></label><textarea class="textarea" id="pb-notes" maxlength="800" placeholder="E.g. mirror the print, cut lines, deadline…">' + esc(S.notes) + '</textarea></div>' + ui.uploadNotice);
      return html;
    }
    function lengthField(label, required, stepTxt) {
      var m = cfg.meter;
      return '<div class="field mt-2" data-error-for="length"><label class="label" for="pb-length">' + label + ' <span class="unit-tag">linear m</span>' + (required ? ' <span class="req">*</span>' : ' <span class="opt">optional</span>') + '</label>' +
        '<div class="row"><div class="qty"><button type="button" data-len-step="-1" aria-label="Decrease length">' + icon('minus', 'icon--sm') + '</button><input id="pb-length" type="number" inputmode="decimal" min="' + m.minLength + '" step="' + (m.allowDecimal ? m.lengthStep : 1) + '" value="' + esc(S.length) + '" aria-describedby="pb-length-help"><button type="button" data-len-step="1" aria-label="Increase length">' + icon('plus', 'icon--sm') + '</button></div><span class="small muted">linear metres</span></div>' +
        '<p class="help" id="pb-length-help">Minimum ' + m.minLength + ' m, ' + stepTxt + '. Runs over ' + m.maxInstantLength + ' m are quoted.</p></div>';
    }
    function gangSection(stepTxt) {
      var roll = PP.rollWidth(rules, S.rollWidth), a = cfg.meter.arrangement;
      return '<p class="unit-note">' + icon('info', 'icon--sm') + ' Prepare your gang sheet at <strong>' + (roll ? roll.widthCm + ' cm wide' : 'the roll width') + '</strong> and as long as the length you order. We print the length you specify — we don’t work it out from your file.</p>' +
        fileBox({ file: S.gangFile }, 'gang', 'Upload your gang sheet') +
        lengthField('Length to print', true, stepTxt) +
        (a.enabled ? '<label class="check mt-2"><input type="checkbox" id="pb-arrange"' + (S.arrangement ? ' checked' : '') + '><span>Check &amp; adjust my gang sheet — ' + esc(a.label) + ' (<span class="ph">+' + fmt.money(a.flatFee) + '</span>). <span class="muted">Adds a layout review before pricing is final.</span></span></label>' : '');
    }
    function individualSection(stepTxt) {
      var a = cfg.meter.arrangement;
      return '<div class="alert alert--warn mb-2">' + icon('clipboard') + '<div><strong>Layout review required.</strong> Our team arranges your designs on the roll and confirms the length before the price is final. We don’t estimate how many designs fit from your files — this order is sent as a quote request.</div></div>' +
        '<p class="unit-note">' + icon('ruler', 'icon--sm') + ' Sizes in <strong>' + (dims === 'cm' ? 'cm' : 'inches') + '</strong>; copies are how many times each design is printed.</p>' +
        '<div id="pb-designs">' + S.designs.map(function (d, i) {
          return '<article class="design-card" data-design="' + d.uid + '" aria-labelledby="dm-' + d.uid + '"><div class="design-card__head"><h3 id="dm-' + d.uid + '" class="h4 mb-0">Design ' + (i + 1) + (d.name ? ' · ' + esc(d.name) : '') + '</h3>' +
            (S.designs.length > 1 ? '<button type="button" class="btn btn--ghost btn--sm" data-remove-design="' + d.uid + '">' + icon('trash', 'icon--sm') + 'Remove</button>' : '') + '</div>' +
            fileBox(d, d.uid, 'Upload this design') +
            '<div class="field mt-2"><label class="label" for="n-' + d.uid + '">Design name <span class="req">*</span></label><input class="input" id="n-' + d.uid + '" data-d="' + d.uid + '" data-k="name" maxlength="60" value="' + esc(d.name) + '"></div>' +
            sizeFields(d, d.uid, true, 'Copies') + '</article>';
        }).join('') + '</div>' +
        '<button type="button" class="btn btn--outline btn--sm mt-2" data-add-design>' + icon('plus', 'icon--sm') + 'Add another design</button>' +
        (a.enabled ? '<label class="check mt-3"><input type="checkbox" id="pb-arrange"' + (S.arrangement ? ' checked' : '') + '><span>' + esc(a.label) + ' (<span class="ph">' + fmt.money(a.flatFee) + ' + ' + fmt.money(a.perDesignFee) + ' per design</span>)</span></label>' : '') +
        lengthField('Your estimated length', false, stepTxt);
    }

    /* ---------------- preview + summary ---------------- */
    function previewHtml() {
      var label = '<span class="badge badge--placeholder" style="background:#fff">Illustrative — not a production file</span>';
      if (path === 'transfers') {
        var d = S.designs.filter(function (x) { return x.file && x.file.preview; })[0] || S.designs[0];
        var art = d && d.file && d.file.preview ? { main: { src: d.file.preview, scale: 0.85 } } : null;
        return '<div class="stage">' + MKS.mockup.render({ kind: 'sheet', color: 'clear', art: art, graphic: art ? null : 'gang', label: 'Illustrative transfer sheet preview' }) +
          '<div class="stage__toolbar"><span class="badge badge--dark">' + icon('layers') + 'Prints only</span>' + label + '</div>' +
          '<p class="stage__hint">' + (d && Number(d.width) && Number(d.height) ? esc((d.name || 'Design') + ': ' + PP.dimText(d.width, d.height, d.unit)) + ' — preview not to scale' : 'Upload artwork to preview it') + '</p></div>';
      }
      // meter: roll strip
      var roll = PP.rollWidth(rules, S.rollWidth), L = Number(S.length) || 0;
      var stripH = Math.max(60, Math.min(300, L * 110));
      var inner = '';
      if (S.mode === 'gang' && S.gangFile && S.gangFile.preview) inner = '<image href="' + esc(S.gangFile.preview) + '" x="62" y="30" width="196" height="' + stripH + '" preserveAspectRatio="xMidYMin meet"/>';
      if (S.mode === 'individual') {
        var thumbs = S.designs.filter(function (x) { return x.file && x.file.preview; }).slice(0, 12);
        inner = thumbs.map(function (x, i) { return '<image href="' + esc(x.file.preview) + '" x="' + (70 + (i % 3) * 62) + '" y="' + (38 + Math.floor(i / 3) * 62) + '" width="54" height="54" opacity=".9"/>'; }).join('');
      }
      var svg = '<svg viewBox="0 0 320 ' + (stripH + 90) + '" role="img" aria-label="Illustrative roll preview">' +
        '<rect x="60" y="28" width="200" height="' + stripH + '" fill="#fbfbfb" stroke="#9cc9d4" stroke-width="2"/>' + inner +
        (S.mode === 'individual' ? '<rect x="60" y="28" width="200" height="' + stripH + '" fill="none" stroke="#fd5e02" stroke-width="2" stroke-dasharray="7 5"/><text x="160" y="' + (stripH + 20) + '" text-anchor="middle" font-size="11" fill="#c24a00" font-family="Inter,Arial" font-weight="700">Arrangement by MKS team</text>' : '') +
        '<path d="M60 14 H260 M60 9 v10 M260 9 v10" stroke="#023341" stroke-width="2"/><text x="160" y="10" text-anchor="middle" font-size="11" fill="#023341" font-family="Inter,Arial">' + (roll ? roll.widthCm + ' cm roll width' : 'roll width') + '</text>' +
        '<path d="M276 28 V' + (28 + stripH) + ' M271 28 h10 M271 ' + (28 + stripH) + ' h10" stroke="#fd5e02" stroke-width="2"/><text x="290" y="' + (28 + stripH / 2) + '" font-size="11" fill="#c24a00" font-family="Inter,Arial" transform="rotate(-90 290 ' + (28 + stripH / 2) + ')" text-anchor="middle">' + (L ? PP.lengthText(L) : 'length TBC') + '</text></svg>';
      return '<div class="stage stage--roll">' + svg + '<div class="stage__toolbar"><span class="badge badge--dark">' + icon('ruler') + 'By the metre</span>' + label + '</div><p class="stage__hint">Not to scale. ' + (S.mode === 'individual' ? 'Final arrangement and length are confirmed by the layout review.' : 'We print your gang sheet at the length you order.') + '</p></div>';
    }

    function summaryHtml() {
      var actions, body = '', total = 0, allValid = true, anyReview = false, priced = true;
      if (path === 'transfers') {
        var lines = S.designs.map(function (d) { return { d: d, e: est(transferConfig(d)) }; });
        lines.forEach(function (x, i) {
          var e = x.e;
          if (!e.valid) allValid = false;
          if (e.layoutReview || e.requiresQuote) anyReview = true;
          body += '<div class="summary-line"><span><strong>' + esc(x.d.name || 'Design ' + (i + 1)) + '</strong><br><span class="small muted">' + (Number(x.d.width) && Number(x.d.height) ? esc(PP.dimText(x.d.width, x.d.height, x.d.unit)) + ' · ' : '') + fmt.number(e.qty) + ' pcs' + (e.tierDiscount ? ' · −' + e.tier.discountPct + '%' : '') + '</span></span><span>' + (e.valid ? (e.layoutReview ? 'Layout review' : fmt.money(e.total)) : '—') + '</span></div>';
          if (e.valid && !e.layoutReview) total += e.total;
        });
        var disc = lines.reduce(function (s, x) { return s + (x.e.valid ? x.e.tierDiscount : 0); }, 0);
        if (disc) body += '<div class="summary-line summary-line--discount"><span>Quantity discounts (included)</span><span>− ' + fmt.money(disc) + '</span></div>';
        var pcs = lines.reduce(function (s, x) { return s + x.e.qty; }, 0);
        body = '<p class="small muted mb-1">' + esc((PP.material(rules, S.material) || {}).label || '') + ' · ' + fmt.plural(S.designs.length, 'design') + ' · ' + fmt.number(pcs) + ' pcs in total</p>' + body;
      } else {
        var e = est(meterConfig());
        allValid = e.valid; anyReview = e.layoutReview || e.requiresQuote; priced = e.priced !== false;
        var roll = PP.rollWidth(rules, S.rollWidth), mat = PP.material(rules, S.material);
        body = '<p class="small muted mb-1">' + esc(mat ? mat.label : '') + ' · ' + (roll ? esc(roll.label + ' ' + PP.widthText(roll.widthCm)) : '') + ' · ' + (S.mode === 'gang' ? 'gang sheet' : fmt.plural(S.designs.length, 'design') + ' for arrangement') + '</p>';
        if (e.valid) {
          if (e.ppm != null) body += '<div class="summary-line"><span>Price per linear m</span><span>' + fmt.money(e.ppm) + '</span></div>';
          e.lines.forEach(function (l) { body += '<div class="summary-line"><span>' + esc(l.label) + '</span><span>' + fmt.money(l.amount) + '</span></div>'; });
          if (e.tierDiscount) body += '<div class="summary-line summary-line--discount"><span>Length tier: ' + esc(e.tier.label) + ' (' + e.tier.discountPct + '%)</span><span>− ' + fmt.money(e.tierDiscount) + '</span></div>';
          if (!priced) body += '<div class="summary-line muted"><span>Printing length</span><span>Confirmed by layout review</span></div>';
          total = e.total;
          if (e.nextTier && e.nextTier.needed > 0) body += '<div class="tier-hint mt-1">' + icon('zap') + '<span>Order ' + e.nextTier.needed + ' m more to reach the ' + esc(e.nextTier.label) + ' tier (' + e.nextTier.discountPct + '% off).</span></div>';
        } else body += e.errors.map(function (x) { return '<p class="error-msg">' + esc(x) + '</p>'; }).join('');
        if (e.quoteReasons && e.quoteReasons.length) body += '<div class="alert alert--warn mt-1">' + icon('clipboard') + '<span>' + esc(e.quoteReasons.join(' ')) + '</span></div>';
      }
      var individual = path === 'meter' && S.mode === 'individual';
      actions = individual
        ? '<button type="button" class="btn btn--primary btn--block" data-pb="quote">' + icon('clipboard') + 'Request layout review &amp; quote</button><button type="button" class="btn btn--outline btn--block btn--sm" data-pb="cart">' + icon('cart', 'icon--sm') + 'Add to cart as quote item</button>'
        : '<button type="button" class="btn btn--primary btn--block" data-pb="cart">' + icon('cart') + (editingId ? 'Update cart item' : 'Add to cart' + (path === 'transfers' && S.designs.length > 1 ? ' (' + S.designs.length + ' designs)' : '')) + '</button><button type="button" class="btn btn--outline btn--block btn--sm" data-pb="quote">' + icon('clipboard', 'icon--sm') + 'Request a quote</button>';
      return '<h2 class="card__title">Order summary <span class="badge badge--placeholder">Indicative</span></h2>' + body +
        // By the metre: anything needing layout review is priced by quote (any figure above is only an estimate)
        '<div class="summary-total"><span>Total<br><span class="small muted">' + (path === 'meter' && anyReview ? (total ? 'Estimate so far ' + fmt.money(total) + ' — final after layout review' : 'Priced after layout review') : anyReview ? 'Excludes items needing layout review / quote' : 'Before delivery') + '</span></span><strong>' +
          (!allValid ? '—' : path === 'meter' && anyReview ? 'Quote' : (total || !anyReview) ? fmt.money(total) : 'Quote') + '</strong></div>' +
        (anyReview && allValid ? '<p class="small mt-1">' + icon('clipboard', 'icon--sm') + ' Items needing a quote or layout review go to the “Needs a quote” part of your cart and can’t be checked out until the quote is accepted.</p>' : '') +
        '<div class="mt-2 stack-sm">' + actions + '</div>' +
        '<p class="help mt-2 mb-0">Placeholder prices for review. No garments are included — prints only. Final price and timeframe are confirmed after artwork review.</p>';
    }

    /* ---------------- render ---------------- */
    function render() {
      root.className = 'builder';
      root.innerHTML = '<div class="builder__stage"><div id="pb-preview">' + previewHtml() + '</div><div class="summary" id="pb-summary"></div></div>' +
        '<form id="pb-form" novalidate aria-label="' + (path === 'transfers' ? 'Order DTF transfers or print stickers' : 'Order printing by the metre') + '">' + (path === 'transfers' ? renderTransfers() : renderMeter()) + '<div class="summary mt-3" id="pb-summary-m"></div></form>';
      refresh();
    }
    function refresh() {
      var html = summaryHtml();
      ui.qs('#pb-summary', root).innerHTML = html;
      ui.qs('#pb-summary-m', root).innerHTML = html;
      ui.qs('#pb-preview', root).innerHTML = previewHtml();
      if (path === 'transfers') S.designs.forEach(function (d) { var b = ui.qs('[data-price="' + d.uid + '"]', root); if (b) b.innerHTML = priceBoxTransfer(d); });
      var bar = ui.qs('#pb-mobile-total');
      if (bar) { var t = ui.qs('#pb-summary .summary-total strong', root); bar.textContent = t ? t.textContent : '—'; }
    }
    function find(uid) { return S.designs.filter(function (d) { return d.uid === uid; })[0]; }

    /* ---------------- events ---------------- */
    root.addEventListener('input', function (e) {
      var t = e.target; dirty = true;
      if (t.dataset.d) {
        var d = find(t.dataset.d); if (!d) return;
        d[t.dataset.k] = t.value;
        if (t.dataset.k === 'name') { var h = ui.qs('#dt-' + d.uid + ', #dm-' + d.uid, root); if (h) h.textContent = 'Design ' + (S.designs.indexOf(d) + 1) + (d.name ? ' · ' + d.name : ''); }
        refresh(); return;
      }
      if (t.id === 'pb-length') { S.length = t.value; refresh(); return; }
      if (t.id === 'pb-notes') { S.notes = t.value; }
    });
    root.addEventListener('change', function (e) {
      var t = e.target; dirty = true;
      if (t.name === 'pb-material') {
        S.material = t.value;
        if (path === 'meter' && PP.pricePerMeter(rules, S.material, S.rollWidth) == null) { var ok = PP.rollWidths(rules).filter(function (r) { return PP.pricePerMeter(rules, S.material, r.id) != null; })[0]; S.rollWidth = ok ? ok.id : S.rollWidth; }
        if (path === 'meter') render(); else refresh();
        return;
      }
      if (t.name === 'pb-roll') { S.rollWidth = t.value; render(); ui.qs('input[name=pb-roll][value="' + t.value + '"]', root).focus(); return; }
      if (t.id === 'pb-arrange') { S.arrangement = t.checked; refresh(); return; }
      if (t.dataset.file) { handleFile(t.dataset.file, t.files && t.files[0]); }
    });
    root.addEventListener('click', function (e) {
      var b;
      if ((b = e.target.closest('[data-add-design]'))) { S.designs.push(Object.assign(newDesign(), { qty: path === 'meter' ? 10 : 100 })); render(); var last = S.designs[S.designs.length - 1]; var f = ui.qs('#pf-' + last.uid, root); if (f) f.focus(); return; }
      if ((b = e.target.closest('[data-remove-design]'))) { S.designs = S.designs.filter(function (d) { return d.uid !== b.dataset.removeDesign; }); render(); return; }
      if ((b = e.target.closest('[data-remove-file]'))) { if (b.dataset.removeFile === 'gang') S.gangFile = null; else find(b.dataset.removeFile).file = null; render(); return; }
      if ((b = e.target.closest('[data-replace]'))) { ui.qs('#pf-' + b.dataset.replace, root).click(); return; }
      if ((b = e.target.closest('[data-mode]'))) {
        S.mode = b.dataset.mode;
        // Individual designs: length is only an optional customer estimate, so start empty
        if (S.mode === 'individual') { S.length = ''; if (cfg.meter.arrangement.enabled) S.arrangement = true; }
        if (S.mode === 'gang') { S.arrangement = false; if (!Number(S.length)) S.length = String(Math.max(1, cfg.meter.minLength)); }
        render(); ui.qs('[data-mode="' + S.mode + '"]', root).focus(); return; }
      if ((b = e.target.closest('[data-len-step]'))) {
        var m = cfg.meter, st = m.allowDecimal ? m.lengthStep : 1;
        var v = Math.max(m.minLength, Math.round(((Number(S.length) || 0) + st * Number(b.dataset.lenStep)) * 1000) / 1000);
        S.length = String(v); ui.qs('#pb-length', root).value = S.length; refresh(); return;
      }
    });
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pb]');
      if (!b) return;
      if (b.dataset.pb === 'cart') addToCart(b);
      if (b.dataset.pb === 'quote') requestQuote();
    });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    function handleFile(key, file) {
      if (!file) return;
      var box = ui.qs('[data-error-for="file-' + key + '"]', root);
      if (box && box.classList.contains('dropzone')) box.innerHTML = '<div class="loading-block" style="padding:12px"><span class="spinner"></span>Preparing preview…</div>';
      ui.readArtwork(file).then(function (meta) {
        if (key === 'gang') S.gangFile = meta; else find(key).file = meta;
        var d = key === 'gang' ? null : find(key);
        if (d && !d.name) d.name = meta.fileName.replace(/\.[a-z0-9]+$/i, '').replace(/[-_]+/g, ' ').slice(0, 60);
        render();
        ui.toast('“' + meta.fileName + '” added.', { type: 'success' });
        var next = d ? ui.qs('#w-' + d.uid, root) : ui.qs('#pb-length', root); if (next) next.focus();
      }).catch(function (err) {
        render();
        var b2 = ui.qs('[data-error-for="file-' + key + '"]', root);
        if (b2) b2.insertAdjacentHTML('beforeend', '<p class="error-msg" role="alert">' + esc(err.message) + '</p>');
      });
    }

    /* ---------------- validation + payloads ---------------- */
    function artworkFor(d, i) {
      return { area: path === 'meter' ? 'design-' + (i + 1) : 'design', kind: 'design', fileName: d.file.fileName, fileSize: d.file.fileSize, type: d.file.type, preview: d.file.preview,
        designName: d.name.trim(), ref: d.ref ? d.ref.trim() : null, width: Number(d.width), height: Number(d.height), dimUnit: d.unit, qty: parseInt(d.qty, 10) || 0 };
    }
    function validate() {
      var errs = [];
      if (path === 'transfers') {
        S.designs.forEach(function (d, i) {
          var n = 'Design ' + (i + 1) + ': ';
          if (!d.file) errs.push(n + 'upload the artwork.');
          if (!d.name.trim()) errs.push(n + 'enter a design name.');
          var e = est(transferConfig(d));
          e.errors.forEach(function (x) { errs.push(n + x); });
        });
      } else {
        var e = est(meterConfig());
        if (S.mode === 'gang' && !S.gangFile) errs.push('Upload your gang sheet.');
        if (S.mode === 'individual') S.designs.forEach(function (d, i) {
          if (!d.file) errs.push('Design ' + (i + 1) + ': upload the artwork.');
          if (!d.name.trim()) errs.push('Design ' + (i + 1) + ': enter a design name.');
        });
        e.errors.forEach(function (x) { errs.push(x); });
      }
      return errs;
    }
    function showErrors(errs) {
      var banner = opts.banner;
      banner.innerHTML = '<div class="alert alert--danger mt-3" role="alert" tabindex="-1">' + icon('alert') + '<div><strong>A few things need attention:</strong><ul class="mb-0">' + errs.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div></div>';
      banner.firstChild.scrollIntoView({ behavior: 'smooth', block: 'center' }); banner.firstChild.focus({ preventScroll: true });
    }
    function payloads() {
      if (path === 'transfers') {
        return S.designs.map(function (d) { return { productId: product.id, config: transferConfig(d), artwork: [artworkFor(d, 0)], notes: S.notes }; });
      }
      var art = S.mode === 'gang'
        ? [{ area: 'gang-sheet', kind: 'gang-sheet', fileName: S.gangFile.fileName, fileSize: S.gangFile.fileSize, type: S.gangFile.type, preview: S.gangFile.preview, designName: 'Gang sheet',
            width: (PP.rollWidth(rules, S.rollWidth) || {}).widthCm || null, height: Number(S.length) ? Math.round(Number(S.length) * 100) : null, dimUnit: 'cm', qty: 1 }]
        : S.designs.map(artworkFor);
      return [{ productId: product.id, config: meterConfig(), artwork: art, notes: S.notes }];
    }

    function addToCart(btn) {
      opts.banner.innerHTML = '';
      var errs = validate();
      if (errs.length) { showErrors(errs); return; }
      ui.busy(btn, true, editingId ? 'Updating…' : 'Adding…');
      var p = payloads();
      var call = editingId ? MKS.api.cart.update(editingId, { config: p[0].config, artwork: p[0].artwork, notes: p[0].notes })
        : (p.length > 1 ? MKS.api.cart.addMany(p) : MKS.api.cart.add(p[0]));
      call.then(function (r) {
        dirty = false;
        if (editingId) { location.href = U('cart.html?updated=1'); return; }
        ui.busy(btn, false);
        var items = r.items || [r.item];
        var quoteN = items.filter(function (i) { return i.requiresQuote; }).length;
        ui.modal({
          title: 'Added to your cart',
          body: '<ul class="info-list">' + items.map(function (i) { return '<li>' + icon(i.requiresQuote ? 'clipboard' : 'check') + '<span><strong>' + esc(i.orderType === 'meter' ? 'Printing by the metre' : (i.config.design.name || 'Design')) + '</strong> — ' + esc(ui.qtyText(i)) + ', ' + (i.requiresQuote ? 'needs a quote / layout review' : fmt.money(i.lineTotal) + ' (indicative)') + '</span></li>'; }).join('') + '</ul>' +
            (quoteN ? '<p class="small">Items that need a quote stay in the “Needs a quote” part of your cart until a quote is accepted.</p>' : '<p class="small">Artwork is checked and a proof sent before printing. No garments are included.</p>'),
          footer: [
            { label: 'Order more prints', className: 'btn--ghost', onClick: function (m) { m.close(); location.href = U('customize.html?path=' + path); } },
            { label: 'Go to cart', className: 'btn--primary', onClick: function () { location.href = U('cart.html'); } }
          ]
        });
      }).catch(function (err) { ui.busy(btn, false); showErrors([err.message]); });
    }

    function requestQuote() {
      opts.banner.innerHTML = '';
      var errs = validate();
      if (errs.length) { showErrors(errs); return; }
      var layout = path === 'meter' && (S.mode === 'individual' || S.arrangement);
      var ps = payloads();
      var items = ps.map(function (p) {
        var e = est(p.config);
        return { productId: product.id, name: product.name, orderType: path === 'meter' ? 'meter' : 'transfer', unit: path === 'meter' ? 'm' : 'pcs', qty: e.qty, config: p.config,
          layoutReview: !!e.layoutReview, indicativeTotal: e.valid && e.priced !== false ? e.total : null, mockup: { kind: 'sheet', color: 'clear', art: p.artwork[0] && p.artwork[0].preview ? p.artwork[0].preview : null } };
      });
      var artwork = [];
      ps.forEach(function (p) { p.artwork.forEach(function (a) { artwork.push(a); }); });
      ui.requestQuoteModal({
        title: layout ? 'Request layout review & quote' : 'Request a quote',
        intro: layout ? 'Our team arranges your designs at the selected roll width, confirms the length in linear metres and sends you a quote. Nothing is charged.' : 'Your designs, sizes, quantities and artwork are sent with the request. Nothing is charged.',
        items: items, artwork: artwork, layoutReview: layout || items.some(function (i) { return i.layoutReview; }), source: 'print-only builder', notes: S.notes,
        onDone: function () { dirty = false; location.href = U('customize.html?path=' + path); }
      });
      dirty = false;
    }
    /* mobile bar */
    var bar = document.getElementById('pb-mobile-bar');
    if (!bar) {
      document.body.insertAdjacentHTML('beforeend', '<div class="mobile-bar" id="pb-mobile-bar"><div><small>Indicative total</small><strong id="pb-mobile-total">—</strong></div><a class="btn btn--primary btn--sm" href="#pb-summary-m">Review &amp; continue</a></div>');
    }
    render();
  }

  MKS.printBuilder = { mount: mount };
})();
