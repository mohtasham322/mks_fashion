<?php

namespace App\Support;

use App\Jobs\SendMetaEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Meta Pixel (browser) + Conversions API (server), deduplicated by event_id.
 *
 * track() queues the server event (App\Jobs\SendMetaEvent) and keeps a browser copy with the same
 * event_id, so Meta counts it once:
 *  - normal page loads: the layout prints pending() as fbq('track', …, {eventID}) calls;
 *  - Livewire actions: use App\Livewire\Concerns\TracksMeta, which sends a `meta-track` browser event.
 *
 * Customer details are normalised + SHA-256 hashed here; client_user_agent, client_ip_address,
 * fbp and fbc are sent as-is (Meta requires those unhashed).
 *
 * Config: config/services.php → meta (META_PIXEL_ID, META_CAPI_ACCESS_TOKEN, META_TEST_EVENT_CODE).
 */
class MetaPixel
{
    private const SESSION_CUSTOMER = 'meta.customer';

    private const SESSION_ANON = 'meta.anon_id';

    private const SESSION_FBC = 'meta.fbc';

    /** Crawlers and link previews: no server events (they would never have a matching browser event). */
    private const BOT_UA = '/bot|crawl|spider|slurp|facebookexternalhit|facebot|preview|headless|lighthouse|curl|wget|python|http-client/i';

    /** Request attribute holding this page's browser events (kept on the request, not on this object). */
    private const PENDING = 'meta.pending';

    public static function pixelId(): ?string
    {
        return config('services.meta.pixel_id') ?: null;
    }

    public function enabled(): bool
    {
        return self::pixelId() !== null;
    }

    public static function currency(): string
    {
        return (string) setting('store.currencyCode', 'PKR');
    }

    /* ======================================================================
     * Tracking
     * ==================================================================== */

    /**
     * @param  array  $customData  Meta custom_data (value, currency, content_ids, contents…)
     * @param  array  $customer  Raw customer fields to match on: email, phone, name | first_name + last_name,
     *                           city, postcode, country, gender, external_id. Merged over what is already known
     *                           (signed-in account, or the details from this browser's last checkout).
     * @param  bool  $browser  Also fire it from the Pixel when this page renders (false for Livewire actions
     *                         and redirects; send the browser copy yourself with the returned id).
     * @return string The event_id (pass it to fbq as eventID for deduplication).
     */
    public function track(string $event, array $customData = [], array $customer = [], ?string $eventId = null, bool $browser = true): string
    {
        $eventId ??= (string) Str::uuid();
        if (! $this->enabled()) {
            return $eventId;
        }
        $customData = self::clean($customData);

        // Tracking must never break the shop: a failure is logged and the customer carries on.
        try {
            if (config('services.meta.access_token') && ! $this->isBot()) {
                SendMetaEvent::dispatch(self::clean([
                    'event_name' => $event,
                    'event_time' => now()->timestamp,
                    'event_id' => $eventId,
                    'event_source_url' => $this->sourceUrl(),
                    'action_source' => 'website',
                    'user_data' => $this->userData($customer),
                    'custom_data' => $customData,
                ]));
            }
        } catch (\Throwable $e) {
            report($e);
        }
        if ($browser) {
            $this->browser($event, $customData, $eventId);
        }

        return $eventId;
    }

    /** Fire an event from the Pixel only (its server copy was sent earlier with the same id). */
    public function browser(string $event, array $customData, string $eventId): void
    {
        $attributes = request()->attributes;
        $attributes->set(self::PENDING, [
            ...(array) $attributes->get(self::PENDING, []),
            ['event' => $event, 'data' => self::clean($customData), 'id' => $eventId],
        ]);
    }

    /** @return list<array{event: string, data: array, id: string}> browser events for this page */
    public function pending(): array
    {
        return (array) request()->attributes->get(self::PENDING, []);
    }

    /**
     * Keep a guest's checkout details (hashed) in the session, so later events from this browser
     * still match the customer.
     */
    public function rememberCustomer(array $customer): void
    {
        session([self::SESSION_CUSTOMER => self::hash($customer)]);
    }

    /** Landing from an ad (?fbclid=…): keep the click id even if the Pixel's _fbc cookie is blocked. */
    public function rememberClickId(): void
    {
        $clickId = request()->query('fbclid');
        if (is_string($clickId) && $clickId !== '' && strlen($clickId) <= 500) {
            session([self::SESSION_FBC => 'fb.1.'.now()->getTimestampMs().'.'.$clickId]);
        }
    }

    /* ======================================================================
     * Customer matching
     * ==================================================================== */

    /**
     * Hashed match keys (em, ph, fn, ln, ct, zp, country, ge, external_id): used for the server
     * events and for the Pixel's advanced matching, so both sides describe the same person.
     */
    public function matchKeys(array $customer = []): array
    {
        $known = ($user = Auth::user()) instanceof User
            ? self::hash(self::customerFromUser($user))
            : (array) session(self::SESSION_CUSTOMER, []);
        $keys = array_merge($known, self::hash($customer));
        $keys['external_id'] ??= hash('sha256', $this->anonymousId());

        return $keys;
    }

    /** Full CAPI user_data block. */
    public function userData(array $customer = []): array
    {
        $req = request();

        return self::clean($this->matchKeys($customer) + [
            'client_ip_address' => $req->ip(),
            'client_user_agent' => $req->userAgent(),
            'fbp' => $this->fbp(),
            'fbc' => $this->fbc(),
        ]);
    }

    public static function customerFromUser(User $user): array
    {
        return [
            'email' => $user->email,
            'phone' => $user->phone,
            'name' => $user->name,
            'city' => $user->city,
            'postcode' => $user->postcode,
            'country' => $user->country,
            'external_id' => 'user-'.$user->id,
        ];
    }

    public static function customerFromOrder(Order $order): array
    {
        return [
            'email' => $order->contact['email'] ?? null,
            'phone' => $order->contact['phone'] ?? null,
            'name' => $order->contact['name'] ?? null,
            'city' => $order->shipping_address['city'] ?? null,
            'postcode' => $order->shipping_address['postcode'] ?? null,
            'country' => $order->shipping_address['country'] ?? null,
            'external_id' => $order->user_id ? 'user-'.$order->user_id : null,
        ];
    }

    /**
     * Normalise and SHA-256 hash customer fields the way Meta expects.
     *
     * @return array<string, string> Meta keys (em, ph, fn, ln, ct, zp, country, ge, external_id)
     */
    public static function hash(array $c): array
    {
        $first = $c['first_name'] ?? null;
        $last = $c['last_name'] ?? null;
        if (! $first && ! empty($c['name'])) {
            $parts = preg_split('/\s+/u', trim((string) $c['name'])) ?: [];
            $first = array_shift($parts);
            $last ??= $parts ? end($parts) : null;
        }

        $email = Str::lower(trim((string) ($c['email'] ?? '')));
        $plain = [
            'em' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            'ph' => self::normalisePhone($c['phone'] ?? null),
            'fn' => self::lettersOnly($first),
            'ln' => self::lettersOnly($last),
            'ct' => self::lettersOnly($c['city'] ?? null),
            'zp' => preg_replace('/[^a-z0-9]/', '', Str::lower((string) ($c['postcode'] ?? ''))) ?: null,
            'country' => self::countryCode($c['country'] ?? null),
            'ge' => match (Str::lower(trim((string) ($c['gender'] ?? '')))) {
                'm', 'male' => 'm',
                'f', 'female' => 'f',
                default => null,
            },
            'external_id' => trim((string) ($c['external_id'] ?? '')) ?: null,
        ];

        return array_map(fn (string $v) => hash('sha256', $v), array_filter($plain, fn ($v) => $v !== null && $v !== ''));
    }

    /** Digits only, with country code: "0300 1234567" / "+92 300 1234567" → "923001234567". */
    public static function normalisePhone(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 11 && str_starts_with($d, '0')) {
            $d = '92'.substr($d, 1);          // Pakistani local format 03xx…
        } elseif (strlen($d) === 10 && str_starts_with($d, '3')) {
            $d = '92'.$d;                     // 3xx… without the leading 0
        }

        return strlen($d) >= 8 ? $d : null;
    }

    private static function lettersOnly(?string $v): ?string
    {
        return preg_replace('/[^\p{L}]/u', '', mb_strtolower(trim((string) $v))) ?: null;
    }

    private static function countryCode(?string $country): ?string
    {
        $c = Str::lower(trim((string) $country));

        return match (true) {
            $c === 'pakistan' || $c === 'pk' => 'pk',
            (bool) preg_match('/^[a-z]{2}$/', $c) => $c,
            default => null,           // "Other — the team will confirm"
        };
    }

    /* ======================================================================
     * custom_data builders
     * ==================================================================== */

    /** One product (ViewContent, AddToCart, AddToWishlist). */
    public static function productData(Product $product, float $value, float $qty = 1): array
    {
        $qty = max(1, (int) ceil($qty));

        return [
            'content_type' => 'product',
            'content_ids' => [(string) $product->id],
            'content_name' => $product->name,
            'content_category' => $product->category?->name,
            'contents' => [['id' => (string) $product->id, 'quantity' => $qty, 'item_price' => round($value / $qty, 2)]],
            'value' => round($value, 2),
            'currency' => self::currency(),
        ];
    }

    /**
     * Several lines (InitiateCheckout, Purchase, multi-line AddToCart).
     *
     * @param  iterable<\App\Models\CartItem|\App\Models\OrderItem>  $lines
     */
    public static function linesData(iterable $lines, float $value, array $extra = []): array
    {
        $contents = [];
        foreach ($lines as $line) {
            $contents[] = [
                'id' => $line->product_id ? (string) $line->product_id : 'custom',
                'quantity' => max(1, (int) ceil((float) $line->qty)),
                'item_price' => round((float) $line->unit_price, 2),
            ];
        }

        return $extra + [
            'content_type' => 'product',
            'content_ids' => array_values(array_unique(array_column($contents, 'id'))),
            'contents' => $contents,
            'num_items' => array_sum(array_column($contents, 'quantity')),
            'value' => round($value, 2),
            'currency' => self::currency(),
        ];
    }

    public static function orderData(Order $order): array
    {
        return self::linesData($order->items, (float) $order->total, ['order_id' => $order->number]);
    }

    /** Fixed id: the server Purchase (sent at checkout) and the browser one (confirmation page) match. */
    public static function purchaseEventId(Order $order): string
    {
        return 'purchase-'.$order->number;
    }

    /* ======================================================================
     * Request helpers
     * ==================================================================== */

    /** The page the visitor is on (Livewire actions post to /livewire/update, so use the Referer there). */
    private function sourceUrl(): string
    {
        $req = request();
        $url = $req->hasHeader('X-Livewire') ? ($req->headers->get('referer') ?: url('/')) : $req->fullUrl();

        return Str::limit($url, 1000, '');
    }

    private function fbp(): ?string
    {
        $v = request()->cookie('_fbp');

        return is_string($v) && str_starts_with($v, 'fb.') ? $v : null;
    }

    private function fbc(): ?string
    {
        $v = request()->cookie('_fbc');
        if (is_string($v) && str_starts_with($v, 'fb.')) {
            return $v;
        }
        $this->rememberClickId();

        return session(self::SESSION_FBC);
    }

    /** Stable id for an anonymous visitor in this session (external_id before we know who they are). */
    private function anonymousId(): string
    {
        if (! session()->has(self::SESSION_ANON)) {
            session([self::SESSION_ANON => 'anon-'.Str::random(32)]);
        }

        return (string) session(self::SESSION_ANON);
    }

    private function isBot(): bool
    {
        $ua = (string) request()->userAgent();

        return $ua === '' || (bool) preg_match(self::BOT_UA, $ua);
    }

    /** Drop null / empty values (Meta rejects some empty fields). */
    private static function clean(array $a): array
    {
        return array_filter($a, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }
}
