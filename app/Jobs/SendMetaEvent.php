<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends one event to the Meta Conversions API. Queued, so a slow Graph API never slows the shop;
 * event_time is set when the event happens, not when this job runs.
 *
 * Network errors, rate limits and Meta 5xx errors are retried; a rejected event (4xx: bad token,
 * bad parameter…) is logged once and dropped. Built by App\Support\MetaPixel::track().
 */
class SendMetaEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> seconds between attempts */
    public array $backoff = [30, 120];

    /** @param  array<string, mixed>  $event  one entry of the CAPI `data` array */
    public function __construct(public array $event) {}

    public function handle(): void
    {
        $pixelId = config('services.meta.pixel_id');
        $token = config('services.meta.access_token');
        if (! $pixelId || ! $token) {
            return;
        }

        // Meta rejects events older than 7 days (and the whole request with them): drop stale ones.
        if ((int) ($this->event['event_time'] ?? 0) < now()->subDays(7)->addHour()->timestamp) {
            return;
        }

        $body = ['data' => [$this->event], 'access_token' => $token];
        if ($code = config('services.meta.test_event_code')) {
            $body['test_event_code'] = $code;
        }

        $response = Http::asJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->post(sprintf('https://graph.facebook.com/%s/%s/events', config('services.meta.api_version', 'v24.0'), $pixelId), $body);

        if ($response->successful()) {
            return;
        }
        if ($response->serverError() || $response->status() === 429) {
            $response->throw();   // the queue retries it
        }

        Log::warning('Meta Conversions API rejected an event', [
            'event' => $this->event['event_name'] ?? null,
            'event_id' => $this->event['event_id'] ?? null,
            'status' => $response->status(),
            'error' => $response->json('error'),
        ]);
    }
}
