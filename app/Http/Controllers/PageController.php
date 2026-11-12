<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Services\Pricing\PricingService;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Bullet points per service category (services.html inline script). */
    private const SERVICE_DETAILS = [
        'custom-t-shirts' => ['Front, back, chest and sleeve prints', 'Mix sizes in one order', 'DTF for any quantity; screen printing for larger runs', 'Kids, oversized and classic fits'],
        'dtf-printing' => ['Transfers by size (logo to A3)', 'Gang sheets by length', 'Vibrant colour and fine detail', 'Pressing guide included'],
        'hoodies-sweatshirts' => ['Pullover hoodies and crewnecks', 'Chest, back and sleeve prints', 'Great for teams and merch drops'],
        'polos-uniforms' => ['Chest logos for staff uniforms', 'Optional back and sleeve print', 'Easy reorders for new staff'],
        'ready-designs' => ['MKS studio designs', 'Order by colour and size', 'No artwork needed'],
    ];

    public function about(): View
    {
        return view('pages.about');
    }

    public function services(PricingService $pricing): View
    {
        $methods = $pricing->rules()['printMethods'] ?? [];

        return view('pages.services', [
            'categories' => Category::active()->ordered()->get(),
            'details' => self::SERVICE_DETAILS,
            'methods' => array_intersect_key($methods, array_flip(['dtf', 'screen'])),
        ]);
    }

    public function faq(): View
    {
        $faqs = Faq::active()->get();

        return view('pages.faq', [
            'faqs' => $faqs,
            'categories' => $faqs->pluck('category')->unique()->values(),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', ['contact' => setting('store.contact', [])]);
    }

    public function policy(Page $page): View
    {
        abort_unless($page->is_published, 404);

        return view('pages.policy', [
            'page' => $page,
            'pages' => Page::published()->get(['slug', 'title']),
        ]);
    }
}
