<?php

namespace App\Livewire\Admin;

use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\ContactMessage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Contact-form inbox: read, reply by email, mark handled. */
class Messages extends Component
{
    use AdminComponent, WithPagination;

    #[Url(except: 'new')]
    public string $status = 'new';

    #[Url(except: '')]
    public string $q = '';

    public ?int $openId = null;

    protected function permission(): ?Permission
    {
        return Permission::Customers;
    }

    public function updating($name): void
    {
        if (in_array($name, ['status', 'q'], true)) {
            $this->resetPage();
            $this->openId = null;
        }
    }

    public function toggle(int $id): void
    {
        $this->openId = $this->openId === $id ? null : $id;
    }

    public function setStatus(int $id, string $status): void
    {
        if (! in_array($status, ['new', 'handled'], true)) {
            return;
        }
        ContactMessage::findOrFail($id)->forceFill(['status' => $status])->save();
        $this->toast($status === 'handled' ? 'Marked as handled.' : 'Moved back to new.');
    }

    public function render()
    {
        $base = ContactMessage::query();
        if (($term = trim($this->q)) !== '') {
            $like = '%'.$term.'%';
            $base->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhere('order_reference', 'like', $like)->orWhere('message', 'like', $like));
        }
        $counts = (clone $base)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('livewire.admin.messages', [
            'messages' => (clone $base)->when(in_array($this->status, ['new', 'handled'], true), fn ($q) => $q->where('status', $this->status))->latest()->paginate(25),
            'counts' => $counts,
        ]);
    }
}
