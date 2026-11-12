{{-- "12 garments · 210 transfers · 2.5 linear m" — production quantities kept apart (productionSummary array) --}}
@props(['summary'])
@php
    $parts = array_filter([
        $summary['garmentPcs'] ? ['shirt', fmt_number($summary['garmentPcs']).' garments'] : null,
        $summary['otherCustomPcs'] ? ['palette', fmt_number($summary['otherCustomPcs']).' printed items'] : null,
        $summary['transferPcs'] ? ['layers', fmt_number($summary['transferPcs']).' transfers'] : null,
        $summary['meters'] ? ['ruler', \App\Services\Pricing\PrintPricingService::lengthText($summary['meters'])] : null,
        $summary['readyPcs'] ? ['tag', fmt_number($summary['readyPcs']).' ready-made'] : null,
        $summary['quotedJobs'] ? ['clipboard', plural($summary['quotedJobs'], 'quoted job')] : null,
    ]);
@endphp
<span class="small" style="display:grid;gap:2px">
    @forelse ($parts as [$icon, $text])
        <span class="nowrap"><x-icon :name="$icon" class="icon--sm" /> {{ $text }}</span>
    @empty
        —
    @endforelse
</span>
