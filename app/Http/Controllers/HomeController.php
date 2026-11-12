<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Testimonial;
use App\Services\Catalog\CatalogQuery;
use App\Services\Pricing\PricingService;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Studio photos for the hero carousel (filename => [alt, width, height]). */
    private const SLIDES = [
        'studio-rack-tees.jpg' => ['Custom printed T-shirts on hangers in the MKS Fashion studio: black, white, cream and orange tees with bold graphic prints', 1092, 525],
        'dtf-heat-press.jpg' => ['A heat press applying a colourful DTF mountain design onto a black T-shirt', 1092, 610],
        'dtf-printer-studio.jpg' => ['A DTF printer producing film transfers next to a finished black T-shirt', 1000, 911],
        'ready-design-tees.jpg' => ['Folded round-neck T-shirts in several colours with printed designs', 900, 480],
    ];

    public function __invoke(CatalogQuery $catalog, PricingService $pricing): View
    {
        $home = setting('home', []);
        $hero = $home['hero'] ?? [];

        // The image chosen in Admin → Homepage content is shown first
        $slides = self::SLIDES;
        if (! empty($hero['image']) && isset($slides[$hero['image']])) {
            $slides = [$hero['image'] => $slides[$hero['image']]] + $slides;
        }

        return view('pages.home', [
            'hero' => $hero,
            'slides' => $slides,
            'featured' => $catalog->bySlugs($home['featuredProducts'] ?? []),
            'tiers' => $pricing->rules()['tierSets']['apparel']['tiers'] ?? [],
            'testimonials' => Testimonial::active()->get(),
            'faqs' => Faq::active()->where('show_on_home', true)->take(4)->get(),
        ]);
    }
}
