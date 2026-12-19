<?php

namespace App\Livewire\Admin;

use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Product;
use App\Models\ProductReview;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Product reviews: add reviews for any product, edit, publish / unpublish buyer reviews, delete. */
class Reviews extends Component
{
    use AdminComponent, WithPagination;

    #[Url(except: '')]
    public string $q = '';

    /** Product id filter ('' = all products). */
    #[Url(except: '')]
    public string $product = '';

    #[Url(except: '')]
    public string $rating = '';

    /** '' | pending | published */
    #[Url(except: '')]
    public string $status = '';

    public bool $editing = false;

    public ?int $editId = null;

    public array $f = [];

    /** Filters the product dropdown in the add / edit form. */
    public string $productSearch = '';

    protected function permission(): ?Permission
    {
        return Permission::Products;
    }

    public function updating($name): void
    {
        if (in_array($name, ['q', 'product', 'rating', 'status'], true)) {
            $this->resetPage();
        }
    }

    #[On('review-new')]
    public function create(): void
    {
        $this->resetValidation();
        $this->editId = null;
        $this->productSearch = '';
        $this->f = [
            'product_id' => $this->product !== '' ? (int) $this->product : '',
            'name' => '', 'rating' => 5, 'reviewed_on' => now()->toDateString(),
            'title' => '', 'body' => '', 'verified' => false, 'published' => true,
        ];
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $r = ProductReview::findOrFail($id);
        $this->resetValidation();
        $this->editId = $r->id;
        $this->productSearch = '';
        $this->f = [
            'product_id' => $r->product_id, 'name' => $r->name, 'rating' => $r->rating,
            'reviewed_on' => $r->reviewed_on->toDateString(), 'title' => (string) $r->title, 'body' => $r->body,
            'verified' => $r->verified, 'published' => $r->published,
        ];
        $this->editing = true;
    }

    public function close(): void
    {
        $this->editing = false;
    }

    public function setRating(int $n): void
    {
        $this->f['rating'] = max(1, min(5, $n));
    }

    public function save(): void
    {
        $this->validate([
            'f.product_id' => ['required', 'integer', 'exists:products,id'],
            'f.name' => ['required', 'string', 'min:2', 'max:100'],
            'f.rating' => ['required', 'integer', 'between:1,5'],
            'f.reviewed_on' => ['required', 'date', 'before_or_equal:today'],
            'f.title' => ['nullable', 'string', 'max:120'],
            'f.body' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'f.product_id.required' => 'Choose a product.',
            'f.product_id.exists' => 'Choose a product.',
            'f.name.required' => 'Enter the reviewer’s name.',
            'f.rating.between' => 'Choose 1 to 5 stars.',
            'f.reviewed_on.required' => 'Choose the review date.',
            'f.reviewed_on.before_or_equal' => 'The review date can’t be in the future.',
            'f.body.required' => 'Enter the review text.',
        ]);

        $r = $this->editId ? ProductReview::findOrFail($this->editId) : new ProductReview(['source' => 'admin']);
        $r->fill([
            'product_id' => (int) $this->f['product_id'],
            'name' => trim(preg_replace('/\s+/', ' ', $this->f['name'])),
            'rating' => (int) $this->f['rating'],
            'reviewed_on' => $this->f['reviewed_on'],
            'title' => trim((string) $this->f['title']) ?: null,
            'body' => trim($this->f['body']),
            'verified' => (bool) $this->f['verified'],
            'published' => (bool) $this->f['published'],
        ])->save();

        $this->editing = false;
        $this->toast($this->editId ? 'Review updated.' : 'Review added'.($r->published ? ' and published.' : ' (not published yet).'));
    }

    public function toggle(int $id): void
    {
        $r = ProductReview::findOrFail($id);
        $r->update(['published' => ! $r->published]);
        $this->toast($r->published ? 'Review published — it now shows on the product page.' : 'Review hidden from the product page.');
    }

    public function delete(int $id): void
    {
        ProductReview::findOrFail($id)->delete();
        $this->toast('Review deleted.');
    }

    public function render()
    {
        $base = ProductReview::query()
            ->when($this->product !== '', fn ($w) => $w->where('product_id', (int) $this->product))
            ->when(in_array($this->rating, ['1', '2', '3', '4', '5'], true), fn ($w) => $w->where('rating', (int) $this->rating))
            ->when(($term = trim($this->q)) !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")->orWhere('body', 'like', "%{$term}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"))));

        $counts = [
            '' => (clone $base)->count(),
            'pending' => (clone $base)->where('published', false)->count(),
            'published' => (clone $base)->where('published', true)->count(),
        ];

        $reviews = (clone $base)
            ->when($this->status === 'pending', fn ($w) => $w->where('published', false))
            ->when($this->status === 'published', fn ($w) => $w->where('published', true))
            ->with('product:id,name,slug')
            ->orderBy('published')            // pending (buyer) reviews first
            ->orderByDesc('reviewed_on')->orderByDesc('id')
            ->paginate(25);

        $products = Product::orderBy('name')->get(['id', 'name']);
        $choices = $products;
        if ($this->editing && ($s = trim($this->productSearch)) !== '') {
            $sel = (int) ($this->f['product_id'] ?? 0);
            $choices = $products->filter(fn ($p) => $p->id === $sel || str_contains(mb_strtolower($p->name), mb_strtolower($s)))->values();
        }

        return view('livewire.admin.reviews', [
            'reviews' => $reviews,
            'counts' => $counts,
            'products' => $products,
            'choices' => $choices,
        ]);
    }
}
