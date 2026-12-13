@extends('layouts.site', ['title' => __('Branch locator'), 'description' => __('Find a BAAZ Logistics branch or hub near you: address, phone, hours and directions for :n locations.', ['n' => $count])])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Branch locator'), 'image' => 'yard-docks', 'compact' => true,
        'title' => __('Find BAAZ near you.'),
        'lead' => __(':n hubs and branches with full addresses, phone numbers and directions.', ['n' => $count]),
        'crumbs' => [[__('Network'), lroute('network')], [__('Branches'), null]],
    ])
    <section class="section">
        <div class="container">
            <div class="branch-toolbar mb-4">
                <div class="input-group input-group-lg"><span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input class="form-control" type="search" placeholder="{{ __('Search city or state…') }}" aria-label="{{ __('Search branches') }}" data-branch-search></div>
                <div class="branch-legend small"><span class="bl-hq">{{ __('Head office') }}</span><span class="bl-hub">{{ __('Hub') }}</span><span class="bl-branch">{{ __('Branch') }}</span><span class="text-steel">{{ $byState->count() }} {{ __('states & UTs') }}</span></div>
            </div>
            <div class="state-grid">
                @foreach ($byState as $state => $list)
                    @php($main = $list->first())
                    @php($rest = $list->slice(1))
                    <div class="state-card" data-state data-branch="{{ strtolower($state.' '.$list->pluck('city')->implode(' ')) }}">
                        <div class="sc-head">
                            <h2>{{ $state }}</h2>
                            <span class="sc-count">{{ $list->count() }} {{ $list->count() === 1 ? __('location') : __('locations') }}</span>
                        </div>
                        <a class="sc-main t-{{ $main->type }}" href="{{ lroute('branches.show', $main->slug) }}">
                            <span class="sc-type">{{ $main->type === 'hq' ? __('Head office') : __(ucfirst($main->type)) }}</span>
                            <strong>{{ $main->name }}</strong>
                            <span class="small">{{ $main->address }}</span>
                            <span class="small mt-1"><i class="bi bi-telephone me-1"></i>{{ $main->phone }}</span>
                            <i class="bi bi-arrow-up-right sc-go"></i>
                        </a>
                        @if ($rest->isNotEmpty())
                            <details class="sc-more">
                                <summary><span class="show">{{ __('Show :n more in :state', ['n' => $rest->count(), 'state' => $state]) }}</span><span class="hide">{{ __('Hide') }}</span><i class="bi bi-chevron-down"></i></summary>
                                <div class="sc-list">
                                    @foreach ($rest as $b)
                                        <a href="{{ lroute('branches.show', $b->slug) }}" class="t-{{ $b->type }}"><span class="dot"></span><div><strong>{{ $b->name }}</strong><small>{{ $b->phone }}</small></div><i class="bi bi-chevron-right"></i></a>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
