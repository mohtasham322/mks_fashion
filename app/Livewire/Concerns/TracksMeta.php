<?php

namespace App\Livewire\Concerns;

use App\Support\MetaPixel;

/**
 * Meta event from a Livewire action: the server copy is queued, and the browser copy is sent as a
 * `meta-track` window event with the same id (resources/views/partials/meta-pixel.blade.php
 * turns it into fbq('track', …, {eventID})).
 */
trait TracksMeta
{
    protected function trackMeta(string $event, array $customData = [], array $customer = []): void
    {
        $meta = app(MetaPixel::class);
        if (! $meta->enabled()) {
            return;
        }
        $id = $meta->track($event, $customData, $customer, browser: false);
        // Not `event:` — Livewire's dispatch($event, ...$params) already uses that name (PHP fatal error).
        $this->dispatch('meta-track', name: $event, data: $customData, id: $id);
    }
}
