/* Sample operational records (customers, orders, quotes, artwork, coupons,
 * homepage content, settings, staff). ALL of this is demo content.
 * Built by a function so dates are relative to the moment the demo is seeded.
 * Laravel: seeders (database/seeders/DemoSeeder.php) + factories.
 */
(function () {
  'use strict';
  MKS.data = MKS.data || {};

  function daysAgo(d, h) {
    var t = new Date();
    t.setDate(t.getDate() - d);
    t.setHours(h == null ? 11 : h, (d * 17) % 60, 0, 0);
    return t.toISOString();
  }
  function daysAhead(d) { var t = new Date(); t.setDate(t.getDate() + d); return MKS.fmt.isoDay(t); }

  // Simple sample artwork, drawn as SVG so no external files are needed.
  function art(svgBody, w, h) {
    var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + (w || 300) + ' ' + (h || 300) + '">' + svgBody + '</svg>';
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
  }
  var ART = {
    runners: art('<circle cx="150" cy="150" r="138" fill="#FD5E02"/><circle cx="150" cy="150" r="118" fill="none" stroke="#fff" stroke-width="6" stroke-dasharray="4 10"/><text x="150" y="128" font-family="Arial Black,Arial" font-weight="900" font-size="40" fill="#fff" text-anchor="middle">RIVERSIDE</text><text x="150" y="176" font-family="Arial Black,Arial" font-weight="900" font-size="56" fill="#023341" text-anchor="middle">10K</text><text x="150" y="212" font-family="Arial" font-weight="700" font-size="18" fill="#fff" text-anchor="middle" letter-spacing="4">RUN CLUB</text>'),
    school: art('<path d="M150 20 L262 60 C262 170 220 240 150 280 C80 240 38 170 38 60 Z" fill="#1F2A44"/><path d="M150 50 L236 80 C236 165 205 220 150 250 C95 220 64 165 64 80 Z" fill="none" stroke="#C9A24A" stroke-width="5"/><text x="150" y="140" font-family="Georgia,serif" font-weight="700" font-size="34" fill="#C9A24A" text-anchor="middle">BP</text><text x="150" y="180" font-family="Arial" font-weight="700" font-size="16" fill="#fff" text-anchor="middle" letter-spacing="3">BRIGHTPATH</text><text x="150" y="202" font-family="Arial" font-size="12" fill="#fff" text-anchor="middle" letter-spacing="3">SPORTS DAY</text>'),
    cafe: art('<circle cx="150" cy="150" r="130" fill="#FFE0B4"/><path d="M100 130 h90 v40 a45 45 0 0 1 -90 0z" fill="#023341"/><path d="M190 140 a18 18 0 0 1 0 36" fill="none" stroke="#023341" stroke-width="10"/><path d="M125 80 q10 15 0 30 M150 75 q10 15 0 30 M175 80 q10 15 0 30" stroke="#FD5E02" stroke-width="6" fill="none" stroke-linecap="round"/><text x="150" y="245" font-family="Georgia,serif" font-style="italic" font-weight="700" font-size="34" fill="#023341" text-anchor="middle">Noor Café</text>'),
    falcons: art('<rect x="10" y="40" width="280" height="220" rx="30" fill="#0A4452"/><path d="M60 170 L150 90 L240 170 L200 160 L150 200 L100 160 Z" fill="#FD5E02"/><text x="150" y="240" font-family="Arial Black,Arial" font-weight="900" font-size="34" fill="#fff" text-anchor="middle">FALCONS CC</text>'),
    family: art('<text x="150" y="120" font-family="Arial Black,Arial" font-weight="900" font-size="46" fill="#B8262C" text-anchor="middle">KHAN</text><text x="150" y="170" font-family="Arial Black,Arial" font-weight="900" font-size="46" fill="#1B1D1F" text-anchor="middle">FAMILY</text><text x="150" y="215" font-family="Georgia,serif" font-style="italic" font-size="26" fill="#FD5E02" text-anchor="middle">Reunion 2026</text>'),
    startup: art('<rect x="40" y="90" width="220" height="120" rx="60" fill="#023341"/><circle cx="100" cy="150" r="34" fill="#FD5E02"/><text x="190" y="162" font-family="Arial Black,Arial" font-weight="900" font-size="36" fill="#FFE0B4" text-anchor="middle">loop</text>'),
    // A customer-prepared gang sheet (wide strip with repeated logos)
    gang: art('<rect width="580" height="300" fill="#fff"/>' + [0, 1, 2, 3, 4].map(function (c) { return [0, 1].map(function (r) {
      var x = 20 + c * 112, y = 20 + r * 140;
      return (c + r) % 2 ? '<circle cx="' + (x + 48) + '" cy="' + (y + 58) + '" r="48" fill="#FD5E02"/><text x="' + (x + 48) + '" y="' + (y + 66) + '" font-family="Arial Black,Arial" font-size="20" fill="#fff" text-anchor="middle">10K</text>'
        : '<rect x="' + x + '" y="' + (y + 18) + '" width="96" height="80" rx="40" fill="#023341"/><text x="' + (x + 48) + '" y="' + (y + 66) + '" font-family="Arial Black,Arial" font-size="22" fill="#FFE0B4" text-anchor="middle">loop</text>';
    }).join(''); }).join(''), 580, 300)
  };
  MKS.data.sampleArtwork = ART;

  MKS.data.buildSampleRecords = function () {
    var customers = [
      { id: 'c-demo', name: 'Sana Malik', email: 'sana.demo@example.com', phone: '0300 0000000', company: '', city: 'Karachi',
        address: 'House 00, Sample Street', postcode: '75500', createdAt: daysAgo(160), marketing: true, notes: 'Demo account used on the storefront.', tags: ['Repeat'] },
      { id: 'c-bilal', name: 'Bilal Ahmed', email: 'bilal.sample@example.com', phone: '0300 0000001', company: 'Riverside Run Club (sample)', city: 'Lahore',
        address: 'Sample address', postcode: '54000', createdAt: daysAgo(120), marketing: false, notes: 'Organises seasonal races. Prefers WhatsApp.', tags: ['Bulk', 'Club'] },
      { id: 'c-hira', name: 'Hira Qureshi', email: 'hira.sample@example.com', phone: '0300 0000002', company: 'Brightpath School (sample)', city: 'Karachi',
        address: 'Sample address', postcode: '75300', createdAt: daysAgo(90), marketing: true, notes: 'Annual sports day shirts and shields.', tags: ['School', 'Bulk'] },
      { id: 'c-omar', name: 'Omar Farooq', email: 'omar.sample@example.com', phone: '0300 0000003', company: 'Noor Café (sample)', city: 'Islamabad',
        address: 'Sample address', postcode: '44000', createdAt: daysAgo(60), marketing: false, notes: 'Staff polos, reorders quarterly.', tags: ['Uniforms'] },
      { id: 'c-zainab', name: 'Zainab Hussain', email: 'zainab.sample@example.com', phone: '0300 0000004', company: '', city: 'Karachi',
        address: 'Sample address', postcode: '75600', createdAt: daysAgo(35), marketing: true, notes: '', tags: [] },
      { id: 'c-daniyal', name: 'Daniyal Sheikh', email: 'daniyal.sample@example.com', phone: '0300 0000005', company: 'Falcons Cricket Club (sample)', city: 'Hyderabad',
        address: 'Sample address', postcode: '71000', createdAt: daysAgo(22), marketing: false, notes: '', tags: ['Club'] },
      { id: 'c-ayaan', name: 'Ayaan Raza', email: 'ayaan.sample@example.com', phone: '0300 0000006', company: 'Loop Studio (sample)', city: 'Lahore',
        address: 'Sample address', postcode: '54600', createdAt: daysAgo(12), marketing: true, notes: '', tags: ['Startup'] }
    ];
    var byId = {}; customers.forEach(function (c) { byId[c.id] = c; });

    function contact(cid) { var c = byId[cid]; return { name: c.name, email: c.email, phone: c.phone }; }
    function ship(cid) { var c = byId[cid]; return { address: c.address, city: c.city, postcode: c.postcode, country: 'Pakistan' }; }
    function hist(list) { return list.map(function (h) { return { status: h[0], at: h[1], by: h[2] || 'System', note: h[3] || '' }; }); }

    var artwork = [];
    function addArt(a) { artwork.push(a); return a.id; }

    // --- Hand-written orders (tell a story across statuses) ---
    var orders = [
      {
        id: 'o-1048', number: 'MKS-1048', customerId: 'c-demo', createdAt: daysAgo(2, 15),
        status: 'confirmed', paymentStatus: 'cod', paymentMethod: 'cod', shippingMethod: 'standard',
        items: [{ id: 'oi-1048-1', productId: 'p-classic-tee', name: 'Classic Cotton T-Shirt', purchaseType: 'custom',
          color: 'orange', options: { fabric: 'regular' }, sizes: { S: 2, M: 4, L: 4, XL: 2 }, qty: 12,
          areas: ['front', 'back'], method: 'dtf', unitPrice: 1701, lineTotal: 20412, requiresArtworkApproval: true,
          artworkIds: ['aw-2001', 'aw-2002'], mockup: { kind: 'tee', color: 'orange', art: 'family' } }],
        totals: { subtotal: 20412, discount: 0, shipping: 250, total: 20662 },
        customerNote: 'Family reunion shirts. Please keep the text large on the back.',
        internalNotes: [], history: hist([['pending_review', daysAgo(2, 15), 'Customer'], ['confirmed', daysAgo(1, 10), 'Hamza (sample staff)', 'Confirmed; proof sent for front design.']])
      },
      {
        id: 'o-1043', number: 'MKS-1043', customerId: 'c-demo', createdAt: daysAgo(9, 12),
        status: 'in_production', paymentStatus: 'transfer_pending', paymentMethod: 'transfer', shippingMethod: 'express',
        items: [
          { id: 'oi-1043-1', productId: 'p-explore', name: '“Explore More” Mountain Tee', purchaseType: 'standard', color: 'orange', options: {}, sizes: { M: 1 }, qty: 1, unitPrice: 1450, lineTotal: 1450, requiresArtworkApproval: false, mockup: { kind: 'tee', color: 'orange', graphic: 'explore' } },
          { id: 'oi-1043-2', productId: 'p-dtf-transfer', name: 'DTF Transfers / Print Stickers — By Quantity', purchaseType: 'custom', orderType: 'transfer', unit: 'pcs',
            config: { material: 'dtf-film', design: { name: 'Loop logo — full front', ref: 'LOOP-FF', width: 21, height: 29.7, unit: 'cm' }, qty: 20 },
            qty: 20, unitPrice: 260, lineTotal: 5200, breakdown: { lines: [{ label: '20 pcs × Rs 260', amount: 5200 }], tierDiscount: 0, setupFees: 0 },
            requiresArtworkApproval: true, artworkIds: ['aw-2003'], mockup: { kind: 'sheet', color: 'clear', art: 'startup' } }
        ],
        totals: { subtotal: 6650, discount: 0, shipping: 600, total: 7250 },
        customerNote: '', internalNotes: [{ by: 'Areeba (sample staff)', at: daysAgo(7, 16), text: 'Transfers queued on printer 1.' }],
        history: hist([['pending_review', daysAgo(9, 12), 'Customer'], ['confirmed', daysAgo(8, 10), 'System'], ['in_production', daysAgo(6, 9), 'Areeba (sample staff)', 'Artwork approved by customer.']])
      },
      {
        id: 'o-1031', number: 'MKS-1031', customerId: 'c-demo', createdAt: daysAgo(34, 11),
        status: 'delivered', paymentStatus: 'paid', paymentMethod: 'cod', shippingMethod: 'standard',
        items: [
          { id: 'oi-1031-1', productId: 'p-never-give-up', name: '“Never Give Up” Typography Tee', purchaseType: 'standard', color: 'black', options: {}, sizes: { L: 2 }, qty: 2, unitPrice: 1450, lineTotal: 2900, requiresArtworkApproval: false, mockup: { kind: 'tee', color: 'black', graphic: 'never-give-up' } },
          { id: 'oi-1031-2', productId: 'p-acrylic-shield', name: 'Acrylic Award Shield', purchaseType: 'custom', color: 'clear', options: { size: 's10' }, qty: 3, unitPrice: 2300, lineTotal: 6900, requiresArtworkApproval: true, artworkIds: ['aw-1990'], personalization: { lines: ['Best Volunteer', 'Community Day 2026'] }, mockup: { kind: 'shield', color: 'clear', art: 'cafe' } }
        ],
        totals: { subtotal: 9800, discount: 980, shipping: 250, total: 9070 }, couponCode: 'WELCOME10',
        customerNote: '', internalNotes: [],
        history: hist([['pending_review', daysAgo(34, 11), 'Customer'], ['confirmed', daysAgo(33, 10)], ['in_production', daysAgo(31, 9)], ['ready', daysAgo(29, 16)], ['shipped', daysAgo(28, 12)], ['delivered', daysAgo(26, 14)]])
      },
      {
        id: 'o-1046', number: 'MKS-1046', customerId: 'c-hira', createdAt: daysAgo(4, 10),
        status: 'pending_review', paymentStatus: 'unpaid', paymentMethod: 'transfer', shippingMethod: 'standard',
        items: [{ id: 'oi-1046-1', productId: 'p-classic-tee', name: 'Classic Cotton T-Shirt', purchaseType: 'custom', color: 'white', options: { fabric: 'regular' }, sizes: { XS: 10, S: 25, M: 30, L: 15 }, qty: 80, areas: ['front', 'left-sleeve'], method: 'dtf', unitPrice: 1363, lineTotal: 109040, requiresArtworkApproval: true, artworkIds: ['aw-2004'], mockup: { kind: 'tee', color: 'white', art: 'school' } }],
        totals: { subtotal: 109040, discount: 0, shipping: 250, total: 109290 }, customerNote: 'Needed before sports day.',
        internalNotes: [], history: hist([['pending_review', daysAgo(4, 10), 'Customer']])
      },
      {
        id: 'o-1045', number: 'MKS-1045', customerId: 'c-omar', createdAt: daysAgo(5, 13),
        status: 'ready', paymentStatus: 'paid', paymentMethod: 'transfer', shippingMethod: 'pickup',
        items: [{ id: 'oi-1045-1', productId: 'p-staff-polo', name: 'Staff Polo Shirt', purchaseType: 'custom', color: 'teal', options: {}, sizes: { M: 6, L: 6, XL: 3 }, qty: 15, areas: ['left-chest', 'back'], method: 'dtf', unitPrice: 2135, lineTotal: 32025, requiresArtworkApproval: true, artworkIds: ['aw-2005'], mockup: { kind: 'polo', color: 'teal', art: 'cafe' } }],
        totals: { subtotal: 32025, discount: 500, shipping: 0, total: 31525 }, couponCode: 'BULK500', customerNote: '',
        internalNotes: [{ by: 'Hamza (sample staff)', at: daysAgo(1, 12), text: 'Packed. Customer will collect.' }],
        history: hist([['pending_review', daysAgo(5, 13)], ['confirmed', daysAgo(5, 16)], ['in_production', daysAgo(3, 9)], ['ready', daysAgo(1, 12), 'Hamza (sample staff)']])
      },
      {
        id: 'o-1044', number: 'MKS-1044', customerId: 'c-daniyal', createdAt: daysAgo(6, 18),
        status: 'confirmed', paymentStatus: 'cod', paymentMethod: 'cod', shippingMethod: 'standard',
        items: [{ id: 'oi-1044-1', productId: 'p-pullover-hoodie', name: 'Pullover Hoodie', purchaseType: 'custom', color: 'navy', options: {}, sizes: { M: 5, L: 5, XL: 4 }, qty: 14, areas: ['front', 'back'], method: 'dtf', unitPrice: 3423, lineTotal: 47922, requiresArtworkApproval: true, artworkIds: ['aw-2006'], mockup: { kind: 'hoodie', color: 'navy', art: 'falcons' } }],
        totals: { subtotal: 47922, discount: 0, shipping: 250, total: 48172 }, customerNote: 'Add player numbers later — will send list.',
        internalNotes: [], history: hist([['pending_review', daysAgo(6, 18)], ['confirmed', daysAgo(5, 11), 'Areeba (sample staff)', 'Customer asked for a change to logo colour.']])
      },
      {
        id: 'o-1040', number: 'MKS-1040', customerId: 'c-bilal', createdAt: daysAgo(12, 9),
        status: 'shipped', paymentStatus: 'cod', paymentMethod: 'cod', shippingMethod: 'standard',
        items: [{ id: 'oi-1040-1', productId: 'p-classic-tee', name: 'Classic Cotton T-Shirt', purchaseType: 'custom', color: 'teal', options: { fabric: 'regular' }, sizes: { S: 20, M: 40, L: 40, XL: 20 }, qty: 120, areas: ['front', 'back'], method: 'screen', unitPrice: 1133, lineTotal: 135960, requiresArtworkApproval: true, artworkIds: ['aw-1995'], mockup: { kind: 'tee', color: 'teal', art: 'runners' } }],
        totals: { subtotal: 135960, discount: 0, shipping: 250, total: 136210 }, customerNote: '',
        internalNotes: [], history: hist([['pending_review', daysAgo(12, 9)], ['confirmed', daysAgo(12, 15)], ['in_production', daysAgo(10, 9)], ['ready', daysAgo(4, 17)], ['shipped', daysAgo(3, 11)]])
      },
      {
        id: 'o-1036', number: 'MKS-1036', customerId: 'c-zainab', createdAt: daysAgo(18, 14),
        status: 'cancelled', paymentStatus: 'refunded', paymentMethod: 'transfer', shippingMethod: 'standard',
        items: [{ id: 'oi-1036-1', productId: 'p-good-vibes', name: '“Good Vibes” Palm Tee', purchaseType: 'standard', color: 'white', options: {}, sizes: { M: 2 }, qty: 2, unitPrice: 1350, lineTotal: 2700, requiresArtworkApproval: false, mockup: { kind: 'tee', color: 'white', graphic: 'good-vibes' } }],
        totals: { subtotal: 2700, discount: 0, shipping: 250, total: 2950 }, customerNote: '',
        internalNotes: [{ by: 'Owner (sample)', at: daysAgo(17, 10), text: 'Out of stock in M — customer asked to cancel.' }],
        history: hist([['pending_review', daysAgo(18, 14)], ['cancelled', daysAgo(17, 10), 'Owner (sample)', 'Item out of stock.']])
      }
    ];

    // --- Print-only orders (no garment, no garment stock used) ---
    orders.push({
      id: 'o-1047', number: 'MKS-1047', customerId: 'c-ayaan', createdAt: daysAgo(3, 12),
      status: 'in_production', paymentStatus: 'paid', paymentMethod: 'transfer', shippingMethod: 'standard',
      items: [
        { id: 'oi-1047-1', productId: 'p-dtf-transfer', name: 'DTF Transfers / Print Stickers — By Quantity', purchaseType: 'custom', orderType: 'transfer', unit: 'pcs',
          config: { material: 'dtf-film', design: { name: 'Loop chest logo', ref: 'LP-CH-01', width: 8, height: 8, unit: 'cm' }, qty: 150 },
          qty: 150, unitPrice: 49.2, lineTotal: 7380, breakdown: { lines: [{ label: '150 pcs × Rs 60', amount: 9000 }], tierDiscount: 1620, setupFees: 0, tier: { label: 'Bulk', discountPct: 18 } },
          requiresArtworkApproval: true, artworkIds: ['aw-2010'], mockup: { kind: 'sheet', color: 'clear', art: 'startup' } },
        { id: 'oi-1047-2', productId: 'p-dtf-transfer', name: 'DTF Transfers / Print Stickers — By Quantity', purchaseType: 'custom', orderType: 'transfer', unit: 'pcs',
          config: { material: 'dtf-film', design: { name: 'Loop back print', ref: 'LP-BK-02', width: 25, height: 30, unit: 'cm' }, qty: 60 },
          qty: 60, unitPrice: 432, lineTotal: 25920, breakdown: { lines: [{ label: '60 pcs × Rs 480', amount: 28800 }], tierDiscount: 2880, setupFees: 0, tier: { label: 'Batch', discountPct: 10 } },
          requiresArtworkApproval: true, artworkIds: ['aw-2011'], mockup: { kind: 'sheet', color: 'clear', art: 'startup' } }
      ],
      totals: { subtotal: 33300, discount: 0, shipping: 250, total: 33550 }, customerNote: 'We press these on our own blanks.',
      internalNotes: [{ by: 'Areeba (sample staff)', at: daysAgo(1, 11), text: 'Printing on DTF printer 1 — film only, no garments.' }],
      history: hist([['pending_review', daysAgo(3, 12), 'Customer'], ['confirmed', daysAgo(3, 15), 'Owner (sample)'], ['in_production', daysAgo(1, 11), 'Areeba (sample staff)']])
    });
    orders.push({
      id: 'o-1042', number: 'MKS-1042', customerId: 'c-demo', createdAt: daysAgo(2, 9),
      status: 'confirmed', paymentStatus: 'transfer_pending', paymentMethod: 'transfer', shippingMethod: 'pickup',
      items: [
        { id: 'oi-1042-1', productId: 'p-dtf-gang', name: 'DTF Printing by the Metre', purchaseType: 'custom', orderType: 'meter', unit: 'm',
          config: { material: 'dtf-film', rollWidth: 'rw58', length: 2.5, artworkMode: 'gang', designs: [], arrangement: false },
          qty: 2.5, unitPrice: 1800, lineTotal: 4500, breakdown: { lines: [{ label: '2.5 linear m × Rs 1,800', amount: 4500 }], tierDiscount: 0, setupFees: 0 },
          requiresArtworkApproval: true, artworkIds: ['aw-2012'], mockup: { kind: 'sheet', color: 'clear', art: 'gang' } }
      ],
      totals: { subtotal: 4500, discount: 0, shipping: 0, total: 4500 }, customerNote: 'Gang sheet is print-ready at 58 cm wide.',
      internalNotes: [], history: hist([['pending_review', daysAgo(2, 9), 'Customer'], ['confirmed', daysAgo(1, 16), 'Owner (sample)']])
    });

    // --- Generated history so the dashboard chart has realistic volume ---
    var genProducts = [
      ['p-explore', 'standard', 'orange', 'explore', 1450], ['p-never-give-up', 'standard', 'black', 'never-give-up', 1450],
      ['p-surf', 'standard', 'seafoam', 'surf', 1350], ['p-blank-tee', 'standard', 'black', null, 750],
      ['p-run-faster', 'standard', 'rose', 'run-faster', 1350], ['p-gold-shield', 'standard', 'gold', null, 2600]
    ];
    var who = ['c-zainab', 'c-ayaan', 'c-bilal', 'c-omar', 'c-daniyal', 'c-hira'];
    for (var i = 0; i < 18; i++) {
      var day = 1 + ((i * 5) % 29);
      var gp = genProducts[i % genProducts.length];
      var q = 1 + (i % 4) * (gp[0] === 'p-blank-tee' ? 6 : 1);
      var p = MKS.data.products.filter(function (x) { return x.id === gp[0]; })[0];
      var kind = gp[0] === 'p-gold-shield' ? 'shield' : 'tee';
      var st = day > 14 ? 'delivered' : (day > 7 ? 'shipped' : (i % 3 === 0 ? 'ready' : 'pending_review'));
      var cid = who[i % who.length];
      var line = gp[4] * q;
      var num = 1000 + i + 1;
      orders.push({
        id: 'o-' + num, number: 'MKS-' + num, customerId: cid, createdAt: daysAgo(day, 9 + (i % 9)),
        status: st, paymentStatus: st === 'delivered' ? 'paid' : 'cod', paymentMethod: 'cod', shippingMethod: 'standard',
        items: [{ id: 'oi-' + num + '-1', productId: gp[0], name: p ? p.name : gp[0], purchaseType: gp[1], color: gp[2],
          options: gp[0] === 'p-gold-shield' ? { size: 's10' } : {}, sizes: kind === 'tee' ? { M: q } : null, qty: q,
          unitPrice: gp[4], lineTotal: line, requiresArtworkApproval: false, mockup: { kind: kind, color: gp[2], graphic: gp[3] } }],
        totals: { subtotal: line, discount: 0, shipping: 250, total: line + 250 }, customerNote: '', internalNotes: [],
        history: hist([['pending_review', daysAgo(day, 9)]].concat(st !== 'pending_review' ? [[st, daysAgo(Math.max(0, day - 3), 12)]] : []))
      });
    }
    // Older history (31–60 days ago) so "vs previous 30 days" comparisons are meaningful
    var olderSizes = [6, 30, 2, 15, 1, 48, 3, 20, 12, 4, 60, 2];
    for (var k = 0; k < olderSizes.length; k++) {
      var od = 31 + ((k * 7) % 29);
      var op = k % 3 === 0 ? MKS.data.products.filter(function (x) { return x.id === 'p-classic-tee'; })[0] : MKS.data.products.filter(function (x) { return x.id === genProducts[k % genProducts.length][0]; })[0];
      var custom = op.id === 'p-classic-tee';
      var oq = olderSizes[k];
      var unit = custom ? 1400 : genProducts[k % genProducts.length][4];
      var onum = 1019 + k; // 1019–1030 (1031+ are hand-written above)
      orders.push({
        id: 'o-' + onum, number: 'MKS-' + onum, customerId: who[(k + 2) % who.length], createdAt: daysAgo(od, 10 + (k % 7)),
        status: k === 5 ? 'cancelled' : 'delivered', paymentStatus: k === 5 ? 'refunded' : 'paid', paymentMethod: 'cod', shippingMethod: 'standard',
        items: [{ id: 'oi-' + onum + '-1', productId: op.id, name: op.name, purchaseType: op.purchaseType, color: custom ? 'white' : genProducts[k % genProducts.length][2],
          options: custom ? { fabric: 'regular' } : {}, sizes: op.pricingModel === 'garment' ? { L: oq } : null, qty: oq, areas: custom ? ['front'] : null, method: custom ? 'dtf' : null,
          unitPrice: unit, lineTotal: unit * oq, requiresArtworkApproval: custom, artworkIds: [], mockup: { kind: op.id === 'p-gold-shield' ? 'shield' : 'tee', color: custom ? 'white' : genProducts[k % genProducts.length][2], graphic: custom ? 'your-design' : genProducts[k % genProducts.length][3] } }],
        totals: { subtotal: unit * oq, discount: 0, shipping: 250, total: unit * oq + 250 }, customerNote: '', internalNotes: [],
        history: hist([['pending_review', daysAgo(od, 10)], [k === 5 ? 'cancelled' : 'delivered', daysAgo(od - 5, 15)]])
      });
    }
    orders.sort(function (a, b) { return new Date(b.createdAt) - new Date(a.createdAt); });

    // --- Artwork records ---
    addArt({ id: 'aw-2001', orderId: 'o-1048', itemId: 'oi-1048-1', customerId: 'c-demo', area: 'front', fileName: 'khan-family-front.png', fileSize: 482000, preview: ART.family,
      status: 'proof_sent', customerNotes: 'Keep the text large.', proofs: [{ id: 'pf-1', at: daysAgo(1, 10), preview: ART.family, by: 'Hamza (sample staff)', note: 'Front print at 11 in wide on orange tee. Please approve or request changes.' }],
      history: [{ status: 'in_review', at: daysAgo(2, 15), by: 'System' }, { status: 'proof_sent', at: daysAgo(1, 10), by: 'Hamza (sample staff)' }], updatedAt: daysAgo(1, 10) });
    addArt({ id: 'aw-2002', orderId: 'o-1048', itemId: 'oi-1048-1', customerId: 'c-demo', area: 'back', fileName: 'khan-family-back.png', fileSize: 390000, preview: ART.family,
      status: 'in_review', customerNotes: 'Back should say FAMILY in big letters.', proofs: [], history: [{ status: 'in_review', at: daysAgo(2, 15), by: 'System' }], updatedAt: daysAgo(2, 15) });
    addArt({ id: 'aw-2003', orderId: 'o-1043', itemId: 'oi-1043-2', customerId: 'c-demo', area: 'design', kind: 'design', designName: 'Loop logo — full front', ref: 'LOOP-FF', width: 21, height: 29.7, dimUnit: 'cm', qty: 20, fileName: 'loop-logo-a4.png', fileSize: 1220000, preview: ART.startup,
      status: 'approved', customerNotes: '', proofs: [{ id: 'pf-2', at: daysAgo(8, 10), preview: ART.startup, by: 'Areeba (sample staff)', note: 'A4 transfer layout.' }],
      history: [{ status: 'in_review', at: daysAgo(9, 12) }, { status: 'proof_sent', at: daysAgo(8, 10) }, { status: 'approved', at: daysAgo(6, 9), by: 'Customer' }], updatedAt: daysAgo(6, 9) });
    addArt({ id: 'aw-1990', orderId: 'o-1031', itemId: 'oi-1031-2', customerId: 'c-demo', area: 'shield-face', fileName: 'noor-cafe-logo.svg', fileSize: 24000, preview: ART.cafe,
      status: 'approved', customerNotes: '', proofs: [], history: [{ status: 'approved', at: daysAgo(33, 12), by: 'Customer' }], updatedAt: daysAgo(33, 12) });
    addArt({ id: 'aw-2004', orderId: 'o-1046', itemId: 'oi-1046-1', customerId: 'c-hira', area: 'front', fileName: 'brightpath-crest.pdf', fileSize: 2100000, preview: ART.school,
      status: 'in_review', customerNotes: 'Use gold for the crest outline.', proofs: [], history: [{ status: 'in_review', at: daysAgo(4, 10) }], updatedAt: daysAgo(4, 10) });
    addArt({ id: 'aw-2005', orderId: 'o-1045', itemId: 'oi-1045-1', customerId: 'c-omar', area: 'left-chest', fileName: 'noor-cafe-chest.png', fileSize: 310000, preview: ART.cafe,
      status: 'approved', customerNotes: '', proofs: [{ id: 'pf-3', at: daysAgo(5, 16), preview: ART.cafe, by: 'Hamza (sample staff)', note: 'Chest logo 3.5 in.' }], history: [{ status: 'approved', at: daysAgo(4, 11), by: 'Customer' }], updatedAt: daysAgo(4, 11) });
    addArt({ id: 'aw-2006', orderId: 'o-1044', itemId: 'oi-1044-1', customerId: 'c-daniyal', area: 'front', fileName: 'falcons-crest-v2.png', fileSize: 860000, preview: ART.falcons,
      status: 'changes_requested', customerNotes: 'Please make the bird orange, not red.', proofs: [{ id: 'pf-4', at: daysAgo(5, 11), preview: ART.falcons, by: 'Areeba (sample staff)', note: 'First proof.' }],
      history: [{ status: 'in_review', at: daysAgo(6, 18) }, { status: 'proof_sent', at: daysAgo(5, 11) }, { status: 'changes_requested', at: daysAgo(4, 9), by: 'Customer', note: 'Make the bird orange.' }], updatedAt: daysAgo(4, 9) });
    addArt({ id: 'aw-1995', orderId: 'o-1040', itemId: 'oi-1040-1', customerId: 'c-bilal', area: 'front', fileName: 'riverside-10k.ai', fileSize: 3400000, preview: ART.runners,
      status: 'approved', customerNotes: '', proofs: [], history: [{ status: 'approved', at: daysAgo(11, 10), by: 'Customer' }], updatedAt: daysAgo(11, 10) });
    // Print-only artwork carries its print specification (size, unit, quantity / gang sheet)
    addArt({ id: 'aw-2010', orderId: 'o-1047', itemId: 'oi-1047-1', customerId: 'c-ayaan', area: 'design', kind: 'design', designName: 'Loop chest logo', ref: 'LP-CH-01', width: 8, height: 8, dimUnit: 'cm', qty: 150,
      fileName: 'loop-chest-8cm.png', fileSize: 210000, preview: ART.startup, status: 'approved', customerNotes: '', proofs: [], history: [{ status: 'approved', at: daysAgo(3, 15), by: 'Owner (sample)', note: 'Print-ready file, no proof needed.' }], updatedAt: daysAgo(3, 15) });
    addArt({ id: 'aw-2011', orderId: 'o-1047', itemId: 'oi-1047-2', customerId: 'c-ayaan', area: 'design', kind: 'design', designName: 'Loop back print', ref: 'LP-BK-02', width: 25, height: 30, dimUnit: 'cm', qty: 60,
      fileName: 'loop-back-25x30.png', fileSize: 1450000, preview: ART.startup, status: 'approved', customerNotes: '', proofs: [], history: [{ status: 'approved', at: daysAgo(3, 15), by: 'Owner (sample)' }], updatedAt: daysAgo(3, 15) });
    addArt({ id: 'aw-2012', orderId: 'o-1042', itemId: 'oi-1042-1', customerId: 'c-demo', area: 'gang-sheet', kind: 'gang-sheet', designName: 'Mixed logo gang sheet', width: 58, height: 250, dimUnit: 'cm', qty: 1,
      fileName: 'logo-gang-58x250cm.pdf', fileSize: 8200000, preview: ART.gang, status: 'proof_sent', customerNotes: '',
      proofs: [{ id: 'pf-9', at: daysAgo(1, 16), preview: ART.gang, by: 'Owner (sample)', note: 'Checked at 58 cm roll width × 2.5 linear m. Please approve.' }],
      history: [{ status: 'in_review', at: daysAgo(2, 9) }, { status: 'proof_sent', at: daysAgo(1, 16), by: 'Owner (sample)' }], updatedAt: daysAgo(1, 16) });

    // --- Quotes ---
    var quotes = [
      { id: 'q-2034', number: 'Q-2034', customerId: 'c-demo', createdAt: daysAgo(3, 11), status: 'quoted',
        contact: { name: 'Sana Malik', email: 'sana.demo@example.com', phone: '0300 0000000', company: '', city: 'Karachi', preferred: 'whatsapp' },
        deadline: daysAhead(21),
        items: [{ productId: 'p-pullover-hoodie', name: 'Pullover Hoodie', color: 'black', sizes: { S: 10, M: 25, L: 25, XL: 15 }, qty: 75, areas: ['front', 'back'], method: 'screen', options: {}, mockup: { kind: 'hoodie', color: 'black', art: 'startup' } }],
        artwork: [{ fileName: 'loop-merch-front.png', preview: ART.startup }], instructions: 'Company merch drop. Front logo small, back large.',
        draft: { lines: [{ label: 'Pullover hoodie, black (75 pcs)', qty: 75, unit: 2650 }, { label: 'Screen print setup — 2 locations', qty: 1, unit: 5000 }], discount: 0, shipping: 0, validDays: 14, message: 'Thanks for your enquiry — pricing below is valid for 14 days. (Sample quote)' },
        history: [{ status: 'new', at: daysAgo(3, 11), by: 'Customer' }, { status: 'reviewing', at: daysAgo(2, 9), by: 'Owner (sample)' }, { status: 'quoted', at: daysAgo(1, 17), by: 'Owner (sample)' }], internalNotes: [] },
      { id: 'q-2033', number: 'Q-2033', customerId: 'c-bilal', createdAt: daysAgo(1, 16), status: 'new',
        contact: { name: 'Bilal Ahmed', email: 'bilal.sample@example.com', phone: '0300 0000001', company: 'Riverside Run Club (sample)', city: 'Lahore', preferred: 'whatsapp' },
        deadline: daysAhead(30),
        items: [{ productId: 'p-classic-tee', name: 'Classic Cotton T-Shirt', color: 'orange', sizes: { S: 60, M: 120, L: 120, XL: 60 }, qty: 360, areas: ['front', 'back'], method: 'screen', options: { fabric: 'regular' }, mockup: { kind: 'tee', color: 'orange', art: 'runners' } }],
        artwork: [{ fileName: 'riverside-10k-2026.ai', preview: ART.runners }], instructions: 'Race-day shirts. Sponsor logos on back (final list next week).',
        draft: null, history: [{ status: 'new', at: daysAgo(1, 16), by: 'Customer' }], internalNotes: [] },
      { id: 'q-2032', number: 'Q-2032', customerId: 'c-hira', createdAt: daysAgo(6, 10), status: 'reviewing',
        contact: { name: 'Hira Qureshi', email: 'hira.sample@example.com', phone: '0300 0000002', company: 'Brightpath School (sample)', city: 'Karachi', preferred: 'email' },
        deadline: daysAhead(12),
        items: [{ productId: 'p-acrylic-shield', name: 'Acrylic Award Shield', color: 'clear', qty: 40, options: { size: 's10' }, personalization: { lines: ['Sports Day 2026'] }, mockup: { kind: 'shield', color: 'clear', art: 'school' } }],
        artwork: [{ fileName: 'brightpath-crest.pdf', preview: ART.school }], instructions: '40 shields, names list attached separately.',
        draft: { lines: [{ label: 'Acrylic shield 10 in (40 pcs)', qty: 40, unit: 2100 }], discount: 2000, shipping: 0, validDays: 14, message: '' },
        history: [{ status: 'new', at: daysAgo(6, 10) }, { status: 'reviewing', at: daysAgo(5, 12), by: 'Owner (sample)' }], internalNotes: [{ by: 'Owner (sample)', at: daysAgo(5, 12), text: 'Check acrylic stock for 40 pcs.' }] },
      { id: 'q-2030', number: 'Q-2030', customerId: 'c-ayaan', createdAt: daysAgo(10, 13), status: 'accepted',
        contact: { name: 'Ayaan Raza', email: 'ayaan.sample@example.com', phone: '0300 0000006', company: 'Loop Studio (sample)', city: 'Lahore', preferred: 'email' },
        deadline: daysAhead(5),
        items: [{ productId: 'p-flex-banner', name: 'Flex Banner — Custom Size', qty: 2, options: {}, dimensions: { width: 10, height: 4, material: 'heavy-flex', finishing: 'eyelets' }, mockup: { kind: 'banner', color: 'white', art: 'startup' } }],
        artwork: [{ fileName: 'loop-launch-banner.pdf', preview: ART.startup }], instructions: 'Launch event backdrop.',
        draft: { lines: [{ label: 'Heavy flex banner 10 × 4 ft with eyelets', qty: 2, unit: 2950 }], discount: 0, shipping: 250, validDays: 14, message: '' },
        history: [{ status: 'new', at: daysAgo(10, 13) }, { status: 'quoted', at: daysAgo(9, 11) }, { status: 'accepted', at: daysAgo(8, 15), by: 'Customer' }], internalNotes: [] },
      { id: 'q-2027', number: 'Q-2027', customerId: 'c-zainab', createdAt: daysAgo(25, 10), status: 'rejected',
        contact: { name: 'Zainab Hussain', email: 'zainab.sample@example.com', phone: '0300 0000004', company: '', city: 'Karachi', preferred: 'phone' },
        deadline: daysAhead(-10),
        items: [{ productId: 'p-oversized-tee', name: 'Oversized Drop-Shoulder Tee', color: 'cream', sizes: { M: 6 }, qty: 6, areas: ['back'], method: 'dtf', options: {}, mockup: { kind: 'tee', color: 'cream' } }],
        artwork: [], instructions: 'Needed in 2 days.',
        draft: null, history: [{ status: 'new', at: daysAgo(25, 10) }, { status: 'rejected', at: daysAgo(24, 11), by: 'Owner (sample)', note: 'Deadline could not be met.' }], internalNotes: [] },

      // Print by the metre — individual designs → layout review → sample quote ready for the demo customer
      { id: 'q-2029', number: 'Q-2029', customerId: 'c-demo', createdAt: daysAgo(5, 14), status: 'quoted', layoutReview: true, source: 'print-only builder',
        contact: { name: 'Sana Malik', email: 'sana.demo@example.com', phone: '0300 0000000', company: '', city: 'Karachi', preferred: 'whatsapp' },
        deadline: daysAhead(10),
        items: [{ productId: 'p-dtf-gang', name: 'DTF Printing by the Metre', orderType: 'meter', unit: 'm', qty: 1.5,
          config: { material: 'dtf-film', rollWidth: 'rw58', length: 1.5, artworkMode: 'individual', arrangement: true,
            designs: [{ name: 'Café cup logo', width: 9, height: 9, unit: 'cm', repeat: 40 }, { name: 'Family reunion text', width: 25, height: 12, unit: 'cm', repeat: 12 }] },
          mockup: { kind: 'sheet', color: 'clear', art: 'cafe' } }],
        artwork: [{ fileName: 'cafe-cup-logo.png', preview: ART.cafe, designName: 'Café cup logo', width: 9, height: 9, dimUnit: 'cm', qty: 40 },
          { fileName: 'family-text.png', preview: ART.family, designName: 'Family reunion text', width: 25, height: 12, dimUnit: 'cm', qty: 12 }],
        instructions: 'Please arrange both designs on one gang sheet.',
        draft: { lines: [{ label: 'DTF printing by the metre — 58 cm roll, confirmed length after layout', qty: 1.4, unit: 1800, unitLabel: 'linear m' }, { label: 'Artwork arrangement (2 designs)', qty: 1, unit: 600 }], discount: 0, shipping: 0, validDays: 14,
          message: 'Layout review done: 40 × café logo and 12 × text fit on 1.4 linear m at the 58 cm roll width. (Sample quote — placeholder prices.)', layout: { lengthM: 1.4, rollWidth: 'rw58' } },
        history: [{ status: 'new', at: daysAgo(5, 14), by: 'Customer' }, { status: 'reviewing', at: daysAgo(4, 10), by: 'Owner (sample)', note: 'Layout review started.' }, { status: 'quoted', at: daysAgo(3, 17), by: 'Owner (sample)' }], internalNotes: [] },
      // Oversize transfer → layout review needed, still new
      { id: 'q-2031', number: 'Q-2031', customerId: 'c-omar', createdAt: daysAgo(0, 9), status: 'new', layoutReview: true, source: 'print-only builder',
        contact: { name: 'Omar Farooq', email: 'omar.sample@example.com', phone: '0300 0000003', company: 'Noor Café (sample)', city: 'Islamabad', preferred: 'email' },
        deadline: daysAhead(14),
        items: [{ productId: 'p-dtf-gang', name: 'DTF Printing by the Metre', orderType: 'meter', unit: 'm', qty: 0,
          config: { material: 'uv-dtf', rollWidth: 'rw30', length: 0, artworkMode: 'individual', arrangement: true,
            designs: [{ name: 'Menu board badge', width: 6, height: 6, unit: 'cm', repeat: 200 }, { name: 'Window logo', width: 20, height: 20, unit: 'cm', repeat: 4 }] },
          mockup: { kind: 'sheet', color: 'clear', art: 'cafe' } }],
        artwork: [{ fileName: 'menu-badge.svg', preview: ART.cafe, designName: 'Menu board badge', width: 6, height: 6, dimUnit: 'cm', qty: 200 },
          { fileName: 'window-logo.png', preview: ART.cafe, designName: 'Window logo', width: 20, height: 20, dimUnit: 'cm', qty: 4 }],
        instructions: 'UV DTF stickers for cups and the shop window.', draft: null,
        history: [{ status: 'new', at: daysAgo(0, 9), by: 'Customer', note: 'Layout review requested from the print-only builder.' }], internalNotes: [] }
    ];

    var discounts = [
      { id: 'd-1', code: 'WELCOME10', description: '10% off a first order (sample)', type: 'percent', value: 10, minSubtotal: 2000, active: true, expiresAt: daysAhead(60), usageCount: 14, usageLimit: 200 },
      { id: 'd-2', code: 'BULK500', description: 'Rs 500 off orders over Rs 15,000 (sample)', type: 'fixed', value: 500, minSubtotal: 15000, active: true, expiresAt: daysAhead(90), usageCount: 6, usageLimit: null },
      { id: 'd-3', code: 'SUMMER15', description: 'Seasonal promo (sample, expired)', type: 'percent', value: 15, minSubtotal: 0, active: false, expiresAt: daysAhead(-20), usageCount: 41, usageLimit: 100 }
    ];

    var content = {
      announcement: { enabled: true, text: 'Single pieces and bulk orders welcome — build your design and see an indicative price instantly.', linkText: 'Start designing', link: 'customize.html' },
      hero: {
        eyebrow: 'Custom T-shirt & DTF printing studio',
        line1: 'Your Design.', line2: 'Your Style.', accent: 'We Print It.',
        lead: 'Custom T-shirts, DTF transfers, banners and award shields — printed from your artwork, one piece or a full bulk run.',
        primaryLabel: 'Start a custom design', primaryLink: 'customize.html',
        secondaryLabel: 'Shop ready designs', secondaryLink: 'category.html?slug=ready-designs',
        image: 'studio-rack-tees.jpg'
      },
      featuredProductIds: ['p-classic-tee', 'p-oversized-tee', 'p-pullover-hoodie', 'p-dtf-transfer', 'p-never-give-up', 'p-explore', 'p-flex-banner', 'p-acrylic-shield'],
      testimonials: [
        { id: 't1', name: 'Sample Customer A', role: 'Event organiser', text: 'Placeholder testimonial — replace with a real customer quote. Example: clear proof before printing and the colours came out bright on dark shirts.', rating: 5 },
        { id: 't2', name: 'Sample Customer B', role: 'School coordinator', text: 'Placeholder testimonial — replace with a real customer quote. Example: ordering shirts in mixed sizes for the whole class was simple.', rating: 5 },
        { id: 't3', name: 'Sample Customer C', role: 'Small business owner', text: 'Placeholder testimonial — replace with a real customer quote. Example: our staff polos look professional and reordering was quick.', rating: 5 }
      ],
      faqs: [
        { id: 'f1', category: 'Ordering', home: true, q: 'Can I order a single custom T-shirt?', a: 'Yes. Most custom apparel can be ordered from 1 piece. Some methods, such as screen printing, have a minimum quantity, and each product page shows its own minimums.' },
        { id: 'f2', category: 'Ordering', home: true, q: 'How does bulk pricing work?', a: 'Prices per piece drop automatically as the total quantity of a line reaches each tier. You can mix sizes in one line. Very large orders are priced by quote.' },
        { id: 'f3', category: 'Artwork', home: true, q: 'What artwork files should I send?', a: 'High-resolution PNG with a transparent background works best for DTF. We also accept JPG, SVG, PDF, AI and PSD. The team checks every file and sends a proof before printing.' },
        { id: 'f4', category: 'Artwork', home: true, q: 'Will I see a proof before you print?', a: 'Yes. Custom orders go through artwork review. You can approve the proof or request changes from your account.' },
        { id: 'f5', category: 'Printing', home: false, q: 'What is DTF printing?', a: 'Direct-to-film printing transfers your design from a printed film onto fabric with heat. It gives vibrant colour and fine detail on light and dark garments.' },
        { id: 'f6', category: 'Printing', home: false, q: 'Can you print on any colour of fabric?', a: 'DTF works on light and dark colours and on most common fabrics. If you have an unusual material, send a message and the team will confirm.' },
        { id: 'f7', category: 'Delivery', home: false, q: 'How long will my order take?', a: 'Timeframes depend on quantity, method and artwork approval. The team confirms a timeframe after reviewing your order. (Placeholder — MKS team to add standard timeframes.)' },
        { id: 'f8', category: 'Payments', home: false, q: 'Which payment methods do you accept?', a: 'Placeholder — the MKS team will confirm available payment methods. This prototype shows cash on delivery and bank transfer as examples and does not take payments.' },
        { id: 'f9', category: 'Delivery', home: false, q: 'Can I collect my order?', a: 'Studio pickup is shown as an option in this prototype. Pickup details will be added by the MKS team.' },
        { id: 'f10', category: 'Ordering', home: false, q: 'Can I reorder a previous design?', a: 'Yes — open the order in your account and use Reorder to add the same items to your cart.' }
      ]
    };

    var settings = {
      storeName: 'MKS Fashion', legalName: '', domain: 'mksfashion.com',
      currencySymbol: 'Rs', currencyCode: 'PKR',
      contact: { phone: '', whatsapp: '', email: '', address: '', hours: '' },
      social: { facebook: '', instagram: '', tiktok: '' },
      orderPrefix: 'MKS-', quotePrefix: 'Q-', quoteValidityDays: 14,
      lowStockThreshold: 5, requireArtworkApproval: true,
      payments: { cod: true, transfer: true, card: false },
      notifications: { newOrder: true, newQuote: true, artworkChange: true }
    };

    var staff = [
      { id: 's-1', name: 'Owner (sample)', email: 'owner@example.com', role: 'owner', status: 'active', lastActive: daysAgo(0, 9) },
      { id: 's-2', name: 'Hamza (sample staff)', email: 'hamza@example.com', role: 'manager', status: 'active', lastActive: daysAgo(0, 8) },
      { id: 's-3', name: 'Areeba (sample staff)', email: 'areeba@example.com', role: 'production', status: 'active', lastActive: daysAgo(1, 17) },
      { id: 's-4', name: 'Support desk (sample)', email: 'support@example.com', role: 'support', status: 'invited', lastActive: null }
    ];

    return {
      customers: customers, orders: orders, artwork: artwork, quotes: quotes,
      discounts: discounts, content: content, settings: settings, staff: staff,
      counters: { order: 1049, quote: 2035 }
    };
  };

  MKS.data.roles = {
    owner:      { label: 'Owner',      description: 'Full access including settings and staff.' },
    manager:    { label: 'Manager',    description: 'Orders, quotes, products, pricing and customers.' },
    production: { label: 'Production', description: 'Orders and artwork queue; cannot change pricing.' },
    support:    { label: 'Support',    description: 'Customers, quotes and order notes.' }
  };
  MKS.data.permissions = [
    { id: 'orders',    label: 'View & update orders',       roles: ['owner', 'manager', 'production', 'support'] },
    { id: 'quotes',    label: 'Manage quotes',              roles: ['owner', 'manager', 'support'] },
    { id: 'artwork',   label: 'Review artwork & proofs',    roles: ['owner', 'manager', 'production'] },
    { id: 'products',  label: 'Edit products & inventory',  roles: ['owner', 'manager'] },
    { id: 'pricing',   label: 'Edit pricing rules',         roles: ['owner', 'manager'] },
    { id: 'customers', label: 'View customers',             roles: ['owner', 'manager', 'support'] },
    { id: 'discounts', label: 'Manage discounts',           roles: ['owner', 'manager'] },
    { id: 'content',   label: 'Edit homepage content',      roles: ['owner', 'manager'] },
    { id: 'settings',  label: 'Store settings & staff',     roles: ['owner'] }
  ];
})();
