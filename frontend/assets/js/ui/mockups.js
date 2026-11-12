/* SVG product mockups: garments, banners, shields and DTF sheets.
 * Drawn in code so colour changes, print areas and uploaded artwork preview
 * update instantly without needing a photo per colour. Replace with real
 * product photography later (product_images table) — mockups stay useful for the builder.
 *
 * MKS.mockup.render({
 *   kind: 'tee'|'hoodie'|'sweatshirt'|'polo'|'banner'|'rollup'|'shield'|'sheet',
 *   color: 'black' | '#hex', view: 'front'|'back', graphic: 'never-give-up'|...,
 *   art: { front: { src, scale, offsetY } } | 'sampleKey',
 *   areas: ['front'] (outline these), activeArea: 'front', dims: { width, height }, lines: ['text']
 * })
 */
(function () {
  'use strict';
  var n = 0;

  function hex(color) {
    if (!color) return '#ffffff';
    if (color.charAt(0) === '#') return color;
    return (MKS.data.colors[color] || { hex: '#cccccc' }).hex;
  }
  function shade(h, amt) {
    h = h.replace('#', '');
    if (h.length === 3) h = h.split('').map(function (c) { return c + c; }).join('');
    var r = parseInt(h.substr(0, 2), 16), g = parseInt(h.substr(2, 2), 16), b = parseInt(h.substr(4, 2), 16);
    function f(c) { return Math.max(0, Math.min(255, Math.round(amt < 0 ? c * (1 + amt) : c + (255 - c) * amt))); }
    return '#' + [f(r), f(g), f(b)].map(function (c) { return (c < 16 ? '0' : '') + c.toString(16); }).join('');
  }
  function lum(h) {
    h = h.replace('#', '');
    var r = parseInt(h.substr(0, 2), 16) / 255, g = parseInt(h.substr(2, 2), 16) / 255, b = parseInt(h.substr(4, 2), 16) / 255;
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  }
  function esc(s) { return MKS.esc(s); }

  /* ---------- Print area boxes per kind/view (in the 400×440 viewBox) ---------- */
  var AREAS = {
    tee: {
      front: { 'front': [128, 96, 144, 172], 'left-chest': [222, 100, 46, 46], 'left-sleeve': [326, 96, 34, 34], 'right-sleeve': [40, 96, 34, 34] },
      back: { 'back': [124, 80, 152, 196] }
    },
    sweatshirt: {
      front: { 'front': [130, 100, 140, 168], 'left-chest': [222, 104, 46, 46], 'left-sleeve': [338, 170, 30, 44], 'right-sleeve': [32, 170, 30, 44] },
      back: { 'back': [124, 84, 152, 196] }
    },
    hoodie: {
      front: { 'front': [134, 126, 132, 148], 'left-sleeve': [338, 176, 30, 44], 'right-sleeve': [32, 176, 30, 44] },
      back: { 'back': [124, 104, 152, 190] }
    },
    polo: {
      front: { 'left-chest': [226, 112, 44, 44], 'left-sleeve': [326, 96, 34, 34], 'front': [128, 110, 144, 160] },
      back: { 'back': [124, 84, 152, 190] }
    },
    shield: { front: { 'shield-face': [142, 86, 116, 116] } },
    sheet: { front: { 'main': [78, 58, 244, 324] } },
    rollup: { front: { 'main': [134, 34, 132, 330] } },
    banner: { front: { 'main': [40, 120, 320, 180] } }
  };

  /* ---------- Garment bodies ---------- */
  function teeBody(c, id, view) {
    var d = shade(c, -0.14), dd = shade(c, -0.26);
    var body = 'M148 34 L252 34 C256 34 262 36 266 38 L340 70 C346 73 350 77 353 83 L392 150 L338 178 L316 140 L316 408 C316 416 310 422 302 422 L98 422 C90 422 84 416 84 408 L84 140 L62 178 L8 150 L47 83 C50 77 54 73 60 70 L134 38 C138 36 144 34 148 34 Z';
    var s = '<path d="' + body + '" fill="' + c + '"/>' +
      '<path d="' + body + '" fill="url(#sh' + id + ')"/>' +
      '<path d="M112 50 C104 90 92 118 84 140 M288 50 C296 90 308 118 316 140" stroke="' + dd + '" stroke-opacity=".35" stroke-width="1.5" fill="none"/>' +
      '<path d="M66 170 L16 144 M334 170 L384 144 M86 406 L314 406" stroke="' + dd + '" stroke-opacity=".3" stroke-width="1.5" fill="none" stroke-dasharray="3 3"/>';
    if (view === 'back') {
      s += '<path d="M146 34 C168 48 232 48 254 34 L250 32 C230 42 170 42 150 32 Z" fill="' + d + '"/>';
    } else {
      s += '<path d="M156 31 C166 60 234 60 244 31 C230 42 170 42 156 31 Z" fill="' + dd + '"/>' +
        '<path d="M146 33 C158 72 242 72 254 33 L244 31 C234 60 166 60 156 31 Z" fill="' + d + '"/>';
    }
    s += '<path d="' + body + '" fill="none" stroke="#000" stroke-opacity=".16" stroke-width="1.5"/>';
    return s;
  }

  function sweatBody(c, id, view, hood) {
    var d = shade(c, -0.14), dd = shade(c, -0.28);
    var body = 'M150 52 L250 52 L330 80 C344 85 352 96 356 110 L388 330 C389 338 384 344 376 345 L350 348 C343 349 337 344 336 337 L316 196 L316 400 C316 410 310 416 302 416 L98 416 C90 416 84 410 84 400 L84 196 L64 337 C63 344 57 349 50 348 L24 345 C16 344 11 338 12 330 L44 110 C48 96 56 85 70 80 Z';
    var s = '<path d="' + body + '" fill="' + c + '"/><path d="' + body + '" fill="url(#sh' + id + ')"/>' +
      '<path d="M84 392 H316 V400 C316 410 310 416 302 416 H98 C90 416 84 410 84 400 Z" fill="' + d + '"/>' +
      '<path d="M340 330 L378 326 L376 345 L350 348 C343 349 338 344 337 338 Z M60 330 L22 326 L24 345 L50 348 C57 349 62 344 63 338 Z" fill="' + d + '"/>' +
      '<path d="M84 196 L90 120 M316 196 L310 120" stroke="' + dd + '" stroke-opacity=".3" stroke-width="1.5" fill="none"/>';
    if (hood) {
      if (view === 'back') {
        s += '<path d="M146 60 C136 20 170 6 200 6 C230 6 264 20 254 60 C246 92 154 92 146 60 Z" fill="' + d + '"/>' +
          '<path d="M200 10 V84" stroke="' + dd + '" stroke-opacity=".4" stroke-width="1.5"/>';
      } else {
        s += '<path d="M148 62 C140 26 170 8 200 8 C230 8 260 26 252 62 C242 88 158 88 148 62 Z" fill="' + d + '"/>' +
          '<path d="M166 64 C170 36 230 36 234 64 C222 80 178 80 166 64 Z" fill="' + dd + '"/>' +
          '<path d="M186 78 L182 138 M214 78 L218 138" stroke="' + shade(c, lum(c) > .5 ? -0.4 : 0.5) + '" stroke-width="3" stroke-linecap="round" fill="none"/>' +
          '<path d="M126 300 L274 300 L292 384 L108 384 Z" fill="none" stroke="' + dd + '" stroke-opacity=".45" stroke-width="2"/>';
      }
    } else {
      s += view === 'back'
        ? '<path d="M150 52 C170 62 230 62 250 52 L246 50 C228 58 172 58 154 50 Z" fill="' + d + '"/>'
        : '<path d="M150 52 C160 84 240 84 250 52 L240 50 C232 74 168 74 160 50 Z" fill="' + d + '"/><path d="M160 50 C168 74 232 74 240 50 C226 60 174 60 160 50 Z" fill="' + dd + '"/>';
    }
    s += '<path d="' + body + '" fill="none" stroke="#000" stroke-opacity=".16" stroke-width="1.5"/>';
    return s;
  }

  function poloBody(c, id, view) {
    var s = teeBody(c, id, 'back');
    var d = shade(c, -0.16), dd = shade(c, -0.3);
    if (view !== 'back') {
      s += '<path d="M150 34 L200 72 L250 34 L262 46 L214 92 L200 80 L186 92 L138 46 Z" fill="' + d + '"/>' +
        '<rect x="192" y="76" width="16" height="78" rx="3" fill="' + shade(c, -0.08) + '" stroke="' + dd + '" stroke-opacity=".4"/>' +
        '<circle cx="200" cy="100" r="3.5" fill="' + dd + '"/><circle cx="200" cy="128" r="3.5" fill="' + dd + '"/>';
    } else {
      s += '<path d="M146 34 C170 52 230 52 254 34 L256 46 C232 62 168 62 144 46 Z" fill="' + d + '"/>';
    }
    return s;
  }

  function shieldBody(c) {
    var face = hex(c), isClear = c === 'clear' || face.toLowerCase() === '#d6eef3';
    var fill = isClear ? 'rgba(214,238,243,.55)' : face;
    var edge = isClear ? '#9cc9d4' : shade(face, -0.3);
    var s = '<ellipse cx="200" cy="408" rx="120" ry="12" fill="#000" opacity=".12"/>' +
      '<path d="M118 352 H282 L296 400 H104 Z" fill="#1f2528"/><rect x="104" y="398" width="192" height="12" rx="3" fill="#15191b"/>' +
      '<rect x="160" y="366" width="80" height="20" rx="3" fill="#c9a24a"/>' +
      '<path d="M200 36 L306 66 C306 190 276 280 200 340 C124 280 94 190 94 66 Z" fill="' + fill + '" stroke="' + edge + '" stroke-width="4"/>' +
      '<path d="M200 52 L292 78 C290 184 264 264 200 318 C136 264 110 184 108 78 Z" fill="none" stroke="' + (isClear ? '#ffffff' : shade(face, 0.3)) + '" stroke-opacity=".7" stroke-width="2"/>';
    if (isClear) s += '<path d="M130 80 L170 70 L120 200 Z" fill="#fff" opacity=".35"/>';
    return s;
  }

  function bannerBody(dims, id) {
    var w = parseFloat(dims && dims.width) || 8, h = parseFloat(dims && dims.height) || 4;
    var ratio = Math.max(0.2, Math.min(6, w / h));
    var maxW = 340, maxH = 250;
    var bw = maxW, bh = maxW / ratio;
    if (bh > maxH) { bh = maxH; bw = maxH * ratio; }
    var x = (400 - bw) / 2, y = (440 - bh) / 2 + 10;
    AREAS.banner.front.main = [x + 10, y + 10, bw - 20, bh - 20];
    var s = '<path d="M' + (x + 4) + ' ' + (y + 4) + ' L' + (x - 20) + ' ' + (y - 40) + ' M' + (x + bw - 4) + ' ' + (y + 4) + ' L' + (x + bw + 20) + ' ' + (y - 40) + '" stroke="#8a7b66" stroke-width="2"/>' +
      '<rect x="' + (x + 6) + '" y="' + (y + 8) + '" width="' + bw + '" height="' + bh + '" fill="#000" opacity=".12" rx="3"/>' +
      '<rect x="' + x + '" y="' + y + '" width="' + bw + '" height="' + bh + '" fill="#ffffff" stroke="#d5c7b3" stroke-width="2" rx="3"/>' +
      '<rect x="' + x + '" y="' + y + '" width="' + bw + '" height="' + bh + '" fill="url(#sh' + id + ')" rx="3"/>';
    [[x + 8, y + 8], [x + bw - 8, y + 8], [x + 8, y + bh - 8], [x + bw - 8, y + bh - 8]].forEach(function (p) {
      s += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="4.5" fill="#fff" stroke="#9a8c78" stroke-width="2"/>';
    });
    return s;
  }

  function rollupBody() {
    return '<ellipse cx="200" cy="416" rx="110" ry="10" fill="#000" opacity=".14"/>' +
      '<rect x="120" y="376" width="160" height="30" rx="8" fill="#2a3134"/><rect x="128" y="382" width="144" height="6" rx="3" fill="#454d51"/>' +
      '<rect x="196" y="20" width="8" height="360" fill="#9aa3a7"/>' +
      '<rect x="128" y="26" width="144" height="354" fill="#fff" stroke="#d8ccb9" stroke-width="2"/>' +
      '<rect x="124" y="20" width="152" height="10" rx="3" fill="#3b4447"/>';
  }

  function sheetBody(id) {
    return '<defs><pattern id="ck' + id + '" width="16" height="16" patternUnits="userSpaceOnUse"><rect width="16" height="16" fill="#fbfbfb"/><rect width="8" height="8" fill="#ececec"/><rect x="8" y="8" width="8" height="8" fill="#ececec"/></pattern></defs>' +
      '<path d="M70 50 H330 V380 C300 392 280 360 250 392 H70 Z" fill="#000" opacity=".1" transform="translate(6 8)"/>' +
      '<path d="M70 50 H330 V380 C300 392 280 360 250 392 H70 Z" fill="url(#ck' + id + ')" stroke="#cfd8db" stroke-width="2"/>' +
      '<path d="M250 392 C280 360 300 392 330 380 L318 364 C300 372 270 350 250 392 Z" fill="#fff" stroke="#cfd8db"/>' +
      '<rect x="70" y="50" width="260" height="342" fill="url(#sh' + id + ')" opacity=".5"/>';
  }

  /* ---------- Graphics (ready designs + placeholders) ---------- */
  function g(box, inner, bw, bh) {
    // Place a graphic designed on a bw×bh canvas into box [x,y,w,h], centered, preserving ratio
    var sx = box[2] / bw, sy = box[3] / bh, sc = Math.min(sx, sy);
    var ox = box[0] + (box[2] - bw * sc) / 2, oy = box[1] + (box[3] - bh * sc) / 2;
    return '<g transform="translate(' + ox.toFixed(1) + ' ' + oy.toFixed(1) + ') scale(' + sc.toFixed(3) + ')">' + inner + '</g>';
  }
  var F = 'font-family="Poppins, Arial Black, Arial, sans-serif" font-weight="800"';
  var GRAPHICS = {
    'never-give-up': function (box) {
      var bars = '';
      for (var i = 0; i < 9; i++) bars += '<rect x="' + [8, 128, 112][i % 3] + '" y="' + (44 + i * 13) + '" width="4" height="8" fill="' + ['#fff', '#F7C21B', '#E4232B'][i % 3] + '"/>';
      return g(box, bars + '<text x="70" y="36" ' + F + ' font-size="10" fill="#fff" text-anchor="middle" letter-spacing="1">CREATED FOR CHAMPIONS</text>' +
        '<text x="70" y="80" ' + F + ' font-size="44" fill="#fff" text-anchor="middle">Never</text>' +
        '<text x="70" y="124" ' + F + ' font-size="44" fill="#F7C21B" text-anchor="middle">Give</text>' +
        '<text x="78" y="170" ' + F + ' font-size="50" fill="#E4232B" text-anchor="middle">Up</text>', 140, 180);
    },
    'break-rules': function (box) {
      return g(box, '<text x="70" y="70" ' + F + ' font-size="46" fill="#fff" text-anchor="middle" letter-spacing="-1">BREAK</text>' +
        '<text x="70" y="124" ' + F + ' font-size="46" fill="#fff" text-anchor="middle" letter-spacing="-1">RULES</text>' +
        '<path d="M10 76 L60 92 L40 100 L130 86 M20 128 L90 140" stroke="rgba(0,0,0,.35)" stroke-width="5"/>' +
        '<text x="70" y="150" font-family="Arial" font-size="8" fill="#fff" text-anchor="middle" letter-spacing="3">NOTHING IS IMPOSSIBLE</text>', 140, 180);
    },
    'next-gen': function (box) {
      return g(box, '<text x="70" y="52" font-family="Arial" font-weight="700" font-size="10" fill="#fff" text-anchor="middle" letter-spacing="2">WE ARE</text>' +
        '<text x="70" y="100" ' + F + ' font-size="48" fill="none" stroke="#FD5E02" stroke-width="3" text-anchor="middle">Next</text>' +
        '<text x="72" y="128" font-family="Brush Script MT, Segoe Script, cursive" font-style="italic" font-size="24" fill="#fff" text-anchor="middle">Generations</text>', 140, 180);
    },
    'surf': function (box) {
      return g(box, '<circle cx="70" cy="84" r="58" fill="none" stroke="#FD5E02" stroke-width="14" stroke-dasharray="60 8 30 6"/>' +
        '<circle cx="70" cy="84" r="44" fill="#FD5E02" opacity=".9"/>' +
        '<text x="70" y="96" ' + F + ' font-size="34" fill="#fff" text-anchor="middle" font-style="italic">SURF</text>' +
        '<text x="70" y="166" font-family="Arial" font-weight="700" font-size="10" fill="#023341" text-anchor="middle" letter-spacing="3">BREAKING WAVES</text>', 140, 180);
    },
    'run-faster': function (box) {
      return g(box, '<circle cx="70" cy="86" r="64" fill="none" stroke="#023341" stroke-width="10"/><circle cx="70" cy="86" r="50" fill="none" stroke="#FD5E02" stroke-width="3"/>' +
        '<text x="70" y="84" ' + F + ' font-size="36" fill="#023341" text-anchor="middle">RUN</text>' +
        '<text x="70" y="108" ' + F + ' font-size="18" fill="#023341" text-anchor="middle" letter-spacing="2">FASTER</text>' +
        '<text x="70" y="172" font-family="Arial" font-weight="700" font-size="8" fill="#023341" text-anchor="middle" letter-spacing="3">INCREASE YOUR SPEED</text>', 140, 180);
    },
    'explore': function (box) {
      return g(box, '<circle cx="70" cy="76" r="62" fill="#FFE0B4"/><circle cx="92" cy="54" r="18" fill="#FD5E02"/>' +
        '<path d="M14 110 L50 58 L70 84 L88 64 L126 110 Z" fill="#023341"/><path d="M50 58 L60 72 L52 70 L44 76 Z M88 64 L96 76 L88 74 L82 78 Z" fill="#fff"/>' +
        '<text x="70" y="160" ' + F + ' font-size="20" fill="#023341" text-anchor="middle" letter-spacing="2">EXPLORE</text>' +
        '<text x="70" y="176" font-family="Arial" font-weight="700" font-size="9" fill="#023341" text-anchor="middle" letter-spacing="4">— MORE —</text>', 140, 180);
    },
    'good-vibes': function (box) {
      var palms = '<path d="M50 150 C52 120 54 100 58 86 M88 150 C86 124 84 108 80 94" stroke="#1B1D1F" stroke-width="3" fill="none"/>' +
        '<path d="M58 86 C44 78 34 82 28 90 M58 86 C62 72 72 68 82 70 M58 86 C50 72 40 70 34 74 M80 94 C92 84 104 86 110 92 M80 94 C74 82 64 80 58 84" stroke="#1B1D1F" stroke-width="3" fill="none" stroke-linecap="round"/>';
      return g(box, '<text x="70" y="26" font-family="Arial" font-weight="700" font-size="11" fill="#1B1D1F" text-anchor="middle" letter-spacing="4">GOOD</text>' +
        '<text x="70" y="62" ' + F + ' font-size="36" fill="#1B1D1F" text-anchor="middle">VIBES</text>' +
        '<rect x="20" y="70" width="100" height="84" fill="#eaeaea"/><circle cx="92" cy="98" r="24" fill="#FD5E02"/>' + palms +
        '<text x="20" y="170" font-family="Arial" font-weight="700" font-size="8" fill="#1B1D1F" letter-spacing="1">BETTER DAYS AHEAD</text>', 140, 180);
    },
    'your-design': function (box, garment) {
      var light = lum(garment) > 0.55, col = light ? '#023341' : '#FFE0B4';
      return '<rect x="' + (box[0] + 6) + '" y="' + (box[1] + 10) + '" width="' + (box[2] - 12) + '" height="' + (box[3] - 30) + '" rx="10" fill="none" stroke="' + col + '" stroke-width="2.5" stroke-dasharray="8 6" opacity=".85"/>' +
        g([box[0] + 14, box[1] + 30, box[2] - 28, box[3] - 70], '<text x="60" y="34" ' + F + ' font-size="22" fill="' + col + '" text-anchor="middle">YOUR</text><text x="60" y="62" ' + F + ' font-size="22" fill="#FD5E02" text-anchor="middle">DESIGN</text><text x="60" y="88" ' + F + ' font-size="16" fill="' + col + '" text-anchor="middle">HERE</text>', 120, 96);
    },
    'your-design-chest': function (box, garment) {
      var light = lum(garment) > 0.55, col = light ? '#023341' : '#FFE0B4';
      return '<rect x="' + box[0] + '" y="' + box[1] + '" width="' + box[2] + '" height="' + box[3] + '" rx="6" fill="none" stroke="' + col + '" stroke-width="2" stroke-dasharray="5 4"/>' +
        '<text x="' + (box[0] + box[2] / 2) + '" y="' + (box[1] + box[3] / 2 + 4) + '" ' + F + ' font-size="11" fill="#FD5E02" text-anchor="middle">LOGO</text>';
    },
    'banner-sale': function (box) {
      return '<rect x="' + box[0] + '" y="' + box[1] + '" width="' + box[2] + '" height="' + box[3] + '" fill="#023341"/>' +
        '<path d="M' + (box[0] + box[2] * 0.62) + ' ' + box[1] + ' L' + (box[0] + box[2]) + ' ' + box[1] + ' L' + (box[0] + box[2]) + ' ' + (box[1] + box[3]) + ' L' + (box[0] + box[2] * 0.48) + ' ' + (box[1] + box[3]) + ' Z" fill="#FD5E02"/>' +
        g([box[0] + 12, box[1] + 10, box[2] * 0.55, box[3] - 20], '<text x="0" y="40" ' + F + ' font-size="34" fill="#fff">GRAND</text><text x="0" y="78" ' + F + ' font-size="34" fill="#FFE0B4">OPENING</text><text x="0" y="104" font-family="Arial" font-weight="700" font-size="14" fill="#fff" letter-spacing="2">YOUR BANNER HERE</text>', 190, 110) +
        g([box[0] + box[2] * 0.6, box[1] + 10, box[2] * 0.36, box[3] - 20], '<text x="60" y="56" ' + F + ' font-size="44" fill="#141414" text-anchor="middle">20%</text><text x="60" y="84" ' + F + ' font-size="20" fill="#141414" text-anchor="middle">OFF</text>', 120, 100);
    },
    'shield-star': function (box) {
      return g(box, '<path d="M60 8 L72 40 L106 40 L78 60 L90 94 L60 74 L30 94 L42 60 L14 40 L48 40 Z" fill="#C9A24A" stroke="#8a6d25" stroke-width="2"/>' +
        '<text x="60" y="112" ' + F + ' font-size="11" fill="#023341" text-anchor="middle">AWARD OF</text><text x="60" y="126" ' + F + ' font-size="11" fill="#023341" text-anchor="middle">EXCELLENCE</text>', 120, 130);
    },
    'rollup': function (box) {
      return '<rect x="' + box[0] + '" y="' + box[1] + '" width="' + box[2] + '" height="' + box[3] + '" fill="#023341"/>' +
        '<path d="M' + box[0] + ' ' + (box[1] + box[3] * 0.55) + ' L' + (box[0] + box[2]) + ' ' + (box[1] + box[3] * 0.4) + ' L' + (box[0] + box[2]) + ' ' + (box[1] + box[3]) + ' L' + box[0] + ' ' + (box[1] + box[3]) + ' Z" fill="#FD5E02"/>' +
        g([box[0] + 10, box[1] + 20, box[2] - 20, box[3] * 0.35], '<text x="60" y="30" ' + F + ' font-size="20" fill="#fff" text-anchor="middle">YOUR</text><text x="60" y="56" ' + F + ' font-size="20" fill="#FFE0B4" text-anchor="middle">BRAND</text><text x="60" y="82" ' + F + ' font-size="20" fill="#fff" text-anchor="middle">HERE</text>', 120, 90);
    },
    'gang': function (box) {
      var out = '', cols = ['#FD5E02', '#023341', '#E4232B', '#F7C21B', '#146A7F', '#1B1D1F'];
      for (var i = 0; i < 6; i++) {
        var cx = box[0] + 60 + (i % 2) * 124, cy = box[1] + 58 + Math.floor(i / 2) * 104;
        out += i % 3 === 0
          ? '<circle cx="' + cx + '" cy="' + cy + '" r="38" fill="' + cols[i] + '"/><text x="' + cx + '" y="' + (cy + 6) + '" ' + F + ' font-size="15" fill="#fff" text-anchor="middle">LOGO</text>'
          : '<text x="' + cx + '" y="' + (cy + 10) + '" ' + F + ' font-size="28" fill="' + cols[i] + '" text-anchor="middle">' + ['', 'TEAM', 'MKS', '', 'CREW', '2026'][i] + '</text>';
      }
      return out;
    }
  };

  function artImage(box, a, clipId) {
    if (!a || !a.src) return '';
    var scale = a.scale != null ? a.scale : 0.9;
    var w = box[2] * scale, h = box[3] * scale;
    var x = box[0] + (box[2] - w) / 2;
    var y = box[1] + (a.offsetY || 0) * box[3] / 100;
    return '<image href="' + esc(a.src) + '" x="' + x.toFixed(1) + '" y="' + y.toFixed(1) + '" width="' + w.toFixed(1) + '" height="' + h.toFixed(1) + '" preserveAspectRatio="xMidYMin meet" clip-path="url(#' + clipId + ')"/>';
  }

  function render(spec) {
    spec = spec || {};
    var id = 'm' + (++n);
    var kind = spec.kind || 'tee';
    var view = spec.view || 'front';
    var c = hex(spec.color || 'white');
    var inner = '';
    var areaMap = (AREAS[kind] && AREAS[kind][view]) || (AREAS[kind] && AREAS[kind].front) || {};

    var defs = '<defs><linearGradient id="sh' + id + '" x1="0" x2="1" y1="0" y2="0">' +
      '<stop offset="0" stop-color="#000" stop-opacity=".16"/><stop offset=".18" stop-color="#fff" stop-opacity=".07"/>' +
      '<stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset=".82" stop-color="#000" stop-opacity=".05"/>' +
      '<stop offset="1" stop-color="#000" stop-opacity=".18"/></linearGradient>';
    Object.keys(areaMap).forEach(function (k) {
      var b = areaMap[k];
      defs += '<clipPath id="cp' + id + k + '"><rect x="' + b[0] + '" y="' + b[1] + '" width="' + b[2] + '" height="' + b[3] + '"/></clipPath>';
    });

    if (kind === 'tee') inner = teeBody(c, id, view);
    else if (kind === 'hoodie') inner = sweatBody(c, id, view, true);
    else if (kind === 'sweatshirt') inner = sweatBody(c, id, view, false);
    else if (kind === 'polo') inner = poloBody(c, id, view);
    else if (kind === 'shield') inner = shieldBody(spec.color || 'clear');
    else if (kind === 'banner') { inner = bannerBody(spec.dims, id); areaMap = AREAS.banner.front; defs = defs.replace(/<clipPath id="cp[^"]*main">.*?<\/clipPath>/, '<clipPath id="cp' + id + 'main"><rect x="' + areaMap.main[0] + '" y="' + areaMap.main[1] + '" width="' + areaMap.main[2] + '" height="' + areaMap.main[3] + '"/></clipPath>'); }
    else if (kind === 'rollup') inner = rollupBody();
    else if (kind === 'sheet') inner = sheetBody(id);
    defs += '</defs>';

    // Artwork: object keyed by area, or a sample key applied to the primary area
    var art = spec.art;
    var primary = Object.keys(areaMap)[0];
    if (typeof art === 'string') {
      var src = MKS.data.sampleArtwork && MKS.data.sampleArtwork[art] ? MKS.data.sampleArtwork[art] : art;
      var o = {}; o[kind === 'polo' ? 'left-chest' : primary] = { src: src, scale: kind === 'polo' ? 1 : 0.85 };
      art = o;
    }
    var hasArt = art && Object.keys(art).some(function (k) { return art[k] && art[k].src && areaMap[k]; });

    // Graphic for ready designs / placeholders (only when no uploaded art is shown)
    if (!hasArt && spec.graphic && GRAPHICS[spec.graphic] && view === 'front') {
      var gBox = kind === 'polo' && spec.graphic === 'your-design-chest' ? areaMap['left-chest']
        : (kind === 'rollup' || kind === 'sheet' || kind === 'banner') ? areaMap.main
        : kind === 'shield' ? areaMap['shield-face'] : (areaMap.front || areaMap[primary]);
      if (gBox) inner += GRAPHICS[spec.graphic](gBox, c);
    }
    if (kind === 'shield' && spec.lines && spec.lines.length) {
      spec.lines.filter(Boolean).slice(0, 3).forEach(function (t, i) {
        inner += '<text x="200" y="' + (236 + i * 22) + '" ' + F + ' font-size="' + (i === 0 ? 17 : 13) + '" fill="#023341" text-anchor="middle">' + esc(String(t).slice(0, 26)) + '</text>';
      });
    }
    if (art) {
      Object.keys(art).forEach(function (k) {
        if (areaMap[k] && art[k] && art[k].src) inner += artImage(areaMap[k], art[k], 'cp' + id + k);
      });
    }
    // Print-area outlines (builder)
    (spec.areas || []).forEach(function (k) {
      var b = areaMap[k];
      if (!b) return;
      var active = spec.activeArea === k;
      inner += '<rect x="' + b[0] + '" y="' + b[1] + '" width="' + b[2] + '" height="' + b[3] + '" rx="4" fill="' + (active ? 'rgba(253,94,2,.08)' : 'none') + '" stroke="' + (active ? '#FD5E02' : (lum(c) > 0.5 ? '#0b5264' : '#ffe0b4')) + '" stroke-width="' + (active ? 2.5 : 1.6) + '" stroke-dasharray="6 5"/>';
    });

    var label = spec.label || 'Product mockup';
    return '<svg viewBox="0 0 400 440" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="' + esc(label) + '">' + defs + inner + '</svg>';
  }

  MKS.mockup = {
    render: render,
    areasFor: function (kind, view) { return Object.keys((AREAS[kind] && AREAS[kind][view || 'front']) || {}); },
    hasBack: function (kind) { return !!(AREAS[kind] && AREAS[kind].back); },
    viewForArea: function (kind, area) {
      if (AREAS[kind] && AREAS[kind].back && AREAS[kind].back[area]) return 'back';
      return 'front';
    },
    /** Mockup spec for a product (used by cards/galleries). */
    forProduct: function (p, colorId, view) {
      var kind = (p.customization && p.customization.mockup) || (p.categoryId === 'cat-shields' ? 'shield' : p.categoryId === 'cat-banners' ? 'banner' : p.categoryId === 'cat-dtf' ? 'sheet' : 'tee');
      var graphic = p.graphic || null;
      if (!graphic && p.purchaseType === 'custom') {
        graphic = kind === 'polo' ? 'your-design-chest' : kind === 'banner' ? 'banner-sale' : kind === 'shield' ? 'shield-star' : kind === 'sheet' ? 'gang' : kind === 'rollup' ? 'rollup' : 'your-design';
      }
      return { kind: kind, color: colorId || (p.colors && p.colors[0]) || 'white', view: view || 'front', graphic: graphic, label: p.name + (colorId && MKS.data.colors[colorId] ? ' in ' + MKS.data.colors[colorId].name : '') };
    },
    shade: shade, lum: lum, hex: hex
  };
})();
