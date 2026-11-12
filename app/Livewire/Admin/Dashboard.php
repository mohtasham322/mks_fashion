<?php

namespace App\Livewire\Admin;

use App\Enums\ArtworkStatus;
use App\Enums\CatalogStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\ArtworkFile;
use App\Models\InventoryLevel;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Quote;
use Livewire\Component;

/** Admin dashboard: KPIs, 14-day sales, status mix, open production, queues, low stock (api.js admin.dashboard). */
class Dashboard extends Component
{
    use AdminComponent;

    public function render()
    {
        $now = now();
        $live = Order::query()->where('status', '!=', OrderStatus::Cancelled);
        $cur = (clone $live)->where('created_at', '>=', $now->copy()->subDays(30));
        $prev = (clone $live)->whereBetween('created_at', [$now->copy()->subDays(60), $now->copy()->subDays(30)]);
        $sales30 = (float) (clone $cur)->sum('total');
        $orders30 = (clone $cur)->count();

        // 14-day series
        $start = today()->subDays(13);
        $daily = (clone $live)->where('created_at', '>=', $start)->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString());
        $series = [];
        for ($d = $start->copy(); $d <= today(); $d->addDay()) {
            $day = $daily->get($d->toDateString(), collect());
            $series[] = ['date' => $d->copy(), 'total' => (float) $day->sum('total'), 'count' => $day->count()];
        }

        $threshold = (int) setting('store.lowStockThreshold', 5);
        $lowStock = InventoryLevel::query()->with('product:id,name,purchase_type,status')->where('qty', '<=', $threshold)
            ->whereHas('product', fn ($q) => $q->where('status', CatalogStatus::Active))->orderBy('qty')->get();

        $openItems = OrderItem::query()->whereHas('order', fn ($q) => $q->whereIn('status', [OrderStatus::PendingReview, OrderStatus::Confirmed, OrderStatus::InProduction]))->get();

        $top = OrderItem::query()->selectRaw('name, SUM(line_total) as total')
            ->whereHas('order', fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled)->where('created_at', '>=', $now->copy()->subDays(30)))
            ->groupBy('name')->orderByDesc('total')->limit(5)->get();

        $artPending = ArtworkFile::query()->where('status', '!=', ArtworkStatus::Approved);

        return view('livewire.admin.dashboard', [
            'sales30' => $sales30,
            'salesPrev30' => (float) (clone $prev)->sum('total'),
            'orders30' => $orders30,
            'ordersPrev30' => (clone $prev)->count(),
            'avgOrder' => $orders30 ? round($sales30 / $orders30) : 0,
            'openOrders' => Order::query()->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Shipped])->count(),
            'pendingQuotes' => Quote::query()->whereIn('status', QuoteStatus::pending())->count(),
            'newQuotes' => Quote::query()->where('status', QuoteStatus::New)->count(),
            'artworkPending' => (clone $artPending)->count(),
            'artworkNeedsAction' => ArtworkFile::query()->needsStaffAction()->count(),
            'lowStock' => $lowStock,
            'series' => $series,
            'maxDay' => max(1, max(array_column($series, 'total'))),
            'statusCounts' => Order::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
            'openProduction' => Order::summariseItems($openItems),
            'topProducts' => $top,
            'recentOrders' => Order::query()->with('customer:id,name')->latest()->limit(6)->get(),
            'recentQuotes' => Quote::query()->with('items')->whereIn('status', QuoteStatus::pending())->latest()->limit(5)->get(),
            'artworkQueue' => (clone $artPending)->with(['order:id,number', 'customer:id,name'])->latest('updated_at')->limit(5)->get(),
        ]);
    }
}
