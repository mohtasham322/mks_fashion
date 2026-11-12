<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** sitemap.xml + robots.txt (both built from live data, so new products/categories appear automatically). */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', now()->addHour(), function () {
            $urls = [
                [route('home'), null, 'daily', '1.0'],
                [route('shop'), null, 'daily', '0.9'],
                [route('customize'), null, 'monthly', '0.8'],
                [route('bulk-order'), null, 'monthly', '0.7'],
                [route('services'), null, 'monthly', '0.6'],
                [route('about'), null, 'yearly', '0.5'],
                [route('faq'), null, 'monthly', '0.5'],
                [route('contact'), null, 'yearly', '0.5'],
            ];
            foreach (Category::active()->ordered()->get(['slug', 'updated_at']) as $c) {
                $urls[] = [route('category', $c), $c->updated_at, 'weekly', '0.8'];
            }
            foreach (Product::active()->orderBy('name')->get(['slug', 'updated_at']) as $p) {
                $urls[] = [route('product', $p), $p->updated_at, 'weekly', '0.7'];
            }
            foreach (Page::published()->get(['slug', 'updated_at']) as $pg) {
                $urls[] = [route('policy', $pg), $pg->updated_at, 'yearly', '0.3'];
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as [$loc, $mod, $freq, $prio]) {
                $out .= '  <url><loc>'.e($loc).'</loc>'.($mod ? '<lastmod>'.$mod->toAtomString().'</lastmod>' : '')
                    .'<changefreq>'.$freq.'</changefreq><priority>'.$prio.'</priority></url>'."\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /account', 'Disallow: /cart', 'Disallow: /checkout', 'Disallow: /files', 'Disallow: /livewire', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /']; // staging / local: keep search engines out

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
