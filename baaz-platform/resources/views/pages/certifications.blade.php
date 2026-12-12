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
            @foreach (['quality' => __('Quality, environment & safety'), 'security' => __('Information security'), 'compliance' => __('Customs & pharma compliance'), 'technology' => __('Technology'), 'insurance' => __('Insurance')] as $cat => $label)
                @continue(! $certs->has($cat))
                <h2 class="h4 mb-3 mt-4">{{ $label }}</h2>
                <div class="row g-3 mb-4">
                    @foreach ($certs[$cat] as $c)
                        <div class="col-md-6 col-lg-4">
                            <div class="cert">
                                <span class="ico"><i class="bi bi-{{ $c->icon }}"></i></span>
                                <div>
                                    <h4>{{ $c->name }}</h4>
                                    <p>{{ tr($c, 'description') }}</p>
                                    <div class="small mt-2"><span class="text-steel">{{ $c->issuer }}</span><br><code class="text-primary">{{ $c->certificate_no }}</code>@if ($c->valid_until)<span class="text-steel"> · {{ __('valid till') }} {{ $c->valid_until->format('M Y') }}</span>@endif</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div class="demo-ribbon mt-4"><i class="bi bi-info-circle me-1"></i>{{ __('Certificate copies are available to clients and auditors on request from your account manager.') }}</div>
        </div>
    </section>
    @include('partials.cta')
@endsection
