@extends('layouts.site', ['title' => __('Industries we serve'), 'description' => __('Logistics built for pharma, FMCG, e-commerce and automotive supply chains.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Industries'), 'image' => 'ind-ecommerce',
        'title' => __('Logistics that understands your industry.'),
        'lead' => __('Every sector has its own rules: temperature, festive peaks, sale days, line-side slots. We have built a desk for each.'),
        'crumbs' => [[__('Industries'), null]],
    ])

    <section class="section">
        <div class="container">
            <div class="row g-4">
                @foreach ($industries as $i => $ind)
                    <div class="col-md-6" data-reveal="{{ $i % 2 }}">
                        <a class="card-img" href="{{ lroute('industries.show', $ind->slug) }}" style="min-height:420px">
                            <img src="{{ img($ind->image, 1024) }}" alt="" loading="lazy"><span class="overlay"></span>
                            <span class="body">
                                <i class="bi bi-{{ $ind->icon }} fs-2 text-amber"></i>
                                <h2 class="h3 mt-2 text-white">{{ tr($ind, 'title') }}</h2>
                                <p class="mb-3">{{ tr($ind, 'summary') }}</p>
                                <span class="d-flex flex-wrap gap-2">
                                    @foreach (array_slice(tr($ind, 'stats') ?? [], 0, 3) as $st)
                                        <span class="badge rounded-pill text-bg-light fw-bold px-3 py-2">{{ $st['value'] }} <span class="fw-normal text-steel">{{ $st['label'] }}</span></span>
                                    @endforeach
                                </span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @include('partials.cta')
@endsection
