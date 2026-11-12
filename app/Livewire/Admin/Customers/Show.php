<?php

namespace App\Livewire\Admin\Customers;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\User;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Admin customer detail (admin/customer.js): KPIs, orders, quotes, profile, tags + staff notes. */
class Show extends Component
{
    use AdminComponent;

    #[Locked]
    public int $customerId;

    public string $tags = '';

    public string $notes = '';

    protected function permission(): ?Permission
    {
        return Permission::Customers;
    }

    public function mount(User $customer): void
    {
        $this->customerId = $customer->id;
        $this->tags = implode(', ', $customer->tags ?? []);
        $this->notes = (string) $customer->notes;
    }

    public function save(): void
    {
        $this->validate(['tags' => ['nullable', 'string', 'max:500'], 'notes' => ['nullable', 'string', 'max:5000']]);
        $tags = collect(explode(',', $this->tags))->map(fn ($t) => trim($t))->filter()->unique()->values()->all();
        User::customers()->findOrFail($this->customerId)->forceFill(['tags' => $tags ?: null, 'notes' => trim($this->notes) ?: null])->save();
        $this->tags = implode(', ', $tags);
        $this->toast('Customer saved.');
    }

    public function render()
    {
        $c = User::customers()->with(['orders' => fn ($q) => $q->with('items')->latest(), 'quotes' => fn ($q) => $q->with('items')->latest()])->findOrFail($this->customerId);
        $paid = $c->orders->where('status', '!=', OrderStatus::Cancelled);
        $spent = (float) $paid->sum('total');

        return view('livewire.admin.customers.show', [
            'c' => $c,
            'spent' => $spent,
            'avg' => $paid->count() ? $spent / $paid->count() : 0,
        ]);
    }
}
