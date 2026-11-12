/* Local persistence for the prototype (localStorage, with an in-memory fallback).
 * Only services/api.js should talk to this module. When the Laravel API exists,
 * api.js switches to fetch() and this file is deleted.
 */
(function () {
  'use strict';
  var prefix = MKS.config.storagePrefix;
  var memory = {};
  var ls = (function () {
    try { var k = prefix + '__t'; localStorage.setItem(k, '1'); localStorage.removeItem(k); return localStorage; }
    catch (e) { return null; }
  })();

  // Collections copied from MKS.data on first run (and on reset)
  var SEEDED = ['products', 'categories', 'pricing', 'customers', 'orders', 'artwork', 'quotes',
    'discounts', 'content', 'settings', 'staff', 'counters'];
  var SESSION = ['cart', 'designs', 'session', 'checkout', 'admin.session', 'admin.prefs', 'recent'];

  function read(key) {
    var raw = ls ? ls.getItem(prefix + key) : memory[key];
    if (raw == null) return undefined;
    try { return JSON.parse(raw); } catch (e) { return undefined; }
  }
  function write(key, value) {
    var raw = JSON.stringify(value);
    if (ls) {
      try { ls.setItem(prefix + key, raw); }
      catch (e) {
        var err = new Error('Browser storage is full. Remove some saved designs or reset the demo data.');
        err.code = 'QUOTA';
        throw err;
      }
    } else { memory[key] = raw; }
  }

  var store = {
    persistent: !!ls,

    get: function (key, fallback) {
      var v = read(key);
      return v === undefined ? fallback : v;
    },
    set: function (key, value) { write(key, value); return value; },
    remove: function (key) { if (ls) ls.removeItem(prefix + key); else delete memory[key]; },

    seed: function () {
      var rec = MKS.data.buildSampleRecords();
      var src = {
        products: MKS.data.products, categories: MKS.data.categories, pricing: MKS.data.pricing,
        customers: rec.customers, orders: rec.orders, artwork: rec.artwork, quotes: rec.quotes,
        discounts: rec.discounts, content: rec.content, settings: rec.settings, staff: rec.staff, counters: rec.counters
      };
      SEEDED.forEach(function (k) { write(k, src[k]); });
      write('meta', { version: MKS.config.dataVersion, seededAt: new Date().toISOString() });
    },

    ensureSeeded: function () {
      var meta = read('meta');
      if (!meta || meta.version !== MKS.config.dataVersion) {
        if (meta) SESSION.forEach(function (k) { store.remove(k); }); // shape changed — clear session too
        store.seed();
      }
    },

    /** Wipe every prototype key and reseed. */
    reset: function () {
      if (ls) {
        var keys = [];
        for (var i = 0; i < ls.length; i++) { var k = ls.key(i); if (k && k.indexOf(prefix) === 0) keys.push(k); }
        keys.forEach(function (k) { ls.removeItem(k); });
      } else { memory = {}; }
      try { sessionStorage.removeItem(prefix + 'admin.signedIn'); } catch (e) { /* ignore */ }
      store.seed();
    },

    /** Array-collection helper. */
    col: function (name) {
      return {
        all: function () { return store.get(name, []); },
        find: function (id) { return store.get(name, []).filter(function (x) { return x.id === id; })[0] || null; },
        where: function (fn) { return store.get(name, []).filter(fn); },
        insert: function (obj, atStart) {
          var list = store.get(name, []);
          if (atStart) list.unshift(obj); else list.push(obj);
          store.set(name, list); return obj;
        },
        update: function (id, patch) {
          var list = store.get(name, []), found = null;
          list = list.map(function (x) {
            if (x.id !== id) return x;
            found = typeof patch === 'function' ? patch(MKS.clone(x)) : Object.assign({}, x, patch);
            return found;
          });
          store.set(name, list); return found;
        },
        remove: function (id) { store.set(name, store.get(name, []).filter(function (x) { return x.id !== id; })); },
        replace: function (list) { store.set(name, list); }
      };
    },

    /** Next sequential number for orders/quotes. */
    nextNumber: function (counter) {
      var c = store.get('counters', { order: 1049, quote: 2035 });
      var n = c[counter] || 1;
      c[counter] = n + 1;
      store.set('counters', c);
      return n;
    }
  };

  MKS.store = store;
  store.ensureSeeded();

  // Keep currency formatting in sync with store settings
  var s = store.get('settings');
  if (s) MKS.fmt.setCurrency(s.currencySymbol, s.currencyCode);
})();
