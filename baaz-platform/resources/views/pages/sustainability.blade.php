@extends('layouts.site', ['title' => __('Sustainability & ESG'), 'description' => __('EV fleet, carbon reporting per shipment, solar warehouses and driver welfare at BAAZ Logistics.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Sustainability'), 'image' => 'esg-solar',
        'title' => __('Moving India’s freight, with a smaller footprint.'),
        'lead' => __('Targets, not slogans: we publish what we measure, and we give enterprise clients the emissions data for every shipment.'),
        'crumbs' => [[__('Company'), lroute('about')], [__('Sustainability'), null]],
    ])

    <section class="section">
        <div class="container">
            <div class="row g-4">
                @foreach ($metrics as $m)
                    <div class="col-6 col-lg-3" data-reveal="{{ $loop->index % 4 }}">
                        <div class="tile text-center py-4">
                            <i class="bi bi-{{ $m->icon }} ico fs-2"></i>
                            <div class="font-display text-primary mt-2" style="font-size:2.4rem">{{ $m->value }}<span class="fs-5 ms-1">{{ $m->unit }}</span></div>
                            <p>{{ tr($m, 'label') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <span class="kicker">{{ __('Environment') }}</span>
                    <h2 class="mt-3">{{ __('Our roadmap to 2030') }}</h2>
                    <p class="text-steel">{{ __('Baseline FY2022. Progress reported annually and reviewed by the board.') }}</p>
                </div>
                <div class="col-lg-8">
                    @foreach ([[__('Electric first & last mile'), __('100% of intra-city pickups in 8 metros on EVs'), 38], [__('CO₂ per tonne-km'), __('−40% vs FY2022'), 55], [__('Renewable electricity at warehouses'), __('80% of consumption'), 51], [__('BS-VI or cleaner own fleet'), __('100% of owned trucks'), 88]] as [$t, $target, $pct])
                        <div class="mb-4">
                            <div class="d-flex justify-content-between fw-bold"><span>{{ $t }}</span><span class="text-steel fw-normal small">{{ __('Target') }}: {{ $target }}</span></div>
                            <div class="progress mt-2" role="progressbar" style="height:10px" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div>
                            <div class="small text-steel mt-1">{{ $pct }}% {{ __('of the way') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-5 align-items-center mb-5">
                <div class="col-lg-6"><div class="media-frame"><img src="{{ img('esg-ev', 1024) }}" alt="{{ __('Electric delivery van charging') }}" loading="lazy"><div class="media-badge"><strong>{{ $ev?->fleet_count ?? 320 }}</strong>{{ __('electric vans in first & last mile') }}</div></div></div>
                <div class="col-lg-6">
                    <span class="kicker">{{ __('Electric first & last mile') }}</span>
                    <h2 class="mt-3 mb-3">{{ __('City pickups and deliveries, without the exhaust.') }}</h2>
                    <p class="text-steel">{{ __('Our electric vans run intra-city pickups in Delhi NCR, Bengaluru and Pune, charged at our hubs from rooftop solar.') }}</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-lg-4"><div class="tile"><i class="bi bi-file-earmark-bar-graph ico"></i><h4>{{ __('Carbon reporting for clients') }}</h4><p>{{ __('Shipment-level CO₂e (GLEC framework) in your portal MIS, ready for your BRSR and Scope 3 disclosures.') }}</p></div></div>
                <div class="col-lg-4"><div class="tile"><i class="bi bi-people ico"></i><h4>{{ __('Social') }}</h4><p>{{ __('Driver welfare: insurance for families, rest-houses at every hub, children’s scholarships. 19% women in our warehouses.') }}</p></div></div>
                <div class="col-lg-4"><div class="tile"><i class="bi bi-bank ico"></i><h4>{{ __('Governance') }}</h4><p>{{ __('Independent directors on the board, a whistle-blower policy and an annual third-party VAPT of our platform.') }}</p></div></div>
            </div>
        </div>
    </section>
    @include('partials.cta', ['kicker' => __('Green logistics'), 'title' => __('Want emissions data for your shipments?'), 'text' => __('Ask your account manager to switch on carbon reporting in your MIS.')])
@endsection
