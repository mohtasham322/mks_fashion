<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Enums\PurchaseType;

/**
 * SVG product mockups: garments and DTF sheets.
 * 1:1 port of frontend/assets/js/ui/mockups.js so server-rendered pages match the prototype.
 *
 * Mockup::render([
 *   'kind' => 'tee'|'hoodie'|'sweatshirt'|'polo'|'sheet'|'rollup',
 *   'color' => 'black' | '#hex', 'view' => 'front'|'back', 'graphic' => 'never-give-up'|...,
 *   'art' => ['front' => ['src' => url, 'scale' => .9, 'offsetY' => 0]] | 'https://…',
 *   'areas' => ['front'], 'activeArea' => 'front',
 *   'label' => 'Accessible label',
 * ])
 */
final class Mockup
{
    private static int $n = 0;

    private static ?string $prefix = null;

    /** @var array<string, array{hex: string, name: string}>|null colour code => row */
    private static ?array $colors = null;

    private const F = 'font-family="Poppins, Arial Black, Arial, sans-serif" font-weight="800"';

    /** Print-area boxes per kind/view in the 400×440 viewBox: [x, y, w, h] */
    private const AREAS = [
        'tee' => [
            'front' => ['front' => [128, 96, 144, 172], 'left-chest' => [222, 100, 46, 46], 'left-sleeve' => [326, 96, 34, 34], 'right-sleeve' => [40, 96, 34, 34]],
            'back' => ['back' => [124, 80, 152, 196]],
        ],
        'sweatshirt' => [
            'front' => ['front' => [130, 100, 140, 168], 'left-chest' => [222, 104, 46, 46], 'left-sleeve' => [338, 170, 30, 44], 'right-sleeve' => [32, 170, 30, 44]],
            'back' => ['back' => [124, 84, 152, 196]],
        ],
        'hoodie' => [
            'front' => ['front' => [134, 126, 132, 148], 'left-sleeve' => [338, 176, 30, 44], 'right-sleeve' => [32, 176, 30, 44]],
            'back' => ['back' => [124, 104, 152, 190]],
        ],
        'polo' => [
            'front' => ['left-chest' => [226, 112, 44, 44], 'left-sleeve' => [326, 96, 34, 34], 'front' => [128, 110, 144, 160]],
            'back' => ['back' => [124, 84, 152, 190]],
        ],
        'sheet' => ['front' => ['main' => [78, 58, 244, 324]]],
        'rollup' => ['front' => ['main' => [134, 34, 132, 330]]],
    ];

    /* ======================================================================
     * Public API
     * ==================================================================== */

    public static function render(array $spec = []): string
    {
        // Per-request prefix: Livewire re-renders restart the counter, so ids must not collide with SVGs already on the page
        self::$prefix ??= substr(base_convert((string) random_int(0, PHP_INT_MAX), 10, 36), 0, 5);
        $id = 'm'.self::$prefix.(++self::$n);
        $kind = $spec['kind'] ?? 'tee';
        $view = $spec['view'] ?? 'front';
        $c = self::hex($spec['color'] ?? 'white');
        $areaMap = self::AREAS[$kind][$view] ?? self::AREAS[$kind]['front'] ?? [];

        $inner = match ($kind) {
            'tee' => self::teeBody($c, $id, $view),
            'hoodie' => self::sweatBody($c, $id, $view, true),
            'sweatshirt' => self::sweatBody($c, $id, $view, false),
            'polo' => self::poloBody($c, $id, $view),
            'rollup' => self::rollupBody(),
            'sheet' => self::sheetBody($id),
            default => '',
        };

        $defs = '<defs><linearGradient id="sh'.$id.'" x1="0" x2="1" y1="0" y2="0">'
            .'<stop offset="0" stop-color="#000" stop-opacity=".16"/><stop offset=".18" stop-color="#fff" stop-opacity=".07"/>'
            .'<stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset=".82" stop-color="#000" stop-opacity=".05"/>'
            .'<stop offset="1" stop-color="#000" stop-opacity=".18"/></linearGradient>';
        foreach ($areaMap as $k => $b) {
            $defs .= '<clipPath id="cp'.$id.$k.'"><rect x="'.self::n($b[0]).'" y="'.self::n($b[1]).'" width="'.self::n($b[2]).'" height="'.self::n($b[3]).'"/></clipPath>';
        }
        $defs .= '</defs>';

        // Artwork: array keyed by area, or a single image URL applied to the primary area
        $art = $spec['art'] ?? null;
        $primary = array_key_first($areaMap);
        if (is_string($art)) {
            $art = self::isUrl($art)
                ? [($kind === 'polo' ? 'left-chest' : $primary) => ['src' => $art, 'scale' => $kind === 'polo' ? 1 : 0.85]]
                : null; // sample-artwork keys from the prototype are not public URLs
        }
        $hasArt = is_array($art) && collect($art)->contains(
            fn ($a, $k) => is_array($a) && ! empty($a['src']) && isset($areaMap[$k])
        );

        // Graphic for ready designs / placeholders (only when no uploaded art is shown)
        $graphic = $spec['graphic'] ?? null;
        $method = $graphic ? self::graphicMethod($graphic) : null;
        if (! $hasArt && $method && $view === 'front' && method_exists(self::class, $method)) {
            $gBox = match (true) {
                $kind === 'polo' && $graphic === 'your-design-chest' => $areaMap['left-chest'] ?? null,
                in_array($kind, ['rollup', 'sheet'], true) => $areaMap['main'] ?? null,
                default => $areaMap['front'] ?? ($primary ? $areaMap[$primary] : null),
            };
            if ($gBox) {
                $inner .= self::$method($gBox, $c);
            }
        }

        if (is_array($art)) {
            foreach ($art as $k => $a) {
                if (isset($areaMap[$k]) && is_array($a) && ! empty($a['src'])) {
                    $inner .= self::artImage($areaMap[$k], $a, 'cp'.$id.$k);
                }
            }
        }

        // Print-area outlines (builder)
        foreach ($spec['areas'] ?? [] as $k) {
            if (! isset($areaMap[$k])) {
                continue;
            }
            $b = $areaMap[$k];
            $active = ($spec['activeArea'] ?? null) === $k;
            $inner .= '<rect x="'.self::n($b[0]).'" y="'.self::n($b[1]).'" width="'.self::n($b[2]).'" height="'.self::n($b[3]).'" rx="4" fill="'.($active ? 'rgba(253,94,2,.08)' : 'none').'" stroke="'.($active ? '#FD5E02' : (self::lum($c) > 0.5 ? '#0b5264' : '#ffe0b4')).'" stroke-width="'.($active ? 2.5 : 1.6).'" stroke-dasharray="6 5"/>';
        }

        $label = $spec['label'] ?? 'Product mockup';

        return '<svg viewBox="0 0 400 440" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="'.e($label).'">'.$defs.$inner.'</svg>';
    }

    /** Mockup spec for a product (cards / galleries) — port of MKS.mockup.forProduct(). */
    public static function forProduct(Product $p, ?string $colorCode = null, string $view = 'front'): array
    {
        $catSlug = $p->relationLoaded('category') ? $p->category?->slug : null;
        $kind = $p->customization['mockup'] ?? match ($catSlug) {
            'dtf-printing' => 'sheet',
            default => 'tee',
        };

        $graphic = $p->graphic;
        if (! $graphic && $p->purchase_type === PurchaseType::Custom) {
            $graphic = match ($kind) {
                'polo' => 'your-design-chest',
                'sheet' => 'gang',
                'rollup' => 'rollup',
                default => 'your-design',
            };
        }

        $colors = $p->relationLoaded('colors') ? $p->colors->pluck('code')->all() : $p->colors()->pluck('code')->all();
        $colorName = $colorCode ? self::colorName($colorCode) : null;

        return [
            'kind' => $kind,
            'color' => $colorCode ?: ($colors[0] ?? 'white'),
            'view' => $view,
            'graphic' => $graphic,
            'label' => $p->name.($colorName ? ' in '.$colorName : ''),
        ];
    }

    public static function forCategory(Category $c): array
    {
        $m = $c->mockup ?? [];

        return ['kind' => $m['kind'] ?? 'tee', 'color' => $m['color'] ?? 'white', 'graphic' => $m['graphic'] ?? null, 'label' => $c->name];
    }

    /** Mockup stored on an order / quote line ({kind, color, graphic, art}). */
    /** Line thumbnail: the snapshotted product photo (ready-to-wear) or the SVG mockup. */
    public static function forLine(?array $m, ?string $photoUrl = null): string
    {
        $photoUrl ??= ! empty($m['photo']) && is_string($m['photo']) ? photo_url($m['photo']) : null;
        if ($photoUrl) {
            return self::photo($photoUrl);
        }
        if (! $m) {
            return '';
        }

        return self::render([
            'kind' => $m['kind'] ?? 'tee',
            'color' => $m['color'] ?? 'white',
            'graphic' => $m['graphic'] ?? null,
            'art' => $m['art'] ?? null,
        ]);
    }

    /** Photo thumbnail markup used in place of a mockup (cart, checkout, orders). */
    public static function photo(string $url, string $alt = ''): string
    {
        return '<img class="line-photo" src="'.e($url).'" alt="'.e($alt).'" loading="lazy">';
    }

    public static function hasBack(string $kind): bool
    {
        return isset(self::AREAS[$kind]['back']);
    }

    /** @return list<string> */
    public static function areasFor(string $kind, string $view = 'front'): array
    {
        return array_keys(self::AREAS[$kind][$view] ?? []);
    }

    public static function hex(?string $color): string
    {
        if (! $color) {
            return '#ffffff';
        }
        if ($color[0] === '#') {
            return $color;
        }

        return self::colorRows()[$color]['hex'] ?? '#cccccc';
    }

    public static function colorName(?string $code): string
    {
        return $code ? (self::colorRows()[$code]['name'] ?? $code) : '';
    }

    /** @return array<string, array{hex: string, name: string}> */
    private static function colorRows(): array
    {
        return self::$colors ??= Color::query()->get(['code', 'hex', 'name'])
            ->mapWithKeys(fn (Color $c) => [$c->code => ['hex' => $c->hex, 'name' => $c->name]])
            ->all();
    }

    public static function shade(string $h, float $amt): string
    {
        $h = ltrim($h, '#');
        if (strlen($h) === 3) {
            $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
        }
        $f = function (int $c) use ($amt): int {
            $v = $amt < 0 ? $c * (1 + $amt) : $c + (255 - $c) * $amt;

            return max(0, min(255, (int) round($v)));
        };

        return sprintf('#%02x%02x%02x', $f(hexdec(substr($h, 0, 2))), $f(hexdec(substr($h, 2, 2))), $f(hexdec(substr($h, 4, 2))));
    }

    public static function lum(string $h): float
    {
        $h = ltrim($h, '#');
        if (strlen($h) === 3) {
            $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2];
        }

        return 0.2126 * hexdec(substr($h, 0, 2)) / 255 + 0.7152 * hexdec(substr($h, 2, 2)) / 255 + 0.0722 * hexdec(substr($h, 4, 2)) / 255;
    }

    /* ======================================================================
     * Bodies
     * ==================================================================== */

    private static function teeBody(string $c, string $id, string $view): string
    {
        $d = self::shade($c, -0.14);
        $dd = self::shade($c, -0.26);
        $body = 'M148 34 L252 34 C256 34 262 36 266 38 L340 70 C346 73 350 77 353 83 L392 150 L338 178 L316 140 L316 408 C316 416 310 422 302 422 L98 422 C90 422 84 416 84 408 L84 140 L62 178 L8 150 L47 83 C50 77 54 73 60 70 L134 38 C138 36 144 34 148 34 Z';
        $s = '<path d="'.$body.'" fill="'.$c.'"/>'
            .'<path d="'.$body.'" fill="url(#sh'.$id.')"/>'
            .'<path d="M112 50 C104 90 92 118 84 140 M288 50 C296 90 308 118 316 140" stroke="'.$dd.'" stroke-opacity=".35" stroke-width="1.5" fill="none"/>'
            .'<path d="M66 170 L16 144 M334 170 L384 144 M86 406 L314 406" stroke="'.$dd.'" stroke-opacity=".3" stroke-width="1.5" fill="none" stroke-dasharray="3 3"/>';
        if ($view === 'back') {
            $s .= '<path d="M146 34 C168 48 232 48 254 34 L250 32 C230 42 170 42 150 32 Z" fill="'.$d.'"/>';
        } else {
            $s .= '<path d="M156 31 C166 60 234 60 244 31 C230 42 170 42 156 31 Z" fill="'.$dd.'"/>'
                .'<path d="M146 33 C158 72 242 72 254 33 L244 31 C234 60 166 60 156 31 Z" fill="'.$d.'"/>';
        }

        return $s.'<path d="'.$body.'" fill="none" stroke="#000" stroke-opacity=".16" stroke-width="1.5"/>';
    }

    private static function sweatBody(string $c, string $id, string $view, bool $hood): string
    {
        $d = self::shade($c, -0.14);
        $dd = self::shade($c, -0.28);
        $body = 'M150 52 L250 52 L330 80 C344 85 352 96 356 110 L388 330 C389 338 384 344 376 345 L350 348 C343 349 337 344 336 337 L316 196 L316 400 C316 410 310 416 302 416 L98 416 C90 416 84 410 84 400 L84 196 L64 337 C63 344 57 349 50 348 L24 345 C16 344 11 338 12 330 L44 110 C48 96 56 85 70 80 Z';
        $s = '<path d="'.$body.'" fill="'.$c.'"/><path d="'.$body.'" fill="url(#sh'.$id.')"/>'
            .'<path d="M84 392 H316 V400 C316 410 310 416 302 416 H98 C90 416 84 410 84 400 Z" fill="'.$d.'"/>'
            .'<path d="M340 330 L378 326 L376 345 L350 348 C343 349 338 344 337 338 Z M60 330 L22 326 L24 345 L50 348 C57 349 62 344 63 338 Z" fill="'.$d.'"/>'
            .'<path d="M84 196 L90 120 M316 196 L310 120" stroke="'.$dd.'" stroke-opacity=".3" stroke-width="1.5" fill="none"/>';
        if ($hood) {
            if ($view === 'back') {
                $s .= '<path d="M146 60 C136 20 170 6 200 6 C230 6 264 20 254 60 C246 92 154 92 146 60 Z" fill="'.$d.'"/>'
                    .'<path d="M200 10 V84" stroke="'.$dd.'" stroke-opacity=".4" stroke-width="1.5"/>';
            } else {
                $s .= '<path d="M148 62 C140 26 170 8 200 8 C230 8 260 26 252 62 C242 88 158 88 148 62 Z" fill="'.$d.'"/>'
                    .'<path d="M166 64 C170 36 230 36 234 64 C222 80 178 80 166 64 Z" fill="'.$dd.'"/>'
                    .'<path d="M186 78 L182 138 M214 78 L218 138" stroke="'.self::shade($c, self::lum($c) > .5 ? -0.4 : 0.5).'" stroke-width="3" stroke-linecap="round" fill="none"/>'
                    .'<path d="M126 300 L274 300 L292 384 L108 384 Z" fill="none" stroke="'.$dd.'" stroke-opacity=".45" stroke-width="2"/>';
            }
        } else {
            $s .= $view === 'back'
                ? '<path d="M150 52 C170 62 230 62 250 52 L246 50 C228 58 172 58 154 50 Z" fill="'.$d.'"/>'
                : '<path d="M150 52 C160 84 240 84 250 52 L240 50 C232 74 168 74 160 50 Z" fill="'.$d.'"/><path d="M160 50 C168 74 232 74 240 50 C226 60 174 60 160 50 Z" fill="'.$dd.'"/>';
        }

        return $s.'<path d="'.$body.'" fill="none" stroke="#000" stroke-opacity=".16" stroke-width="1.5"/>';
    }

    private static function poloBody(string $c, string $id, string $view): string
    {
        $s = self::teeBody($c, $id, 'back');
        $d = self::shade($c, -0.16);
        $dd = self::shade($c, -0.3);
        if ($view !== 'back') {
            $s .= '<path d="M150 34 L200 72 L250 34 L262 46 L214 92 L200 80 L186 92 L138 46 Z" fill="'.$d.'"/>'
                .'<rect x="192" y="76" width="16" height="78" rx="3" fill="'.self::shade($c, -0.08).'" stroke="'.$dd.'" stroke-opacity=".4"/>'
                .'<circle cx="200" cy="100" r="3.5" fill="'.$dd.'"/><circle cx="200" cy="128" r="3.5" fill="'.$dd.'"/>';
        } else {
            $s .= '<path d="M146 34 C170 52 230 52 254 34 L256 46 C232 62 168 62 144 46 Z" fill="'.$d.'"/>';
        }

        return $s;
    }

    private static function rollupBody(): string
    {
        return '<ellipse cx="200" cy="416" rx="110" ry="10" fill="#000" opacity=".14"/>'
            .'<rect x="120" y="376" width="160" height="30" rx="8" fill="#2a3134"/><rect x="128" y="382" width="144" height="6" rx="3" fill="#454d51"/>'
            .'<rect x="196" y="20" width="8" height="360" fill="#9aa3a7"/>'
            .'<rect x="128" y="26" width="144" height="354" fill="#fff" stroke="#d8ccb9" stroke-width="2"/>'
            .'<rect x="124" y="20" width="152" height="10" rx="3" fill="#3b4447"/>';
    }

    private static function sheetBody(string $id): string
    {
        return '<defs><pattern id="ck'.$id.'" width="16" height="16" patternUnits="userSpaceOnUse"><rect width="16" height="16" fill="#fbfbfb"/><rect width="8" height="8" fill="#ececec"/><rect x="8" y="8" width="8" height="8" fill="#ececec"/></pattern></defs>'
            .'<path d="M70 50 H330 V380 C300 392 280 360 250 392 H70 Z" fill="#000" opacity=".1" transform="translate(6 8)"/>'
            .'<path d="M70 50 H330 V380 C300 392 280 360 250 392 H70 Z" fill="url(#ck'.$id.')" stroke="#cfd8db" stroke-width="2"/>'
            .'<path d="M250 392 C280 360 300 392 330 380 L318 364 C300 372 270 350 250 392 Z" fill="#fff" stroke="#cfd8db"/>'
            .'<rect x="70" y="50" width="260" height="342" fill="url(#sh'.$id.')" opacity=".5"/>';
    }

    /* ======================================================================
     * Graphics (ready designs + placeholders)
     * ==================================================================== */

    private static function graphicMethod(string $key): string
    {
        return 'g'.str_replace(' ', '', ucwords(str_replace('-', ' ', $key)));
    }

    /** Place a graphic designed on a bw×bh canvas into box [x,y,w,h], centred, preserving ratio. */
    private static function g(array $box, string $inner, float $bw, float $bh): string
    {
        $sc = min($box[2] / $bw, $box[3] / $bh);
        $ox = $box[0] + ($box[2] - $bw * $sc) / 2;
        $oy = $box[1] + ($box[3] - $bh * $sc) / 2;

        return '<g transform="translate('.number_format($ox, 1, '.', '').' '.number_format($oy, 1, '.', '').') scale('.number_format($sc, 3, '.', '').')">'.$inner.'</g>';
    }

    private static function gNeverGiveUp(array $box): string
    {
        $bars = '';
        for ($i = 0; $i < 9; $i++) {
            $bars .= '<rect x="'.[8, 128, 112][$i % 3].'" y="'.(44 + $i * 13).'" width="4" height="8" fill="'.['#fff', '#F7C21B', '#E4232B'][$i % 3].'"/>';
        }
        $F = self::F;

        return self::g($box, $bars.'<text x="70" y="36" '.$F.' font-size="10" fill="#fff" text-anchor="middle" letter-spacing="1">CREATED FOR CHAMPIONS</text>'
            .'<text x="70" y="80" '.$F.' font-size="44" fill="#fff" text-anchor="middle">Never</text>'
            .'<text x="70" y="124" '.$F.' font-size="44" fill="#F7C21B" text-anchor="middle">Give</text>'
            .'<text x="78" y="170" '.$F.' font-size="50" fill="#E4232B" text-anchor="middle">Up</text>', 140, 180);
    }

    private static function gBreakRules(array $box): string
    {
        $F = self::F;

        return self::g($box, '<text x="70" y="70" '.$F.' font-size="46" fill="#fff" text-anchor="middle" letter-spacing="-1">BREAK</text>'
            .'<text x="70" y="124" '.$F.' font-size="46" fill="#fff" text-anchor="middle" letter-spacing="-1">RULES</text>'
            .'<path d="M10 76 L60 92 L40 100 L130 86 M20 128 L90 140" stroke="rgba(0,0,0,.35)" stroke-width="5"/>'
            .'<text x="70" y="150" font-family="Arial" font-size="8" fill="#fff" text-anchor="middle" letter-spacing="3">NOTHING IS IMPOSSIBLE</text>', 140, 180);
    }

    private static function gNextGen(array $box): string
    {
        $F = self::F;

        return self::g($box, '<text x="70" y="52" font-family="Arial" font-weight="700" font-size="10" fill="#fff" text-anchor="middle" letter-spacing="2">WE ARE</text>'
            .'<text x="70" y="100" '.$F.' font-size="48" fill="none" stroke="#FD5E02" stroke-width="3" text-anchor="middle">Next</text>'
            .'<text x="72" y="128" font-family="Brush Script MT, Segoe Script, cursive" font-style="italic" font-size="24" fill="#fff" text-anchor="middle">Generations</text>', 140, 180);
    }

    private static function gSurf(array $box): string
    {
        $F = self::F;

        return self::g($box, '<circle cx="70" cy="84" r="58" fill="none" stroke="#FD5E02" stroke-width="14" stroke-dasharray="60 8 30 6"/>'
            .'<circle cx="70" cy="84" r="44" fill="#FD5E02" opacity=".9"/>'
            .'<text x="70" y="96" '.$F.' font-size="34" fill="#fff" text-anchor="middle" font-style="italic">SURF</text>'
            .'<text x="70" y="166" font-family="Arial" font-weight="700" font-size="10" fill="#023341" text-anchor="middle" letter-spacing="3">BREAKING WAVES</text>', 140, 180);
    }

    private static function gRunFaster(array $box): string
    {
        $F = self::F;

        return self::g($box, '<circle cx="70" cy="86" r="64" fill="none" stroke="#023341" stroke-width="10"/><circle cx="70" cy="86" r="50" fill="none" stroke="#FD5E02" stroke-width="3"/>'
            .'<text x="70" y="84" '.$F.' font-size="36" fill="#023341" text-anchor="middle">RUN</text>'
            .'<text x="70" y="108" '.$F.' font-size="18" fill="#023341" text-anchor="middle" letter-spacing="2">FASTER</text>'
            .'<text x="70" y="172" font-family="Arial" font-weight="700" font-size="8" fill="#023341" text-anchor="middle" letter-spacing="3">INCREASE YOUR SPEED</text>', 140, 180);
    }

    private static function gExplore(array $box): string
    {
        $F = self::F;

        return self::g($box, '<circle cx="70" cy="76" r="62" fill="#FFE0B4"/><circle cx="92" cy="54" r="18" fill="#FD5E02"/>'
            .'<path d="M14 110 L50 58 L70 84 L88 64 L126 110 Z" fill="#023341"/><path d="M50 58 L60 72 L52 70 L44 76 Z M88 64 L96 76 L88 74 L82 78 Z" fill="#fff"/>'
            .'<text x="70" y="160" '.$F.' font-size="20" fill="#023341" text-anchor="middle" letter-spacing="2">EXPLORE</text>'
            .'<text x="70" y="176" font-family="Arial" font-weight="700" font-size="9" fill="#023341" text-anchor="middle" letter-spacing="4">— MORE —</text>', 140, 180);
    }

    private static function gGoodVibes(array $box): string
    {
        $F = self::F;
        $palms = '<path d="M50 150 C52 120 54 100 58 86 M88 150 C86 124 84 108 80 94" stroke="#1B1D1F" stroke-width="3" fill="none"/>'
            .'<path d="M58 86 C44 78 34 82 28 90 M58 86 C62 72 72 68 82 70 M58 86 C50 72 40 70 34 74 M80 94 C92 84 104 86 110 92 M80 94 C74 82 64 80 58 84" stroke="#1B1D1F" stroke-width="3" fill="none" stroke-linecap="round"/>';

        return self::g($box, '<text x="70" y="26" font-family="Arial" font-weight="700" font-size="11" fill="#1B1D1F" text-anchor="middle" letter-spacing="4">GOOD</text>'
            .'<text x="70" y="62" '.$F.' font-size="36" fill="#1B1D1F" text-anchor="middle">VIBES</text>'
            .'<rect x="20" y="70" width="100" height="84" fill="#eaeaea"/><circle cx="92" cy="98" r="24" fill="#FD5E02"/>'.$palms
            .'<text x="20" y="170" font-family="Arial" font-weight="700" font-size="8" fill="#1B1D1F" letter-spacing="1">BETTER DAYS AHEAD</text>', 140, 180);
    }

    private static function gYourDesign(array $box, string $garment): string
    {
        $F = self::F;
        $col = self::lum($garment) > 0.55 ? '#023341' : '#FFE0B4';

        return '<rect x="'.self::n($box[0] + 6).'" y="'.self::n($box[1] + 10).'" width="'.self::n($box[2] - 12).'" height="'.self::n($box[3] - 30).'" rx="10" fill="none" stroke="'.$col.'" stroke-width="2.5" stroke-dasharray="8 6" opacity=".85"/>'
            .self::g([$box[0] + 14, $box[1] + 30, $box[2] - 28, $box[3] - 70], '<text x="60" y="34" '.$F.' font-size="22" fill="'.$col.'" text-anchor="middle">YOUR</text><text x="60" y="62" '.$F.' font-size="22" fill="#FD5E02" text-anchor="middle">DESIGN</text><text x="60" y="88" '.$F.' font-size="16" fill="'.$col.'" text-anchor="middle">HERE</text>', 120, 96);
    }

    private static function gYourDesignChest(array $box, string $garment): string
    {
        $col = self::lum($garment) > 0.55 ? '#023341' : '#FFE0B4';

        return '<rect x="'.self::n($box[0]).'" y="'.self::n($box[1]).'" width="'.self::n($box[2]).'" height="'.self::n($box[3]).'" rx="6" fill="none" stroke="'.$col.'" stroke-width="2" stroke-dasharray="5 4"/>'
            .'<text x="'.self::n($box[0] + $box[2] / 2).'" y="'.self::n($box[1] + $box[3] / 2 + 4).'" '.self::F.' font-size="11" fill="#FD5E02" text-anchor="middle">LOGO</text>';
    }

    private static function gRollup(array $box): string
    {
        $F = self::F;
        [$x, $y, $w, $h] = $box;

        return '<rect x="'.self::n($x).'" y="'.self::n($y).'" width="'.self::n($w).'" height="'.self::n($h).'" fill="#023341"/>'
            .'<path d="M'.self::n($x).' '.self::n($y + $h * 0.55).' L'.self::n($x + $w).' '.self::n($y + $h * 0.4).' L'.self::n($x + $w).' '.self::n($y + $h).' L'.self::n($x).' '.self::n($y + $h).' Z" fill="#FD5E02"/>'
            .self::g([$x + 10, $y + 20, $w - 20, $h * 0.35], '<text x="60" y="30" '.$F.' font-size="20" fill="#fff" text-anchor="middle">YOUR</text><text x="60" y="56" '.$F.' font-size="20" fill="#FFE0B4" text-anchor="middle">BRAND</text><text x="60" y="82" '.$F.' font-size="20" fill="#fff" text-anchor="middle">HERE</text>', 120, 90);
    }

    private static function gGang(array $box): string
    {
        $F = self::F;
        $out = '';
        $cols = ['#FD5E02', '#023341', '#E4232B', '#F7C21B', '#146A7F', '#1B1D1F'];
        $words = ['', 'TEAM', 'MKS', '', 'CREW', '2026'];
        for ($i = 0; $i < 6; $i++) {
            $cx = $box[0] + 60 + ($i % 2) * 124;
            $cy = $box[1] + 58 + intdiv($i, 2) * 104;
            $out .= $i % 3 === 0
                ? '<circle cx="'.self::n($cx).'" cy="'.self::n($cy).'" r="38" fill="'.$cols[$i].'"/><text x="'.self::n($cx).'" y="'.self::n($cy + 6).'" '.$F.' font-size="15" fill="#fff" text-anchor="middle">LOGO</text>'
                : '<text x="'.self::n($cx).'" y="'.self::n($cy + 10).'" '.$F.' font-size="28" fill="'.$cols[$i].'" text-anchor="middle">'.$words[$i].'</text>';
        }

        return $out;
    }

    /* ======================================================================
     * Helpers
     * ==================================================================== */

    private static function artImage(array $box, array $a, string $clipId): string
    {
        $scale = $a['scale'] ?? 0.9;
        $w = $box[2] * $scale;
        $h = $box[3] * $scale;
        $x = $box[0] + ($box[2] - $w) / 2;
        $y = $box[1] + ($a['offsetY'] ?? 0) * $box[3] / 100;

        return '<image href="'.e($a['src']).'" x="'.number_format($x, 1, '.', '').'" y="'.number_format($y, 1, '.', '').'" width="'.number_format($w, 1, '.', '').'" height="'.number_format($h, 1, '.', '').'" preserveAspectRatio="xMidYMin meet" clip-path="url(#'.$clipId.')"/>';
    }

    private static function isUrl(string $s): bool
    {
        return str_starts_with($s, 'data:') || str_starts_with($s, 'http') || str_starts_with($s, '/');
    }

    /** Number → SVG attribute (no trailing zeros, max 2 decimals). */
    private static function n(float|int $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    }
}
