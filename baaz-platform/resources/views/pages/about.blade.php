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
                    <div class="story-stats">
                        @foreach ([['stat_people', 'people-fill'], ['stat_clients', 'buildings-fill'], ['stat_shipments', 'box-seam-fill'], ['stat_ontime', 'stopwatch-fill']] as $i => [$k, $ico])@php($st = setting($k))
                            <div class="ss ss-{{ $i }}" data-reveal="{{ $i }}"><i class="bi bi-{{ $ico }}"></i><strong>{{ $st['value'] }}</strong><span>{{ __($st['label']) }}</span></div>
                        @endforeach
                        <div class="ss-founder"><i class="bi bi-quote"></i>{{ __('Tell the customer the truth about where their goods are.') }}<small>— Harjeet Singh Bains, {{ __('founder') }}, 2009</small></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <div class="text-center mx-auto" style="max-width:680px">
                <span class="kicker">{{ __('Milestones') }}</span>
                <h2 class="mt-3 mb-2">{{ __('Seventeen years on the road.') }}</h2>
                <p class="text-steel">{{ __('Follow the road from four trucks in Ludhiana to a national network.') }}</p>
            </div>
            @php($mItems = $milestones->values()->map(fn ($m, $i) => ['label' => tr($m, 'title'), 'sub' => e(tr($m, 'text')), 'icon' => 'flag', 'state' => $i === $milestones->count() - 1 ? 'current' : 'done', 'badge' => (string) $m->year])->all())
            @include('partials.journey', ['items' => $mItems, 'per' => 3, 'variant' => 'story'])
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div><span class="kicker">{{ __('Leadership') }}</span><h2 class="mt-3 mb-0">{{ __('The people accountable for your freight.') }}</h2></div>
                <span class="small text-steel">{{ __('Owner-led since :year', ['year' => config('baaz.company.founded')]) }}</span>
            </div>
            <div class="leader-grid">
                @foreach ($leaders as $l)
                    <article class="leader-card" data-reveal="{{ $loop->index % 3 }}">
                        <div class="leader-photo lp-{{ $loop->index % 6 }}">
                            @if ($l->photo)
                                <img src="{{ asset('storage/'.$l->photo) }}" alt="{{ $l->name }}" loading="lazy">
                            @else
                                <span class="lp-initials">{{ $l->initials }}</span><i class="bi bi-person-fill lp-silhouette"></i>
                            @endif
                            @if ($l->is_board)<span class="lp-tag">{{ __('Board') }}</span>@endif
                        </div>
                        <div class="leader-body">
                            <h3>{{ $l->name }}</h3>
                            <div class="role">{{ tr($l, 'designation') }}</div>
                            <p>{{ tr($l, 'bio') }}</p>
                            @if ($l->linkedin && $l->linkedin !== '#')<a class="small" href="{{ $l->linkedin }}" rel="noopener" target="_blank"><i class="bi bi-linkedin me-1"></i>LinkedIn</a>@endif
                        </div>
                    </article>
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
