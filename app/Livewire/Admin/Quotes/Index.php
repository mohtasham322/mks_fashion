<?php

namespace App\Livewire\Admin\Quotes;

use App\Enums\Permission;
use App\Enums\QuoteStatus;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Quote;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin quote requests list (admin/quotes.js). */
class Index extends Component
{
    use AdminComponent, WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    protected function permission(): ?Permission
    {
        return Permission::Quotes;
    }

    public function updating($name): void
    {
        if (in_array($name, ['q', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $base = Quote::query()->with(['items', 'lines']);
        if (($term = trim($this->q)) !== '') {
            $like = '%'.$term.'%';
            $base->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('contact', 'like', $like)
                ->orWhereHas('items', fn ($i) => $i->where('name', 'like', $like)));
        }
        $counts = (clone $base)->get(['id', 'status'])->countBy(fn ($q) => $q->status->value);
        $list = (clone $base)->when($this->status !== '' && QuoteStatus::tryFrom($this->status), fn ($q) => $q->where('status', $this->status))->latest()->paginate(25);

        return view('livewire.admin.quotes.index', ['quotes' => $list, 'counts' => $counts]);
    }
}
