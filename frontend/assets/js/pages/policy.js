/* Policy templates. URL: policy.html?doc=shipping|returns|artwork|privacy|terms
 * These are STRUCTURE TEMPLATES ONLY — the MKS team must replace bracketed text and have
 * them reviewed. Laravel: `pages` table (slug, title, body) editable in admin.
 */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, U = MKS.url;
  var PH = function (t) { return '<span class="ph" title="Placeholder for the MKS team">[' + t + ']</span>'; };

  var DOCS = {
    shipping: { title: 'Delivery policy', sub: 'How orders are dispatched and delivered.', body:
      '<h2>Delivery options</h2><p>At checkout you can choose standard delivery, express delivery (where available) or collection from the studio. Fees shown in this prototype are placeholders.</p>' +
      '<h2>Timeframes</h2><p>Production and delivery times depend on the product, quantity, printing method and artwork approval. The MKS team confirms a timeframe for every order after review. ' + PH('Add standard production and delivery timeframes') + '</p>' +
      '<h2>Delivery areas</h2><p>' + PH('List cities/regions served and any areas with extra charges') + '</p>' +
      '<h2>Tracking and updates</h2><p>You can follow your order status in <a href="' + U('account.html#orders') + '">My account</a>. ' + PH('Describe tracking numbers / courier updates') + '</p>' +
      '<h2>Collection from the studio</h2><p>' + PH('Pickup address, hours and what to bring') + '</p>' },
    returns: { title: 'Returns & reprints', sub: 'What happens if something isn’t right.', body:
      '<h2>Custom-printed items</h2><p>Custom items are made to your specification and approved by you as a proof before printing, so they generally can’t be returned for a change of mind. ' + PH('Confirm policy') + '</p>' +
      '<h2>Printing faults</h2><p>If an item arrives with a printing or production fault, contact us within ' + PH('X days') + ' with photos and your order number and we will arrange a reprint or refund. ' + PH('Confirm remedy') + '</p>' +
      '<h2>Ready-to-wear items</h2><p>' + PH('Return window, condition requirements, size exchanges') + '</p>' +
      '<h2>How to contact us</h2><p>Use the <a href="' + U('contact.html') + '">contact form</a> and choose “Existing order”.</p>' },
    artwork: { title: 'Artwork guidelines', sub: 'Get the best possible print from your files.', body:
      '<h2>Recommended files</h2><ul><li><strong>PNG with a transparent background</strong> — best for DTF printing.</li><li><strong>Vector files</strong> (SVG, PDF, AI) for logos and text.</li><li>JPG and PSD are accepted; the team will check them.</li></ul>' +
      '<h2>Resolution</h2><p>Supply artwork at the size you want it printed, ideally ' + PH('300 DPI — confirm') + '. Low-resolution images may look blurry; the team will let you know before printing.</p>' +
      '<h2>Colours</h2><p>Screen and print colours can differ slightly. If an exact colour matters (e.g. a brand colour), mention it in your notes.</p>' +
      '<h2>Print sizes by location</h2><ul><li>Front / back: up to about A3</li><li>Left chest: up to about 4 × 4 in</li><li>Sleeve: up to about 3 × 3 in</li></ul><p class="small muted">Approximate — confirm maximum print sizes per garment.</p>' +
      '<h2>Proofs</h2><p>Every custom order includes a proof. Approve it in your account, or request changes. Printing starts only after approval.</p>' +
      '<h2>Copyright</h2><p>Only upload artwork you own or have permission to use. We may decline jobs that infringe trademarks or copyright.</p>' },
    privacy: { title: 'Privacy policy', sub: 'Template — requires review before publishing.', body:
      '<h2>What we collect</h2><p>Contact details, delivery address, order details and any artwork files you send. ' + PH('Confirm') + '</p>' +
      '<h2>How we use it</h2><p>To process orders and quotes, send proofs and updates, and — if you agree — occasional offers.</p>' +
      '<h2>Artwork files</h2><p>' + PH('How long files are kept and who can access them') + '</p>' +
      '<h2>Cookies and local storage</h2><p>This prototype stores demo data in your browser’s local storage only. ' + PH('Describe live-site cookies / analytics') + '</p>' +
      '<h2>Your rights</h2><p>' + PH('Access, correction and deletion requests; contact details') + '</p>' },
    terms: { title: 'Terms of service', sub: 'Template — requires review before publishing.', body:
      '<h2>Quotes and prices</h2><p>Prices shown online are indicative. The final price is confirmed on your order or quote. ' + PH('Quote validity, taxes') + '</p>' +
      '<h2>Orders and approval</h2><p>Custom orders are produced after you approve the artwork proof.</p>' +
      '<h2>Payment</h2><p>' + PH('Accepted payment methods, deposits for bulk orders') + '</p>' +
      '<h2>Cancellations</h2><p>' + PH('When orders can be cancelled and any charges') + '</p>' +
      '<h2>Liability</h2><p>' + PH('To be written with legal advice') + '</p>' }
  };
  var ORDER = [['shipping', 'Delivery'], ['returns', 'Returns & reprints'], ['artwork', 'Artwork guidelines'], ['privacy', 'Privacy'], ['terms', 'Terms of service']];
  var key = ui.param('doc');
  if (!DOCS[key]) key = 'shipping';
  var d = DOCS[key];
  document.title = d.title + ' | MKS Fashion';
  ui.qsa('[data-doc-title]').forEach(function (el) { el.textContent = d.title; });
  ui.qs('[data-doc-sub]').textContent = d.sub;
  ui.qs('#toc').innerHTML = ORDER.map(function (o) { return '<li><a href="' + U('policy.html?doc=' + o[0]) + '"' + (o[0] === key ? ' aria-current="page"' : '') + '>' + esc(o[1]) + '</a></li>'; }).join('');
  ui.qs('#doc').innerHTML = '<p class="ph-note">' + ui.icon('edit', 'icon--sm') + 'Page template — bracketed text is a placeholder for the MKS team. Last updated: ' + PH('date') + '</p>' + d.body;
});
