<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Sample artwork drawn as SVG (sample-records.js → ART), written to the PRIVATE disk
 * so the admin/account pages have something to preview. Demo content only.
 */
class DemoArtwork
{
    public const DIR = 'artwork/demo';

    /** @return array<string, string> key => full SVG document */
    public static function all(): array
    {
        return [
            'runners' => self::svg('<circle cx="150" cy="150" r="138" fill="#FD5E02"/><circle cx="150" cy="150" r="118" fill="none" stroke="#fff" stroke-width="6" stroke-dasharray="4 10"/><text x="150" y="128" font-family="Arial Black,Arial" font-weight="900" font-size="40" fill="#fff" text-anchor="middle">RIVERSIDE</text><text x="150" y="176" font-family="Arial Black,Arial" font-weight="900" font-size="56" fill="#023341" text-anchor="middle">10K</text><text x="150" y="212" font-family="Arial" font-weight="700" font-size="18" fill="#fff" text-anchor="middle" letter-spacing="4">RUN CLUB</text>'),
            'school' => self::svg('<path d="M150 20 L262 60 C262 170 220 240 150 280 C80 240 38 170 38 60 Z" fill="#1F2A44"/><path d="M150 50 L236 80 C236 165 205 220 150 250 C95 220 64 165 64 80 Z" fill="none" stroke="#C9A24A" stroke-width="5"/><text x="150" y="140" font-family="Georgia,serif" font-weight="700" font-size="34" fill="#C9A24A" text-anchor="middle">BP</text><text x="150" y="180" font-family="Arial" font-weight="700" font-size="16" fill="#fff" text-anchor="middle" letter-spacing="3">BRIGHTPATH</text><text x="150" y="202" font-family="Arial" font-size="12" fill="#fff" text-anchor="middle" letter-spacing="3">SPORTS DAY</text>'),
            'cafe' => self::svg('<circle cx="150" cy="150" r="130" fill="#FFE0B4"/><path d="M100 130 h90 v40 a45 45 0 0 1 -90 0z" fill="#023341"/><path d="M190 140 a18 18 0 0 1 0 36" fill="none" stroke="#023341" stroke-width="10"/><path d="M125 80 q10 15 0 30 M150 75 q10 15 0 30 M175 80 q10 15 0 30" stroke="#FD5E02" stroke-width="6" fill="none" stroke-linecap="round"/><text x="150" y="245" font-family="Georgia,serif" font-style="italic" font-weight="700" font-size="34" fill="#023341" text-anchor="middle">Noor Café</text>'),
            'falcons' => self::svg('<rect x="10" y="40" width="280" height="220" rx="30" fill="#0A4452"/><path d="M60 170 L150 90 L240 170 L200 160 L150 200 L100 160 Z" fill="#FD5E02"/><text x="150" y="240" font-family="Arial Black,Arial" font-weight="900" font-size="34" fill="#fff" text-anchor="middle">FALCONS CC</text>'),
            'family' => self::svg('<text x="150" y="120" font-family="Arial Black,Arial" font-weight="900" font-size="46" fill="#B8262C" text-anchor="middle">KHAN</text><text x="150" y="170" font-family="Arial Black,Arial" font-weight="900" font-size="46" fill="#1B1D1F" text-anchor="middle">FAMILY</text><text x="150" y="215" font-family="Georgia,serif" font-style="italic" font-size="26" fill="#FD5E02" text-anchor="middle">Reunion 2026</text>'),
            'startup' => self::svg('<rect x="40" y="90" width="220" height="120" rx="60" fill="#023341"/><circle cx="100" cy="150" r="34" fill="#FD5E02"/><text x="190" y="162" font-family="Arial Black,Arial" font-weight="900" font-size="36" fill="#FFE0B4" text-anchor="middle">loop</text>'),
            'gang' => self::gangSheet(),
        ];
    }

    /** Write every sample SVG to the private disk. @return array<string, string> key => path */
    public static function store(): array
    {
        $disk = Storage::disk('local');
        $paths = [];
        foreach (self::all() as $key => $svg) {
            $path = self::DIR.'/'.$key.'.svg';
            $disk->put($path, $svg);
            $paths[$key] = $path;
        }

        return $paths;
    }

    private static function svg(string $body, int $w = 300, int $h = 300): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$w.' '.$h.'">'.$body.'</svg>';
    }

    /** A customer-prepared gang sheet (wide strip with repeated logos). */
    private static function gangSheet(): string
    {
        $body = '<rect width="580" height="300" fill="#fff"/>';
        for ($c = 0; $c < 5; $c++) {
            for ($r = 0; $r < 2; $r++) {
                $x = 20 + $c * 112;
                $y = 20 + $r * 140;
                $body .= ($c + $r) % 2
                    ? '<circle cx="'.($x + 48).'" cy="'.($y + 58).'" r="48" fill="#FD5E02"/><text x="'.($x + 48).'" y="'.($y + 66).'" font-family="Arial Black,Arial" font-size="20" fill="#fff" text-anchor="middle">10K</text>'
                    : '<rect x="'.$x.'" y="'.($y + 18).'" width="96" height="80" rx="40" fill="#023341"/><text x="'.($x + 48).'" y="'.($y + 66).'" font-family="Arial Black,Arial" font-size="22" fill="#FFE0B4" text-anchor="middle">loop</text>';
            }
        }

        return self::svg($body, 580, 300);
    }
}
