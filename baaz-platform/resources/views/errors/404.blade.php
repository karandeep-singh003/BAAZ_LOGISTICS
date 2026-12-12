@extends('layouts.site', ['title' => __('Page not found')])

@section('content')
    <section class="section min-vh-60 d-flex align-items-center bg-paper">
        <div class="container text-center">
            <div class="font-display text-primary" style="font-size:clamp(5rem,14vw,9rem);line-height:1">404</div>
            <h1 class="h2 mt-3">{{ __('This road does not go anywhere.') }}</h1>
            <p class="lead">{{ __('The page may have moved. Try tracking a shipment or head back home.') }}</p>
            <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                <a href="{{ lroute('home') }}" class="btn btn-primary btn-lg">{{ __('Home') }}</a>
                <a href="{{ lroute('track') }}" class="btn btn-outline-primary btn-lg">{{ __('Track shipment') }}</a>
            </div>
        </div>
    </section>
@endsection
