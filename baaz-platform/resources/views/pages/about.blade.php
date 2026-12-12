@extends('layouts.site', ['title' => __('About BAAZ Logistics'), 'description' => __('From four trucks on one route in 2009 to a national network: the story and leadership of BAAZ Logistics.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('About us'), 'image' => 'gate-real',
        'title' => __('From four trucks on one road to a national network.'),
        'lead' => __('BAAZ means falcon: sharp-eyed, fast and dependable. That is the promise we have kept since :year.', ['year' => config('baaz.company.founded')]),
        'crumbs' => [[__('About'), null]],
    ])

    <section class="section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6">
                    <span class="kicker">{{ __('Our story') }}</span>
                    <h2 class="mt-3 mb-4">{{ __('Built by a transporter, for businesses that cannot afford a missed delivery.') }}</h2>
                    <p class="lead">{{ __('In 2009, Harjeet Singh Bains put four trucks on the Ludhiana–Delhi route with a simple rule: tell the customer the truth about where their goods are. Seventeen years later that rule runs a control tower watching every BAAZ truck in India.') }}</p>
                    <p class="text-steel">{{ __('Today 6,400 people, 48 hubs and 1,250+ owned vehicles move freight for 2,600+ businesses, from family-run distributors to global pharma companies. We are still owner-led, still obsessed with on-time delivery, and still answer the phone.') }}</p>
                </div>
                <div class="col-lg-6">
                    <div class="row g-3">
                        @foreach (['stat_people', 'stat_clients', 'stat_shipments', 'stat_ontime'] as $k)@php($st = setting($k))
                            <div class="col-6"><div class="tile text-center py-4"><div class="font-display fs-1 text-primary">{{ $st['value'] }}</div><p>{{ __($st['label']) }}</p></div></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <span class="kicker">{{ __('Milestones') }}</span>
                    <h2 class="mt-3">{{ __('Seventeen years on the road.') }}</h2>
                </div>
                <div class="col-lg-8">
                    <div class="timeline-h">
                        @foreach ($milestones as $m)
                            <div class="m" data-reveal><div class="y">{{ $m->year }}</div><h3 class="h5 mt-2 mb-1" style="font-family:inherit;font-weight:800">{{ tr($m, 'title') }}</h3><p class="text-steel mb-0">{{ tr($m, 'text') }}</p></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <span class="kicker">{{ __('Leadership') }}</span>
            <h2 class="mt-3 mb-5">{{ __('The people accountable for your freight.') }}</h2>
            <div class="row g-4">
                @foreach ($leaders as $l)
                    <div class="col-6 col-md-4 col-lg-2" data-reveal="{{ $loop->index % 6 }}">
                        <div class="person">
                            <div class="avatar">{{ $l->initials }}</div>
                            <h4>{{ $l->name }}</h4>
                            <div class="role">{{ tr($l, 'designation') }}</div>
                            <p>{{ tr($l, 'bio') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section bg-ink text-white">
        <div class="container">
            <div class="row g-4">
                @foreach ([['eye', __('See everything'), __('Every shipment visible, every exception reported before the customer asks.')], ['clock', __('Keep the promise'), __('If we commit a time, we plan backwards from it, not forwards from pickup.')], ['shield-check', __('Safety first'), __('No load is worth a driver’s life. Fatigue rules are never broken to save a day.')], ['people', __('Partners, not vendors'), __('Fleet owners are paid in 15 days. Good partners grow with us.')]] as [$ico, $t, $d])
                    <div class="col-md-6 col-lg-3"><div class="tile tile-dark"><i class="bi bi-{{ $ico }} ico"></i><h4>{{ $t }}</h4><p>{{ $d }}</p></div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container"><div class="cert-strip justify-content-center">
            @foreach ($certs as $c)<span><i class="bi bi-{{ $c->icon }}"></i>{{ $c->name }}</span>@endforeach
            <a href="{{ lroute('certifications') }}" class="link-arrow">{{ __('All certifications') }} <i class="bi bi-arrow-right"></i></a>
        </div></div>
    </section>
    @include('partials.cta')
@endsection
