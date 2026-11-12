<?php

namespace App\Livewire\Admin\Customers;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin customers list (admin/customers.js). Staff accounts are excluded. */
class Index extends Component
{
    use AdminComponent, WithPagination;

    public const SORTS = ['spent' => 'Total spent', 'recent' => 'Most recent order', 'name' => 'Name', 'new' => 'Newest customers'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'spent')]
    public string $sort = 'spent';

    protected function permission(): ?Permission
    {
        return Permission::Customers;
    }

    public function updating($name): void
    {
        if (in_array($name, ['q', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $query = User::customers()
            ->withCount(['orders', 'quotes'])
            ->withSum(['orders as spent' => fn ($o) => $o->where('status', '!=', OrderStatus::Cancelled)], 'total')
            ->withMax('orders as last_order_at', 'created_at');

        if (($term = trim($this->q)) !== '') {
            $like = '%'.$term.'%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhere('company', 'like', $like)->orWhere('city', 'like', $like)->orWhere('phone', 'like', $like));
        }

        match (array_key_exists($this->sort, self::SORTS) ? $this->sort : 'spent') {
            'name' => $query->orderBy('name'),
            'recent' => $query->orderByDesc('last_order_at'),
            'new' => $query->latest(),
            default => $query->orderByDesc('spent')->orderBy('name'),
        };

        return view('livewire.admin.customers.index', ['customers' => $query->paginate(25)]);
    }
}
