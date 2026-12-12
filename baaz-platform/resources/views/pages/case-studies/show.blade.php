@extends('layouts.site', ['title' => tr($case, 'title'), 'description' => tr($case, 'summary'), 'ogImage' => img($case->image, 1600)])

@section('content')
    @include('partials.page-hero', [
        'kicker' => tr($case->industry, 'title').' · '.tr($case->service, 'title'), 'image' => $case->image,
        'title' => tr($case, 'title'),
        'lead' => tr($case, 'summary'),
        'crumbs' => [[__('Case studies'), lroute('case-studies.index')], [$case->client_alias, null]],
    ])

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="small text-steel fw-bold text-uppercase mb-2" style="letter-spacing:.12em">{{ __('Client') }}</div>
                    <p class="fs-5 fw-bold">{{ $case->client_alias }}</p>
                    <h2 class="h3 mt-5">{{ __('The challenge') }}</h2>
                    <p class="prose">{{ tr($case, 'challenge') }}</p>
                    <h2 class="h3 mt-5">{{ __('What we did') }}</h2>
                    <p class="prose">{{ tr($case, 'solution') }}</p>
                    @if (tr($case, 'quote'))
                        <blockquote class="my-5 p-4 p-lg-5 rounded-4 bg-paper position-relative">
                            <i class="bi bi-quote text-amber" style="font-size:4rem;line-height:.5"></i>
                            <p class="fs-4 fw-semibold mt-3 mb-3">{{ tr($case, 'quote') }}</p>
                            <footer class="text-steel">{{ $case->quote_by }}</footer>
                        </blockquote>
                    @endif
                </div>
                <aside class="col-lg-5">
                    <div class="sticky-aside form-card">
                        <span class="kicker">{{ __('Results') }}</span>
                        <div class="mt-3">
                            @foreach ($case->results ?? [] as $r)
                                <div class="result-row">
                                    <span class="fw-semibold">{{ $r['label'] }}</span>
                                    <span class="before">{{ $r['before'] }}</span>
                                    <i class="bi bi-arrow-right arrow"></i>
                                    <span class="after">{{ $r['after'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        <a href="{{ lroute('rfq') }}?industry={{ $case->industry?->slug }}" class="btn btn-primary btn-lg w-100 mt-4">{{ __('Get results like these') }}</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <h2 class="h3 mb-4">{{ __('More case studies') }}</h2>
            <div class="row g-4">@foreach ($more as $c)<div class="col-lg-4">@include('pages.case-studies.card', ['c' => $c])</div>@endforeach</div>
        </div>
    </section>
@endsection
