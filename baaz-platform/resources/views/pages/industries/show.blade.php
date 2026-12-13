@extends('layouts.site', ['title' => tr($industry, 'meta_title') ?: tr($industry, 'title'), 'description' => tr($industry, 'meta_description') ?: tr($industry, 'summary'), 'ogImage' => img($industry->image, 1600)])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Industry'), 'image' => $industry->image,
        'title' => tr($industry, 'tagline') ?: tr($industry, 'title'),
        'lead' => tr($industry, 'summary'),
        'crumbs' => [[__('Industries'), lroute('industries.index')], [tr($industry, 'title'), null]],
        'actions' => '<a class="btn btn-amber btn-lg" href="'.lroute('rfq').'?industry='.$industry->slug.'">'.e(__('Talk to our :industry desk', ['industry' => tr($industry, 'title')])).'</a>',
    ])

    @if ($stats = tr($industry, 'stats'))
        <section class="stats-band stats-band-icons"><div class="container py-3"><div class="stats-flex">
            @foreach ($stats as $i => $st)<div class="stat"><i class="bi bi-{{ ['people', 'graph-down-arrow', 'patch-check'][$i % 3] }}"></i><div><div class="num">{{ $st['value'] }}</div><div class="lbl">{{ $st['label'] }}</div></div></div>@endforeach
            <div class="stat stat-live"><span class="live-dot"></span><div><div class="num">24×7</div><div class="lbl">{{ __('dedicated industry desk') }}</div></div></div>
        </div></div></section>
    @endif

    <section class="section">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-4">
                    <div class="sticky-aside ind-aside">
                        <div class="ind-photo" style="background-image:url('{{ img($industry->image, 1024) }}')"><span><i class="bi bi-{{ $industry->icon }}"></i>{{ tr($industry, 'title') }}</span></div>
                        <div class="prose mt-3 ind-prose">{!! safe_html(tr($industry, 'body')) !!}</div>
                        @if ($industry->compliance)
                            <div class="small fw-bold text-uppercase text-steel mt-3 mb-2" style="letter-spacing:.12em">{{ __('Standards we work to') }}</div>
                            <div class="d-flex flex-wrap gap-2">@foreach ($industry->compliance as $c)<span class="badge-soft"><i class="bi bi-shield-check me-1"></i>{{ $c }}</span>@endforeach</div>
                        @endif
                        <div class="ind-desk mt-4">
                            <i class="bi bi-headset"></i>
                            <div><strong>{{ __(':industry desk', ['industry' => tr($industry, 'title')]) }}</strong><a href="tel:{{ preg_replace('/\s/', '', config('baaz.company.phone')) }}">{{ config('baaz.company.phone') }}</a></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="cs-head"><h2 class="h4 mb-0"><i class="bi bi-exclamation-diamond text-danger me-2"></i>{{ __('Your challenges') }}</h2><h2 class="h4 mb-0"><i class="bi bi-lightbulb text-success me-2"></i>{{ __('How BAAZ solves them') }}</h2></div>
                    @php($sol = tr($industry, 'solutions') ?? [])
                    <div class="cs-pairs">
                        @foreach (tr($industry, 'challenges') ?? [] as $i => $c)
                            <div class="cs-pair" data-reveal="{{ $i % 2 }}">
                                <div class="cs-problem"><span class="n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h4>{{ $c['title'] }}</h4><p>{{ $c['text'] }}</p></div>
                                <div class="cs-arrow"><i class="bi bi-arrow-right"></i></div>
                                <div class="cs-solution">@if ($x = $sol[$i] ?? null)<i class="bi bi-check2-circle"></i><h4>{{ $x['title'] }}</h4><p>{{ $x['text'] }}</p>@endif</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($cases->isNotEmpty())
        <section class="section bg-paper">
            <div class="container">
                <span class="kicker">{{ __('Results') }}</span>
                <h2 class="mt-3 mb-4">{{ __('What we have done for :industry clients', ['industry' => tr($industry, 'title')]) }}</h2>
                @if ($cases->count() === 1)
                    @include('pages.case-studies.wide', ['c' => $cases->first()])
                @else
                    <div class="row g-4">@foreach ($cases as $c)<div class="col-lg-6">@include('pages.case-studies.card', ['c' => $c])</div>@endforeach</div>
                @endif
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <h2 class="h3 mb-4">{{ __('Services for :industry', ['industry' => tr($industry, 'title')]) }}</h2>
            <div class="photo-tiles">
                @foreach ($services as $o)
                    <a class="photo-tile" href="{{ lroute('services.show', $o->slug) }}" style="background-image:url('{{ img($o->image, 640) }}')">
                        <span class="ico"><i class="bi bi-{{ $o->icon }}"></i></span>
                        <div><h3>{{ tr($o, 'title') }}</h3><p>{{ tr($o, 'tagline') }}</p></div>
                        <i class="bi bi-arrow-up-right go"></i>
                    </a>
                @endforeach
            </div>
            <h2 class="h5 mt-5 mb-3">{{ __('Other industries') }}</h2>
            <div class="d-flex flex-wrap gap-2">@foreach ($others as $o)<a href="{{ lroute('industries.show', $o->slug) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-{{ $o->icon }} me-1"></i>{{ tr($o, 'title') }}</a>@endforeach</div>
        </div>
    </section>
    @include('partials.cta')
@endsection
