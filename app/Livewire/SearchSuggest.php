<?php

namespace App\Livewire;

use App\Services\Catalog\CatalogQuery;
use Livewire\Component;

/** Live suggestions in the header search overlay (port of layout.js bindSearch). */
class SearchSuggest extends Component
{
    public string $q = '';

    public function render()
    {
        $q = trim($this->q);
        $results = mb_strlen($q) >= 2 ? app(CatalogQuery::class)->suggest($q) : null;

        return view('livewire.search-suggest', [
            'term' => $q,
            'results' => $results,
            'chips' => ['Custom T-shirt', 'DTF transfer', 'Hoodie', 'Polo', 'Never Give Up'],
        ]);
    }
}
