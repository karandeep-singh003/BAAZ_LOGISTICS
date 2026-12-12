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
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <input class="form-control form-control-lg" type="search" placeholder="{{ __('Search city or state…') }}" aria-label="{{ __('Search branches') }}" data-branch-search>
                </div>
            </div>
            @foreach ($byState as $state => $list)
                <div class="mb-5" data-state>
                    <h2 class="h4 mb-3">{{ $state }} <span class="text-steel fs-6">({{ $list->count() }})</span></h2>
                    <div class="row g-3">
                        @foreach ($list as $b)
                            <div class="col-md-6 col-lg-4" data-branch="{{ strtolower($b->city.' '.$b->state) }}">
                                <a class="card-svc p-4" href="{{ lroute('branches.show', $b->slug) }}">
                                    <div class="d-flex justify-content-between"><span class="badge-soft text-uppercase">{{ $b->type === 'hq' ? __('Head office') : __(ucfirst($b->type)) }}</span><i class="bi bi-geo-alt-fill text-amber fs-5"></i></div>
                                    <h3 class="h5 mt-3 mb-1" style="font-family:inherit;font-weight:800">{{ $b->name }}</h3>
                                    <p class="small mb-2">{{ $b->address }}</p>
                                    <div class="small"><i class="bi bi-telephone me-1"></i>{{ $b->phone }}</div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
