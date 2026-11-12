@php
    use App\Support\Mockup;
    $copy = [
        'garment' => ['Design your print', 'Choose a garment or product, its colour and sizes, add your artwork and see an indicative price. The MKS team checks every file and sends a proof before printing.'],
        'transfers' => ['Order prints only', 'DTF transfers / print stickers by the piece — no garment needed. Upload each design, enter its print size and quantity, and see the indicative price per design.'],
        'meter' => ['Printing by the metre', 'Order printing in linear metres at a chosen roll width. Upload a prepared gang sheet, or individual designs for our team to arrange.'],
        'choose' => ['What would you like to order?', 'Buy garments with your print, order prints only by the piece, or order printing by the linear metre.'],
    ][$path ?? 'choose'];
    $dimUnit = setting('print_only.dimensionUnit', 'cm');
@endphp
<x-layouts.app page="customize" :title="$path ? $copy[0] : 'Choose how to order'" :description="$copy[1]">
    <section class="page-hero">
        <div class="container page-hero__inner" style="padding-bottom:28px">
            <x-breadcrumbs :items="[['Home', route('home')], [$path ? $copy[0] : 'Custom printing builder']]" />
            <h1>{{ $copy[0] }}</h1>
            <p>{{ $copy[1] }}</p>
        </div>
    </section>

    <div class="container">
        <nav class="path-switch" aria-label="What would you like to order?">
            @foreach ($paths as $id => [$label, $icon])
                <a class="path-tab" href="{{ route('customize', ['path' => $id]) }}" @if ($id === $path) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
            @endforeach
        </nav>

        @if ($path === 'garment')
            <livewire:builder.garment-builder :product-id="$productId" :color="$color" :cart-item-id="$cartItemId" :design-id="$designId" />
        @elseif ($path)
            <livewire:builder.print-builder :path="$path" :product="$printProduct" :cart-item-id="$cartItemId" :key="'pb-'.$path" />
        @else
            @php
                $cards = [
                    'garment' => ['Buy a T-shirt with custom printing', 'We supply the garment and print your artwork on it.', ['Choose tees, hoodies or polos', 'Pick colour, sizes and quantity per size', 'Choose print locations and method', 'Proof before printing'], 'Design a printed garment', ['kind' => 'tee', 'color' => 'black', 'graphic' => 'your-design', 'label' => '']],
                    'transfers' => ['Order prints only — DTF transfers / print stickers', 'You have the garments or products; we print your artwork. No shirt, colour or size needed.', ['Upload one or many designs', 'Enter print width × height ('.$dimUnit.')', 'Order pieces per design with quantity discounts', 'Heat transfers, or self-adhesive print stickers where configured'], 'Order transfers by quantity', ['kind' => 'sheet', 'color' => 'clear', 'graphic' => 'gang', 'label' => '']],
                    'meter' => ['Order printing by the metre', 'Pay per linear metre at a chosen roll width — ideal for gang sheets and production runs.', ['Choose material and roll width', 'Upload a prepared gang sheet and the length', 'Or send individual designs for arrangement (layout review)', 'Length tiers for longer runs'], 'Order by linear metre', ['kind' => 'rollup', 'color' => 'white', 'graphic' => 'rollup', 'label' => '']],
                ];
            @endphp
            <div class="path-choices">
                @foreach ($paths as $id => [$label, $icon])
                    @php [$h, $p, $points, $cta, $art] = $cards[$id]; @endphp
                    <a class="path-choice" href="{{ route('customize', ['path' => $id]) }}">
                        <div class="path-choice__art" aria-hidden="true">{!! Mockup::render($art) !!}</div>
                        <span class="badge {{ $id === 'garment' ? 'badge--custom' : 'badge--dark' }}" style="align-self:flex-start"><x-icon :name="$icon" />{{ $id === 'garment' ? 'Garment + print' : 'Prints only' }}</span>
                        <h2>{{ $h }}</h2>
                        <p>{{ $p }}</p>
                        <ul>@foreach ($points as $pt)<li><x-icon name="check" class="icon--sm" /><span>{{ $pt }}</span></li>@endforeach</ul>
                        <span class="arrow-link">{{ $cta }} <x-icon name="arrow-right" class="icon--sm" /></span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
