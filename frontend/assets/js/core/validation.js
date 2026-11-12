/* Validation rules — pure functions returning an error message or null.
 * Mirrors Laravel validation rules so FormRequest classes can be written 1:1
 * (required, email, min, max, after:today, mimes, max:kb …).
 */
(function () {
  'use strict';

  var R = {
    required: function (v, arg, label) {
      var empty = v == null || (typeof v === 'string' && !v.trim()) || (Array.isArray(v) && !v.length) || v === false;
      return empty ? (label + ' is required.') : null;
    },
    email: function (v, arg, label) {
      if (!v) return null;
      return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(v).trim()) ? null : 'Enter a valid email address, like name@example.com.';
    },
    phone: function (v) {
      if (!v) return null;
      var digits = String(v).replace(/[^\d]/g, '');
      if (!/^[+\d\s()-]+$/.test(String(v).trim())) return 'Phone number can only contain digits, spaces, +, ( ) and -.';
      return digits.length >= 7 && digits.length <= 15 ? null : 'Enter a phone number with 7 to 15 digits.';
    },
    minLength: function (v, n, label) {
      if (!v) return null;
      return String(v).trim().length >= n ? null : label + ' must be at least ' + n + ' characters.';
    },
    maxLength: function (v, n, label) {
      if (!v) return null;
      return String(v).length <= n ? null : label + ' must be ' + n + ' characters or fewer.';
    },
    min: function (v, n, label) {
      if (v === '' || v == null) return null;
      return Number(v) >= n ? null : label + ' must be at least ' + n + '.';
    },
    max: function (v, n, label) {
      if (v === '' || v == null) return null;
      return Number(v) <= n ? null : label + ' must be ' + n + ' or less.';
    },
    integer: function (v, arg, label) {
      if (v === '' || v == null) return null;
      return /^\d+$/.test(String(v)) ? null : label + ' must be a whole number.';
    },
    futureDate: function (v, minDaysAhead, label) {
      if (!v) return null;
      var d = new Date(v + 'T00:00:00');
      var t = new Date(); t.setHours(0, 0, 0, 0);
      t.setDate(t.getDate() + (minDaysAhead || 0));
      return d >= t ? null : label + ' must be ' + (minDaysAhead ? 'at least ' + minDaysAhead + ' days from today.' : 'today or later.');
    },
    postcode: function (v) {
      if (!v) return null;
      return /^[A-Za-z0-9 -]{3,10}$/.test(String(v).trim()) ? null : 'Enter a valid postal code.';
    },
    code: function (v) {
      if (!v) return null;
      return /^[A-Z0-9_-]{3,24}$/.test(String(v).trim().toUpperCase()) ? null : 'Use 3–24 letters, numbers, - or _.';
    }
  };

  var FILE = {
    accept: ['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp', 'application/pdf'],
    acceptExt: ['png', 'jpg', 'jpeg', 'svg', 'webp', 'pdf', 'ai', 'psd'],
    maxBytes: 25 * 1024 * 1024
  };

  MKS.validate = {
    rules: R,
    file: FILE,

    /** Validate a values object against a schema: { field: { label, rules: [['required'], ['minLength', 2]] } } */
    run: function (values, schema) {
      var errors = {};
      Object.keys(schema).forEach(function (field) {
        var def = schema[field];
        for (var i = 0; i < def.rules.length; i++) {
          var r = def.rules[i];
          var fn = typeof r[0] === 'function' ? r[0] : R[r[0]];
          var msg = fn(values[field], r[1], def.label, values);
          if (msg) { errors[field] = msg; break; }
        }
      });
      return { valid: Object.keys(errors).length === 0, errors: errors };
    },

    /** Check an uploaded File against accepted artwork types and size. */
    artworkFile: function (file) {
      if (!file) return 'Choose a file.';
      var ext = (file.name.split('.').pop() || '').toLowerCase();
      if (FILE.acceptExt.indexOf(ext) === -1) return '“' + file.name + '” is not a supported file type. Use PNG, JPG, SVG, WEBP, PDF, AI or PSD.';
      if (file.size > FILE.maxBytes) return '“' + file.name + '” is larger than 25 MB.';
      return null;
    }
  };
})();
