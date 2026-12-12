@extends('layouts.site', ['title' => __('Logistics services'), 'description' => __('FTL, PTL, express, warehousing, cold chain, freight forwarding and customs clearance across India from BAAZ Logistics.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Services'), 'image' => 'road-truck',
        'title' => __('Every way to move freight in India, under one contract.'),
        'lead' => __('Mix and match road, air, warehousing and customs. One account manager, one portal, one invoice.'),
        'crumbs' => [[__('Services'), null]],
    ])

    <section class="section">
        <div class="container">
            @foreach ($services as $i => $s)
                <div class="row g-5 align-items-center {{ ! $loop->last ? 'mb-5 pb-5 border-bottom border-line' : '' }}">
                    <div class="col-lg-6 {{ $i % 2 ? 'order-lg-2' : '' }}" data-reveal>
                        <div class="media-frame">
                            <img src="{{ img($s->image, 1024) }}" srcset="{{ img($s->image, 640) }} 640w, {{ img($s->image, 1024) }} 1024w, {{ img($s->image, 1600) }} 1600w" sizes="(max-width: 992px) 100vw, 50vw" alt="" loading="{{ $i < 2 ? 'eager' : 'lazy' }}" class="ratio-photo rounded-0">
                            @if ($st = (tr($s, 'stats')[0] ?? null))
                                <div class="media-badge"><strong>{{ $st['value'] }}</strong>{{ $st['label'] }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6" data-reveal="1">
                        <span class="kicker"><i class="bi bi-{{ $s->icon }}"></i>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h2 class="mt-3 mb-2">{{ tr($s, 'title') }}</h2>
                        <p class="fs-5 text-primary fw-semibold">{{ tr($s, 'tagline') }}</p>
                        <p class="text-steel">{{ tr($s, 'summary') }}</p>
                        <ul class="check-list my-4">
                            @foreach (array_slice(tr($s, 'features') ?? [], 0, 3) as $f)
                                <li><strong>{{ $f['title'] }}:</strong> {{ $f['text'] }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ lroute('services.show', $s->slug) }}" class="btn btn-primary btn-icon">{{ __('Explore :service', ['service' => tr($s, 'title')]) }} <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @include('partials.cta')
@endsection
