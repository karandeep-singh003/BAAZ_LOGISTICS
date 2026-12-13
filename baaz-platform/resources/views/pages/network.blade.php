@extends('layouts.site', ['title' => __('Network map: hubs, branches & pincode coverage'), 'description' => __('48 hubs, 312 branches and 19,000+ pincodes. Explore the BAAZ Logistics network and check delivery to your pincode.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Network'), 'image' => 'about-ops', 'compact' => true,
        'title' => __('A national network, run like one fleet.'),
        'lead' => __('Click any hub or branch to see what it handles. Check whether we deliver to your pincode.'),
        'crumbs' => [[__('Network'), null]],
    ])

    <section class="stats-band">
        <div class="container py-3">
            <div class="row">
                @foreach (['stat_hubs', 'stat_branches', 'stat_pincodes', 'stat_states'] as $k)
                    @php($st = setting($k))
                    <div class="col-6 col-lg-3 stat"><div class="num">{{ $st['value'] }}</div><div class="lbl">{{ __($st['label']) }}</div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section bg-ink" data-network-map>
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="map-wrap p-3 p-md-4">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2 region-filter">
                            <div class="btn-group flex-wrap" role="group" aria-label="{{ __('Filter by region') }}">
                                <button class="btn btn-outline-light active" data-region="all" type="button">{{ __('All India') }}</button>
                                @foreach (['north' => __('North'), 'west' => __('West'), 'south' => __('South'), 'east' => __('East'), 'central' => __('Central'), 'northeast' => __('North-East')] as $code => $label)
                                    @if ($regions->has($code))<button class="btn btn-outline-light" data-region="{{ $code }}" type="button">{{ $label }} <span class="opacity-50">{{ $regions[$code] }}</span></button>@endif
                                @endforeach
                            </div>
                        </div>
                        @include('partials.india-map', ['branches' => $branches])
                        <div class="map-legend"><span class="l-hub">{{ __('Hub / HQ') }}</span><span class="l-branch">{{ __('Branch') }}</span><span class="l-lane">{{ __('Daily line-haul from Gurugram') }}</span></div>
                    </div>
                </div>
                <div class="col-lg-4">
                  <div class="map-side d-flex flex-column gap-4">
                    <div class="map-panel" data-map-panel aria-live="polite"></div>
                    <form class="map-panel" data-coverage>
                        <h3 class="h5">{{ __('Check delivery to a pincode') }}</h3>
                        <div class="input-group mt-3">
                            <input class="form-control" name="pin" inputmode="numeric" maxlength="6" placeholder="{{ __('e.g. 560058') }}" aria-label="{{ __('Pincode') }}" required>
                            <button class="btn btn-amber" type="submit">{{ __('Check') }}</button>
                        </div>
                        <div class="small mt-3" data-coverage-out></div>
                    </form>
                  </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-4">
                @foreach ([['clock-history', __('Daily line-haul'), __('Every hub dispatches trunk trucks every evening on fixed schedules.')], ['broadcast', __('24×7 control tower'), __('Live GPS, geofences and exception desk in Gurugram.')], ['diagram-3', __('Hub-and-spoke + direct'), __('Part loads through hubs; full trucks go direct, no transhipment.')], ['signpost-2', __('Partner reach'), __('Partner carriers extend us to remote pincodes and the North-East.')]] as $i => [$ico, $t, $d])
                    <div class="col-md-6 col-lg-3" data-reveal="{{ $i }}"><div class="tile"><i class="bi bi-{{ $ico }} ico"></i><h4>{{ $t }}</h4><p>{{ $d }}</p></div></div>
                @endforeach
            </div>
            <div class="text-center mt-5"><a href="{{ lroute('branches.index') }}" class="btn btn-primary btn-lg btn-icon"><i class="bi bi-buildings"></i>{{ __('See all branches & addresses') }}</a></div>
        </div>
    </section>
    @include('partials.cta')
@endsection
