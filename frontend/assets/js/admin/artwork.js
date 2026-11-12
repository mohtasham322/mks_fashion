/* Admin artwork & proofs: queue by status, review drawer with proof upload, approve / request revision. */
MKS.admin.page({ key: 'artwork', title: 'Artwork & proofs', crumb: 'Sales' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, fmt = MKS.fmt, icon = ui.icon, A = MKS.admin;
  var S = MKS.data.statuses;
  var status = ui.param('status') || 'needs';
  var TABS = [['needs', 'Needs action'], ['', 'All']].concat(Object.keys(S.artwork).map(function (k) { return [k, S.artwork[k].label]; }));

  el.innerHTML = '<div class="a-head"><p>Customer files are previews kept in this browser — in production they’ll be stored securely and linked to each order item.</p></div>' +
    '<div class="cat-tabs" role="toolbar" aria-label="Filter artwork" id="aw-tabs"></div><div id="aw-grid" aria-live="polite"></div>';

  function areaLabel(a) { return ui.artworkLabel(a); }

  function load() {
    MKS.api.artwork.list().then(function (all) {
      var counts = { needs: 0, '': all.length };
      all.forEach(function (a) { counts[a.status] = (counts[a.status] || 0) + 1; if (['in_review', 'changes_requested', 'awaiting_upload'].indexOf(a.status) > -1) counts.needs++; });
      ui.qs('#aw-tabs').innerHTML = TABS.map(function (t) { return '<button type="button" class="cat-tab" data-tab="' + t[0] + '" aria-pressed="' + (status === t[0]) + '" aria-current="' + (status === t[0]) + '">' + esc(t[1]) + ' (' + (counts[t[0]] || 0) + ')</button>'; }).join('');
      var list = all.filter(function (a) { return status === '' ? true : status === 'needs' ? ['in_review', 'changes_requested', 'awaiting_upload'].indexOf(a.status) > -1 : a.status === status; });
      ui.qs('#aw-grid').innerHTML = list.length ? '<div class="art-grid">' + list.map(function (a) {
        var latest = (a.proofs || []).slice(-1)[0];
        var img = latest ? latest.preview : a.preview;
        return '<article class="art-card"><div class="art-card__img">' + (img ? '<img src="' + esc(img) + '" alt="Artwork preview for ' + esc(a.orderNumber) + '">' : '<span class="muted">' + icon('file', 'icon--lg') + '<br>No preview</span>') + '</div>' +
          '<div class="art-card__body"><div class="row row--between"><strong>' + esc(a.orderNumber) + '</strong>' + ui.statusBadge('artwork', a.status) + '</div>' +
          '<span class="small">' + esc(a.itemName) + ' · ' + esc(areaLabel(a)) + '</span>' + (a.item ? '<span>' + ui.orderTypeBadge(a.item) + '</span>' : '') + '<span class="small muted">' + esc(a.customerName) + ' · ' + fmt.relative(a.updatedAt) + '</span>' +
          (a.customerNotes ? '<span class="small">“' + esc(a.customerNotes.slice(0, 80)) + (a.customerNotes.length > 80 ? '…' : '') + '”</span>' : '') +
          '<button type="button" class="btn btn--dark btn--sm mt-1" data-open="' + a.id + '">Review</button></div></article>';
      }).join('') + '</div>' : ui.emptyState({ icon: 'check-circle', title: 'Nothing here', text: status === 'needs' ? 'No artwork needs staff action right now.' : 'No artwork in this status.' });
    });
  }

  function openReview(id) {
    MKS.api.artwork.get(id).then(function (a) {
      var latest = (a.proofs || []).slice(-1)[0];
      var proofFile = null;
      var body = '<div class="compare"><figure><div class="proof-card__img">' + (a.preview ? '<img src="' + esc(a.preview) + '" alt="Customer file">' : icon('file', 'icon--lg')) + '</div><figcaption>Customer file: ' + esc(a.fileName || 'not uploaded') + (a.fileSize ? ' · ' + fmt.fileSize(a.fileSize) : '') + '</figcaption></figure>' +
        '<figure><div class="proof-card__img" id="rv-proof">' + (latest && latest.preview ? '<img src="' + esc(latest.preview) + '" alt="Latest proof">' : '<span class="muted small">No proof sent yet</span>') + '</div><figcaption>' + (latest ? 'Latest proof · ' + fmt.date(latest.at, true) : 'Proof') + '</figcaption></figure></div>' +
        '<dl class="dl mt-3"><dt>Order</dt><dd><a href="order.html?id=' + a.orderId + '">' + esc(a.orderNumber) + '</a></dd><dt>Item</dt><dd>' + esc(a.itemName) + (a.item ? ' — ' + esc(ui.lineSummary(a.item)) : '') + '</dd><dt>Artwork</dt><dd>' + esc(areaLabel(a)) + '</dd><dt>Customer</dt><dd>' + esc(a.customerName) + '</dd><dt>Status</dt><dd>' + ui.statusBadge('artwork', a.status) + '</dd></dl>' + (a.item ? '<details class="mt-2"><summary class="small"><strong>Line print specification</strong></summary>' + ui.specTable(a.item) + '</details>' : '') +
        (a.customerNotes ? '<div class="note mt-2"><div class="note__meta">Customer notes</div>' + esc(a.customerNotes) + '</div>' : '') +
        '<form id="proof-form" class="mt-3" novalidate><h3 class="h4">Send a proof</h3><div class="dropzone" style="padding:14px"><label for="pf-file"><strong>Upload proof image</strong></label><p class="help mb-0">A mockup or flattened preview for the customer.</p><input id="pf-file" type="file" accept="image/*"></div><div id="pf-preview"></div>' +
        '<div class="field mt-2"><label class="label" for="pf-note">Note for customer <span class="req">*</span></label><textarea class="textarea" id="pf-note" name="note" style="min-height:70px" placeholder="E.g. front print 11 in wide, centred 3 in below collar."></textarea></div>' + ui.uploadNotice + '</form>' +
        '<h3 class="h4 mt-3">History</h3>' + A.historyHtml(a.history, 'artwork');
      ui.modal({
        title: 'Review artwork — ' + a.orderNumber, size: 'lg', body: body,
        onOpen: function (m) {
          ui.qs('#pf-file', m.el).addEventListener('change', function (e) {
            if (!e.target.files[0]) return;
            ui.readArtwork(e.target.files[0]).then(function (f) { proofFile = f; ui.qs('#pf-preview', m.el).innerHTML = ui.fileItem(f); ui.qs('#rv-proof', m.el).innerHTML = f.preview ? '<img src="' + esc(f.preview) + '" alt="New proof">' : ''; })
              .catch(function (err) { ui.qs('#pf-preview', m.el).innerHTML = '<p class="error-msg">' + esc(err.message) + '</p>'; });
          });
        },
        footer: [
          { html: icon('refresh', 'icon--sm') + 'Request revision', className: 'btn--danger', onClick: function (m) {
            var note = ui.qs('#pf-note', m.el).value.trim();
            if (!note) { ui.showErrors(ui.qs('#proof-form', m.el), { note: 'Explain what the customer needs to change.' }, { summary: false }); return; }
            MKS.api.artwork.setStatus(a.id, 'changes_requested', note, 'Owner (demo)').then(function () { m.close(); ui.toast('Revision requested (demo — no email sent).', { type: 'success' }); shell.refreshCounts(); load(); });
          } },
          { html: icon('mail', 'icon--sm') + 'Send proof <span class="demo-tag">Demo</span>', className: 'btn--outline', onClick: function (m) {
            var note = ui.qs('#pf-note', m.el).value.trim();
            var errs = {};
            if (!note) errs.note = 'Add a short note for the customer.';
            if (!proofFile && !a.preview) errs.note = errs.note || 'Upload a proof image first.';
            if (Object.keys(errs).length) { ui.showErrors(ui.qs('#proof-form', m.el), errs, { summary: false }); return; }
            MKS.api.artwork.addProof(a.id, { preview: proofFile ? proofFile.preview : a.preview, fileName: proofFile ? proofFile.fileName : a.fileName, note: note, by: 'Owner (demo)' })
              .then(function () { m.close(); ui.toast('Proof sent — the customer can approve it in their account.', { type: 'success' }); shell.refreshCounts(); load(); });
          } },
          { html: icon('check', 'icon--sm') + 'Approve for print', className: 'btn--primary', onClick: function (m) {
            MKS.api.artwork.setStatus(a.id, 'approved', ui.qs('#pf-note', m.el).value.trim() || 'Approved by staff.', 'Owner (demo)').then(function () { m.close(); ui.toast('Artwork approved.', { type: 'success' }); shell.refreshCounts(); load(); });
          } }
        ]
      });
    }).catch(function () { ui.toast('Artwork not found.', { type: 'error' }); });
  }

  el.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tab]');
    if (t) { status = t.dataset.tab; load(); return; }
    var o = e.target.closest('[data-open]');
    if (o) openReview(o.dataset.open);
  });
  load();
  if (ui.param('id')) openReview(ui.param('id'));
});
