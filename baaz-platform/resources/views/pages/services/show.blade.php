@extends('layouts.site', ['title' => tr($service, 'meta_title') ?: tr($service, 'title'), 'description' => tr($service, 'meta_description') ?: tr($service, 'summary'), 'ogImage' => img($service->image, 1600)])

@push('head')
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'Service', 'name' => tr($service, 'title'), 'description' => tr($service, 'summary'),
        'provider' => ['@type' => 'Organization', 'name' => config('baaz.company.legal_name')], 'areaServed' => ['@type' => 'Country', 'name' => 'India'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Service'), 'image' => $service->image,
        'title' => tr($service, 'title'),
        'lead' => tr($service, 'summary'),
        'crumbs' => [[__('Services'), lroute('services.index')], [tr($service, 'title'), null]],
        'actions' => '<a class="btn btn-amber btn-lg btn-icon" href="'.lroute('quote').'" data-event="cta_quote" data-label="service-hero"><i class="bi bi-calculator"></i>'.e(__('Instant quote')).'</a>'
            .'<a class="btn btn-ghost btn-lg text-white" href="'.lroute('rfq').'?service='.$service->code.'">'.e(__('Request a proposal')).'</a>',
    ])

    @php($stats = tr($service, 'stats') ?: [])
    <section class="stats-band stats-band-icons">
        <div class="container py-3">
            <div class="stats-flex">
                @foreach ($stats as $i => $st)
                    <div class="stat"><i class="bi bi-{{ ['speedometer2', 'bullseye', 'stopwatch'][$i % 3] }}"></i><div><div class="num">{{ $st['value'] }}</div><div class="lbl">{{ $st['label'] }}</div></div></div>
                @endforeach
                @php($pins = setting('stat_pincodes'))
                @php($hubs = setting('stat_hubs'))
                <div class="stat"><i class="bi bi-geo-alt"></i><div><div class="num">{{ $pins['value'] ?? '' }}</div><div class="lbl">{{ __($pins['label'] ?? '') }}</div></div></div>
                <div class="stat"><i class="bi bi-diagram-3"></i><div><div class="num">{{ $hubs['value'] ?? '' }}</div><div class="lbl">{{ __($hubs['label'] ?? '') }}</div></div></div>
                <div class="stat stat-live"><span class="live-dot"></span><div><div class="num">24×7</div><div class="lbl">{{ __('live GPS tracking') }}</div></div></div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <span class="kicker">{{ tr($service, 'tagline') }}</span>
                    <div class="prose mt-3">{!! safe_html(tr($service, 'body')) !!}</div>

                    <h2 class="h3 mt-5 mb-4">{{ __('What you get') }}</h2>
                    <div class="row g-3">
                        @foreach (tr($service, 'features') ?? [] as $i => $f)
                            <div class="col-md-6" data-reveal="{{ $i % 2 }}">
                                <div class="tile"><i class="bi bi-check2-square ico"></i><h4>{{ $f['title'] }}</h4><p>{{ $f['text'] }}</p></div>
                            </div>
                        @endforeach
                    </div>

                    @if ($faqs = tr($service, 'faqs'))
                        <h2 class="h3 mt-5 mb-4">{{ __('Frequently asked') }}</h2>
                        <div class="accordion accordion-flush border rounded-4 overflow-hidden" id="faq">
                            @foreach ($faqs as $i => $f)
                                <div class="accordion-item">
                                    <h3 class="accordion-header"><button class="accordion-button faq-q {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}">{{ $f['q'] }}</button></h3>
                                    <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#faq"><div class="accordion-body text-steel">{{ $f['a'] }}</div></div>
                                </div>
                            @endforeach
                        </div>
                        @push('head')
                            <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => collect($faqs)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all()], JSON_UNESCAPED_UNICODE) !!}</script>
                        @endpush
                    @endif
                </div>

                <aside class="col-lg-5">
                    <div class="sticky-aside">
                        <div class="form-card">
                            <span class="kicker">{{ __('Talk to a specialist') }}</span>
                            <h3 class="h4 mt-3">{{ __('Get a proposal for your lanes in 24 hours.') }}</h3>
                            <p class="text-steel">{{ __('Tell us where, how much and how often. A :service specialist will call you back.', ['service' => tr($service, 'title')]) }}</p>
                            <a href="{{ lroute('rfq') }}?service={{ $service->code }}" class="btn btn-primary w-100 btn-lg mb-2">{{ __('Start my RFQ') }}</a>
                            <a href="{{ lroute('quote') }}" class="btn btn-outline-primary w-100">{{ __('Or get an instant price') }}</a>
                            <hr class="my-4">
                            <div class="d-flex gap-3 align-items-center">
                                <i class="bi bi-telephone-inbound fs-3 text-amber"></i>
                                <div><div class="small text-steel">{{ __('Prefer to call?') }}</div><a class="fw-bold fs-5 text-decoration-none" href="tel:{{ preg_replace('/\s/', '', config('baaz.company.phone')) }}" data-event="call_click" data-label="service-aside">{{ config('baaz.company.phone') }}</a></div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="small fw-bold text-uppercase text-steel mb-2" style="letter-spacing:.12em">{{ __('Industries we serve') }}</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($industries as $ind)
                                    <a class="badge-soft text-decoration-none" href="{{ lroute('industries.show', $ind->slug) }}"><i class="bi bi-{{ $ind->icon }} me-1"></i>{{ tr($ind, 'title') }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    @if ($cases->isNotEmpty())
        <section class="section bg-paper">
            <div class="container">
                <span class="kicker">{{ __('Case studies') }}</span>
                <h2 class="mt-3 mb-4">{{ __(':service in action', ['service' => tr($service, 'title')]) }}</h2>
                @if ($cases->count() === 1)
                    @include('pages.case-studies.wide', ['c' => $cases->first()])
                @else
                    <div class="row g-4">
                        @foreach ($cases as $c)
                            <div class="col-lg-6">@include('pages.case-studies.card', ['c' => $c])</div>
                        @endforeach
                    </div>
                @endif
                <div class="text-center mt-4"><a class="link-arrow" href="{{ lroute('case-studies.index') }}">{{ __('All case studies') }} <i class="bi bi-arrow-right"></i></a></div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <h2 class="h3 mb-4">{{ __('Other services') }}</h2>
            <div class="photo-tiles">
                @foreach ($others as $o)
                    <a class="photo-tile" href="{{ lroute('services.show', $o->slug) }}" style="background-image:url('{{ img($o->image, 640) }}')">
                        <span class="ico"><i class="bi bi-{{ $o->icon }}"></i></span>
                        <div><h3>{{ tr($o, 'title') }}</h3><p>{{ tr($o, 'tagline') }}</p></div>
                        <i class="bi bi-arrow-up-right go"></i>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.cta')
@endsection
