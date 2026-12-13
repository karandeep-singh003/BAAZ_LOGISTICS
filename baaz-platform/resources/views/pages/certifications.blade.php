@extends('layouts.site', ['title' => __('Certifications, compliance & insurance'), 'description' => __('ISO 9001, 14001, 45001, 27001, AEO-T2, WHO-GDP, GPS-enabled fleet and transit insurance at BAAZ Logistics.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Certifications'), 'image' => 'yard-empty', 'compact' => true,
        'title' => __('Audited by others, so you do not have to.'),
        'lead' => __('Our quality, safety, security and customs credentials, with certificate numbers and validity.'),
        'crumbs' => [[__('Company'), lroute('about')], [__('Certifications'), null]],
    ])
    <section class="section">
        <div class="container">
            @php($cats = ['quality' => __('Quality, environment & safety'), 'security' => __('Information security'), 'compliance' => __('Customs & pharma compliance'), 'technology' => __('Technology'), 'insurance' => __('Insurance')])
            @php($all = $certs->flatten())
            <div class="cert-summary mb-4">
                <div><strong>{{ $all->count() }}</strong><span>{{ __('active credentials') }}</span></div>
                <div><strong>{{ $all->whereNotNull('valid_until')->filter(fn ($c) => $c->valid_until->isFuture())->count() }}</strong><span>{{ __('in date today') }}</span></div>
                <div><strong>{{ $certs->count() }}</strong><span>{{ __('areas audited') }}</span></div>
                <div><strong>{{ __('Yearly') }}</strong><span>{{ __('surveillance audits') }}</span></div>
            </div>
            <div class="chip-filter mb-4" data-filter-group="certs">
                <button class="active" type="button" data-filter="all">{{ __('All') }} <span>{{ $all->count() }}</span></button>
                @foreach ($cats as $cat => $label)
                    @continue(! $certs->has($cat))
                    <button type="button" data-filter="{{ $cat }}">{{ $label }} <span>{{ $certs[$cat]->count() }}</span></button>
                @endforeach
            </div>
            <div class="cert-grid" data-filter-target="certs">
                @foreach ($cats as $cat => $label)
                    @continue(! $certs->has($cat))
                    @foreach ($certs[$cat] as $c)
                        @php($left = $c->valid_until ? (int) max(0, floor(now()->diffInDays($c->valid_until, false))) : null)
                        <article class="cert-card" data-cat="{{ $cat }}" tabindex="0">
                            <div class="cc-top"><span class="ico"><i class="bi bi-{{ $c->icon }}"></i></span><span class="cc-cat">{{ $label }}</span></div>
                            <h3>{{ $c->name }}</h3>
                            <p>{{ tr($c, 'description') }}</p>
                            <div class="cc-meta">
                                <div class="small text-steel">{{ $c->issuer }}</div>
                                <code>{{ $c->certificate_no }}</code>
                                @if ($c->valid_until)
                                    <div class="cc-valid"><span>{{ __('Valid till :date', ['date' => $c->valid_until->format('M Y')]) }}</span><span class="{{ $left < 120 ? 'text-danger' : 'text-success' }}">{{ $left }} {{ __('days') }}</span></div>
                                    <div class="cc-bar"><i style="width: {{ min(100, $left / 10.95) }}%"></i></div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                @endforeach
            </div>
            <div class="demo-ribbon mt-4"><i class="bi bi-info-circle me-1"></i>{{ __('Certificate copies are available to clients and auditors on request from your account manager.') }}</div>
        </div>
    </section>
    @include('partials.cta')
@endsection
