@extends('layouts.site', ['title' => __('Photo credits')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Legal'), 'compact' => true,
        'title' => __('Photo credits'),
        'lead' => __('Fleet, hub and film images are BAAZ’s own renders. These photographs are used under the Unsplash License, with thanks to the photographers.'),
        'crumbs' => [[__('Photo credits'), null]],
    ])
    <section class="section">
        <div class="container">
            <div class="row g-4">
                @foreach ($credits as $key => $c)
                    <div class="col-6 col-md-4 col-lg-3">
                        <figure class="mb-0">
                            <img class="ratio-photo" src="{{ img($key, 640) }}" alt="{{ $c['alt'] ?? '' }}" loading="lazy">
                            <figcaption class="small mt-2">{{ __('Photo by') }} <a href="{{ $c['profile'] }}" rel="noopener" target="_blank">{{ $c['photographer'] }}</a> {{ __('on') }} <a href="{{ $c['photo'] }}" rel="noopener" target="_blank">Unsplash</a></figcaption>
                        </figure>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
