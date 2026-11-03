/* Home page: hero content (editable in admin), featured products, tiers, testimonials, FAQ preview. */
MKS.page(function () {
  'use strict';
  var ui = MKS.ui, esc = MKS.esc;

  MKS.api.content.get().then(function (c) {
    // Hero text/image from Admin → Homepage content
    var hero = c.hero || {};
    ui.qsa('[data-bind]').forEach(function (el) {
      var key = el.dataset.bind.split('.')[1];
      if (hero[key]) el.textContent = hero[key];
    });
    ui.qsa('[data-bind-href]').forEach(function (el) {
      var key = el.dataset.bindHref.split('.')[1];
      if (hero[key]) el.href = MKS.url(hero[key]);
    });
    initHeroSlider(hero.image);

    // Testimonials (sample content)
    ui.qs('#testimonials').innerHTML = (c.testimonials || []).map(function (t) {
      var stars = '';
      for (var i = 0; i < (t.rating || 5); i++) stars += ui.icon('star');
      return '<figure class="testimonial"><div class="stars" aria-label="' + (t.rating || 5) + ' out of 5 stars">' + stars + '</div>' +
        '<blockquote>' + esc(t.text) + '</blockquote><figcaption class="testimonial__who"><span class="avatar">' + esc(MKS.fmt.initials(t.name)) + '</span>' +
        '<span><strong>' + esc(t.name) + '</strong><br><span class="small muted">' + esc(t.role) + ' · sample</span></span></figcaption></figure>';
    }).join('') || ui.emptyState({ icon: 'message', title: 'No testimonials yet', text: 'Add testimonials in Admin → Homepage content.' });

    // FAQ preview
    ui.qs('#faq-preview').innerHTML = (c.faqs || []).filter(function (f) { return f.home; }).slice(0, 4).map(function (f) {
      return '<details class="faq"><summary>' + esc(f.q) + ui.icon('plus') + '</summary><div class="faq__body"><p>' + esc(f.a) + '</p></div></details>';
    }).join('');

    // Featured products, in the order chosen in admin
    var ids = c.featuredProductIds || [];
    var grid = ui.qs('#featured-grid');
    grid.innerHTML = ui.skeletonCards(4);
    MKS.api.catalog.products({ all: true }).then(function (r) {
      var byId = {};
      r.items.forEach(function (p) { byId[p.id] = p; });
      var list = ids.map(function (id) { return byId[id]; }).filter(Boolean);
      if (!list.length) list = r.items.filter(function (p) { return p.featured; });
      grid.innerHTML = list.slice(0, 8).map(ui.productCard).join('');
      grid.setAttribute('aria-busy', 'false');
    }).catch(function (e) { grid.innerHTML = ui.errorState(e.message); });
  });

  /* Hero carousel: every 5 s the next image slides in from the right, looping forever
   * (a clone of the first slide sits at the end so the loop never runs backwards).
   * The pause button lets visitors stop it (WCAG 2.2.2).
   * The image chosen in Admin → Homepage content is shown first. */
  function initHeroSlider(firstImage) {
    var INTERVAL = 5000, SPEED = 700;
    var root = ui.qs('#hero-slider');
    if (!root) return;
    var track = ui.qs('.hero-slider__track', root);
    var slides = ui.qsa('.hero-slider__slide', root);
    var first = slides.filter(function (s) { return s.dataset.src === firstImage; })[0];
    if (first && first !== slides[0]) { track.insertBefore(first, slides[0]); slides = ui.qsa('.hero-slider__slide', root); }
    var count = slides.length;
    slides.forEach(function (s, i) { s.setAttribute('aria-label', (i + 1) + ' of ' + count); s.querySelector('img').loading = 'eager'; });

    // Clone of slide 1 at the end → seamless right-to-left loop
    var clone = slides[0].cloneNode(true);
    clone.setAttribute('aria-hidden', 'true');
    clone.removeAttribute('role'); clone.removeAttribute('aria-roledescription'); clone.removeAttribute('aria-label');
    track.appendChild(clone);

    var dots = ui.qs('.hero-slider__dots', root);
    dots.innerHTML = slides.map(function (s, i) { return '<button type="button" class="hero-slider__dot" data-slide="' + i + '" aria-label="Show slide ' + (i + 1) + '"></button>'; }).join('');
    var pauseBtn = ui.qs('[data-slider-pause]', root);
    var pos = 0, timer = null, paused = false, busy = false;

    function place(p, animate) {
      track.style.transition = animate ? 'transform ' + SPEED + 'ms cubic-bezier(.65,0,.35,1)' : 'none';
      track.style.transform = 'translateX(-' + (p * 100) + '%)';
      pos = p;
      var real = p % count;
      slides.forEach(function (s, n) { s.setAttribute('aria-hidden', n !== real); });
      ui.qsa('.hero-slider__dot', dots).forEach(function (d, n) { d.setAttribute('aria-current', n === real); });
    }
    function next() {
      if (busy) return;
      busy = true;
      place(pos + 1, true);
      setTimeout(function () {
        if (pos === count) { place(0, false); void track.offsetWidth; } // jump from clone back to the real first slide
        busy = false;
      }, SPEED + 20);
    }
    function prev() {
      if (busy) return;
      if (pos === 0) { place(count, false); void track.offsetWidth; } // jump to clone, then slide back
      busy = true;
      place(pos - 1, true);
      setTimeout(function () { busy = false; }, SPEED + 20);
    }
    function restart() { clearInterval(timer); if (!paused) timer = setInterval(next, INTERVAL); }

    dots.addEventListener('click', function (e) {
      var d = e.target.closest('[data-slide]');
      if (!d || busy) return;
      place(Number(d.dataset.slide), true);
      restart();
    });
    pauseBtn.addEventListener('click', function () {
      paused = !paused;
      pauseBtn.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
      pauseBtn.innerHTML = ui.icon(paused ? 'play' : 'pause', 'icon--sm');
      restart();
    });
    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { next(); restart(); } else if (e.key === 'ArrowLeft') { prev(); restart(); }
    });
    var x0 = null;
    root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (x0 == null) return;
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 40) { if (dx < 0) next(); else prev(); restart(); }
    });

    place(0, false);
    restart();
  }

  // Tier preview
  MKS.api.pricing.rules().then(function (r) {
    var tiers = r.tierSets.apparel.tiers;
    ui.qs('#tier-preview').innerHTML = tiers.map(function (t, i) {
      var next = tiers[i + 1];
      return '<tr><td>' + t.min + (next ? '–' + (next.min - 1) : '+') + ' pcs</td><td>' + esc(t.label) + '</td><td class="num">' + (t.discountPct ? '<span class="ph">' + t.discountPct + '% off</span>' : '—') + '</td></tr>';
    }).join('');
  });
});
