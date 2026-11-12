<?php

namespace App\Livewire\Admin\Orders;

use App\Enums\ArtworkStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Services\Admin\OrderWorkflow;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Admin order detail (admin/order.js). */
class Show extends Component
{
    use AdminComponent;

    #[Locked]
    public int $orderId;

    public string $newStatus = '';

    public string $statusNote = '';

    public bool $notify = true;

    public string $note = '';

    protected function permission(): ?Permission
    {
        return Permission::Orders;
    }

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
        $this->newStatus = $order->status->value;
    }

    private function order(): Order
    {
        return Order::with(['items.product', 'items.artwork', 'artwork.item', 'histories', 'internalNotes', 'customer'])->findOrFail($this->orderId);
    }

    public function updateStatus(OrderWorkflow $wf): void
    {
        $st = OrderStatus::tryFrom($this->newStatus);
        if (! $st) {
            return;
        }
        $wf->setStatus($this->order(), $st, $this->statusNote, $this->staff(), $this->notify);
        $this->statusNote = '';
        $this->toast('Status updated to '.$st->label().'.');
    }

    public function quickNext(OrderWorkflow $wf): void
    {
        $order = $this->order();
        $flow = OrderStatus::flow();
        $i = array_search($order->status, $flow, true);
        if ($i === false || ! isset($flow[$i + 1])) {
            return;
        }
        $wf->setStatus($order, $flow[$i + 1], 'Quick status update.', $this->staff());
        $this->newStatus = $flow[$i + 1]->value;
        $this->toast('Order moved forward to '.$flow[$i + 1]->label().'.');
    }

    public function setPayment(string $status, OrderWorkflow $wf): void
    {
        $st = PaymentStatus::tryFrom($status);
        if ($st) {
            $wf->setPayment($this->order(), $st, $this->staff());
            $this->toast('Payment status: '.$st->label().'.');
        }
    }

    public function addNote(OrderWorkflow $wf): void
    {
        $this->validate(['note' => ['required', 'string', 'max:2000']], ['note.required' => 'Write a note first.']);
        $wf->addNote($this->order(), $this->note, $this->staff());
        $this->note = '';
        $this->toast('Note added.');
    }

    public function render()
    {
        $order = $this->order();
        $flow = OrderStatus::flow();
        $i = array_search($order->status, $flow, true);

        return view('livewire.admin.orders.show', [
            'order' => $order,
            'next' => $i !== false ? ($flow[$i + 1] ?? null) : null,
            'pendingArt' => $order->artwork->where('status', '!=', ArtworkStatus::Approved)->count(),
            'shipping' => ShippingMethod::query()->firstWhere('code', $order->shipping_method),
        ]);
    }
}
