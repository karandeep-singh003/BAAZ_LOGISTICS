{{-- Interactive network map. $branches: collection from PagesController::mapBranches(). --}}
@php
    $hubs = $branches->whereIn('type', ['hq', 'hub']);
    $hq = $branches->firstWhere('type', 'hq');
@endphp
<svg class="india-map" viewBox="0 0 933 1057" role="img" aria-label="{{ __('Map of the BAAZ network across India') }}">
    @include('partials.india-path')
    @if ($hq)
        @foreach ($hubs->where('type', 'hub') as $h)
            @php($mx = ($hq->x + $h->x) / 2 + ($h->y - $hq->y) * 0.12)
            @php($my = ($hq->y + $h->y) / 2 - ($h->x - $hq->x) * 0.12)
            <path class="map-lane" d="M{{ $hq->x }},{{ $hq->y }} Q{{ $mx }},{{ $my }} {{ $h->x }},{{ $h->y }}"/>
        @endforeach
    @endif
    @foreach ($branches->sortBy(fn ($b) => $b->type === 'branch' ? 0 : 1) as $b)
        <g class="map-node {{ $b->type }} {{ str_contains($b->name, 'Regional HQ') ? 'rhq' : '' }}" data-id="{{ $b->id }}" data-region="{{ $b->region }}" tabindex="0" role="button" aria-label="{{ $b->name }}">
            <circle class="halo" cx="{{ $b->x }}" cy="{{ $b->y }}" r="{{ $b->type === 'branch' ? 9 : 15 }}"/>
            <circle class="core" cx="{{ $b->x }}" cy="{{ $b->y }}" r="{{ $b->type === 'branch' ? 4 : ($b->type === 'hq' ? 8 : 6.5) }}"/>
            <text x="{{ $b->x + 14 }}" y="{{ $b->y + 5 }}">{{ $b->city }}{{ $b->type === 'hq' ? ' · HQ' : (str_contains($b->name, 'Regional HQ') ? ' · Regional HQ' : '') }}</text>
        </g>
    @endforeach
</svg>
<script type="application/json">@json($branches->values())</script>
