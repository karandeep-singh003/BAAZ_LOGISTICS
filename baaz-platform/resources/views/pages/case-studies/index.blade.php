@extends('layouts.site', ['title' => __('Case studies'), 'description' => __('Measured results from BAAZ Logistics clients in pharma, FMCG, e-commerce and automotive.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Case studies'), 'image' => 'yard-docks',
        'title' => __('Before and after. In numbers.'),
        'lead' => __('Logos are easy. These are the transit times, costs and stock-outs our clients measured before and after working with us.'),
        'crumbs' => [[__('Case studies'), null]],
    ])
    <section class="section">
        <div class="container">
            <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="{{ __('Filter') }}">
                <span class="badge-amber align-self-center">{{ $cases->count() }} {{ __('stories') }}</span>
                @foreach ($industries as $ind)<a class="btn btn-sm btn-outline-primary" href="{{ lroute('industries.show', $ind->slug) }}"><i class="bi bi-{{ $ind->icon }} me-1"></i>{{ tr($ind, 'title') }}</a>@endforeach
            </div>
            <div class="row g-4">
                @foreach ($cases as $c)
                    <div class="col-lg-6" data-reveal="{{ $loop->index % 2 }}">@include('pages.case-studies.card', ['c' => $c])</div>
                @endforeach
            </div>
            <p class="small text-steel mt-4"><i class="bi bi-info-circle me-1"></i>{{ __('Client names are withheld under confidentiality agreements; figures are verified by the client.') }}</p>
        </div>
    </section>
    @include('partials.cta')
@endsection
