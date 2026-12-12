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
        <section class="stats-band"><div class="container py-3"><div class="row">
            @foreach ($stats as $st)<div class="col-md-4 stat"><div class="num">{{ $st['value'] }}</div><div class="lbl">{{ $st['label'] }}</div></div>@endforeach
        </div></div></section>
    @endif

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5">
                    <span class="kicker">{{ tr($industry, 'title') }}</span>
                    <div class="prose mt-3">{!! tr($industry, 'body') !!}</div>
                    @if ($industry->compliance)
                        <div class="small fw-bold text-uppercase text-steel mt-4 mb-2" style="letter-spacing:.12em">{{ __('Standards we work to') }}</div>
                        <div class="d-flex flex-wrap gap-2">@foreach ($industry->compliance as $c)<span class="badge-soft"><i class="bi bi-shield-check me-1"></i>{{ $c }}</span>@endforeach</div>
                    @endif
                </div>
                <div class="col-lg-7">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h2 class="h4 mb-3"><i class="bi bi-exclamation-diamond text-danger me-2"></i>{{ __('Your challenges') }}</h2>
                            @foreach (tr($industry, 'challenges') ?? [] as $c)
                                <div class="tile mb-3" data-reveal><h4 class="mt-0">{{ $c['title'] }}</h4><p>{{ $c['text'] }}</p></div>
                            @endforeach
                        </div>
                        <div class="col-md-6">
                            <h2 class="h4 mb-3"><i class="bi bi-lightbulb text-success me-2"></i>{{ __('How BAAZ solves them') }}</h2>
                            @foreach (tr($industry, 'solutions') ?? [] as $s)
                                <div class="tile mb-3 border-success-subtle" style="background:#f3faf6" data-reveal="1"><h4 class="mt-0">{{ $s['title'] }}</h4><p>{{ $s['text'] }}</p></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($cases->isNotEmpty())
        <section class="section bg-paper">
            <div class="container">
                <span class="kicker">{{ __('Results') }}</span>
                <h2 class="mt-3 mb-5">{{ __('What we have done for :industry clients', ['industry' => tr($industry, 'title')]) }}</h2>
                <div class="row g-4">@foreach ($cases as $c)<div class="col-lg-6">@include('pages.case-studies.card', ['c' => $c])</div>@endforeach</div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <h2 class="h3 mb-4">{{ __('Services for :industry', ['industry' => tr($industry, 'title')]) }}</h2>
            <div class="row g-3">
                @foreach ($services as $s)
                    <div class="col-md-4 col-lg-3"><a class="card-svc p-3" href="{{ lroute('services.show', $s->slug) }}"><span class="ico"><i class="bi bi-{{ $s->icon }}"></i></span><h3 class="h6 mt-3 mb-1" style="font-family:inherit;font-weight:800">{{ tr($s, 'title') }}</h3><p class="small mb-0">{{ tr($s, 'tagline') }}</p></a></div>
                @endforeach
            </div>
            <h2 class="h5 mt-5 mb-3">{{ __('Other industries') }}</h2>
            <div class="d-flex flex-wrap gap-2">@foreach ($others as $o)<a href="{{ lroute('industries.show', $o->slug) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-{{ $o->icon }} me-1"></i>{{ tr($o, 'title') }}</a>@endforeach</div>
        </div>
    </section>
    @include('partials.cta')
@endsection
