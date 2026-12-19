/*
 * Storefront behaviour (Alpine components). Alpine is bundled with Livewire, so we
 * only register components here — no separate Alpine import is needed.
 *
 * Ports of: ui/layout.js (menu drawer, search overlay, "/" shortcut), ui/components.js (toasts),
 * pages/home.js (hero carousel), pages/product.js (gallery, sticky buy bar),
 * ui/catalog-view.js (filter drawer) and the faq.html inline script.
 */
document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;
    const lockScroll = (on) => { document.body.style.overflow = on ? 'hidden' : ''; };

    /* ---------- Site chrome on <body>: mobile drawer + search overlay ---------- */
    Alpine.data('siteChrome', () => ({
        menuOpen: false,
        menuMounted: false,
        searchOpen: false,
        lastFocus: null,

        openMenu() {
            this.menuMounted = true;
            requestAnimationFrame(() => { this.menuOpen = true; });
            lockScroll(true);
            this.$nextTick(() => this.$refs.drawer?.querySelector('a, button')?.focus());
        },
        closeMenu() {
            this.menuOpen = false;
            lockScroll(false);
            setTimeout(() => { if (!this.menuOpen) this.menuMounted = false; }, 250);
            this.$refs.menuToggle?.focus();
        },
        openSearch() {
            this.lastFocus = document.activeElement;
            this.searchOpen = true;
            lockScroll(true);
            this.$nextTick(() => {
                const input = document.getElementById('site-search');
                if (input) { input.focus(); input.select(); }
            });
        },
        closeSearch() {
            this.searchOpen = false;
            lockScroll(false);
            this.lastFocus?.focus?.();
        },
        onKey(e) {
            const tag = (document.activeElement?.tagName || '').toLowerCase();
            if (e.key === '/' && !['input', 'textarea', 'select'].includes(tag) && !this.searchOpen) {
                e.preventDefault();
                this.openSearch();
            }
            if (e.key === 'Escape') {
                if (this.searchOpen) this.closeSearch();
                else if (this.menuOpen) this.closeMenu();
            }
        },
    }));

    /* ---------- Search suggestions: arrow-key navigation ---------- */
    Alpine.data('searchList', () => ({
        active: -1,
        onKey(e) {
            const items = [...this.$refs.results.querySelectorAll('.search-result')];
            if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') { this.active = -1; return; }
            if (!items.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                this.active = (this.active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                items.forEach((x, i) => {
                    x.classList.toggle('is-active', i === this.active);
                    x.setAttribute('aria-selected', String(i === this.active));
                });
                items[this.active].scrollIntoView({ block: 'nearest' });
            }
            if (e.key === 'Enter' && this.active > -1) {
                e.preventDefault();
                window.location.href = items[this.active].href;
            }
        },
    }));

    /* ---------- Toasts: window event "toast" (Livewire dispatch) or session flash ---------- */
    Alpine.data('toasts', () => ({
        items: [],
        n: 0,
        push(detail) {
            const d = Array.isArray(detail) ? detail[0] : detail;
            if (!d || !d.message) return;
            const id = ++this.n;
            this.items.push({ id, message: d.message, type: d.type || 'info', action: d.action || null, leaving: false });
            setTimeout(() => {
                const t = this.items.find((x) => x.id === id);
                if (t) t.leaving = true;
                setTimeout(() => { this.items = this.items.filter((x) => x.id !== id); }, 320);
            }, d.timeout || (d.action ? 7000 : 4200));
        },
    }));

    /* ---------- Home hero carousel (loops right-to-left via a cloned first slide) ---------- */
    Alpine.data('heroSlider', (count) => ({
        count,
        pos: 0,
        paused: false,
        busy: false,
        timer: null,
        x0: null,
        get real() { return this.pos % this.count; },

        init() {
            this.place(0, false);
            this.restart();
        },
        destroy() { clearInterval(this.timer); },
        place(p, animate) {
            const t = this.$refs.track;
            t.style.transition = animate ? 'transform 700ms cubic-bezier(.65,0,.35,1)' : 'none';
            t.style.transform = `translateX(-${p * 100}%)`;
            this.pos = p;
        },
        next() {
            if (this.busy) return;
            this.busy = true;
            this.place(this.pos + 1, true);
            setTimeout(() => {
                if (this.pos === this.count) { this.place(0, false); void this.$refs.track.offsetWidth; }
                this.busy = false;
            }, 720);
        },
        prev() {
            if (this.busy) return;
            if (this.pos === 0) { this.place(this.count, false); void this.$refs.track.offsetWidth; }
            this.busy = true;
            this.place(this.pos - 1, true);
            setTimeout(() => { this.busy = false; }, 720);
        },
        goTo(i) {
            if (this.busy) return;
            this.place(i, true);
            this.restart();
        },
        restart() {
            clearInterval(this.timer);
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!this.paused && !reduce) this.timer = setInterval(() => this.next(), 5000);
        },
        togglePause() { this.paused = !this.paused; this.restart(); },
        onKey(e) {
            if (e.key === 'ArrowRight') { this.next(); this.restart(); }
            else if (e.key === 'ArrowLeft') { this.prev(); this.restart(); }
        },
        touchStart(e) { this.x0 = e.touches[0].clientX; },
        touchEnd(e) {
            if (this.x0 == null) return;
            const dx = e.changedTouches[0].clientX - this.x0;
            this.x0 = null;
            if (Math.abs(dx) > 40) { dx < 0 ? this.next() : this.prev(); this.restart(); }
        },
    }));

    /* ---------- Home product rows: arrow buttons (touch screens just swipe) ---------- */
    Alpine.data('rail', () => ({
        scrollable: false,
        atStart: true,
        atEnd: false,
        init() { this.$nextTick(() => this.update()); },
        update() {
            const t = this.$refs.track;
            if (!t) return;
            const max = t.scrollWidth - t.clientWidth;
            this.scrollable = max > 4;
            this.atStart = t.scrollLeft <= 4;
            this.atEnd = t.scrollLeft >= max - 4;
        },
        move(dir) {
            const t = this.$refs.track;
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            t.scrollBy({ left: dir * t.clientWidth * 0.8, behavior: reduce ? 'auto' : 'smooth' });
        },
    }));

    /* ---------- Product gallery ---------- */
    Alpine.data('gallery', (count) => ({
        view: 0,
        count,
        next() { this.view = (this.view + 1) % this.count; },
        prev() { this.view = (this.view - 1 + this.count) % this.count; },
    }));

    /* ---------- Sticky mobile buy bar once the main buy area scrolls away ---------- */
    Alpine.data('stickyBuy', () => ({
        visible: false,
        obs: null,
        watch(el) {
            if (!el || !('IntersectionObserver' in window)) return;
            this.obs = new IntersectionObserver((entries) => {
                const e = entries[0];
                this.visible = !e.isIntersecting && e.boundingClientRect.top < 0;
            });
            this.obs.observe(el);
        },
        destroy() { this.obs?.disconnect(); },
    }));

    /* ---------- Catalogue filter drawer (mobile) ---------- */
    Alpine.data('filtersDrawer', () => ({
        open: false,
        init() {
            this._esc = (e) => { if (e.key === 'Escape' && this.open) this.close(); };
            window.addEventListener('keydown', this._esc);
        },
        destroy() { window.removeEventListener('keydown', this._esc); },
        show() {
            this.open = true;
            lockScroll(true);
            this.$nextTick(() => this.$refs.panel?.querySelector('button, input')?.focus());
        },
        close() { this.open = false; lockScroll(false); },
    }));

    /* ---------- FAQ: filter server-rendered questions by topic + text ---------- */
    Alpine.data('faqFilter', () => ({
        q: '',
        cat: 'All',
        visible(el) {
            const okCat = this.cat === 'All' || el.dataset.cat === this.cat;
            const okQ = !this.q || (el.dataset.text || '').includes(this.q.trim().toLowerCase());
            return okCat && okQ;
        },
        get count() {
            return [...this.$root.querySelectorAll('details.faq')].filter((el) => this.visible(el)).length;
        },
    }));
});
