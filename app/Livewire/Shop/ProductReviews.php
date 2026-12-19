<?php

namespace App\Livewire\Shop;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Product page reviews: rating summary + distribution, sorted list with "load more",
 * and a "Write a review" form. Buyer reviews are saved unpublished (dated today) and
 * appear once staff publish them in Admin → Reviews.
 */
class ProductReviews extends Component
{
    public const SORTS = ['newest' => 'Newest', 'highest' => 'Highest rated', 'lowest' => 'Lowest rated'];

    public const PER_PAGE = 6;

    #[Locked]
    public int $productId;

    public string $sort = 'newest';

    public int $shown = self::PER_PAGE;

    public bool $writing = false;

    public bool $submitted = false;

    /* form */
    public int $rating = 0;

    public string $name = '';

    public string $email = '';

    public string $title = '';

    public string $body = '';

    /** Honeypot — real visitors never see or fill it. */
    public string $website = '';

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        if ($user = Auth::user()) {
            $this->name = (string) $user->name;
            $this->email = (string) $user->email;
        }
    }

    public function updatedSort(): void
    {
        if (! array_key_exists($this->sort, self::SORTS)) {
            $this->sort = 'newest';
        }
        $this->shown = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->shown += self::PER_PAGE;
    }

    public function openForm(): void
    {
        $this->resetValidation();
        $this->submitted = false;
        $this->writing = true;
    }

    public function closeForm(): void
    {
        $this->writing = false;
    }

    public function submit(): void
    {
        $data = $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'rating.between' => 'Choose a star rating.',
            'rating.required' => 'Choose a star rating.',
            'body.required' => 'Write a few words about the product.',
            'body.min' => 'Your review needs at least 10 characters.',
        ], ['body' => 'review']);

        // Bots fill every field; pretend it worked.
        if ($this->website !== '') {
            $this->finish();

            return;
        }

        $key = 'review:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('body', 'Too many reviews sent — please try again in a few minutes.');

            return;
        }
        RateLimiter::hit($key, 600);

        $product = Product::findOrFail($this->productId);
        $userId = Auth::id();
        $verified = $userId && OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('user_id', $userId))
            ->exists();

        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $userId,
            'name' => trim(preg_replace('/\s+/', ' ', $data['name'])),
            'email' => mb_strtolower(trim($data['email'])),
            'rating' => (int) $data['rating'],
            'title' => trim((string) $data['title']) ?: null,
            'body' => trim($data['body']),
            'reviewed_on' => now()->toDateString(),
            'published' => false,
            'verified' => $verified,
            'source' => 'customer',
        ]);

        $this->finish();
    }

    private function finish(): void
    {
        $this->reset(['rating', 'title', 'body', 'website']);
        $this->writing = false;
        $this->submitted = true;
    }

    public function render()
    {
        $base = ProductReview::published()->where('product_id', $this->productId);

        $dist = (clone $base)->selectRaw('rating, count(*) as c')->groupBy('rating')->pluck('c', 'rating');
        $count = (int) $dist->sum();
        $avg = $count ? round($dist->reduce(fn ($sum, $c, $r) => $sum + $r * $c, 0) / $count, 1) : 0;
        $bars = [];
        foreach ([5, 4, 3, 2, 1] as $r) {
            $n = (int) ($dist[$r] ?? 0);
            $bars[$r] = ['n' => $n, 'pct' => $count ? (int) round($n / $count * 100) : 0];
        }

        $list = match ($this->sort) {
            'highest' => (clone $base)->orderByDesc('rating')->orderByDesc('reviewed_on'),
            'lowest' => (clone $base)->orderBy('rating')->orderByDesc('reviewed_on'),
            default => (clone $base)->orderByDesc('reviewed_on'),
        };

        return view('livewire.shop.product-reviews', [
            'count' => $count,
            'avg' => $avg,
            'bars' => $bars,
            'reviews' => $list->orderByDesc('id')->take($this->shown)->get(),
            'sorts' => self::SORTS,
        ]);
    }
}
