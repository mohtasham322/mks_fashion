/* Storefront layout: announcement bar, header, mobile nav drawer, search overlay, footer.
 * Pages contain <div id="site-header"></div> and <div id="site-footer"></div>; this file fills them.
 * Laravel: resources/views/layouts/app.blade.php + partials/header.blade.php, partials/footer.blade.php.
 */
(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, U = MKS.url, icon = ui.icon;

  var NAV = [
    { key: 'shop', label: 'Shop', href: 'shop.html', icon: 'grid' },
    { key: 'customize', label: 'Custom Printing', href: 'customize.html', icon: 'palette' },
    { key: 'bulk', label: 'Bulk Orders', href: 'bulk-order.html', icon: 'box' },
    { key: 'services', label: 'Services', href: 'services.html', icon: 'printer' },
    { key: 'about', label: 'About', href: 'about.html', icon: 'store' },
    { key: 'faq', label: 'FAQ', href: 'faq.html', icon: 'info' },
    { key: 'contact', label: 'Contact', href: 'contact.html', icon: 'message' }
  ];

  function current() { return document.body.getAttribute('data-page') || ''; }

  function headerHtml(content) {
    var page = current();
    var ann = content.announcement && content.announcement.enabled
      ? '<div class="announce">' + esc(content.announcement.text) + (content.announcement.link ? ' <a href="' + U(content.announcement.link) + '">' + esc(content.announcement.linkText || 'Learn more') + ' →</a>' : '') + '</div>' : '';
    var nav = NAV.map(function (n) {
      return '<li><a href="' + U(n.href) + '"' + (page === n.key ? ' aria-current="page"' : '') + '>' + esc(n.label) + '</a></li>';
    }).join('');
    return '<a class="skip-link" href="#main">Skip to content</a>' + ann +
      '<header class="site-header"><div class="container site-header__bar">' +
      '<a class="brand" href="' + U('index.html') + '" aria-label="MKS Fashion — home"><img src="' + U('assets/img/brand/mks-logo-light.png') + '" alt="MKS Fashion" width="253" height="240"></a>' +
      '<nav class="main-nav" aria-label="Main"><ul>' + nav + '</ul></nav>' +
      '<div class="header-actions">' +
      '<button type="button" class="icon-btn" data-open-search aria-label="Search products (press /)">' + icon('search') + '</button>' +
      '<a class="icon-btn" href="' + U('account.html') + '" aria-label="My account"' + (page === 'account' ? ' aria-current="page"' : '') + '>' + icon('user') + '</a>' +
      '<a class="icon-btn" href="' + U('cart.html') + '" aria-label="Cart">' + icon('cart') + '<span class="count-badge" data-cart-count aria-hidden="true"></span><span class="sr-only" data-cart-count-sr></span></a>' +
      '<a class="btn btn--primary btn--sm" href="' + U('customize.html') + '">Start designing</a>' +
      '<button type="button" class="icon-btn menu-toggle" data-open-menu aria-label="Open menu" aria-expanded="false" aria-controls="mobile-menu">' + icon('menu') + '</button>' +
      '</div></div></header>';
  }

  function drawerHtml(cats) {
    var page = current();
    return '<div class="drawer-backdrop" data-close-menu hidden></div>' +
      '<aside class="drawer" id="mobile-menu" aria-label="Menu" hidden><div class="drawer__head">' +
      '<img src="' + U('assets/img/brand/mks-logo-light.png') + '" alt="MKS Fashion" style="height:48px;width:auto">' +
      '<button type="button" class="icon-btn" data-close-menu aria-label="Close menu">' + icon('x') + '</button></div>' +
      '<div class="drawer__body mobile-nav"><ul>' +
      NAV.map(function (n) { return '<li><a href="' + U(n.href) + '"' + (page === n.key ? ' aria-current="page"' : '') + '>' + icon(n.icon) + esc(n.label) + '</a></li>'; }).join('') +
      '</ul><p class="mobile-nav__label">Shop by category</p><ul>' +
      cats.map(function (c) { return '<li><a href="' + U('category.html?slug=' + c.slug) + '">' + icon(c.icon || 'tag') + esc(c.name) + '</a></li>'; }).join('') +
      '</ul><p class="mobile-nav__label">Your account</p><ul>' +
      '<li><a href="' + U('account.html') + '">' + icon('user') + 'My account</a></li>' +
      '<li><a href="' + U('cart.html') + '">' + icon('cart') + 'Cart</a></li>' +
      '</ul></div><div class="drawer__foot"><a class="btn btn--primary btn--block" href="' + U('customize.html') + '">Start designing</a></div></aside>';
  }

  function contactLine(value, fallback, iconName, href) {
    if (value) return '<li>' + icon(iconName, 'icon--sm') + (href ? '<a href="' + href + '">' + esc(value) + '</a>' : '<span>' + esc(value) + '</span>') + '</li>';
    return '<li>' + icon(iconName, 'icon--sm') + '<span class="ph" title="Placeholder — add in Admin → Settings">' + esc(fallback) + '</span></li>';
  }

  function footerHtml(cats, settings) {
    var c = settings.contact || {};
    return '<footer class="site-footer"><div class="container"><div class="footer-top">' +
      '<div class="footer-brand"><img src="' + U('assets/img/brand/mks-logo-dark.png') + '" alt="MKS Fashion" width="253" height="240">' +
      '<p class="tagline">Your Design. Your Style. <span>We Print It.</span></p>' +
      '<p class="small">Custom T-shirt &amp; DTF printing, banners and award shields — single pieces and bulk orders.</p></div>' +
      '<div><h2>Shop</h2><ul>' + cats.map(function (x) { return '<li><a href="' + U('category.html?slug=' + x.slug) + '">' + esc(x.name) + '</a></li>'; }).join('') + '</ul></div>' +
      '<div><h2>Order</h2><ul><li><a href="' + U('customize.html') + '">Custom design builder</a></li><li><a href="' + U('bulk-order.html') + '">Bulk order / quote</a></li><li><a href="' + U('cart.html') + '">Cart</a></li><li><a href="' + U('account.html') + '">My account</a></li><li><a href="' + U('services.html') + '">Services</a></li></ul></div>' +
      '<div><h2>Help</h2><ul><li><a href="' + U('faq.html') + '">FAQ</a></li><li><a href="' + U('policy.html?doc=artwork') + '">Artwork guidelines</a></li><li><a href="' + U('policy.html?doc=shipping') + '">Delivery policy</a></li><li><a href="' + U('policy.html?doc=returns') + '">Returns &amp; reprints</a></li><li><a href="' + U('policy.html?doc=privacy') + '">Privacy policy</a></li><li><a href="' + U('policy.html?doc=terms') + '">Terms of service</a></li></ul></div>' +
      '<div><h2>Contact</h2><ul class="footer-contact">' +
      contactLine(c.phone, 'Phone — to be added', 'phone', c.phone ? 'tel:' + c.phone.replace(/\s/g, '') : null) +
      contactLine(c.whatsapp, 'WhatsApp — to be added', 'message') +
      contactLine(c.email, 'Email — to be added', 'mail', c.email ? 'mailto:' + c.email : null) +
      contactLine(c.address, 'Studio address — to be added', 'pin') +
      '<li>' + icon('external', 'icon--sm') + '<span>' + esc(settings.domain || 'mksfashion.com') + '</span></li>' +
      '</ul><p class="mt-2"><a class="btn btn--outline-light btn--sm" href="' + U('contact.html') + '">Send a message</a></p></div>' +
      '</div><div class="footer-bottom"><span>© ' + new Date().getFullYear() + ' MKS Fashion. Quality is our first priority.</span>' +
      '<span class="row" style="gap:10px">Prototype build — demo data is stored in this browser only. <button type="button" data-reset-demo>Reset demo data</button> <a href="' + U('admin/index.html') + '">Admin prototype →</a></span></div></div></footer>';
  }

  function searchHtml() {
    var chips = ['Custom T-shirt', 'DTF transfer', 'Hoodie', 'Polo', 'Banner', 'Shield', 'Never Give Up'];
    return '<div class="search-overlay" id="search-overlay" hidden role="dialog" aria-modal="true" aria-label="Search products">' +
      '<div class="search-panel"><form class="search-panel__form" role="search" action="' + U('shop.html') + '">' + icon('search') +
      '<label class="sr-only" for="site-search">Search products</label>' +
      '<input id="site-search" name="q" type="search" placeholder="Search T-shirts, DTF, banners, shields…" autocomplete="off" aria-controls="search-results" aria-autocomplete="list">' +
      '<button type="button" class="btn btn--ghost btn--icon btn--sm" data-close-search aria-label="Close search">' + icon('x') + '</button></form>' +
      '<div id="search-results" class="search-results" role="listbox" aria-label="Search suggestions"></div>' +
      '<div class="search-suggest" data-search-empty><p class="small muted mb-1">Popular searches</p><div class="chips">' +
      chips.map(function (c) { return '<a href="' + U('shop.html?q=' + encodeURIComponent(c)) + '"><span class="chip__box">' + esc(c) + '</span></a>'; }).join('') + '</div></div></div></div>';
  }

  function updateCartCount() {
    var n = MKS.api.cart.count();
    ui.qsa('[data-cart-count]').forEach(function (el) { el.textContent = n > 0 ? (n > 99 ? '99+' : n) : ''; el.dataset.count = n; });
    ui.qsa('[data-cart-count-sr]').forEach(function (el) { el.textContent = n + (n === 1 ? ' item' : ' items'); });
  }

  function bindMenu() {
    var drawer = document.getElementById('mobile-menu');
    var bd = document.querySelector('.drawer-backdrop');
    var toggle = document.querySelector('[data-open-menu]');
    function open() {
      drawer.hidden = false; bd.hidden = false;
      requestAnimationFrame(function () { drawer.classList.add('is-open'); bd.classList.add('is-open'); });
      toggle.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      drawer.querySelector('a, button').focus();
    }
    function close() {
      drawer.classList.remove('is-open'); bd.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      setTimeout(function () { drawer.hidden = true; bd.hidden = true; }, 250);
      toggle.focus();
    }
    toggle.addEventListener('click', open);
    ui.qsa('[data-close-menu]').forEach(function (b) { b.addEventListener('click', close); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer.classList.contains('is-open')) close(); });
  }

  function bindSearch() {
    var ov = document.getElementById('search-overlay');
    var input = document.getElementById('site-search');
    var results = document.getElementById('search-results');
    var empty = ov.querySelector('[data-search-empty]');
    var active = -1, lastFocus;
    function open() { lastFocus = document.activeElement; ov.hidden = false; document.body.style.overflow = 'hidden'; input.focus(); input.select(); }
    function close() { ov.hidden = true; document.body.style.overflow = ''; if (lastFocus) lastFocus.focus(); }
    ui.qsa('[data-open-search]').forEach(function (b) { b.addEventListener('click', open); });
    ov.querySelector('[data-close-search]').addEventListener('click', close);
    ov.addEventListener('click', function (e) { if (e.target === ov) close(); });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName) && ov.hidden) { e.preventDefault(); open(); }
      if (e.key === 'Escape' && !ov.hidden) close();
    });
    var run = ui.debounce(function () {
      var q = input.value.trim();
      active = -1;
      if (q.length < 2) { results.innerHTML = ''; empty.hidden = false; return; }
      empty.hidden = true;
      results.innerHTML = '<div class="loading-block" style="padding:20px"><span class="spinner"></span></div>';
      MKS.api.catalog.suggest(q).then(function (r) {
        if (input.value.trim() !== q) return;
        if (!r.products.length && !r.categories.length) {
          results.innerHTML = '<div class="search-suggest"><p class="mb-1"><strong>No matches for “' + esc(q) + '”.</strong></p><p class="small muted mb-0">Try “tee”, “DTF”, “banner” or browse the <a href="' + U('shop.html') + '">full catalogue</a>. For something special, <a href="' + U('bulk-order.html') + '">request a quote</a>.</p></div>';
          return;
        }
        results.innerHTML = r.categories.map(function (c) {
          return '<a class="search-result" role="option" href="' + U('category.html?slug=' + c.slug) + '"><span class="search-result__img" style="display:grid;place-items:center;color:var(--orange-700)">' + icon(c.icon || 'tag') + '</span><span><span class="search-result__name">' + esc(c.name) + '</span><br><span class="small muted">Category</span></span></a>';
        }).join('') + r.products.map(function (p) {
          return '<a class="search-result" role="option" href="' + U('product.html?slug=' + p.slug) + '"><span class="search-result__img">' + MKS.mockup.render(MKS.mockup.forProduct(p)) + '</span><span><span class="search-result__name">' + esc(p.name) + '</span><br><span class="small muted">' + esc(p.category ? p.category.name : '') + ' · from ' + MKS.fmt.money(p.from.amount) + '</span></span></a>';
        }).join('') + '<a class="search-result" role="option" href="' + U('shop.html?q=' + encodeURIComponent(q)) + '"><span class="search-result__img" style="display:grid;place-items:center">' + icon('search') + '</span><span class="search-result__name">See all results for “' + esc(q) + '”</span></a>';
      });
    }, 180);
    input.addEventListener('input', run);
    input.addEventListener('keydown', function (e) {
      var items = ui.qsa('.search-result', results);
      if (!items.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        active = (active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items.forEach(function (x, i) { x.classList.toggle('is-active', i === active); x.setAttribute('aria-selected', i === active); });
        items[active].scrollIntoView({ block: 'nearest' });
      }
      if (e.key === 'Enter' && active > -1) { e.preventDefault(); location.href = items[active].href; }
    });
  }

  function bindReset() {
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-reset-demo]');
      if (!b) return;
      ui.confirm({ title: 'Reset demo data?', message: 'This clears your cart, saved designs, quotes and any admin changes made in this browser, and restores the original sample data.', confirmLabel: 'Reset demo data', danger: true })
        .then(function (ok) {
          if (!ok) return;
          MKS.api.demo.reset().then(function () { ui.toast('Demo data reset.', { type: 'success' }); setTimeout(function () { location.reload(); }, 600); });
        });
    });
  }

  MKS.layout = {
    render: function () {
      var content = MKS.api.content.getSync();
      var settings = MKS.api.settings.getSync();
      var cats = MKS.api.catalog.categoriesSync().filter(function (c) { return c.status === 'active'; });
      var h = document.getElementById('site-header');
      if (h) h.outerHTML = headerHtml(content) + drawerHtml(cats) + searchHtml();
      var f = document.getElementById('site-footer');
      if (f) f.outerHTML = footerHtml(cats, settings);
      if (document.querySelector('[data-open-menu]')) { bindMenu(); bindSearch(); }
      bindReset();
      updateCartCount();
      document.addEventListener('mks:cart', updateCartCount);
      window.addEventListener('storage', function (e) { if (e.key && e.key.indexOf(MKS.config.storagePrefix) === 0) updateCartCount(); });
      if (!MKS.api.demo.persistent) {
        ui.toast('Your browser is blocking local storage — demo changes will be lost when you leave the page.', { timeout: 8000 });
      }
    },
    updateCartCount: updateCartCount
  };

  /** Page bootstrap: MKS.page(function () { ... }) */
  MKS.page = function (fn) {
    function go() {
      ui.injectIcons();
      MKS.layout.render();
      try { if (fn) fn(); }
      catch (err) {
        console.error(err);
        var main = document.getElementById('main');
        if (main) main.insertAdjacentHTML('afterbegin', '<div class="container mt-3">' + ui.errorState(err.message) + '</div>');
      }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
  };
})();
