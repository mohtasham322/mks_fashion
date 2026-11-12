/* Mock pricing rules. EVERY number here is a placeholder for the MKS team to edit
 * (admin → Pricing rules). Business logic that reads these lives in core/pricing-engine.js.
 * Laravel: tables `pricing_tiers`, `print_methods`, `print_method_area_prices`,
 * `size_surcharges`, `banner_materials`, `banner_finishings`, `settings` (quote rules).
 */
(function () {
  'use strict';
  MKS.data = MKS.data || {};

  MKS.data.pricing = {
    isPlaceholder: true,
    currency: 'PKR',

    // Quantity tiers — discount applied to the unit price once the TOTAL quantity
    // of a line (all sizes combined) reaches `min`.
    tierSets: {
      apparel: { label: 'Apparel', tiers: [
        { min: 1,   discountPct: 0,  label: 'Single / small order' },
        { min: 12,  discountPct: 8,  label: 'Small bulk' },
        { min: 50,  discountPct: 14, label: 'Bulk' },
        { min: 100, discountPct: 20, label: 'Large bulk' } ] },
      dtf: { label: 'DTF transfers / print stickers (per design, pieces)', tiers: [
        { min: 1,   discountPct: 0,  label: 'Single' },
        { min: 25,  discountPct: 10, label: 'Batch' },
        { min: 100, discountPct: 18, label: 'Bulk' },
        { min: 500, discountPct: 25, label: 'Production run' } ] },
      // Tier minimums are LINEAR METRES for printing by the metre
      meter: { label: 'Printing by the metre (linear metres)', tiers: [
        { min: 0,  discountPct: 0,  label: 'Standard' },
        { min: 5,  discountPct: 8,  label: '5 m+' },
        { min: 10, discountPct: 12, label: '10 m+' },
        { min: 25, discountPct: 18, label: '25 m+' } ] },
      banners: { label: 'Banners', tiers: [
        { min: 1,  discountPct: 0,  label: 'Single' },
        { min: 5,  discountPct: 7,  label: 'Multi' },
        { min: 20, discountPct: 12, label: 'Bulk' } ] },
      shields: { label: 'Shields', tiers: [
        { min: 1,  discountPct: 0,  label: 'Single' },
        { min: 10, discountPct: 8,  label: 'Event set' },
        { min: 50, discountPct: 15, label: 'Bulk' } ] }
    },

    // Extra per unit for larger garment sizes
    sizeSurcharges: { '2XL': 100, '3XL': 200 },

    // Print locations. `view` tells the mockup which side to draw on.
    printAreas: {
      'front':        { label: 'Front',          view: 'front', maxSize: 'Up to ~A3' },
      'back':         { label: 'Back',           view: 'back',  maxSize: 'Up to ~A3' },
      'left-chest':   { label: 'Left chest',     view: 'front', maxSize: 'Up to ~4 × 4 in' },
      'left-sleeve':  { label: 'Left sleeve',    view: 'front', maxSize: 'Up to ~3 × 3 in' },
      'right-sleeve': { label: 'Right sleeve',   view: 'front', maxSize: 'Up to ~3 × 3 in' },
      'shield-face':  { label: 'Shield face',    view: 'front', maxSize: 'Full face' }
    },

    // Print methods and their per-unit cost for each area.
    printMethods: {
      dtf: {
        label: 'DTF printing', short: 'DTF',
        description: 'Full-colour, fine detail, works on light and dark fabrics. Good for any quantity.',
        minQty: 1, setupFeePerArea: 0,
        areaPrices: { 'front': 450, 'back': 450, 'left-chest': 220, 'left-sleeve': 180, 'right-sleeve': 180 },
        perPieceSheet: true
      },
      screen: {
        label: 'Screen printing', short: 'Screen',
        description: 'Economical for larger runs of simple, solid-colour artwork. One-off screen setup per location.',
        minQty: 24, setupFeePerArea: 2500,
        areaPrices: { 'front': 220, 'back': 220, 'left-chest': 140, 'left-sleeve': 120, 'right-sleeve': 120 }
      },
      uv: {
        label: 'UV print', short: 'UV',
        description: 'Full-colour print for shields and rigid items.',
        minQty: 1, setupFeePerArea: 0,
        areaPrices: { 'shield-face': 0 }
      },
      'large-format': {
        label: 'Large-format print', short: 'Large format',
        description: 'For banners and standees. Price is based on size and material.',
        minQty: 1, setupFeePerArea: 0, areaPrices: {}
      }
    },

    // Banners: price per square foot by material + finishing
    banner: {
      unit: 'ft',
      minSqft: 4,
      materials: {
        'standard-flex': { label: 'Standard flex', perSqft: 45, note: 'Everyday indoor/outdoor use' },
        'heavy-flex':    { label: 'Heavy flex',    perSqft: 70, note: 'Thicker, for longer outdoor use' },
        'vinyl':         { label: 'Vinyl sticker', perSqft: 110, note: 'Self-adhesive for walls, glass and boards' }
      },
      finishing: {
        'none':        { label: 'No finishing (cut to size)', flat: 0 },
        'eyelets':     { label: 'Eyelets on corners/edges',  flat: 150 },
        'pole-pocket': { label: 'Pole pockets (top & bottom)', flat: 300 }
      }
    },

    // Shields: extra per unit for personalised text lines beyond the first
    shield: { extraLinePrice: 0, logoPrintIncluded: true },

    // When an item cannot be priced instantly it is flagged "Quote required".
    quoteRules: {
      maxInstantQty: 250,          // lines above this quantity need a quote
      maxInstantBannerSqft: 300,   // banners larger than this (per piece) need a quote
      quoteOnlyOptionIds: []       // option value ids that are always priced by quote
    },

    // Checkout
    shippingMethods: [
      { id: 'standard', label: 'Standard delivery', fee: 250, note: 'Timeframe confirmed after order review.' },
      { id: 'express',  label: 'Express delivery',  fee: 600, note: 'Subject to availability in your city.' },
      { id: 'pickup',   label: 'Collect from studio', fee: 0,  note: 'We will message you when your order is ready.' }
    ],
    taxNote: 'Taxes, if applicable, are confirmed on the final invoice.',

    /* -------- Print-only services (no garment) --------
     * Two ordering units: PIECES (DTF transfers / print stickers by quantity)
     * and LINEAR METRES (printing by the metre at a chosen roll width).
     * A linear metre = 1 metre of roll LENGTH at the selected roll width (not a square metre).
     * Every value below is a placeholder, editable in Admin → Print services. */
    printOnly: {
      paths: { transfers: true, meter: true },          // which ordering units are offered
      dimensionUnit: 'cm',                               // unit customers enter design sizes in ('cm' | 'in')

      materials: [
        { id: 'dtf-film', label: 'DTF heat transfer (film)', kind: 'transfer', adhesive: false, active: true,
          forPieces: true, forMeter: true, pieceMultiplier: 1,
          note: 'Printed on film and heat-pressed onto fabric. Not self-adhesive.' },
        { id: 'uv-dtf', label: 'UV DTF print sticker (self-adhesive)', kind: 'sticker', adhesive: true, active: true,
          forPieces: true, forMeter: true, pieceMultiplier: 1.35,
          note: 'Peel-and-stick print for hard surfaces (cups, bottles, boxes). Not for fabric.' }
      ],

      transfers: {
        // A design is priced by the smallest band it fits in (rotation allowed).
        sizeBands: [
          { id: 'b1', label: 'Logo',      maxW: 8,  maxH: 8,    price: 60 },
          { id: 'b2', label: 'Small',     maxW: 15, maxH: 15,   price: 120 },
          { id: 'b3', label: 'A4',        maxW: 21, maxH: 29.7, price: 260 },
          { id: 'b4', label: 'A3',        maxW: 29.7, maxH: 42, price: 480 },
          { id: 'b5', label: 'Oversize',  maxW: 40, maxH: 55,   price: 750 }
        ],
        minQtyPerDesign: 1,
        qtyStep: 1,
        maxInstantQtyPerDesign: 2000,   // above this a design is priced by quote
        tierSet: 'dtf'
      },

      meter: {
        rollWidths: [
          { id: 'rw58', label: 'Wide roll', widthCm: 58, active: true },
          { id: 'rw30', label: 'Narrow roll', widthCm: 30, active: true }
        ],
        // Price per LINEAR metre, by material and roll width
        pricePerMeter: {
          'dtf-film': { rw58: 1800, rw30: 1100 },
          'uv-dtf':   { rw58: 2600, rw30: 1600 }
        },
        minLength: 0.5,          // metres
        lengthStep: 0.1,         // permitted increment
        allowDecimal: true,
        maxInstantLength: 30,    // longer runs are priced by quote
        tierSet: 'meter',
        arrangement: {
          enabled: true,
          label: 'Artwork arrangement (our team builds the gang sheet)',
          flatFee: 500,
          perDesignFee: 50
        }
      }
    }
  };
})();
