/* MKS Fashion — runtime config and namespace.
 * Loaded first on every page. Everything hangs off window.MKS so the prototype
 * works from file:// (no ES modules / bundler needed).
 * Laravel: replace with values injected by Blade, e.g.
 *   <script>window.MKS_CONFIG = @json($frontendConfig)</script>
 */
(function () {
  'use strict';
  var script = document.currentScript;
  // Resolve the site root from this file's URL: <root>/assets/js/config.js
  var root = script ? script.src.replace(/assets\/js\/config\.js(\?.*)?$/, '') : './';

  window.MKS = window.MKS || {};
  MKS.config = {
    siteName: 'MKS Fashion',
    domain: 'mksfashion.com',
    tagline: 'Your Design. Your Style. We Print It.',
    brandLine: 'Quality is our first priority',
    root: root,
    // Simulated network latency for the mock API (ms) — lets loading states show.
    latency: { min: 180, max: 420 },
    storagePrefix: 'mks.',
    dataVersion: 8,        // bump to force a reseed when mock data shape changes
    pageSize: 12,
    maxArtworkPreviewPx: 700 // artwork previews are downscaled before being kept in localStorage
  };

  /** Build a URL relative to the site root (works in subfolders and file://). */
  MKS.url = function (path) {
    return MKS.config.root + String(path || '').replace(/^\//, '');
  };
})();
