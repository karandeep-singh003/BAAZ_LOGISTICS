@extends('layouts.site', ['overlayNav' => true])

@push('preload')
    <link rel="preload" as="image" href="{{ asset('images/site/hero-poster-1024.webp') }}" imagesrcset="{{ asset('images/site/hero-poster-640.webp') }} 640w, {{ asset('images/site/hero-poster-1024.webp') }} 1024w, {{ asset('images/site/hero-poster-1600.webp') }} 1600w" imagesizes="100vw" fetchpriority="high">
@endpush

@section('content')
    @php($captions = setting('hero_captions', []))
    {{-- ============================================================ 3D scroll story --}}
    <section class="hero-story" data-hero data-frames="{{ asset('frames') }}" aria-label="{{ __('BAAZ truck film') }}">
        <div class="hero-stage">
            <img class="hero-poster" src="{{ asset('images/site/hero-poster-1024.webp') }}"
                 srcset="{{ asset('images/site/hero-poster-640.webp') }} 640w, {{ asset('images/site/hero-poster-1024.webp') }} 1024w, {{ asset('images/site/hero-poster-1600.webp') }} 1600w"
                 sizes="100vw" alt="" fetchpriority="high" width="1600" height="900">
            <canvas class="hero-canvas" aria-hidden="true"></canvas>
            <div class="hero-shade"></div>
            @foreach ($captions as $i => $c)
                <div class="hero-caption" data-from="{{ $c['from'] }}" data-to="{{ $c['to'] }}">
                    <span class="kicker on-dark">{{ __($c['kicker']) }}</span>
                    @if ($i === 0)<h1>{{ __($c['title']) }}</h1>@else<h2>{{ __($c['title']) }}</h2>@endif
                    @if ($c['body'])<p>{{ __($c['body']) }}</p>@endif
                    @if ($i === 0)
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ lroute('quote') }}" class="btn btn-amber btn-lg btn-icon" data-event="cta_quote" data-label="hero"><i class="bi bi-calculator"></i>{{ __('Instant quote') }}</a>
                            <a href="{{ lroute('track') }}" class="btn btn-ghost btn-lg text-white btn-icon"><i class="bi bi-search"></i>{{ __('Track shipment') }}</a>
                        </div>
                    @endif
                </div>
            @endforeach
            <div class="hero-loader">{{ __('Loading film') }}</div>
            <div class="hero-scroll-hint">{{ __('Scroll') }}</div>
            <div class="hero-progress"><span></span></div>
        </div>
    </section>

    {{-- ============================================================ track + quote quick tools --}}
    <section class="bg-paper pb-5">
        <div class="container" style="margin-top:-1px">
            <div class="row g-4 align-items-stretch pt-5">
                <div class="col-lg-7">
                    <div class="tool-card h-100" data-reveal>
                        <ul class="nav tool-tabs" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tTrack" type="button" role="tab"><i class="bi bi-search me-2"></i>{{ __('Track') }}</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tCover" type="button" role="tab"><i class="bi bi-geo-alt me-2"></i>{{ __('Check pincode') }}</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tPickup" type="button" role="tab"><i class="bi bi-box-seam me-2"></i>{{ __('Pickup') }}</button></li>
                        </ul>
                        <div class="tab-content p-4 p-lg-5">
                            <div class="tab-pane fade show active" id="tTrack" role="tabpanel">
                                <form action="{{ lroute('track') }}" method="get" data-track-form>
                                    <label class="form-label" for="hNumbers">{{ __('AWB, LR or docket numbers') }} <span class="text-steel fw-normal">· {{ __('up to 25 at once') }}</span></label>
                                    <div class="input-group input-group-lg">
                                        <input class="form-control big-input" id="hNumbers" name="numbers" placeholder="BZ1234567890, BZ…" required>
                                        <button class="btn btn-primary px-4" type="submit">{{ __('Track') }}</button>
                                    </div>
                                    <div class="small text-steel mt-2" data-track-count></div>
                                </form>
                            </div>
                            <div class="tab-pane fade" id="tCover" role="tabpanel">
                                <label class="form-label" for="hPin">{{ __('Do we deliver to your pincode?') }}</label>
                                <input class="form-control form-control-lg big-input" id="hPin" inputmode="numeric" maxlength="6" placeholder="{{ __('6-digit pincode') }}" data-pincode>
                                <div class="pin-hint"></div>
                            </div>
                            <div class="tab-pane fade" id="tPickup" role="tabpanel">
                                <p class="mb-3">{{ __('Schedule a pickup from your door: today, if you book before 2 PM in metro cities.') }}</p>
                                <a href="{{ lroute('pickup') }}" class="btn btn-primary btn-lg btn-icon"><i class="bi bi-calendar-check"></i>{{ __('Book a pickup') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="h-100 rounded-4 p-4 p-lg-5 text-white position-relative overflow-hidden bg-navy" data-reveal="1">
                        <span class="kicker on-dark">{{ __('Instant quote') }}</span>
                        <h2 class="h3 text-white mt-3">{{ __('Know the price before you call.') }}</h2>
                        <p class="opacity-75">{{ __('Itemised rates for part-load, express, cold chain and full trucks, for any of India’s 19,000+ pincodes.') }}</p>
                        <a href="{{ lroute('quote') }}" class="btn btn-amber btn-lg mt-2 btn-icon" data-event="cta_quote" data-label="home-card"><i class="bi bi-calculator"></i>{{ __('Calculate now') }}</a>
                        <i class="bi bi-calculator position-absolute" style="font-size:11rem;right:-1.5rem;bottom:-3rem;opacity:.07"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================ numbers --}}
    <section class="stats-band">
        <div class="container py-4">
            <div class="row text-center text-lg-start">
                @foreach (['stat_years', 'stat_hubs', 'stat_pincodes', 'stat_fleet', 'stat_warehouse', 'stat_ontime'] as $i => $key)
                    @php($st = setting($key))
                    <div class="col-6 col-md-4 col-lg-2 stat" data-reveal="{{ $i }}">
                        <div class="num">{{ $st['value'] ?? '' }}</div>
                        <div class="lbl">{{ __($st['label'] ?? '') }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================ services --}}
    <section class="section">
        <div class="container">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 section-head mw-100">
                <div style="max-width:720px">
                    <span class="kicker">{{ __('What we move') }}</span>
                    <h2 class="mt-3 mb-3">{{ __('One partner for every leg of your supply chain.') }}</h2>
                    <p class="lead mb-0">{{ __('From a single carton to a dedicated fleet, from the factory gate to the port, and from 2–8 °C to a 40 ft trailer.') }}</p>
                </div>
                <a href="{{ lroute('services.index') }}" class="link-arrow">{{ __('All services') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="svc-bento">
                @foreach ($services as $i => $s)
                    <a class="bento-tile bt-{{ $i }}" href="{{ lroute('services.show', $s->slug) }}" data-reveal="{{ $i % 4 }}">
                        <span class="bt-photo" style="background-image:url('{{ img($s->image, $i === 0 ? 1024 : 640) }}')"></span>
                        <span class="bt-shade"></span>
                        <span class="bt-ico"><i class="bi bi-{{ $s->icon }}"></i></span>
                        <span class="bt-body">
                            <h3>{{ tr($s, 'title') }}</h3>
                            <p>{{ tr($s, 'tagline') }}</p>
                            <span class="bt-more">{{ __('Explore') }} <i class="bi bi-arrow-right"></i></span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================ industries --}}
    <section class="section bg-ink text-white">
        <div class="container">
            <div class="section-head">
                <span class="kicker on-dark">{{ __('Industries') }}</span>
                <h2 class="mt-3 mb-3 text-white">{{ __('We speak your industry’s language.') }}</h2>
                <p class="lead text-white-50 mb-0">{{ __('GDP lanes for pharma, festive surge for FMCG, sale-day elasticity for e-commerce and JIT milk-runs for auto.') }}</p>
            </div>
            <div class="row g-4">
                @foreach ($industries as $i => $ind)
                    <div class="col-md-6 col-lg-3" data-reveal="{{ $i }}">
                        <a class="card-img" href="{{ lroute('industries.show', $ind->slug) }}">
                            <img src="{{ img($ind->image, 640) }}" srcset="{{ img($ind->image, 640) }} 640w, {{ img($ind->image, 1024) }} 1024w" sizes="(max-width: 992px) 100vw, 25vw" alt="" loading="lazy">
                            <span class="overlay"></span>
                            <span class="body">
                                <i class="bi bi-{{ $ind->icon }} fs-3 text-amber"></i>
                                <h3 class="h4 mt-2">{{ tr($ind, 'title') }}</h3>
                                <p class="small">{{ tr($ind, 'tagline') }}</p>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================ network teaser --}}
    <section class="section bg-paper">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5" data-reveal>
                    <span class="kicker">{{ __('Network') }}</span>
                    <h2 class="mt-3 mb-3">{{ __('48 hubs. 312 branches. Every state.') }}</h2>
                    <p class="lead">{{ __('Our line-haul runs every evening between hubs, so a docket booked in Ludhiana today is on its way to Chennai tonight.') }}</p>
                    <div class="d-flex flex-wrap gap-3 my-4">
                        <div class="metric-pill"><strong>{{ setting('stat_pincodes')['value'] ?? '' }}</strong><span>{{ __('pincodes served') }}</span></div>
                        <div class="metric-pill"><strong>{{ setting('stat_states')['value'] ?? '' }}</strong><span>{{ __('states & UTs') }}</span></div>
                        <div class="metric-pill"><strong>650+</strong><span>{{ __('FTL lanes') }}</span></div>
                    </div>
                    <a href="{{ lroute('network') }}" class="btn btn-primary btn-lg btn-icon"><i class="bi bi-map"></i>{{ __('Explore the network') }}</a>
                    <a href="{{ lroute('branches.index') }}" class="btn btn-link link-arrow ms-2">{{ __('Find a branch') }} <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="col-lg-7" data-reveal="1">
                    <div class="map-wrap p-3 p-md-4" data-network-map>
                        @include('partials.india-map', ['branches' => $branches])
                        <div class="map-legend mt-2"><span class="l-hub">{{ __('Hub') }}</span><span class="l-branch">{{ __('Branch') }}</span><span class="l-lane">{{ __('Daily line-haul') }}</span></div>
                        <div data-map-panel class="d-none"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================ case studies --}}
    <section class="section">
        <div class="container">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-5">
                <div style="max-width:720px">
                    <span class="kicker">{{ __('Proof, in numbers') }}</span>
                    <h2 class="mt-3 mb-0">{{ __('Results our clients measure.') }}</h2>
                </div>
                <a href="{{ lroute('case-studies.index') }}" class="link-arrow">{{ __('All case studies') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row g-4">
                @foreach ($cases as $i => $c)
                    @php($r = $c->results[0] ?? null)
                    <div class="col-lg-4" data-reveal="{{ $i }}">
                        <a href="{{ lroute('case-studies.show', $c->slug) }}" class="card-svc">
                            <span class="badge-soft align-self-start">{{ tr($c->industry, 'title') }}</span>
                            @if ($r)
                                <div class="d-flex align-items-baseline gap-2 mt-4">
                                    <span class="text-steel text-decoration-line-through">{{ $r['before'] }}</span>
                                    <i class="bi bi-arrow-right text-amber"></i>
                                    <span class="font-display fs-1 text-primary lh-1">{{ $r['after'] }}</span>
                                </div>
                                <div class="small text-steel fw-bold text-uppercase mt-1" style="letter-spacing:.08em">{{ $r['label'] }}</div>
                            @endif
                            <h3 class="h5 mt-3" style="font-family:inherit;font-weight:800">{{ tr($c, 'title') }}</h3>
                            <span class="link-arrow">{{ __('Read the story') }} <i class="bi bi-arrow-right"></i></span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================ fleet visual split --}}
    @php($fleetImg = setting('home_fleet_image')['image'] ?? 'fleet-front')
    <section class="section pt-0">
        <div class="container">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-7" data-reveal>
                    <div class="media-frame fleet-frame">
                        <img src="{{ img($fleetImg, 1600) }}" srcset="{{ img($fleetImg, 1024) }} 1024w, {{ img($fleetImg, 1600) }} 1600w" sizes="(max-width: 992px) 100vw, 58vw" alt="{{ __('A BAAZ container truck') }}" loading="lazy" width="1600" height="810">
                        <div class="fleet-chip c1"><i class="bi bi-truck"></i><strong>{{ setting('stat_fleet')['value'] ?? '' }}</strong><span>{{ __('own vehicles') }}</span></div>
                        <div class="fleet-chip c2"><i class="bi bi-buildings"></i><strong>4.2M</strong><span>{{ __('sq ft warehousing') }}</span></div>
                        <div class="fleet-chip c3"><i class="bi bi-broadcast"></i><strong>100%</strong><span>{{ __('GPS tracked') }}</span></div>
                    </div>
                </div>
                <div class="col-lg-5" data-reveal="1">
                    <span class="kicker">{{ __('Fleet & infrastructure') }}</span>
                    <h2 class="mt-3 mb-4 fleet-title">{{ __('Our own trucks. Our own docks.') }}</h2>
                    <div class="feature-rows">
                        <div><i class="bi bi-truck-front"></i><p><strong>{{ __('Electric vans to 40 ft trailers') }}</strong>{{ __('1,250+ owned vehicles plus 3,800 vetted partner trucks.') }}</p></div>
                        <div><i class="bi bi-boxes"></i><p><strong>{{ __('Grade-A warehouses') }}</strong>{{ __('4.2 million sq ft across 21 cities.') }}</p></div>
                        <div><i class="bi bi-shield-check"></i><p><strong>{{ __('Safety built in') }}</strong>{{ __('AIS-140 GPS and panic buttons on every owned truck.') }}</p></div>
                        <div><i class="bi bi-display"></i><p><strong>{{ __('24×7 control tower') }}</strong>{{ __('Gurugram team watching every trip, every minute.') }}</p></div>
                    </div>
                    <a href="{{ lroute('fleet') }}" class="btn btn-primary btn-lg mt-3 btn-icon"><i class="bi bi-arrow-right-circle"></i>{{ __('See the fleet') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================ certifications + ESG --}}
    <section class="section bg-paper">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-6" data-reveal>
                    <span class="kicker">{{ __('Trust') }}</span>
                    <h2 class="mt-3 mb-4">{{ __('Certified, insured and audited.') }}</h2>
                    <div class="row g-3">
                        @foreach ($certs->take(6) as $c)
                            <div class="col-sm-6">
                                <div class="cert"><span class="ico"><i class="bi bi-{{ $c->icon }}"></i></span><div><h4>{{ $c->name }}</h4><p>{{ \Illuminate\Support\Str::limit(tr($c, 'description'), 70) }}</p></div></div>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ lroute('certifications') }}" class="link-arrow mt-4">{{ __('All certifications') }} <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="col-lg-6" data-reveal="1">
                    <div class="rounded-4 p-4 p-lg-5 h-100 text-white" style="background:linear-gradient(150deg,#0f3d2e,#0b1424)">
                        <span class="kicker on-dark">{{ __('Sustainability') }}</span>
                        <h2 class="mt-3 mb-3 text-white">{{ __('Moving more, emitting less.') }}</h2>
                        <p class="text-white-50">{{ __('Carbon reporting per shipment for our enterprise clients, electric first- and last-mile, and solar-powered warehouses.') }}</p>
                        <div class="row g-3 mt-2">
                            @foreach ($esg as $m)
                                <div class="col-6">
                                    <div class="tile tile-dark">
                                        <i class="bi bi-{{ $m->icon }} ico"></i>
                                        <div class="font-display fs-2 mt-2">{{ $m->value }}<span class="fs-6 ms-1">{{ $m->unit }}</span></div>
                                        <p class="small">{{ tr($m, 'label') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <a href="{{ lroute('sustainability') }}" class="btn btn-ghost text-white mt-4">{{ __('Our ESG report') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================ careers + partners --}}
    <section class="section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6" data-reveal>
                    <a class="card-img" href="{{ lroute('careers.index') }}" style="min-height:300px">
                        <img src="{{ img('careers-driver', 1024) }}" alt="" loading="lazy"><span class="overlay"></span>
                        <span class="body"><span class="badge-amber">{{ __('Hiring 150+ drivers') }}</span><h3 class="mt-3">{{ __('Drive with BAAZ') }}</h3><p>{{ __('Salary on the 1st, insurance for your family, home every 10–12 days. Apply in Hindi, Punjabi, Marathi or Gujarati.') }}</p></span>
                    </a>
                </div>
                <div class="col-lg-6" data-reveal="1">
                    <a class="card-img" href="{{ lroute('partner') }}" style="min-height:300px">
                        <img src="{{ img('yard-docks', 1024) }}" alt="" loading="lazy"><span class="overlay"></span>
                        <span class="body"><span class="badge-amber">{{ __('Fleet owners') }}</span><h3 class="mt-3">{{ __('Attach your trucks') }}</h3><p>{{ __('Steady loads on 650+ lanes, payment in 15 days, fuel cards and toll tags. Onboard online in 10 minutes.') }}</p></span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    @include('partials.cta')
@endsection
