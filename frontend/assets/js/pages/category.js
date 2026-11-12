/* Category page: intro, filtered products, related categories. URL: category.html?slug=custom-t-shirts */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc;
  var slug = ui.param('slug');

  MKS.api.catalog.category(slug).then(function (cat) {
    document.title = cat.name + ' | MKS Fashion';
    ui.qsa('[data-cat-name]').forEach(function (el) { el.textContent = cat.name; });
    ui.qs('[data-cat-intro]').textContent = cat.intro || cat.summary;
    ui.qs('[data-cat-art]').innerHTML = MKS.mockup.render({ kind: cat.mockup.kind, color: cat.mockup.color, graphic: cat.mockup.graphic, label: cat.name });
    ui.qs('[data-cat-ctas]').innerHTML = cat.purchaseType === 'custom'
      ? '<a class="btn btn--primary" href="' + MKS.url('customize.html') + '">Start a custom design</a><a class="btn btn--outline-light" href="' + MKS.url('bulk-order.html') + '">Request a bulk quote</a>'
      : '<a class="btn btn--primary" href="#catalog-root">Browse designs</a><a class="btn btn--outline-light" href="' + MKS.url('customize.html') + '">Or print your own</a>';

    MKS.catalogView.mount({ root: ui.qs('#catalog-root'), fixedCategory: cat.slug });

    MKS.api.catalog.categories().then(function (all) {
      var others = all.filter(function (c) { return c.id !== cat.id; })
        .sort(function (a, b) { return (b.purchaseType === cat.purchaseType) - (a.purchaseType === cat.purchaseType); }).slice(0, 6);
      ui.qs('#related-cats').innerHTML = others.map(function (c) {
        return '<a class="category-tile" href="' + MKS.url('category.html?slug=' + c.slug) + '"><span class="category-tile__img">' +
          MKS.mockup.render({ kind: c.mockup.kind, color: c.mockup.color, graphic: c.mockup.graphic, label: c.name }) + '</span>' +
          '<span><strong>' + esc(c.name) + '</strong><span>' + esc(c.summary) + '</span><br><span class="small">' + MKS.fmt.plural(c.productCount, 'product') + '</span></span></a>';
      }).join('');
    });
  }).catch(function () {
    document.title = 'Category not found | MKS Fashion';
    ui.qs('#cat-hero').outerHTML = '';
    ui.qs('#catalog-root').innerHTML = '<div class="section">' + ui.emptyState({
      icon: 'search', title: 'We couldn’t find that category',
      text: 'It may have been renamed or removed. Browse all products instead.',
      actions: '<a class="btn btn--dark" href="' + MKS.url('shop.html') + '">Shop all products</a>'
    }) + '</div>';
    MKS.api.catalog.categories().then(function (all) {
      ui.qs('#related-cats').innerHTML = all.map(function (c) { return '<a class="category-tile" href="' + MKS.url('category.html?slug=' + c.slug) + '"><span><strong>' + esc(c.name) + '</strong><span>' + esc(c.summary) + '</span></span></a>'; }).join('');
    });
  });
});
