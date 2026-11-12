/* Shared catalog listing (shop.html + category.html): search, sort, filters, active chips,
 * URL sync and "load more". Laravel: ShopController@index / CategoryController@show render
 * the first page server-side; this script can progressively enhance via GET /api/products.
 */
(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc, icon = ui.icon;

  var SORTS = [['featured', 'Featured'], ['newest', 'Newest'], ['price-asc', 'Price: low to high'], ['price-desc', 'Price: high to low'], ['name', 'Name A–Z']];
  var AVAIL = ['in_stock', 'low_stock', 'made_to_order', 'out_of_stock'];

  function readState(fixedCategory) {
    var p = new URLSearchParams(location.search);
    var list = function (k) { var v = p.get(k); return v ? v.split(',').filter(Boolean) : []; };
    return {
      q: p.get('q') || '', category: fixedCategory ? [fixedCategory] : list('category'), type: p.get('type') || '',
      availability: list('availability'), colors: list('colors'), sizes: list('sizes'),
      min: p.get('min') || '', max: p.get('max') || '', sort: p.get('sort') || 'featured', page: parseInt(p.get('page'), 10) || 1
    };
  }
  function writeState(s, fixedCategory) {
    var p = new URLSearchParams();
    if (fixedCategory) p.set('slug', fixedCategory);
    if (s.q) p.set('q', s.q);
    if (!fixedCategory && s.category.length) p.set('category', s.category.join(','));
    ['type', 'min', 'max'].forEach(function (k) { if (s[k]) p.set(k, s[k]); });
    ['availability', 'colors', 'sizes'].forEach(function (k) { if (s[k].length) p.set(k, s[k].join(',')); });
    if (s.sort !== 'featured') p.set('sort', s.sort);
    if (s.page > 1) p.set('page', s.page);
    var qs = p.toString();
    history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
  }

  function mount(opts) {
    var root = opts.root;
    var fixed = opts.fixedCategory || null;
    var state = readState(fixed);
    var cats = MKS.api.catalog.categoriesSync().filter(function (c) { return c.status === 'active'; });
    var loadingMore = false;

    root.innerHTML =
      '<div class="catalog">' +
      '<div class="drawer-backdrop" data-close-filters hidden></div>' +
      '<aside class="filters" id="filters" aria-label="Filters"><div class="filters__head"><h2 class="h4 mb-0">Filters</h2><button type="button" class="icon-btn" data-close-filters aria-label="Close filters">' + icon('x') + '</button></div><form id="filter-form" novalidate></form>' +
      '<div class="filters__foot"><button type="button" class="btn btn--dark btn--block" data-close-filters>Show results</button></div></aside>' +
      '<div class="catalog__main">' +
      (fixed ? '' : '<nav class="cat-tabs" aria-label="Categories"><a class="cat-tab" href="' + MKS.url('shop.html') + '"' + (!state.category.length ? ' aria-current="true"' : '') + '>All products</a>' +
        cats.map(function (c) { return '<a class="cat-tab" href="' + MKS.url('category.html?slug=' + c.slug) + '">' + esc(c.name) + '</a>'; }).join('') + '</nav>') +
      '<div class="catalog-toolbar"><form class="search-inline input-addon" role="search" id="catalog-search">' + icon('search') +
      '<label class="sr-only" for="catalog-q">Search products</label><input class="input" id="catalog-q" type="search" name="q" placeholder="Search products…" value="' + esc(state.q) + '"></form>' +
      '<div class="catalog-toolbar__right"><button type="button" class="btn btn--outline btn--sm filter-btn" data-open-filters aria-controls="filters" aria-expanded="false">' + icon('sliders', 'icon--sm') + 'Filters <span class="badge badge--dark" data-filter-count hidden></span></button>' +
      '<label class="sr-only" for="catalog-sort">Sort by</label><select class="select select--sm" id="catalog-sort" style="width:auto">' +
      SORTS.map(function (s) { return '<option value="' + s[0] + '"' + (state.sort === s[0] ? ' selected' : '') + '>' + s[1] + '</option>'; }).join('') + '</select></div></div>' +
      '<div class="row row--between mb-2"><p class="result-count mb-0" id="result-count" role="status" aria-live="polite"></p></div>' +
      '<div class="active-filters" id="active-filters"></div>' +
      '<div class="product-grid" id="product-grid" aria-busy="true"></div>' +
      '<div class="load-more" id="load-more"></div>' +
      '</div></div>';

    var form = ui.qs('#filter-form', root), grid = ui.qs('#product-grid', root);

    function filterForm(facets) {
      var colorFacet = Object.keys(facets.colors), sizeFacet = Object.keys(facets.sizes);
      var sizeOrder = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '2-3Y', '4-5Y', '6-7Y', '8-9Y', '10-11Y', '12-13Y'];
      sizeFacet.sort(function (a, b) { return sizeOrder.indexOf(a) - sizeOrder.indexOf(b); });
      var html = '';
      if (!fixed) {
        html += '<fieldset class="filter-group"><legend><h3>Category</h3></legend>' + cats.map(function (c) {
          return '<label class="check"><input type="checkbox" name="category" value="' + c.slug + '"' + (state.category.indexOf(c.slug) > -1 ? ' checked' : '') + '><span>' + esc(c.name) + '</span><span class="count">' + (facets.categories[c.slug] || 0) + '</span></label>';
        }).join('') + '</fieldset>';
      }
      html += '<fieldset class="filter-group"><legend><h3>Order type</h3></legend>' +
        [['', 'All products'], ['custom', 'Custom print (' + facets.types.custom + ')'], ['standard', 'Ready to buy (' + facets.types.standard + ')']].map(function (t) {
          return '<label class="check"><input type="radio" name="type" value="' + t[0] + '"' + (state.type === t[0] ? ' checked' : '') + '><span>' + t[1] + '</span></label>';
        }).join('') + '</fieldset>';
      html += '<fieldset class="filter-group"><legend><h3>Availability</h3></legend>' + AVAIL.filter(function (a) { return facets.availability[a] || state.availability.indexOf(a) > -1; }).map(function (a) {
        return '<label class="check"><input type="checkbox" name="availability" value="' + a + '"' + (state.availability.indexOf(a) > -1 ? ' checked' : '') + '><span>' + esc(MKS.data.statuses.stock[a].label) + '</span><span class="count">' + (facets.availability[a] || 0) + '</span></label>';
      }).join('') + '</fieldset>';
      html += '<fieldset class="filter-group"><legend><h3>Starting price (' + esc(MKS.fmt.currencySymbol()) + ')</h3></legend><div class="field-row" style="grid-template-columns:1fr 1fr;gap:8px">' +
        '<div class="field"><label class="label small" for="f-min">Min</label><input class="input input--sm" id="f-min" type="number" min="0" inputmode="numeric" name="min" value="' + esc(state.min) + '"></div>' +
        '<div class="field"><label class="label small" for="f-max">Max</label><input class="input input--sm" id="f-max" type="number" min="0" inputmode="numeric" name="max" value="' + esc(state.max) + '"></div></div>' +
        '<p class="help mt-1">Placeholder prices. Banner prices are per sq ft.</p></fieldset>';
      if (colorFacet.length) {
        html += '<fieldset class="filter-group"><legend><h3>Colour</h3></legend><div class="swatches">' + colorFacet.map(function (c) {
          var col = MKS.data.colors[c] || { name: c, hex: '#ccc' };
          return '<label class="swatch swatch--sm" title="' + esc(col.name) + '"><input type="checkbox" name="colors" value="' + c + '"' + (state.colors.indexOf(c) > -1 ? ' checked' : '') + ' aria-label="' + esc(col.name) + '"><span class="swatch__chip" style="background:' + col.hex + '"></span></label>';
        }).join('') + '</div></fieldset>';
      }
      if (sizeFacet.length) {
        html += '<fieldset class="filter-group"><legend><h3>Size</h3></legend><div class="chips">' + sizeFacet.map(function (s) {
          return '<label class="chip"><input type="checkbox" name="sizes" value="' + s + '"' + (state.sizes.indexOf(s) > -1 ? ' checked' : '') + '><span class="chip__box">' + s + '</span></label>';
        }).join('') + '</div></fieldset>';
      }
      html += '<div class="filter-group"><button type="button" class="link-btn" data-clear-filters>Clear all filters</button></div>';
      form.innerHTML = html;
    }

    function activeChips() {
      var chips = [];
      if (state.q) chips.push(['q', state.q, 'Search: “' + state.q + '”']);
      if (!fixed) state.category.forEach(function (c) { var cat = cats.filter(function (x) { return x.slug === c; })[0]; chips.push(['category', c, cat ? cat.name : c]); });
      if (state.type) chips.push(['type', state.type, state.type === 'custom' ? 'Custom print' : 'Ready to buy']);
      state.availability.forEach(function (a) { chips.push(['availability', a, MKS.data.statuses.stock[a].label]); });
      state.colors.forEach(function (c) { chips.push(['colors', c, ui.colorName(c)]); });
      state.sizes.forEach(function (s) { chips.push(['sizes', s, 'Size ' + s]); });
      if (state.min) chips.push(['min', state.min, 'Min ' + MKS.fmt.money(state.min)]);
      if (state.max) chips.push(['max', state.max, 'Max ' + MKS.fmt.money(state.max)]);
      var n = chips.filter(function (c) { return c[0] !== 'q'; }).length;
      var badge = ui.qs('[data-filter-count]', root);
      badge.hidden = !n; badge.textContent = n;
      ui.qs('#active-filters', root).innerHTML = chips.length ? chips.map(function (c) {
        return '<button type="button" class="filter-chip" data-remove="' + c[0] + '" data-value="' + esc(c[1]) + '" aria-label="Remove filter ' + esc(c[2]) + '">' + esc(c[2]) + '<span class="x">' + icon('x') + '</span></button>';
      }).join('') + '<button type="button" class="link-btn small" data-clear-filters>Clear all</button>' : '';
    }

    function load(append) {
      writeState(state, fixed);
      if (!append) { grid.innerHTML = ui.skeletonCards(6); grid.setAttribute('aria-busy', 'true'); }
      var q = MKS.clone(state);
      return MKS.api.catalog.products(q).then(function (r) {
        filterForm(r.facets);
        activeChips();
        ui.qs('#result-count', root).textContent = r.total ? 'Showing ' + r.items.length + ' of ' + MKS.fmt.plural(r.total, 'product') : 'No products found';
        grid.setAttribute('aria-busy', 'false');
        if (!r.total) {
          grid.innerHTML = '<div style="grid-column:1/-1">' + ui.emptyState({
            icon: 'search', title: 'No products match these filters',
            text: 'Try removing a filter or searching for something broader. Need something we don’t list? We can quote custom jobs.',
            actions: '<button type="button" class="btn btn--dark" data-clear-filters>Clear filters</button><a class="btn btn--outline" href="' + MKS.url('bulk-order.html') + '">Request a quote</a>'
          }) + '</div>';
          ui.qs('#load-more', root).innerHTML = '';
          return;
        }
        grid.innerHTML = r.items.map(ui.productCard).join('');
        var lm = ui.qs('#load-more', root);
        var pct = Math.round(r.items.length / r.total * 100);
        lm.innerHTML = '<div class="progress" aria-hidden="true"><span style="width:' + pct + '%"></span></div><p class="small muted mb-0">You’ve viewed ' + r.items.length + ' of ' + r.total + '</p>' +
          (r.items.length < r.total ? '<button type="button" class="btn btn--outline" data-load-more>Load more products</button>' : '');
        if (append) {
          var cards = ui.qsa('.pcard', grid);
          var first = cards[(state.page - 1) * r.pageSize];
          if (first) { var a = first.querySelector('a'); if (a) a.focus({ preventScroll: true }); }
        }
      }).catch(function (e) { grid.innerHTML = '<div style="grid-column:1/-1">' + ui.errorState(e.message, 'Try again') + '</div>'; });
    }

    // --- events ---
    form.addEventListener('change', function (e) {
      var t = e.target;
      if (t.name === 'min' || t.name === 'max') state[t.name] = t.value;
      else if (t.name === 'type') state.type = t.value;
      else if (t.type === 'checkbox') {
        var arr = state[t.name];
        if (t.checked && arr.indexOf(t.value) === -1) arr.push(t.value);
        if (!t.checked) state[t.name] = arr.filter(function (v) { return v !== t.value; });
      }
      state.page = 1;
      load();
    });
    ui.qs('#catalog-search', root).addEventListener('submit', function (e) { e.preventDefault(); state.q = ui.qs('#catalog-q', root).value.trim(); state.page = 1; load(); });
    ui.qs('#catalog-q', root).addEventListener('input', ui.debounce(function (e) { state.q = e.target.value.trim(); state.page = 1; load(); }, 400));
    ui.qs('#catalog-sort', root).addEventListener('change', function (e) { state.sort = e.target.value; state.page = 1; load(); });
    root.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-remove]');
      if (rm) {
        var k = rm.dataset.remove, v = rm.dataset.value;
        if (Array.isArray(state[k])) state[k] = state[k].filter(function (x) { return x !== v; }); else state[k] = '';
        if (k === 'q') ui.qs('#catalog-q', root).value = '';
        state.page = 1; load(); return;
      }
      if (e.target.closest('[data-clear-filters]')) {
        state = { q: '', category: fixed ? [fixed] : [], type: '', availability: [], colors: [], sizes: [], min: '', max: '', sort: state.sort, page: 1 };
        ui.qs('#catalog-q', root).value = '';
        load(); return;
      }
      if (e.target.closest('[data-load-more]') && !loadingMore) {
        loadingMore = true;
        var btn = e.target.closest('[data-load-more]');
        ui.busy(btn, true, 'Loading…');
        state.page++;
        load(true).then(function () { loadingMore = false; });
      }
      if (e.target.closest('[data-open-filters]')) openFilters(true);
      if (e.target.closest('[data-close-filters]')) openFilters(false);
    });
    function openFilters(open) {
      var f = ui.qs('#filters', root), bd = ui.qs('.drawer-backdrop', root);
      f.classList.toggle('is-open', open); bd.hidden = !open; bd.classList.toggle('is-open', open);
      ui.qs('[data-open-filters]', root).setAttribute('aria-expanded', open);
      document.body.style.overflow = open ? 'hidden' : '';
      if (open) f.querySelector('button, input').focus();
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ui.qs('#filters', root).classList.contains('is-open')) openFilters(false); });

    // Restore pagination depth from URL (e.g. after back navigation)
    load();
    return { reload: load };
  }

  MKS.catalogView = { mount: mount };
})();
