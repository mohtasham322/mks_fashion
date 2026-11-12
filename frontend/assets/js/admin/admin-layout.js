/* Admin shell: sidebar navigation, top bar, prototype banner, demo sign-in guard.
 * Pages call: MKS.admin.page({ key, title, crumb }, function (content, shell) { ... })
 * Laravel: resources/views/layouts/admin.blade.php + `auth` + role middleware (real security).
 */
(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, icon = ui.icon, U = MKS.url;

  var NAV = [
    { group: null, items: [['dashboard', 'Dashboard', 'index.html', 'chart']] },
    { group: 'Sales', items: [['orders', 'Orders', 'orders.html', 'box', 'orders'], ['production', 'Production jobs', 'production.html', 'printer'], ['quotes', 'Quote requests', 'quotes.html', 'clipboard', 'quotes'], ['artwork', 'Artwork & proofs', 'artwork.html', 'image', 'artwork'], ['customers', 'Customers', 'customers.html', 'users']] },
    { group: 'Catalogue', items: [['products', 'Products', 'products.html', 'shirt'], ['categories', 'Categories', 'categories.html', 'grid'], ['inventory', 'Inventory', 'inventory.html', 'layers'], ['pricing', 'Pricing rules', 'pricing.html', 'tag'], ['print-services', 'Print services', 'print-services.html', 'ruler']] },
    { group: 'Marketing', items: [['discounts', 'Discounts', 'discounts.html', 'percent'], ['content', 'Homepage content', 'content.html', 'home']] },
    { group: 'Store', items: [['settings', 'Settings & staff', 'settings.html', 'settings']] }
  ];

  function shell(opts) {
    var counts = MKS.api.admin.counts();
    var user = MKS.api.admin.user() || 'demo@mksfashion.com';
    var nav = NAV.map(function (g) {
      return (g.group ? '<p class="admin-nav__label">' + g.group + '</p>' : '') + '<ul>' + g.items.map(function (i) {
        var c = i[4] ? counts[i[4]] : 0;
        return '<li><a href="' + U('admin/' + i[2]) + '"' + (opts.key === i[0] ? ' aria-current="page"' : '') + '>' + icon(i[3]) + '<span>' + i[1] + '</span>' + (c ? '<span class="count" aria-label="' + c + ' need attention">' + c + '</span>' : '') + '</a></li>';
      }).join('') + '</ul>';
    }).join('');
    return '<a class="skip-link" href="#admin-content">Skip to content</a><div class="admin-shell">' +
      '<div class="drawer-backdrop" data-close-side hidden></div>' +
      '<aside class="admin-side" id="admin-side" aria-label="Admin navigation"><a class="admin-side__brand" href="' + U('admin/index.html') + '"><img src="' + U('assets/img/brand/mks-logo-dark.png') + '" alt="MKS Fashion"><span>Admin<br>prototype</span></a>' +
      '<nav class="admin-nav">' + nav + '</nav>' +
      '<div class="admin-side__foot"><a href="' + U('index.html') + '">' + icon('external', 'icon--sm') + ' View storefront</a></div></aside>' +
      '<div class="admin-main"><div class="admin-banner" role="note">' + icon('info') + '<strong>Admin prototype.</strong> Sample data, no real authentication. Changes are saved in this browser only; actions marked <span class="demo-tag">Demo</span> don’t send emails or take payments.</div>' +
      '<header class="admin-top"><button type="button" class="icon-btn admin-menu-btn" data-open-side aria-label="Open navigation" aria-expanded="false" aria-controls="admin-side">' + icon('menu') + '</button>' +
      '<div><div class="crumb">' + esc(opts.crumb || 'Admin') + '</div><h1 id="admin-title">' + esc(opts.title) + '</h1></div>' +
      '<div class="admin-top__actions"><div id="admin-actions" class="row" style="gap:8px"></div>' +
      '<div class="admin-user"><span class="avatar avatar--sm">' + esc(user.slice(0, 2).toUpperCase()) + '</span><span class="admin-user__name"><strong class="small">' + esc(user) + '</strong><br><span class="xsmall muted">Owner (demo)</span></span>' +
      '<button type="button" class="btn btn--ghost btn--sm btn--icon" data-admin-signout aria-label="Sign out">' + icon('logout') + '</button></div></div></header>' +
      '<main class="admin-content" id="admin-content" tabindex="-1"></main></div></div>';
  }

  function bind() {
    var side = ui.qs('#admin-side'), bd = ui.qs('[data-close-side]'), btn = ui.qs('[data-open-side]');
    function open(o) {
      side.classList.toggle('is-open', o); bd.hidden = !o; bd.classList.toggle('is-open', o);
      btn.setAttribute('aria-expanded', o);
      if (o) side.querySelector('a').focus(); else btn.focus();
    }
    btn.addEventListener('click', function () { open(true); });
    bd.addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && side.classList.contains('is-open')) open(false); });
    ui.qs('[data-admin-signout]').addEventListener('click', function () {
      MKS.api.admin.signOut().then(function () { location.href = U('admin/login.html'); });
    });
  }

  MKS.admin = {
    page: function (opts, fn) {
      function go() {
        ui.injectIcons();
        if (!MKS.api.admin.user()) {
          location.replace(U('admin/login.html?next=' + encodeURIComponent(location.pathname.split('/').pop() + location.search + location.hash)));
          return;
        }
        document.title = opts.title + ' | MKS Admin (prototype)';
        document.getElementById('admin-app').innerHTML = shell(opts);
        bind();
        var content = ui.qs('#admin-content');
        var api = {
          setActions: function (html) { ui.qs('#admin-actions').innerHTML = html; },
          setTitle: function (t) { ui.qs('#admin-title').textContent = t; document.title = t + ' | MKS Admin (prototype)'; },
          refreshCounts: function () {
            var c = MKS.api.admin.counts();
            ui.qsa('.admin-nav a').forEach(function (a) {
              var key = { 'orders.html': 'orders', 'quotes.html': 'quotes', 'artwork.html': 'artwork' }[a.getAttribute('href').split('/').pop()];
              if (!key) return;
              var el = a.querySelector('.count');
              if (c[key]) { if (!el) { el = document.createElement('span'); el.className = 'count'; a.appendChild(el); } el.textContent = c[key]; }
              else if (el) el.remove();
            });
          }
        };
        content.innerHTML = ui.loading();
        try { fn(content, api); } catch (err) { console.error(err); content.innerHTML = ui.errorState(err.message); }
      }
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
    },

    /* Shared helpers */
    money: function (n) { return MKS.fmt.money(n); },
    statusSelect: function (dict, current, attrs) {
      var d = MKS.data.statuses[dict];
      return '<select class="select select--sm" ' + (attrs || '') + '>' + Object.keys(d).filter(function (k) { return typeof d[k] === 'object' && d[k].label; }).map(function (k) {
        return '<option value="' + k + '"' + (k === current ? ' selected' : '') + '>' + esc(d[k].label) + '</option>';
      }).join('') + '</select>';
    },
    /** "12 garments · 210 transfers · 2.5 linear m" — production quantities kept apart */
    productionText: function (s) {
      if (!s) return '—';
      var parts = [];
      if (s.garmentPcs) parts.push('<span class="nowrap">' + icon('shirt', 'icon--sm') + ' ' + MKS.fmt.number(s.garmentPcs) + ' garments</span>');
      if (s.otherCustomPcs) parts.push('<span class="nowrap">' + icon('palette', 'icon--sm') + ' ' + MKS.fmt.number(s.otherCustomPcs) + ' printed items</span>');
      if (s.transferPcs) parts.push('<span class="nowrap">' + icon('layers', 'icon--sm') + ' ' + MKS.fmt.number(s.transferPcs) + ' transfers</span>');
      if (s.meters) parts.push('<span class="nowrap">' + icon('ruler', 'icon--sm') + ' ' + MKS.printPricing.lengthText(s.meters) + '</span>');
      if (s.readyPcs) parts.push('<span class="nowrap">' + icon('tag', 'icon--sm') + ' ' + MKS.fmt.number(s.readyPcs) + ' ready-made</span>');
      if (s.quotedJobs) parts.push('<span class="nowrap">' + icon('clipboard', 'icon--sm') + ' ' + MKS.fmt.plural(s.quotedJobs, 'quoted job') + '</span>');
      return '<span class="small" style="display:grid;gap:2px">' + (parts.join('') || '—') + '</span>';
    },
    thumb: function (m) {
      if (!m) return '<span class="thumb"></span>';
      return '<span class="thumb">' + MKS.mockup.render({ kind: m.kind || 'tee', color: m.color || 'white', graphic: m.art ? null : m.graphic, art: m.art, label: '' }) + '</span>';
    },
    notesHtml: function (notes) {
      if (!notes || !notes.length) return '<p class="small muted mb-0">No internal notes yet.</p>';
      return notes.slice().reverse().map(function (n) { return '<div class="note"><div class="note__meta">' + esc(n.by) + ' · ' + MKS.fmt.date(n.at, true) + '</div>' + esc(n.text) + '</div>'; }).join('');
    },
    historyHtml: function (hist, dict) {
      return '<ol class="timeline">' + (hist || []).slice().reverse().map(function (h, i) {
        var d = MKS.data.statuses[dict][h.status];
        return '<li class="' + (i === 0 ? 'is-current' : 'is-done') + '"><strong>' + esc(d ? d.label : h.status) + '</strong><time datetime="' + h.at + '">' + MKS.fmt.date(h.at, true) + '</time> <span class="muted small">· ' + esc(h.by || '') + '</span>' + (h.note ? '<br><span class="small">' + esc(h.note) + '</span>' : '') + '</li>';
      }).join('') + '</ol>';
    }
  };
})();
