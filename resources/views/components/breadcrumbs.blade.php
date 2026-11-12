{{-- :items="[['Home', route('home')], ['Shop', route('shop')], ['Current page']]" — last item is the current page --}}
@props(['items' => [], 'light' => false])
<nav class="breadcrumbs{{ $light ? ' breadcrumbs--light' : '' }}" aria-label="Breadcrumb">
    <ol>
        @foreach ($items as $i => $item)
            @if ($loop->last)
                <li aria-current="page">{{ $item[0] }}</li>
            @elseif (! empty($item[1]))
                <li><a href="{{ $item[1] }}">{{ $item[0] }}</a></li>
            @else
                <li>{{ $item[0] }}</li>
            @endif
        @endforeach
    </ol>
</nav>
