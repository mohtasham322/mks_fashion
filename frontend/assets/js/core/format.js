/* Formatting + small pure helpers (no DOM). */
(function () {
  'use strict';
  var currency = { symbol: 'Rs', code: 'PKR', locale: 'en-PK' };

  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

  MKS.fmt = {
    setCurrency: function (symbol, code) {
      if (symbol) currency.symbol = symbol;
      if (code) currency.code = code;
    },
    currencySymbol: function () { return currency.symbol; },

    /** 1250 -> "Rs 1,250" */
    money: function (n, opts) {
      var v = Math.round(Number(n) || 0);
      var s = Math.abs(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      var out = currency.symbol + ' ' + s;
      if (v < 0) out = '− ' + out;
      if (opts && opts.plus && v > 0) out = '+ ' + out;
      return out;
    },

    number: function (n) {
      return String(Math.round(Number(n) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    },

    date: function (iso, withTime) {
      if (!iso) return '—';
      var d = new Date(iso);
      if (isNaN(d)) return String(iso);
      var s = d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
      if (withTime) {
        var h = d.getHours(), m = d.getMinutes();
        s += ', ' + ((h % 12) || 12) + ':' + (m < 10 ? '0' : '') + m + (h < 12 ? ' am' : ' pm');
      }
      return s;
    },

    relative: function (iso) {
      var d = new Date(iso);
      if (isNaN(d)) return '';
      var diff = (Date.now() - d.getTime()) / 1000;
      var future = diff < 0; diff = Math.abs(diff);
      var units = [[60, 'second'], [3600, 'minute'], [86400, 'hour'], [604800, 'day'], [2629800, 'week'], [31557600, 'month']];
      var label;
      if (diff < 45) return 'just now';
      if (diff < 3600) label = Math.round(diff / 60) + ' min';
      else if (diff < 86400) label = Math.round(diff / 3600) + ' h';
      else if (diff < 604800) { var dd = Math.round(diff / 86400); label = dd + (dd === 1 ? ' day' : ' days'); }
      else if (diff < 2629800) { var w = Math.round(diff / 604800); label = w + (w === 1 ? ' week' : ' weeks'); }
      else { var mo = Math.round(diff / 2629800); label = mo + (mo === 1 ? ' month' : ' months'); }
      void units;
      return future ? 'in ' + label : label + ' ago';
    },

    /** ISO date (yyyy-mm-dd) for <input type=date> */
    isoDay: function (d) {
      d = d ? new Date(d) : new Date();
      var m = d.getMonth() + 1, day = d.getDate();
      return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
    },

    fileSize: function (bytes) {
      if (!bytes && bytes !== 0) return '';
      if (bytes < 1024) return bytes + ' B';
      if (bytes < 1048576) return (bytes / 1024).toFixed(0) + ' KB';
      return (bytes / 1048576).toFixed(1) + ' MB';
    },

    plural: function (n, one, many) { return n + ' ' + (n === 1 ? one : (many || one + 's')); },

    initials: function (name) {
      return String(name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p[0].toUpperCase(); }).join('');
    },

    slugify: function (s) {
      return String(s || '').toLowerCase().trim().replace(/[“”"']/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }
  };

  /** Escape user/mock text before inserting into HTML strings. */
  MKS.esc = function (s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  };

  /** Short unique id: prefix + base36 time + random */
  MKS.uid = function (prefix) {
    return (prefix || 'id') + '-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
  };

  MKS.clone = function (o) { return o == null ? o : JSON.parse(JSON.stringify(o)); };
})();
