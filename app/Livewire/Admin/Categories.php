<?php

namespace App\Livewire\Admin;

use App\Enums\CatalogStatus;
use App\Enums\Permission;
use App\Enums\PurchaseType;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Livewire\Admin\Products\Edit as ProductEdit;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/** Admin categories (admin/categories.js): list, add / edit modal, reorder, hide, delete only when empty. */
class Categories extends Component
{
    use AdminComponent;

    public const ICONS = ['shirt', 'printer', 'layers', 'briefcase', 'tag', 'flag', 'award', 'box', 'palette'];

    public bool $editing = false;

    public ?int $editId = null;

    public array $f = [];

    protected function permission(): ?Permission
    {
        return Permission::Products;
    }

    #[On('category-new')]
    public function create(): void
    {
        $this->resetValidation();
        $this->editId = null;
        $this->f = ['name' => '', 'slug' => '', 'summary' => '', 'intro' => '', 'purchase_type' => 'custom', 'status' => 'active', 'icon' => 'tag', 'mockup' => 'tee'];
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $c = Category::findOrFail($id);
        $this->resetValidation();
        $this->editId = $c->id;
        $this->f = [
            'name' => $c->name, 'slug' => $c->slug, 'summary' => (string) $c->summary, 'intro' => (string) $c->intro,
            'purchase_type' => $c->purchase_type->value, 'status' => $c->status === CatalogStatus::Active ? 'active' : 'draft',
            'icon' => (string) $c->icon, 'mockup' => $c->mockup['kind'] ?? 'tee',
        ];
        $this->editing = true;
    }

    public function close(): void
    {
        $this->editing = false;
    }

    public function save(): void
    {
        $this->f['slug'] = Str::slug($this->f['slug'] ?: $this->f['name']);
        $this->validate([
            'f.name' => ['required', 'string', 'min:2', 'max:100'],
            'f.slug' => ['required', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($this->editId)],
            'f.summary' => ['required', 'string', 'max:140'],
            'f.intro' => ['nullable', 'string', 'max:3000'],
            'f.purchase_type' => ['required', Rule::enum(PurchaseType::class)],
            'f.status' => ['required', 'in:active,draft'],
            'f.icon' => ['required', Rule::in(self::ICONS)],
            'f.mockup' => ['required', Rule::in(ProductEdit::MOCKUPS)],
        ], [
            'f.name.*' => 'Enter a name of at least 2 characters.',
            'f.slug.unique' => 'Another category already uses this slug.',
            'f.summary.required' => 'Add a short summary.',
        ]);

        $c = $this->editId ? Category::findOrFail($this->editId) : new Category(['sort' => (int) Category::max('sort') + 1]);
        $mock = $c->mockup ?? ['color' => 'white', 'graphic' => 'your-design'];
        $mock['kind'] = $this->f['mockup'];
        $c->fill([
            'name' => trim($this->f['name']), 'slug' => $this->f['slug'], 'summary' => trim($this->f['summary']),
            'intro' => trim($this->f['intro']) ?: null, 'purchase_type' => $this->f['purchase_type'],
            'status' => $this->f['status'], 'icon' => $this->f['icon'], 'mockup' => $mock,
        ])->save();

        $this->editing = false;
        $this->toast('Category saved.');
    }

    public function move(int $id, int $dir): void
    {
        $ids = Category::ordered()->pluck('id')->all();
        $i = array_search($id, $ids, true);
        $j = $i === false ? -1 : $i + ($dir < 0 ? -1 : 1);
        if ($j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        DB::transaction(function () use ($ids) {
            foreach ($ids as $n => $cid) {
                Category::whereKey($cid)->update(['sort' => $n + 1]);
            }
        });
        $this->toast('Order updated.', 'info');
    }

    public function toggle(int $id): void
    {
        $c = Category::findOrFail($id);
        $c->update(['status' => $c->status === CatalogStatus::Active ? CatalogStatus::Draft : CatalogStatus::Active]);
        $this->toast($c->status === CatalogStatus::Active ? 'Category visible.' : 'Category hidden from the storefront.');
    }

    public function delete(int $id): void
    {
        $c = Category::withCount('products')->findOrFail($id);
        if ($c->products_count > 0) {
            $this->toast('Only empty categories can be deleted — move or archive its '.plural($c->products_count, 'product').' first.', 'error');

            return;
        }
        $c->delete();
        $this->toast('Category deleted.');
    }

    public function render()
    {
        return view('livewire.admin.categories', ['categories' => Category::ordered()->withCount('products')->get()]);
    }
}
