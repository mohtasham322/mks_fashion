<?php

namespace App\Livewire\Admin\Orders;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Order;
use App\Services\Admin\OrderWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin orders list (admin/orders.js): search, status/payment/type/date filters, inline status change, CSV export. */
class Index extends Component
{
    use AdminComponent, WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $payment = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    protected function permission(): ?Permission
    {
        return Permission::Orders;
    }

    public function updating($name): void
    {
        if ($name !== 'page' && $name !== 'paginators') {
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset('q', 'status', 'payment', 'type', 'from', 'to');
        $this->resetPage();
    }

    public function setStatus(int $id, string $status, OrderWorkflow $wf): void
    {
        $order = Order::findOrFail($id);
        $st = OrderStatus::from($status);
        $wf->setStatus($order, $st, 'Status changed from order list.', $this->staff());
        $this->toast($order->number.' → '.$st->label().'.');
    }

    private function query(): Builder
    {
        $q = Order::query()->with(['customer:id,name,company', 'items', 'artwork:id,order_id,status']);

        if ($this->status !== '' && OrderStatus::tryFrom($this->status)) {
            $q->where('status', $this->status);
        }
        if ($this->payment !== '' && PaymentStatus::tryFrom($this->payment)) {
            $q->where('payment_status', $this->payment);
        }
        match ($this->type) {
            'custom' => $q->whereHas('items', fn ($i) => $i->where('order_type', OrderType::Custom)),
            'print' => $q->whereHas('items', fn ($i) => $i->whereIn('order_type', [OrderType::Transfer, OrderType::Meter])),
            'standard' => $q->whereDoesntHave('items', fn ($i) => $i->where('order_type', '!=', OrderType::Standard)),
            default => null,
        };
        if ($this->from) {
            $q->whereDate('created_at', '>=', $this->from);
        }
        if ($this->to) {
            $q->whereDate('created_at', '<=', $this->to);
        }
        if (($term = trim($this->q)) !== '') {
            $like = '%'.$term.'%';
            $q->where(fn ($w) => $w->where('number', 'like', $like)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('company', 'like', $like))
                ->orWhereHas('items', fn ($i) => $i->where('name', 'like', $like)));
        }

        return $q->latest();
    }

    public function export(): StreamedResponse
    {
        $rows = $this->query()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Date', 'Customer', 'Email', 'Production', 'Payment', 'Payment method', 'Delivery', 'Subtotal', 'Discount', 'Shipping', 'Total']);
            foreach ($rows as $o) {
                fputcsv($out, [
                    $o->number, $o->created_at->format('Y-m-d H:i'), $o->contact['name'] ?? $o->customer?->name, $o->contact['email'] ?? '',
                    $o->status->label(), $o->payment_status->label(), $o->payment_method->label(), $o->shipping_method,
                    $o->subtotal, $o->discount_total, $o->shipping_total, $o->total,
                ]);
            }
            fclose($out);
        }, 'orders-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        $base = $this->query();
        $sum = (float) (clone $base)->reorder()->where('status', '!=', OrderStatus::Cancelled)->sum('total');

        return view('livewire.admin.orders.index', [
            'orders' => $base->paginate(25),
            'sum' => $sum,
        ]);
    }
}
