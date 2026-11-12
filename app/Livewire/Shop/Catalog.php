<?php

namespace App\Livewire\Shop;

use App\Enums\StockStatus;
use App\Models\Category;
use App\Services\Catalog\CatalogQuery;
use App\Support\Mockup;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Shared catalogue listing for /shop and /c/{category} (port of ui/catalog-view.js):
 * search, sort, filters, active chips, URL sync and "load more".
 */
class Catalog extends Component
{
    public const PAGE_SIZE = 12;

    /** Locked category slug on category pages (not part of the URL state). */
    #[Locked]
    public ?string $fixedCategory = null;

    #[Url(except: '')]
    public string $q = '';

    /* Array filters are left untyped: old prototype links send comma lists (?category=a,b). */
    #[Url(except: [])]
    public $category = [];

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: [])]
    public $availability = [];

    #[Url(except: [])]
    public $colors = [];

    #[Url(except: [])]
    public $sizes = [];

    #[Url(except: '')]
    public string $min = '';

    #[Url(except: '')]
    public string $max = '';

    #[Url(except: 'featured')]
    public string $sort = 'featured';

    #[Url(except: 1)]
    public int $page = 1;

    public function mount(?string $fixedCategory = null): void
    {
        $this->fixedCategory = $fixedCategory;
        foreach (['category', 'availability', 'colors', 'sizes'] as $k) {
            $this->{$k} = self::toList($this->{$k});
        }
        if (! array_key_exists($this->sort, CatalogQuery::SORTS)) {
            $this->sort = 'featured';
        }
        $this->page = max(1, $this->page);
    }

    /** "a,b" | ["a","b"] | null → ["a","b"] */
    private static function toList(mixed $v): array
    {
        if (is_string($v)) {
            $v = explode(',', $v);
        }

        return array_values(array_filter(array_map('strval', (array) $v), fn ($x) => $x !== ''));
    }

    /** Any filter change starts again from page 1. */
    public function updated(string $property): void
    {
        if ($property !== 'page') {
            $this->page = 1;
        }
    }

    public function loadMore(): void
    {
        $this->page++;
    }

    public function removeFilter(string $key, string $value = ''): void
    {
        if (in_array($key, ['category', 'availability', 'colors', 'sizes'], true)) {
            $this->{$key} = array_values(array_diff($this->{$key}, [$value]));
        } elseif (in_array($key, ['q', 'type', 'min', 'max'], true)) {
            $this->{$key} = '';
        }
        $this->page = 1;
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'category', 'type', 'availability', 'colors', 'sizes', 'min', 'max', 'page');
    }

    public function render()
    {
        $catalog = app(CatalogQuery::class);
        $categories = Category::active()->ordered()->get();

        $result = $catalog->search([
            'q' => $this->q,
            'category' => $this->fixedCategory ? [$this->fixedCategory] : array_map('strval', (array) $this->category),
            'type' => in_array($this->type, ['custom', 'standard'], true) ? $this->type : '',
            'availability' => (array) $this->availability,
            'colors' => (array) $this->colors,
            'sizes' => (array) $this->sizes,
            'min' => is_numeric($this->min) ? $this->min : null,
            'max' => is_numeric($this->max) ? $this->max : null,
            'sort' => $this->sort,
        ], self::PAGE_SIZE * $this->page);

        return view('livewire.shop.catalog', [
            'categories' => $categories,
            'items' => $result['items'],
            'total' => $result['total'],
            'facets' => $result['facets'],
            'chips' => $this->chips($categories),
            'sorts' => CatalogQuery::SORTS,
            'availabilityOptions' => array_filter(
                CatalogQuery::AVAILABILITY,
                fn ($a) => ($result['facets']['availability'][$a] ?? 0) || in_array($a, $this->availability, true)
            ),
        ]);
    }

    /** @return list<array{0: string, 1: string, 2: string}> [key, value, label] */
    private function chips($categories): array
    {
        $chips = [];
        if ($this->q !== '') {
            $chips[] = ['q', $this->q, 'Search: “'.$this->q.'”'];
        }
        if (! $this->fixedCategory) {
            foreach ($this->category as $c) {
                $chips[] = ['category', $c, $categories->firstWhere('slug', $c)?->name ?? $c];
            }
        }
        if ($this->type !== '') {
            $chips[] = ['type', $this->type, $this->type === 'custom' ? 'Custom print' : 'Ready to buy'];
        }
        foreach ($this->availability as $a) {
            $chips[] = ['availability', $a, StockStatus::tryFrom($a)?->label() ?? $a];
        }
        foreach ($this->colors as $c) {
            $chips[] = ['colors', $c, Mockup::colorName($c)];
        }
        foreach ($this->sizes as $s) {
            $chips[] = ['sizes', $s, 'Size '.$s];
        }
        if (is_numeric($this->min)) {
            $chips[] = ['min', $this->min, 'Min '.money($this->min)];
        }
        if (is_numeric($this->max)) {
            $chips[] = ['max', $this->max, 'Max '.money($this->max)];
        }

        return $chips;
    }
}
