<?php

namespace App\Livewire\Admin;

use App\Enums\CatalogStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\InventoryLevel;
use App\Support\Mockup;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Inventory (admin/inventory.js): every tracked variant across products, inline edits, low / out filters. */
class Inventory extends Component
{
    use AdminComponent, WithPagination;

    #[Url(except: 'all')]
    public string $filter = 'all';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    protected function permission(): ?Permission
    {
        return Permission::Products;
    }

    public function updating($name): void
    {
        if (in_array($name, ['filter', 'q', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function setQty(int $id, $qty): void
    {
        if (! is_numeric($qty) || (int) $qty < 0 || (int) $qty > 1000000) {
            $this->toast('Stock must be a whole number, 0 or more.', 'error');

            return;
        }
        $level = InventoryLevel::with('product')->findOrFail($id);
        $level->update(['qty' => (int) $qty]);
        $this->toast('Stock updated: '.$level->product->name.' · '.$this->label($level).' → '.(int) $qty);
    }

    public function adjust(int $id, int $by): void
    {
        if (! in_array($by, [-1, 10, 50], true)) {
            return;
        }
        $level = DB::transaction(function () use ($id, $by) {
            $level = InventoryLevel::with('product')->lockForUpdate()->findOrFail($id);
            $level->update(['qty' => max(0, $level->qty + $by)]);

            return $level;
        });
        $this->toast('Stock updated: '.$level->product->name.' · '.$this->label($level).' → '.$level->qty);
    }

    protected function label(InventoryLevel $l): string
    {
        $parts = explode('|', $l->variant_key);
        if (count($parts) > 1) {
            return Mockup::colorName($parts[0]).' / '.$parts[1];
        }
        foreach ($l->product->options[0]['values'] ?? [] as $v) {
            if (($v['id'] ?? null) === $l->variant_key) {
                return $v['label'];
            }
        }

        return $l->variant_key;
    }

    public function render()
    {
        $th = (int) setting('store.lowStockThreshold', 5);
        $query = InventoryLevel::query()->with('product')
            ->whereHas('product', function ($p) {
                $p->where('status', '!=', CatalogStatus::Archived)
                    ->when(in_array($this->type, ['custom', 'standard'], true), fn ($w) => $w->where('purchase_type', $this->type));
                if (($term = trim($this->q)) !== '') {
                    $p->where('name', 'like', '%'.$term.'%');
                }
            })
            ->when($this->filter === 'low', fn ($w) => $w->where('qty', '<=', $th))
            ->when($this->filter === 'out', fn ($w) => $w->where('qty', '<=', 0));

        $units = (clone $query)->sum('qty');

        return view('livewire.admin.inventory', [
            'levels' => $query->join('products', 'products.id', '=', 'inventory_levels.product_id')
                ->orderBy('products.name')->orderBy('inventory_levels.id')->select('inventory_levels.*')->paginate(50),
            'units' => (int) $units,
            'th' => $th,
            'labelFor' => fn (InventoryLevel $l) => $this->label($l),
        ]);
    }
}
