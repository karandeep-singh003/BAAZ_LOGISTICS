@extends('layouts.site', [
    'title' => __('Logistics & transport services in :city', ['city' => $branch->city]).' · '.$branch->name,
    'description' => __('BAAZ Logistics :city: :address. Call :phone for FTL, PTL, express and warehousing in :area.', ['city' => $branch->city, 'address' => $branch->address, 'phone' => $branch->phone, 'area' => $branch->city]),
])

@push('head')
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'LocalBusiness', '@id' => url()->current(),
        'name' => $branch->name, 'image' => img('yard-docks', 1024), 'telephone' => $branch->phone, 'email' => $branch->email,
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $branch->address, 'addressLocality' => $branch->city, 'addressRegion' => $branch->state, 'postalCode' => $branch->pincode, 'addressCountry' => 'IN'],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $branch->lat, 'longitude' => $branch->lng],
        'openingHours' => $branch->type === 'branch' ? 'Mo-Sa 09:00-19:00' : 'Mo-Su 00:00-23:59',
        'parentOrganization' => ['@type' => 'Organization', 'name' => config('baaz.company.legal_name')],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @include('partials.page-hero', [
        'kicker' => $branch->type === 'hq' ? __('Head office') : ($branch->type === 'hub' ? __('Regional hub') : __('Branch')),
        'image' => $branch->type === 'branch' ? 'road-truck' : 'yard-docks', 'compact' => true,
        'title' => __('BAAZ Logistics in :city', ['city' => $branch->city]),
        'lead' => tr($branch, 'intro'),
        'crumbs' => [[__('Branches'), lroute('branches.index')], [$branch->city, null]],
    ])

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5">
                    <div class="form-card">
                        <h2 class="h4 mb-4">{{ $branch->name }}</h2>
                        <p class="d-flex gap-3"><i class="bi bi-geo-alt-fill text-amber fs-5"></i><span>{{ $branch->address }}</span></p>
                        <p class="d-flex gap-3"><i class="bi bi-telephone-fill text-amber fs-5"></i><a class="fw-bold text-decoration-none fs-5" href="tel:{{ preg_replace('/\s/', '', $branch->phone) }}" data-event="call_click" data-label="branch-{{ $branch->slug }}">{{ $branch->phone }}</a></p>
                        <p class="d-flex gap-3"><i class="bi bi-envelope-fill text-amber fs-5"></i><a href="mailto:{{ $branch->email }}">{{ $branch->email }}</a></p>
                        <p class="d-flex gap-3"><i class="bi bi-clock-fill text-amber fs-5"></i><span>{{ $branch->hours }}</span></p>
                        @if ($branch->manager_name)<p class="d-flex gap-3"><i class="bi bi-person-fill text-amber fs-5"></i><span>{{ __('Branch manager') }}: {{ $branch->manager_name }}</span></p>@endif
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a class="btn btn-primary btn-icon" href="{{ $branch->directionsUrl() }}" target="_blank" rel="noopener" data-event="directions_click" data-label="{{ $branch->slug }}"><i class="bi bi-sign-turn-right"></i>{{ __('Get directions') }}</a>
                            <a class="btn btn-outline-primary btn-icon" href="{{ lroute('pickup') }}"><i class="bi bi-box-seam"></i>{{ __('Book a pickup') }}</a>
                            <button class="btn btn-outline-success btn-icon" type="button" data-whatsapp data-event="whatsapp_click" data-label="branch"><i class="bi bi-whatsapp"></i>WhatsApp</button>
                        </div>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-6"><div class="metric-pill w-100"><strong>{{ $branch->pincodes_served }}</strong><span>{{ __('pincodes served directly') }}</span></div></div>
                        @if ($branch->area_sqft)<div class="col-6"><div class="metric-pill w-100"><strong>{{ number_format($branch->area_sqft) }}</strong><span>{{ __('sq ft facility') }}</span></div></div>@endif
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="ratio ratio-4x3 rounded-4 overflow-hidden border">
                        <iframe src="{{ $branch->mapsEmbedUrl() }}" title="{{ __('Map of :name', ['name' => $branch->name]) }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="border:0"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <h2 class="h3 mb-4">{{ __('Services from :city', ['city' => $branch->city]) }}</h2>
                    <div class="row g-3">
                        @foreach ($services as $s)
                            <div class="col-md-6"><a class="card-svc p-3" href="{{ lroute('services.show', $s->slug) }}"><span class="ico"><i class="bi bi-{{ $s->icon }}"></i></span><h3 class="h6 mt-3 mb-1" style="font-family:inherit;font-weight:800">{{ tr($s, 'title') }}</h3><p class="small mb-0">{{ tr($s, 'tagline') }}</p></a></div>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-5">
                    <h2 class="h5 mb-3">{{ __('Areas we cover') }}</h2>
                    <p class="text-steel">{{ $branch->city }}, {{ $branch->state }} · {{ __('pincodes including') }}</p>
                    <div class="d-flex flex-wrap gap-2 mb-4">@foreach ($samplePins as $p)<span class="badge-soft">{{ $p }}</span>@endforeach</div>
                    <h2 class="h5 mb-3">{{ __('Nearby branches') }}</h2>
                    <ul class="list-unstyled">@foreach ($nearby as $n)<li class="mb-2"><a class="link-arrow" href="{{ lroute('branches.show', $n->slug) }}">{{ $n->name }} <i class="bi bi-arrow-right"></i></a></li>@endforeach</ul>
                </div>
            </div>
        </div>
    </section>
    @include('partials.cta', ['title' => __('Shipping from :city? Get a price now.', ['city' => $branch->city])])
@endsection
