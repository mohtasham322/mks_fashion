/* Mock catalog: colors, categories, products.
 * All prices are PLACEHOLDERS for the MKS team to edit (admin → Pricing / Products).
 * Laravel: tables `colors`, `categories`, `products`, `product_variants`,
 * `product_images`, `inventory_levels`, `product_customization` (see docs/LARAVEL-MAPPING.md).
 */
(function () {
  'use strict';
  MKS.data = MKS.data || {};

  MKS.data.colors = {
    white:        { name: 'White',         hex: '#FFFFFF' },
    black:        { name: 'Black',         hex: '#1B1D1F' },
    teal:         { name: 'Deep Teal',     hex: '#0A4452' },
    orange:       { name: 'Orange',        hex: '#F36A1D' },
    cream:        { name: 'Cream',         hex: '#F3E6CF' },
    navy:         { name: 'Navy',          hex: '#1F2A44' },
    maroon:       { name: 'Maroon',        hex: '#5E1A24' },
    red:          { name: 'Red',           hex: '#B8262C' },
    heather:      { name: 'Heather Grey',  hex: '#9EA2A6' },
    charcoal:     { name: 'Charcoal',      hex: '#3E4246' },
    bottle:       { name: 'Bottle Green',  hex: '#1F4D36' },
    olive:        { name: 'Olive',         hex: '#4B5A31' },
    seafoam:      { name: 'Sea Green',     hex: '#5FA89A' },
    rose:         { name: 'Dusty Rose',    hex: '#C48B8F' },
    royal:        { name: 'Royal Blue',    hex: '#2447A0' },
    // Non-garment materials
    clear:        { name: 'Clear acrylic', hex: '#D6EEF3' },
    walnut:       { name: 'Walnut wood',   hex: '#7A4E2D' },
    gold:         { name: 'Gold finish',   hex: '#C9A24A' }
  };

  MKS.data.categories = [
    { id: 'cat-custom-tees', slug: 'custom-t-shirts', name: 'Custom T-Shirts', icon: 'shirt',
      purchaseType: 'custom', sort: 1, status: 'active',
      summary: 'Your artwork printed on quality cotton tees — one piece or a full team run.',
      intro: 'Pick a tee, choose your colour and sizes, upload artwork and place it on the front, back, chest or sleeve. You get an indicative price straight away, and the MKS team checks your artwork before anything is printed.',
      mockup: { kind: 'tee', color: 'white', graphic: 'your-design' } },
    { id: 'cat-dtf', slug: 'dtf-printing', name: 'DTF Printing & Transfers', icon: 'printer',
      purchaseType: 'custom', sort: 2, status: 'active',
      summary: 'Prints only — DTF transfers / print stickers by quantity, or printing by the linear metre.',
      intro: 'Already have your own garments or products? Order prints only: DTF transfers / print stickers by the piece, or printing by the linear metre at a chosen roll width. No shirt, colour or size needed.',
      mockup: { kind: 'sheet', color: 'clear', graphic: 'gang' } },
    { id: 'cat-hoodies', slug: 'hoodies-sweatshirts', name: 'Hoodies & Sweatshirts', icon: 'layers',
      purchaseType: 'custom', sort: 3, status: 'active',
      summary: 'Custom-printed hoodies and crewnecks for teams, events and merch.',
      intro: 'Heavier garments for colder months, merch drops and team kits. Front, back and sleeve print locations are available depending on the style.',
      mockup: { kind: 'hoodie', color: 'charcoal', graphic: 'your-design' } },
    { id: 'cat-polos', slug: 'polos-uniforms', name: 'Polos & Uniforms', icon: 'briefcase',
      purchaseType: 'custom', sort: 4, status: 'active',
      summary: 'Branded polos for staff, schools and corporate teams.',
      intro: 'Add your logo to the chest, back or sleeve for a clean, professional uniform. Bulk pricing applies automatically as quantities grow.',
      mockup: { kind: 'polo', color: 'navy', graphic: 'your-design-chest' } },
    { id: 'cat-ready', slug: 'ready-designs', name: 'Ready-to-Wear Designs', icon: 'tag',
      purchaseType: 'standard', sort: 5, status: 'active',
      summary: 'Printed designs from the MKS studio, ready to order by size.',
      intro: 'Stylish, modern round-neck tees for men and women, printed with MKS studio designs. Choose a colour and size and add to cart — no artwork needed.',
      mockup: { kind: 'tee', color: 'black', graphic: 'never-give-up' } },
    { id: 'cat-banners', slug: 'banners-flex', name: 'Banners & Flex Printing', icon: 'flag',
      purchaseType: 'custom', sort: 6, status: 'active',
      summary: 'Flex banners, vinyl and roll-up standees printed to your size.',
      intro: 'Shop signage, event backdrops and promotional banners. Enter your size in feet, choose a material and finishing, and upload your print-ready file.',
      mockup: { kind: 'banner', color: 'white', graphic: 'banner-sale' } },
    { id: 'cat-shields', slug: 'award-shields', name: 'Award Shields', icon: 'award',
      purchaseType: 'custom', sort: 7, status: 'active',
      summary: 'Printed and personalised shields for awards, events and recognition.',
      intro: 'Acrylic, wooden and metal-finish shields personalised with your logo and text. Order a single award or a full set for your event.',
      mockup: { kind: 'shield', color: 'clear', graphic: 'shield-star' } }
  ];

  var APPAREL_SIZES = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];

  // Inventory helper for seed data: build { "color|size": qty } maps.
  function stock(colors, sizes, base) {
    var inv = {};
    colors.forEach(function (c, ci) {
      sizes.forEach(function (s, si) {
        // Deterministic but varied sample stock
        var n = 8 + (base + ci * 7 + si * 5) % 52;
        if ((ci * 3 + si) % 17 === 9) n = 0;
        else if ((ci * 5 + si) % 13 === 6) n = 2 + (ci % 3);
        inv[c + '|' + s] = n;
      });
    });
    return inv;
  }

  MKS.data.products = [
    /* ---------------- Custom apparel ---------------- */
    {
      id: 'p-classic-tee', slug: 'classic-cotton-t-shirt', name: 'Classic Cotton T-Shirt',
      categoryId: 'cat-custom-tees', purchaseType: 'custom', pricingModel: 'garment',
      basePrice: 950, tierSet: 'apparel', status: 'active', featured: true, createdAt: '2026-08-02',
      summary: 'Everyday round-neck tee, printed with your design. Great for events, teams and gifts.',
      description: 'A soft, breathable round-neck tee that takes prints well on both light and dark colours. Choose where your artwork goes, mix sizes in one order, and see an indicative price as you build.',
      badges: ['Most popular'],
      colors: ['white', 'black', 'teal', 'orange', 'cream', 'navy', 'maroon', 'heather', 'bottle'],
      sizes: APPAREL_SIZES,
      options: [
        { id: 'fabric', label: 'Fabric weight', values: [
          { id: 'regular', label: 'Regular cotton', priceDelta: 0 },
          { id: 'heavy', label: 'Heavyweight cotton', priceDelta: 180 } ] }
      ],
      customization: { mode: 'garment', mockup: 'tee', areas: ['front', 'back', 'left-chest', 'left-sleeve', 'right-sleeve'], methods: ['dtf', 'screen'] },
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['white', 'black', 'teal', 'orange', 'cream', 'navy', 'maroon', 'heather', 'bottle'], APPAREL_SIZES, 30),
      specs: [
        ['Fabric', 'Cotton jersey (weight options above) — placeholder spec, confirm with supplier'],
        ['Fit', 'Regular, round neck'],
        ['Print methods', 'DTF, screen printing (bulk)'],
        ['Print locations', 'Front, back, left chest, sleeves'],
        ['Care', 'Wash inside out, cool wash, do not iron directly on the print']
      ],
      photos: ['dtf-heat-press.jpg', 'studio-rack-tees.jpg']
    },
    {
      id: 'p-oversized-tee', slug: 'oversized-drop-shoulder-t-shirt', name: 'Oversized Drop-Shoulder Tee',
      categoryId: 'cat-custom-tees', purchaseType: 'custom', pricingModel: 'garment',
      basePrice: 1250, tierSet: 'apparel', status: 'active', featured: true, createdAt: '2026-08-20',
      summary: 'Relaxed, drop-shoulder streetwear fit with room for big back prints.',
      description: 'A roomy streetwear silhouette with dropped shoulders. The larger print area suits bold typography and full-back artwork.',
      badges: ['Streetwear fit'],
      colors: ['black', 'white', 'cream', 'charcoal', 'olive', 'maroon'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: { mode: 'garment', mockup: 'tee', areas: ['front', 'back', 'left-chest'], methods: ['dtf', 'screen'] },
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['black', 'white', 'cream', 'charcoal', 'olive', 'maroon'], ['S', 'M', 'L', 'XL', '2XL'], 22),
      specs: [['Fit', 'Oversized, drop shoulder'], ['Print methods', 'DTF, screen printing (bulk)'], ['Print locations', 'Front, back, left chest']],
      photos: ['studio-rack-tees.jpg']
    },
    {
      id: 'p-kids-tee', slug: 'kids-cotton-t-shirt', name: 'Kids Cotton T-Shirt',
      categoryId: 'cat-custom-tees', purchaseType: 'custom', pricingModel: 'garment',
      basePrice: 750, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-07-11',
      summary: 'Soft tees for school events, birthdays and family matching sets.',
      description: 'Children’s sizes in bright and classic colours. Popular for school events, birthdays and family sets.',
      badges: [],
      colors: ['white', 'orange', 'royal', 'red', 'black'],
      sizes: ['2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'],
      options: [],
      customization: { mode: 'garment', mockup: 'tee', areas: ['front', 'back'], methods: ['dtf'] },
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['white', 'orange', 'royal', 'red', 'black'], ['2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'], 18),
      specs: [['Fabric', 'Soft cotton — placeholder spec'], ['Print methods', 'DTF'], ['Print locations', 'Front, back']],
      photos: []
    },
    {
      id: 'p-pullover-hoodie', slug: 'pullover-hoodie', name: 'Pullover Hoodie',
      categoryId: 'cat-hoodies', purchaseType: 'custom', pricingModel: 'garment',
      basePrice: 2800, tierSet: 'apparel', status: 'active', featured: true, createdAt: '2026-08-28',
      summary: 'Fleece-lined hoodie with kangaroo pocket — ideal for merch and teams.',
      description: 'A warm pullover hoodie with a kangaroo pocket and drawstring hood. Print on the chest, full back or sleeve.',
      badges: ['Season pick'],
      colors: ['black', 'charcoal', 'navy', 'maroon', 'heather', 'cream'],
      sizes: ['S', 'M', 'L', 'XL', '2XL', '3XL'],
      options: [],
      customization: { mode: 'garment', mockup: 'hoodie', areas: ['front', 'back', 'left-sleeve', 'right-sleeve'], methods: ['dtf', 'screen'] },
      limits: { min: 1, bulkFrom: 10 },
      inventory: stock(['black', 'charcoal', 'navy', 'maroon', 'heather', 'cream'], ['S', 'M', 'L', 'XL', '2XL', '3XL'], 12),
      specs: [['Fabric', 'Cotton-blend fleece — placeholder spec'], ['Features', 'Kangaroo pocket, drawstring hood, ribbed cuffs'], ['Print locations', 'Front, back, sleeves']],
      photos: []
    },
    {
      id: 'p-crew-sweatshirt', slug: 'crewneck-sweatshirt', name: 'Crewneck Sweatshirt',
      categoryId: 'cat-hoodies', purchaseType: 'custom', pricingModel: 'garment',
      basePrice: 2300, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-06-30',
      summary: 'Clean crewneck sweatshirt for everyday branded wear.',
      description: 'A comfortable crewneck with ribbed trims. Works well with chest logos and bold back prints.',
      badges: [],
      colors: ['heather', 'black', 'navy', 'cream', 'bottle'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: { mode: 'garment', mockup: 'sweatshirt', areas: ['front', 'back', 'left-chest'], methods: ['dtf'] },
      limits: { min: 1, bulkFrom: 10 },
      inventory: stock(['heather', 'black', 'navy', 'cream', 'bottle'], ['S', 'M', 'L', 'XL', '2XL'], 9),
      specs: [['Fabric', 'Cotton-blend fleece — placeholder spec'], ['Print locations', 'Front, back, left chest']],
      photos: []
    },
    {
      id: 'p-staff-polo', slug: 'staff-polo-shirt', name: 'Staff Polo Shirt',
      categoryId: 'cat-polos', purchaseType: 'custom', pricingModel: 'garment',
      basePrice: 1650, tierSet: 'apparel', status: 'active', featured: true, createdAt: '2026-07-25',
      summary: 'Collared polo for uniforms, with your logo on the chest or back.',
      description: 'A smart pique polo for staff uniforms, schools and corporate events. Most customers add a chest logo and optional back print.',
      badges: ['For teams'],
      colors: ['navy', 'white', 'black', 'teal', 'maroon', 'royal'],
      sizes: ['S', 'M', 'L', 'XL', '2XL', '3XL'],
      options: [],
      customization: { mode: 'garment', mockup: 'polo', areas: ['left-chest', 'back', 'left-sleeve'], methods: ['dtf'] },
      limits: { min: 1, bulkFrom: 10 },
      inventory: stock(['navy', 'white', 'black', 'teal', 'maroon', 'royal'], ['S', 'M', 'L', 'XL', '2XL', '3XL'], 26),
      specs: [['Fabric', 'Pique knit — placeholder spec'], ['Features', 'Two-button placket, ribbed collar'], ['Print locations', 'Left chest, back, sleeve']],
      photos: []
    },

    /* ---------------- DTF transfers ---------------- */
    /* Print-only products (no garment). Pricing lives in pricing.printOnly, not on the product. */
    {
      id: 'p-dtf-transfer', slug: 'dtf-transfers-by-quantity', name: 'DTF Transfers / Print Stickers — By Quantity',
      categoryId: 'cat-dtf', purchaseType: 'custom', pricingModel: 'print-qty',
      basePrice: 0, tierSet: 'dtf', status: 'active', featured: true, createdAt: '2026-08-10',
      summary: 'Prints only, no garment: upload your artwork and order transfers or print stickers by the piece.',
      description: 'For manufacturers, brands and makers who press their own garments or products. Upload each design, enter its print width and height, and choose how many pieces you need. Each design is priced by size band, with quantity discounts per design. DTF heat transfers are not self-adhesive; choose the UV DTF print sticker material when you need peel-and-stick prints.',
      badges: ['Print only'],
      colors: [],
      sizes: [],
      options: [],
      customization: { mode: 'transfers', mockup: 'sheet', areas: [], methods: ['dtf'] },
      limits: { min: 1, bulkFrom: 25 },
      inventory: {},
      availability: 'made_to_order',
      specs: [['Unit', 'Pieces (per design)'], ['Output', 'Printed DTF transfers, ready to press — or UV DTF print stickers where selected'], ['Sizes', 'Priced by size band — enter your exact print size'], ['Files accepted', 'PNG with transparent background (recommended), PDF, SVG, AI'], ['Pressing', 'Pressing guide provided — settings to be confirmed by MKS team']],
      photos: ['dtf-printer-studio.jpg', 'dtf-heat-press.jpg']
    },
    {
      id: 'p-dtf-gang', slug: 'dtf-printing-by-the-meter', name: 'DTF Printing by the Metre',
      categoryId: 'cat-dtf', purchaseType: 'custom', pricingModel: 'print-meter',
      basePrice: 0, tierSet: 'meter', status: 'active', featured: true, createdAt: '2026-08-12',
      summary: 'Prints only, ordered in linear metres at a chosen roll width — send a gang sheet or individual designs.',
      description: 'Order printing by length. A linear metre is one metre of roll length at the roll width you choose — it is not a square metre. Upload a ready gang sheet and the length you need, or upload individual designs with their sizes and copies and our team will arrange them (layout review) before confirming the length and price.',
      badges: ['Print only', 'Best value'],
      colors: [],
      sizes: [],
      options: [],
      customization: { mode: 'meter', mockup: 'sheet', areas: [], methods: ['dtf'] },
      limits: { min: 1, bulkFrom: 5 },
      inventory: {},
      availability: 'made_to_order',
      specs: [['Unit', 'Linear metres (length at the chosen roll width)'], ['Roll widths', 'Configured by MKS — shown in the builder (placeholder values)'], ['Artwork', 'Prepared gang sheet at full size, or individual designs for arrangement'], ['Layout', 'Individual designs always get a layout review before pricing is final']],
      photos: ['dtf-printer-studio.jpg']
    },

    /* ---------------- Banners ---------------- */
    {
      id: 'p-flex-banner', slug: 'flex-banner', name: 'Flex Banner — Custom Size',
      categoryId: 'cat-banners', purchaseType: 'custom', pricingModel: 'area',
      basePrice: 0, tierSet: 'banners', status: 'active', featured: true, createdAt: '2026-08-05',
      summary: 'Outdoor and indoor flex banners printed to your exact size in feet.',
      description: 'Enter width and height, pick a material and finishing, and upload your print-ready design. Large banners are reviewed by the team and quoted individually.',
      badges: ['Any size'],
      colors: [],
      sizes: [],
      options: [],
      customization: { mode: 'dimensions', mockup: 'banner', areas: [], methods: ['large-format'] },
      limits: { min: 1, bulkFrom: 5 },
      inventory: {},
      availability: 'made_to_order',
      specs: [['Materials', 'Standard flex, heavy flex, vinyl sticker (placeholder list)'], ['Finishing', 'Eyelets, pole pocket or none'], ['Files accepted', 'PDF, high-resolution JPG/PNG at the correct ratio']],
      photos: []
    },
    {
      id: 'p-rollup', slug: 'roll-up-standee', name: 'Roll-Up Standee',
      categoryId: 'cat-banners', purchaseType: 'custom', pricingModel: 'variant',
      basePrice: 6500, tierSet: 'banners', status: 'active', featured: false, createdAt: '2026-07-02',
      summary: 'Portable roll-up display with printed graphic and carry bag.',
      description: 'A retractable banner stand for exhibitions, shops and events. Includes printed graphic panel; stand details are placeholders for the MKS team to confirm.',
      badges: [],
      colors: [],
      sizes: [],
      options: [
        { id: 'size', label: 'Standee size', values: [
          { id: 'std', label: '2.5 × 6.5 ft', priceDelta: 0 },
          { id: 'wide', label: '3 × 7 ft', priceDelta: 1500 } ] }
      ],
      customization: { mode: 'fixed', mockup: 'rollup', areas: [], methods: ['large-format'] },
      limits: { min: 1, bulkFrom: 5 },
      inventory: { 'std': 14, 'wide': 3 },
      specs: [['Includes', 'Printed panel, stand, carry bag (placeholder — confirm)'], ['Files accepted', 'PDF at the standee ratio']],
      photos: []
    },

    /* ---------------- Shields ---------------- */
    {
      id: 'p-acrylic-shield', slug: 'acrylic-award-shield', name: 'Acrylic Award Shield',
      categoryId: 'cat-shields', purchaseType: 'custom', pricingModel: 'variant',
      basePrice: 1800, tierSet: 'shields', status: 'active', featured: true, createdAt: '2026-08-15',
      summary: 'Clear acrylic shield printed with your logo and personalised text.',
      description: 'A modern clear acrylic award on a stable base, printed in full colour with your logo, the recipient’s name and event details.',
      badges: ['Personalised'],
      colors: ['clear'],
      sizes: [],
      options: [
        { id: 'size', label: 'Shield height', values: [
          { id: 's8', label: '8 inch', priceDelta: 0 },
          { id: 's10', label: '10 inch', priceDelta: 500 },
          { id: 's12', label: '12 inch', priceDelta: 1100 } ] }
      ],
      customization: { mode: 'shield', mockup: 'shield', areas: ['shield-face'], methods: ['uv'] },
      limits: { min: 1, bulkFrom: 10 },
      inventory: { 's8': 40, 's10': 22, 's12': 6 },
      specs: [['Material', 'Clear acrylic — thickness placeholder'], ['Print', 'Full colour UV print (placeholder method)'], ['Personalisation', 'Logo + up to 3 lines of text']],
      photos: []
    },
    {
      id: 'p-wood-shield', slug: 'wooden-award-shield', name: 'Wooden Award Shield',
      categoryId: 'cat-shields', purchaseType: 'custom', pricingModel: 'variant',
      basePrice: 2200, tierSet: 'shields', status: 'active', featured: false, createdAt: '2026-07-19',
      summary: 'Classic wooden shield with printed plate for traditional awards.',
      description: 'A warm wooden-finish shield with a printed plate for your logo and text. Suited to sports days, long-service awards and ceremonies.',
      badges: [],
      colors: ['walnut'],
      sizes: [],
      options: [
        { id: 'size', label: 'Shield height', values: [
          { id: 's10', label: '10 inch', priceDelta: 0 },
          { id: 's12', label: '12 inch', priceDelta: 700 } ] }
      ],
      customization: { mode: 'shield', mockup: 'shield', areas: ['shield-face'], methods: ['uv'] },
      limits: { min: 1, bulkFrom: 10 },
      inventory: { 's10': 3, 's12': 0 },
      specs: [['Material', 'Wood finish — placeholder'], ['Personalisation', 'Printed plate with logo + text']],
      photos: []
    },
    {
      id: 'p-gold-shield', slug: 'gold-finish-shield', name: 'Gold-Finish Shield — Ready Stock',
      categoryId: 'cat-shields', purchaseType: 'standard', pricingModel: 'variant',
      basePrice: 2600, tierSet: 'shields', status: 'active', featured: false, createdAt: '2026-06-18',
      summary: 'Ready-made gold-finish shield with a blank plate — no artwork needed.',
      description: 'A ready-stock shield with a gold finish and blank plate. Order as-is; if you want personalisation, choose the acrylic or wooden shield instead.',
      badges: [],
      colors: ['gold'],
      sizes: [],
      options: [
        { id: 'size', label: 'Shield height', values: [
          { id: 's10', label: '10 inch', priceDelta: 0 },
          { id: 's14', label: '14 inch', priceDelta: 900 } ] }
      ],
      customization: null,
      limits: { min: 1, bulkFrom: 10 },
      inventory: { 's10': 18, 's14': 5 },
      specs: [['Finish', 'Gold-tone — placeholder'], ['Plate', 'Blank']],
      photos: []
    },

    /* ---------------- Ready-to-wear designs (standard) ---------------- */
    {
      id: 'p-never-give-up', slug: 'never-give-up-tee', name: '“Never Give Up” Typography Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1450, tierSet: 'apparel', status: 'active', featured: true, createdAt: '2026-09-01',
      summary: 'Bold typography print from the MKS studio. Created for champions.',
      description: 'Round-neck tee printed with the “Never Give Up” typography design. Available in the colours below; choose your size and add to cart.',
      badges: ['New'],
      graphic: 'never-give-up',
      colors: ['black', 'maroon', 'navy'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['black', 'maroon', 'navy'], ['S', 'M', 'L', 'XL', '2XL'], 14),
      specs: [['Design', 'MKS studio typography print'], ['Fit', 'Regular, round neck'], ['Print', 'DTF']],
      photos: ['ready-design-tees.jpg']
    },
    {
      id: 'p-break-rules', slug: 'break-rules-tee', name: '“Break Rules” Graphic Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1450, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-08-24',
      summary: 'Distressed statement print on a round-neck tee.',
      description: 'A distressed “Break Rules” statement print. Pick your colour and size.',
      badges: [],
      graphic: 'break-rules',
      colors: ['red', 'black'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['red', 'black'], ['S', 'M', 'L', 'XL', '2XL'], 7),
      specs: [['Design', 'MKS studio statement print'], ['Fit', 'Regular, round neck']],
      photos: ['ready-design-tees.jpg']
    },
    {
      id: 'p-next-gen', slug: 'next-generation-tee', name: '“We Are Next Generation” Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1450, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-08-18',
      summary: 'Orange outline type with a handwritten accent.',
      description: 'A modern outline-type design in orange with a script accent. Round-neck tee.',
      badges: [],
      graphic: 'next-gen',
      colors: ['black', 'charcoal'],
      sizes: ['S', 'M', 'L', 'XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['black', 'charcoal'], ['S', 'M', 'L', 'XL'], 3),
      specs: [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']],
      photos: ['ready-design-tees.jpg']
    },
    {
      id: 'p-surf', slug: 'surf-breaking-waves-tee', name: '“Surf — Breaking Waves” Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1350, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-07-28',
      summary: 'Summer brush-circle print in orange and white.',
      description: 'Brush-stroke circle with bold “SURF” lettering. A relaxed summer design.',
      badges: [],
      graphic: 'surf',
      colors: ['seafoam', 'white', 'navy'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['seafoam', 'white', 'navy'], ['S', 'M', 'L', 'XL', '2XL'], 21),
      specs: [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']],
      photos: ['ready-design-tees.jpg']
    },
    {
      id: 'p-run-faster', slug: 'run-faster-tee', name: '“Run Faster” Athletic Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1350, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-07-14',
      summary: 'Circular athletic badge print — increase your speed.',
      description: 'Circular badge-style athletic print. Good for running clubs and gym wear.',
      badges: [],
      graphic: 'run-faster',
      colors: ['rose', 'heather', 'white'],
      sizes: ['XS', 'S', 'M', 'L', 'XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['rose', 'heather', 'white'], ['XS', 'S', 'M', 'L', 'XL'], 11),
      specs: [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']],
      photos: ['ready-design-tees.jpg']
    },
    {
      id: 'p-explore', slug: 'explore-more-tee', name: '“Explore More” Mountain Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1450, tierSet: 'apparel', status: 'active', featured: true, createdAt: '2026-09-10',
      summary: 'Mountain-and-sun outdoor print. Adventure lives here.',
      description: 'An outdoor-inspired mountain design with an orange sun. Round-neck tee.',
      badges: ['New'],
      graphic: 'explore',
      colors: ['orange', 'black', 'cream'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['orange', 'black', 'cream'], ['S', 'M', 'L', 'XL', '2XL'], 25),
      specs: [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck'], ['Print', 'DTF']],
      photos: ['studio-rack-tees.jpg', 'dtf-heat-press.jpg']
    },
    {
      id: 'p-good-vibes', slug: 'good-vibes-tee', name: '“Good Vibes” Palm Tee',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 1350, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-09-05',
      summary: 'Palm trees and a big orange sun — better days ahead.',
      description: 'Palm silhouettes, orange sun and bold “Good Vibes” type.',
      badges: [],
      graphic: 'good-vibes',
      colors: ['white', 'cream'],
      sizes: ['S', 'M', 'L', 'XL', '2XL'],
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 12 },
      inventory: stock(['white', 'cream'], ['S', 'M', 'L', 'XL', '2XL'], 0),
      specs: [['Design', 'MKS studio print'], ['Fit', 'Regular, round neck']],
      photos: ['studio-rack-tees.jpg']
    },
    {
      id: 'p-blank-tee', slug: 'plain-cotton-t-shirt', name: 'Plain Cotton T-Shirt (Blank)',
      categoryId: 'cat-ready', purchaseType: 'standard', pricingModel: 'garment',
      basePrice: 750, tierSet: 'apparel', status: 'active', featured: false, createdAt: '2026-06-10',
      summary: 'Unprinted blanks for your own pressing — bulk friendly.',
      description: 'Plain round-neck tees without print. Useful with our DTF transfers if you press your own garments.',
      badges: ['Bulk friendly'],
      graphic: null,
      colors: ['white', 'black', 'navy', 'heather', 'maroon', 'bottle', 'orange'],
      sizes: APPAREL_SIZES,
      options: [],
      customization: null,
      limits: { min: 1, bulkFrom: 24 },
      inventory: stock(['white', 'black', 'navy', 'heather', 'maroon', 'bottle', 'orange'], APPAREL_SIZES, 40),
      specs: [['Fabric', 'Cotton jersey — placeholder spec'], ['Print', 'None (blank)']],
      photos: []
    }
  ];
})();
