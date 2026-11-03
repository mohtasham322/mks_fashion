/* Admin production jobs: one job per order line with its exact printing specification.
 * Garment quantities, transfer pieces and printing length are summarised separately.
 * Production, artwork approval and payment statuses are shown side by side — never merged.
 * Laravel: ProductionJobController@index reading order_items + artwork_files (read model).
 */
MKS.admin.page({ key: 'production', title: 'Production jobs', crumb: 'Sales' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  var S = MKS.data.statuses;
  var f = { type: ui.param('type') || '', status: ui.param('status') || 'open', q: ui.param('q') || '' };
  var TYPES = [['', 'All work'], ['custom', 'Printed garments & products'], ['transfer', 'Transfers / stickers (pcs)'], ['meter', 'By the metre (linear m)'], ['standard', 'Ready-made picks'], ['quote', 'Quoted jobs']];
  shell.setActions('<button type="button" class="btn btn--outline btn--sm" data-print>' + icon('printer', 'icon--sm') + 'Print job sheets</button>');

  el.innerHTML = '<div class="a-head"><p>Each card is one order line with the exact specification to print. Changing production status updates the whole order.</p></div>' +
    '<div class="toolbar"><div class="input-addon">' + icon('search') + '<label class="sr-only" for="pj-q">Search jobs</label><input class="input" id="pj-q" type="search" placeholder="Order #, customer, item…" value="' + esc(f.q) + '"></div>' +
    '<label class="sr-only" for="pj-type">Work type</label><select class="select" id="pj-type">' + TYPES.map(function (t) { return '<option value="' + t[0] + '"' + (f.type === t[0] ? ' selected' : '') + '>' + t[1] + '</option>'; }).join('') + '</select>' +
    '<label class="sr-only" for="pj-status">Production status</label><select class="select" id="pj-status"><option value="open"' + (f.status === 'open' ? ' selected' : '') + '>Open (not yet dispatched)</option><option value="all"' + (f.status === 'all' ? ' selected' : '') + '>All statuses</option>' +
    Object.keys(S.order).filter(function (k) { return k !== 'cancelled'; }).map(function (k) { return '<option value="' + k + '"' + (f.status === k ? ' selected' : '') + '>' + S.order[k].label + '</option>'; }).join('') + '</select></div>' +
    '<div id="pj-summary"></div><div id="pj-list" aria-live="polite">' + ui.loading('Loading jobs…') + '</div>';

  function kpi(ic, label, val) { return '<div class="kpi"><div class="kpi__label">' + icon(ic) + esc(label) + '</div><div class="kpi__value" style="font-size:1.25rem">' + esc(val) + '</div></div>'; }

  function jobCard(j) {
    var i = j.item;
    var files = j.artwork.length ? '<table class="table table--compact"><caption class="sr-only">Artwork files</caption><thead><tr><th scope="col">Artwork</th><th scope="col">File</th><th scope="col">Approval</th></tr></thead><tbody>' + j.artwork.map(function (a) {
      return '<tr><td>' + esc(ui.artworkLabel(a)) + '</td><td class="small"><a href="artwork.html?id=' + a.id + '">' + esc(a.fileName || 'Awaiting upload') + '</a></td><td>' + ui.statusBadge('artwork', a.status) + '</td></tr>';
    }).join('') + '</tbody></table>' : '<p class="small muted mb-0">' + (i.requiresArtworkApproval ? 'No artwork record yet.' : 'No artwork — ready-made item.') + '</p>';
    var ready = j.artworkStatus === 'approved' || j.artworkStatus === 'not_required';
    return '<article class="panel job-card"><div class="panel__head"><div class="cell-flex">' + A.thumb(i.mockup) + '<div><a class="strong" href="order.html?id=' + j.orderId + '">' + esc(j.orderNumber) + '</a> <span class="small muted">· ' + esc(j.customer ? j.customer.name : '') + ' · ' + fmt.relative(j.createdAt) + '</span><br><strong>' + esc(i.orderType === 'transfer' && i.config && i.config.design ? i.config.design.name + ' — ' + ui.qtyText(i) : i.name + ' — ' + ui.qtyText(i)) + '</strong></div></div>' + ui.orderTypeBadge(i) + '</div>' +
      '<div class="panel__body"><dl class="status-trio mt-0"><div><dt>Production</dt><dd><label class="sr-only" for="pj-st-' + j.id + '">Production status for ' + esc(j.orderNumber) + '</label>' + A.statusSelect('order', j.productionStatus, 'id="pj-st-' + j.id + '" data-order="' + j.orderId + '"') + '</dd></div>' +
      '<div><dt>Artwork approval</dt><dd>' + ui.statusBadge('artworkSummary', j.artworkStatus) + '</dd></div><div><dt>Payment</dt><dd>' + ui.statusBadge('payment', j.paymentStatus) + '</dd></div></dl>' +
      (!ready && ['confirmed', 'pending_review'].indexOf(j.productionStatus) > -1 ? '<p class="small mb-1">' + icon('alert', 'icon--sm') + ' Artwork not approved yet — hold before printing.</p>' : '') +
      '<div class="a-grid a-grid--even mt-1"><div><h3 class="h4">Specification</h3>' + ui.specTable(i) + (i.notes ? '<div class="note mt-1"><div class="note__meta">Customer note</div>' + esc(i.notes) + '</div>' : '') + '</div>' +
      '<div><h3 class="h4">Artwork files</h3>' + files + '</div></div></div></article>';
  }

  function load() {
    MKS.api.production.jobs(f).then(function (r) {
      var s = r.summary;
      ui.qs('#pj-summary').innerHTML = '<div class="kpis">' + kpi('shirt', 'Garments to print', fmt.number(s.garmentPcs) + ' pcs') + kpi('layers', 'Transfers / stickers', fmt.number(s.transferPcs) + ' pcs') +
        kpi('ruler', 'Printing length', MKS.printPricing.lengthText(s.meters)) + kpi('palette', 'Other printed items', fmt.number(s.otherCustomPcs) + ' pcs') + kpi('tag', 'Ready-made to pick', fmt.number(s.readyPcs) + ' pcs') + kpi('clipboard', 'Quoted jobs', String(s.quotedJobs)) + '</div>';
      if (!r.jobs.length) { ui.qs('#pj-list').innerHTML = ui.emptyState({ icon: 'printer', title: 'No jobs match', text: 'Try “All statuses” or another work type.' }); return; }
      var groups = {};
      r.jobs.forEach(function (j) { (groups[j.type] = groups[j.type] || []).push(j); });
      ui.qs('#pj-list').innerHTML = TYPES.slice(1).filter(function (t) { return groups[t[0]]; }).map(function (t) {
        return '<section class="mt-3" aria-labelledby="pj-g-' + t[0] + '"><h2 class="h4" id="pj-g-' + t[0] + '">' + esc(t[1]) + ' <span class="badge badge--muted">' + groups[t[0]].length + '</span></h2>' + groups[t[0]].map(jobCard).join('') + '</section>';
      }).join('');
    });
  }

  el.addEventListener('change', function (e) {
    var t = e.target;
    if (t.dataset.order) {
      MKS.api.orders.setStatus(t.dataset.order, t.value, 'Updated from production jobs.', 'Owner (demo)').then(function (o) { ui.toast(o.number + ' → ' + S.order[o.status].label + ' (whole order).', { type: 'success' }); load(); });
      return;
    }
    if (t.id === 'pj-type') { f.type = t.value; load(); }
    if (t.id === 'pj-status') { f.status = t.value; load(); }
  });
  el.addEventListener('input', ui.debounce(function (e) { if (e.target.id === 'pj-q') { f.q = e.target.value.trim(); load(); } }, 300));
  document.addEventListener('click', function (e) { if (e.target.closest('[data-print]')) window.print(); });
  load();
});
