<?php

namespace App\Livewire\Admin\Products;

use App\Enums\CatalogStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Category;
use App\Models\Product;
use App\Services\Pricing\PricingRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin products list (admin/products.js): search, filters, duplicate, archive / restore. */
class Index extends Component
{
    use AdminComponent, WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $cat = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: 'active')]
    public string $status = 'active';

    protected function permission(): ?Permission
    {
        return Permission::Products;
    }

    public function updating($name): void
    {
        if (in_array($name, ['q', 'cat', 'type', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function duplicate(int $id): void
    {
        $src = Product::with('colors')->findOrFail($id);
        $copy = DB::transaction(function () use ($src) {
            $copy = $src->replicate();
            $copy->name = $src->name.' (copy)';
            $copy->slug = self::uniqueSlug($src->slug.'-copy');
            $copy->status = CatalogStatus::Draft;
            $copy->featured = false;
            $copy->save();
            $copy->colors()->sync($src->colors->mapWithKeys(fn ($c) => [$c->id => ['sort' => $c->pivot->sort]])->all());

            return $copy;
        });
        $this->toast('Duplicated as draft: '.$copy->name, 'success', ['label' => 'Edit', 'href' => route('admin.products.edit', $copy)]);
    }

    public function setArchived(int $id, bool $archive): void
    {
        $p = Product::findOrFail($id);
        $p->update(['status' => $archive ? CatalogStatus::Archived : CatalogStatus::Active]);
        PricingRules::flush();
        $this->toast($archive ? 'Product archived.' : 'Product restored.');
    }

    public static function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $base = Str::slug($base) ?: 'product';
        $slug = $base;
        $n = 2;
        while (Product::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    public function render()
    {
        $query = Product::with(['category', 'colors', 'inventory'])->withSum('inventory as stock_total', 'qty');
        if (($term = trim($this->q)) !== '') {
            $like = '%'.$term.'%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('slug', 'like', $like));
        }
        $query->when($this->cat !== '', fn ($q) => $q->where('category_id', (int) $this->cat))
            ->when(in_array($this->type, ['custom', 'standard'], true), fn ($q) => $q->where('purchase_type', $this->type))
            ->when(CatalogStatus::tryFrom($this->status), fn ($q) => $q->where('status', $this->status));

        return view('livewire.admin.products.index', [
            'products' => $query->orderBy('name')->paginate(25),
            'categories' => Category::ordered()->get(['id', 'name']),
            'threshold' => (int) setting('store.lowStockThreshold', 5),
        ]);
    }
}
