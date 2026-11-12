/* Admin homepage content: announcement bar, hero, featured products, testimonials, FAQs. */
MKS.admin.page({ key: 'content', title: 'Homepage content', crumb: 'Marketing' }, function (el, shell) {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, icon = ui.icon;
  var c, products, dirty = false;
  var PHOTOS = ['studio-rack-tees.jpg', 'dtf-heat-press.jpg', 'dtf-printer-studio.jpg', 'ready-design-tees.jpg'];
  shell.setActions('<a class="btn btn--ghost btn--sm" href="../index.html" target="_blank" rel="noopener">' + icon('external', 'icon--sm') + 'Preview homepage</a><button type="button" class="btn btn--primary btn--sm" data-save>' + icon('save', 'icon--sm') + 'Publish changes</button>');

  function field(id, label, path, val, opts) {
    opts = opts || {};
    var input = opts.textarea ? '<textarea class="textarea" id="' + id + '" data-path="' + path + '" style="min-height:80px"' + (opts.max ? ' maxlength="' + opts.max + '"' : '') + '>' + esc(val) + '</textarea>'
      : '<input class="input" id="' + id + '" data-path="' + path + '" value="' + esc(val) + '"' + (opts.max ? ' maxlength="' + opts.max + '"' : '') + '>';
    return '<div class="field"><label class="label" for="' + id + '">' + label + '</label>' + input + (opts.help ? '<p class="help">' + opts.help + '</p>' : '') + '</div>';
  }
  function render() {
    var h = c.hero;
    var featured = c.featuredProductIds.map(function (id) { return products.filter(function (p) { return p.id === id; })[0]; }).filter(Boolean);
    el.innerHTML = '<div class="a-head"><p>Changes are saved to this browser and shown on the storefront homepage right away.</p></div><div class="detail"><div>' +
      '<section class="panel"><div class="panel__head"><h2>Announcement bar</h2><label class="check"><input type="checkbox" data-path="announcement.enabled"' + (c.announcement.enabled ? ' checked' : '') + '><span>Show</span></label></div><div class="panel__body">' +
      field('an-text', 'Message', 'announcement.text', c.announcement.text, { max: 140 }) + '<div class="field-row">' + field('an-lt', 'Link text', 'announcement.linkText', c.announcement.linkText) + field('an-l', 'Link URL', 'announcement.link', c.announcement.link, { help: 'Relative to the site root, e.g. customize.html' }) + '</div></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Hero</h2></div><div class="panel__body">' + field('h-eb', 'Eyebrow', 'hero.eyebrow', h.eyebrow) +
      '<div class="field-row field-row--3">' + field('h-1', 'Headline line 1', 'hero.line1', h.line1) + field('h-2', 'Line 2', 'hero.line2', h.line2) + field('h-3', 'Accent line (orange)', 'hero.accent', h.accent) + '</div>' +
      field('h-lead', 'Intro text', 'hero.lead', h.lead, { textarea: true, max: 220 }) +
      '<div class="field-row">' + field('h-pl', 'Primary button', 'hero.primaryLabel', h.primaryLabel) + field('h-pk', 'Primary link', 'hero.primaryLink', h.primaryLink) + '</div>' +
      '<div class="field-row">' + field('h-sl', 'Secondary button', 'hero.secondaryLabel', h.secondaryLabel) + field('h-sk', 'Secondary link', 'hero.secondaryLink', h.secondaryLink) + '</div>' +
      '<fieldset class="mt-2"><legend class="label mb-1">Hero image</legend><div class="options">' + PHOTOS.map(function (ph) { return '<label class="option"><input type="radio" name="hero-img" value="' + ph + '"' + (h.image === ph ? ' checked' : '') + '><span class="option__box" style="flex-direction:column"><img src="../assets/img/photos/' + ph + '" alt="" style="border-radius:8px;aspect-ratio:16/9;object-fit:cover;width:100%"><span class="small">' + ph + '</span></span></label>'; }).join('') + '</div></fieldset></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Featured products</h2><span class="small muted">' + featured.length + ' of 8</span></div><div class="panel__body"><ol class="stack-sm" style="padding-left:20px">' + featured.map(function (p, i) {
        return '<li><div class="row row--between"><span>' + esc(p.name) + '</span><span class="row" style="gap:2px"><button type="button" class="btn btn--ghost btn--icon btn--sm" data-fmove="' + i + '" data-dir="-1" aria-label="Move ' + esc(p.name) + ' up"' + (i === 0 ? ' disabled' : '') + '>' + icon('arrow-up') + '</button><button type="button" class="btn btn--ghost btn--icon btn--sm" data-fmove="' + i + '" data-dir="1" aria-label="Move ' + esc(p.name) + ' down"' + (i === featured.length - 1 ? ' disabled' : '') + '>' + icon('arrow-down') + '</button><button type="button" class="btn btn--ghost btn--icon btn--sm" data-fdel="' + i + '" aria-label="Remove ' + esc(p.name) + '">' + icon('x') + '</button></span></div></li>';
      }).join('') + '</ol>' +
      (featured.length < 8 ? '<div class="input-group mt-2"><label class="sr-only" for="f-add">Add featured product</label><select class="select select--sm" id="f-add"><option value="">Add a product…</option>' + products.filter(function (p) { return c.featuredProductIds.indexOf(p.id) === -1 && p.status === 'active'; }).map(function (p) { return '<option value="' + p.id + '">' + esc(p.name) + '</option>'; }).join('') + '</select></div>' : '') + '</div></section>' +
      '<section class="panel"><div class="panel__head"><h2>Testimonials</h2><span class="badge badge--placeholder">Replace with real reviews</span></div><div class="panel__body">' + c.testimonials.map(function (t, i) {
        return '<div class="card card--flat mt-2"><div class="row row--between"><strong>Testimonial ' + (i + 1) + '</strong><button type="button" class="btn btn--ghost btn--sm" data-tdel="' + i + '">' + icon('trash', 'icon--sm') + 'Remove</button></div><div class="field-row">' + field('t-n-' + i, 'Name', 'testimonials.' + i + '.name', t.name) + field('t-r-' + i, 'Role', 'testimonials.' + i + '.role', t.role) + '</div>' + field('t-t-' + i, 'Quote', 'testimonials.' + i + '.text', t.text, { textarea: true, max: 300 }) + '</div>';
      }).join('') + '<button type="button" class="btn btn--outline btn--sm mt-2" data-tadd>' + icon('plus', 'icon--sm') + 'Add testimonial</button></div></section>' +
      '<section class="panel"><div class="panel__head"><h2>FAQs</h2></div><div class="panel__body">' + c.faqs.map(function (f, i) {
        return '<div class="card card--flat mt-2"><div class="row row--between"><label class="check"><input type="checkbox" data-path="faqs.' + i + '.home"' + (f.home ? ' checked' : '') + '><span>Show on homepage</span></label><button type="button" class="btn btn--ghost btn--sm" data-qdel="' + i + '">' + icon('trash', 'icon--sm') + 'Remove</button></div><div class="field-row">' + field('q-q-' + i, 'Question', 'faqs.' + i + '.q', f.q) + field('q-c-' + i, 'Topic', 'faqs.' + i + '.category', f.category) + '</div>' + field('q-a-' + i, 'Answer', 'faqs.' + i + '.a', f.a, { textarea: true }) + '</div>';
      }).join('') + '<button type="button" class="btn btn--outline btn--sm mt-2" data-qadd>' + icon('plus', 'icon--sm') + 'Add FAQ</button></div></section>' +
      '</div><aside><section class="panel" style="position:sticky;top:80px"><div class="panel__head"><h2>Hero preview</h2></div><div class="panel__body" style="background:var(--teal-900);border-radius:0 0 var(--radius) var(--radius)"><p class="eyebrow" style="color:var(--orange)">' + esc(h.eyebrow) + '</p><p style="font-family:var(--font-head);font-weight:800;font-size:1.6rem;line-height:1.05;text-transform:uppercase;color:#fff;margin:0 0 8px">' + esc(h.line1) + ' ' + esc(h.line2) + '<br><span style="color:var(--orange)">' + esc(h.accent) + '</span></p><p class="small" style="color:var(--cream-200)">' + esc(h.lead) + '</p><img src="../assets/img/photos/' + esc(h.image) + '" alt="" style="border-radius:10px"><p class="small mt-1 mb-0" id="dirty" style="color:var(--cream)">' + (dirty ? 'Unpublished changes' : 'Published') + '</p></div></section></aside></div>';
  }
  function setPath(path, value) { var parts = path.split('.'), o = c; for (var i = 0; i < parts.length - 1; i++) o = o[parts[i]]; o[parts[parts.length - 1]] = value; }
  function mark() { dirty = true; var d = ui.qs('#dirty'); if (d) d.textContent = 'Unpublished changes'; }
  el.addEventListener('input', function (e) { if (e.target.dataset.path && e.target.type !== 'checkbox') { setPath(e.target.dataset.path, e.target.value); mark(); } });
  el.addEventListener('change', function (e) {
    var t = e.target;
    if (t.dataset.path && t.type === 'checkbox') { setPath(t.dataset.path, t.checked); mark(); }
    if (t.name === 'hero-img') { c.hero.image = t.value; mark(); render(); }
    if (t.id === 'f-add' && t.value) { c.featuredProductIds.push(t.value); mark(); render(); }
    if (t.dataset.path && /^hero\./.test(t.dataset.path)) render();
  });
  el.addEventListener('click', function (e) {
    var t;
    if ((t = e.target.closest('[data-fmove]'))) { var i = Number(t.dataset.fmove), j = i + Number(t.dataset.dir), a = c.featuredProductIds; var x = a[i]; a[i] = a[j]; a[j] = x; mark(); render(); }
    if ((t = e.target.closest('[data-fdel]'))) { c.featuredProductIds.splice(Number(t.dataset.fdel), 1); mark(); render(); }
    if ((t = e.target.closest('[data-tdel]'))) { c.testimonials.splice(Number(t.dataset.tdel), 1); mark(); render(); }
    if (e.target.closest('[data-tadd]')) { c.testimonials.push({ id: MKS.uid('t'), name: 'Customer name', role: 'Role', text: '', rating: 5 }); mark(); render(); }
    if ((t = e.target.closest('[data-qdel]'))) { c.faqs.splice(Number(t.dataset.qdel), 1); mark(); render(); }
    if (e.target.closest('[data-qadd]')) { c.faqs.push({ id: MKS.uid('f'), category: 'Ordering', home: false, q: 'New question', a: '' }); mark(); render(); }
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-save]')) return;
    var bad = c.faqs.filter(function (f) { return !f.q.trim() || !f.a.trim(); }).length + c.testimonials.filter(function (t) { return !t.text.trim(); }).length;
    if (!c.hero.line1.trim() || !c.hero.accent.trim()) { ui.toast('The hero headline can’t be empty.', { type: 'error' }); return; }
    if (bad) { ui.toast('Fill in or remove empty FAQs/testimonials before publishing.', { type: 'error' }); return; }
    MKS.api.content.save(c).then(function () { dirty = false; ui.toast('Homepage content published (this browser).', { type: 'success', action: { label: 'View', href: '../index.html' } }); render(); });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  Promise.all([MKS.api.content.get(), MKS.api.catalog.adminProducts()]).then(function (r) { c = r[0]; products = r[1]; render(); });
});
