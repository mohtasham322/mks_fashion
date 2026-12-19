{{--
    Meta Pixel (browser half of the Conversions API setup — see App\Support\MetaPixel).
    Included twice by the storefront layout: part "head" loads the Pixel, part "events" (end of <body>)
    fires the events this page tracked, each with the same eventID as its server copy.
--}}
@php($meta = app(\App\Support\MetaPixel::class))
@if ($meta->enabled())
    @if (($part ?? 'head') === 'head')
        @php($meta->rememberClickId())
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
            document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($meta::pixelId()), @json((object) $meta->matchKeys()));
            fbq('track', 'PageView');
            // Events from Livewire actions (App\Livewire\Concerns\TracksMeta)
            window.addEventListener('meta-track', function (e) {
                var d = e.detail || {};
                if (d.event) fbq('track', d.event, d.data || {}, { eventID: d.id });
            });
        </script>
    @else
        @if ($events = $meta->pending())
            <script>
                @foreach ($events as $e)
                fbq('track', @json($e['event']), @json((object) $e['data']), { eventID: @json($e['id']) });
                @endforeach
            </script>
        @endif
        <noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ urlencode($meta::pixelId()) }}&amp;ev=PageView&amp;noscript=1"></noscript>
    @endif
@endif
