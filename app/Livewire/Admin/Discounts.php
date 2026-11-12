<?php

namespace App\Livewire\Admin;

use App\Enums\DiscountType;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Discount;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/** Discounts / coupons (admin/discounts.js): list, create, edit, activate / deactivate, delete. */
class Discounts extends Component
{
    use AdminComponent;

    public bool $editing = false;

    public ?int $editId = null;

    public array $f = [];

    protected function permission(): ?Permission
    {
        return Permission::Discounts;
    }

    #[On('discount-new')]
    public function create(): void
    {
        $this->resetValidation();
        $this->editId = null;
        $this->f = ['code' => '', 'description' => '', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 0, 'active' => true, 'expires_at' => now()->addDays(30)->toDateString(), 'usage_limit' => ''];
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $d = Discount::findOrFail($id);
        $this->resetValidation();
        $this->editId = $d->id;
        $this->f = [
            'code' => $d->code, 'description' => (string) $d->description, 'type' => $d->type->value, 'value' => (float) $d->value,
            'min_subtotal' => (float) $d->min_subtotal, 'active' => $d->active, 'expires_at' => $d->expires_at?->toDateString() ?? '',
            'usage_limit' => $d->usage_limit ?? '',
        ];
        $this->editing = true;
    }

    public function close(): void
    {
        $this->editing = false;
    }

    public function save(): void
    {
        $this->f['code'] = Str::upper(preg_replace('/\s+/', '', (string) $this->f['code']));
        $this->validate([
            'f.code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('discounts', 'code')->ignore($this->editId)],
            'f.type' => ['required', Rule::enum(DiscountType::class)],
            'f.value' => ['required', 'numeric', 'gt:0', $this->f['type'] === 'percent' ? 'max:100' : 'max:9999999'],
            'f.min_subtotal' => ['nullable', 'numeric', 'min:0'],
            'f.expires_at' => ['nullable', 'date'],
            'f.usage_limit' => ['nullable', 'integer', 'min:1'],
            'f.description' => ['nullable', 'string', 'max:255'],
        ], [
            'f.code.required' => 'Enter a coupon code.',
            'f.code.min' => 'Codes need at least 3 characters.',
            'f.code.regex' => 'Use letters, numbers, dashes or underscores only.',
            'f.code.unique' => 'Another coupon already uses this code.',
            'f.value.gt' => 'Enter a discount above 0.',
            'f.value.max' => 'A percentage discount can’t be more than 100%.',
        ]);

        $d = $this->editId ? Discount::findOrFail($this->editId) : new Discount;
        $d->fill([
            'code' => $this->f['code'], 'description' => trim((string) $this->f['description']) ?: null, 'type' => $this->f['type'],
            'value' => (float) $this->f['value'], 'min_subtotal' => (float) ($this->f['min_subtotal'] ?: 0),
            'active' => (bool) $this->f['active'], 'expires_at' => $this->f['expires_at'] ?: null,
            'usage_limit' => $this->f['usage_limit'] === '' || $this->f['usage_limit'] === null ? null : (int) $this->f['usage_limit'],
        ])->save();

        $this->editing = false;
        $this->toast('Coupon saved.');
    }

    public function toggle(int $id): void
    {
        $d = Discount::findOrFail($id);
        $d->update(['active' => ! $d->active]);
        $this->toast($d->code.($d->active ? ' activated.' : ' deactivated.'));
    }

    public function delete(int $id): void
    {
        $d = Discount::findOrFail($id);
        $d->delete();
        $this->toast('Coupon '.$d->code.' deleted.');
    }

    public function render()
    {
        return view('livewire.admin.discounts', ['discounts' => Discount::orderByDesc('active')->orderBy('code')->get()]);
    }
}
