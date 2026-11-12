<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Admin\OrderWorkflow;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Production jobs (admin/production.js): one job per order line with its exact print specification.
 * Garments, transfer pieces and printing length are summarised separately; production, artwork approval
 * and payment are shown side by side — never merged. Read model over order_items.
 */
class Production extends Component
{
    use AdminComponent;

    public const TYPES = [
        'custom' => 'Printed garments & products',
        'transfer' => 'Transfers / stickers (pcs)',
        'meter' => 'By the metre (linear m)',
        'standard' => 'Ready-made picks',
        'quote' => 'Quoted jobs',
    ];

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: 'open')]
    public string $status = 'open';

    #[Url(except: '')]
    public string $q = '';

    protected function permission(): ?Permission
    {
        return Permission::Orders;
    }

    public function setStatus(int $orderId, string $status, OrderWorkflow $wf): void
    {
        $order = Order::findOrFail($orderId);
        $st = OrderStatus::from($status);
        $wf->setStatus($order, $st, 'Updated from production jobs.', $this->staff());
        $this->toast($order->number.' → '.$st->label().' (whole order).');
    }

    public function render()
    {
        $items = OrderItem::query()
            ->with(['order.customer:id,name', 'artwork', 'product'])
            ->where('order_type', '!=', OrderType::Service)
            ->whereHas('order', function ($o) {
                $o->where('status', '!=', OrderStatus::Cancelled);
                if ($this->status === 'open' || $this->status === '') {
                    $o->whereIn('status', OrderStatus::open());
                } elseif ($this->status !== 'all' && OrderStatus::tryFrom($this->status)) {
                    $o->where('status', $this->status);
                }
            });
        if ($this->type !== '' && OrderType::tryFrom($this->type)) {
            $items->where('order_type', $this->type);
        }
        if (($term = trim($this->q)) !== '') {
            $like = '%'.$term.'%';
            $items->where(fn ($w) => $w->where('name', 'like', $like)
                ->orWhereHas('order', fn ($o) => $o->where('number', 'like', $like)->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like))));
        }
        $jobs = $items->get()->sortBy(fn ($i) => $i->order->created_at)->values();

        return view('livewire.admin.production', [
            'jobs' => $jobs->groupBy(fn ($i) => $i->order_type->value),
            'summary' => Order::summariseItems($jobs),
        ]);
    }
}
