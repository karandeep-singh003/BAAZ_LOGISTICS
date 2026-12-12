@extends('layouts.site', ['title' => __('Book a pickup'), 'description' => __('Schedule a doorstep pickup with BAAZ Logistics. Same-day pickup in metro cities when booked before 2 PM.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Pickup booking'), 'image' => 'road-truck', 'compact' => true,
        'title' => __('We will come to you.'),
        'lead' => __('For small businesses and one-off shipments. No account needed. Same-day pickup in metros when booked before 2 PM.'),
        'crumbs' => [[__('Book a pickup'), null]],
    ])
    <section class="section pt-5">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    @include('partials.submitted')
                    <form method="post" action="{{ lroute('pickup.store') }}" class="form-card">
                        <h2 class="h5 mb-3">1. {{ __('Pickup details') }}</h2>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="pN">{{ __('Contact name') }}</label><input class="form-control @error('name') is-invalid @enderror" id="pN" name="name" value="{{ old('name') }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="pP">{{ __('Mobile') }}</label><input class="form-control @error('phone') is-invalid @enderror" id="pP" name="phone" value="{{ old('phone') }}" required placeholder="+91 98xxx xxxxx">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-6"><label class="form-label" for="pC">{{ __('Business name (optional)') }}</label><input class="form-control" id="pC" name="company" value="{{ old('company') }}"></div>
                            <div class="col-md-6"><label class="form-label" for="pE">{{ __('Email (optional)') }}</label><input class="form-control" id="pE" type="email" name="email" value="{{ old('email') }}"></div>
                            <div class="col-md-8"><label class="form-label" for="pA">{{ __('Pickup address') }}</label><input class="form-control @error('pickup_address') is-invalid @enderror" id="pA" name="pickup_address" value="{{ old('pickup_address') }}" required></div>
                            <div class="col-md-4"><label class="form-label" for="pPin">{{ __('Pickup pincode') }}</label><input class="form-control @error('pickup_pincode') is-invalid @enderror" id="pPin" name="pickup_pincode" value="{{ old('pickup_pincode') }}" inputmode="numeric" maxlength="6" required data-pincode><div class="pin-hint"></div></div>
                        </div>
                        <h2 class="h5 mt-4 mb-3">2. {{ __('When') }}</h2>
                        <div class="row g-3">
                            <div class="col-md-5"><label class="form-label" for="pD">{{ __('Date') }}</label><input class="form-control @error('pickup_date') is-invalid @enderror" id="pD" type="date" name="pickup_date" min="{{ now()->toDateString() }}" max="{{ now()->addDays(29)->toDateString() }}" value="{{ old('pickup_date', now()->addDay()->toDateString()) }}" required></div>
                            <div class="col-md-7">
                                <label class="form-label">{{ __('Time slot') }}</label>
                                <div class="choice-grid">
                                    @foreach (['09-12' => '9 AM – 12 PM', '12-15' => '12 – 3 PM', '15-18' => '3 – 6 PM'] as $k => $v)
                                        <div class="choice"><input type="radio" name="slot" id="sl{{ $k }}" value="{{ $k }}" @checked(old('slot', '12-15') === $k) required><label for="sl{{ $k }}">{{ $v }}</label></div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <h2 class="h5 mt-4 mb-3">3. {{ __('What and where to') }}</h2>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="pS">{{ __('Service') }}</label>
                                <select class="form-select" id="pS" name="service_code">
                                    @foreach (['ptl' => __('Part load (surface)'), 'express' => __('Express (air)'), 'cold-chain' => __('Cold chain'), 'ftl' => __('Full truck')] as $k => $v)<option value="{{ $k }}" @selected(old('service_code') === $k)>{{ $v }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label" for="pDest">{{ __('Destination pincode') }}</label><input class="form-control" id="pDest" name="destination_pincode" value="{{ old('destination_pincode') }}" inputmode="numeric" maxlength="6" data-pincode><div class="pin-hint"></div></div>
                            <div class="col-6 col-md-2"><label class="form-label" for="pPc">{{ __('Pieces') }}</label><input class="form-control" id="pPc" type="number" min="1" name="pieces" value="{{ old('pieces', 1) }}" required></div>
                            <div class="col-6 col-md-2"><label class="form-label" for="pW">{{ __('Weight kg') }}</label><input class="form-control" id="pW" type="number" min="0.1" step="0.1" name="weight" value="{{ old('weight') }}"></div>
                            <div class="col-12"><label class="form-label" for="pNo">{{ __('Notes for our executive (optional)') }}</label><input class="form-control" id="pNo" name="notes" value="{{ old('notes') }}" placeholder="{{ __('e.g. loading dock at the back, call before arriving') }}"></div>
                        </div>
                        <div class="form-check form-switch mt-4"><input class="form-check-input" type="checkbox" role="switch" name="whatsapp_opt_in" value="1" id="pWa" checked><label class="form-check-label" for="pWa"><i class="bi bi-whatsapp text-success"></i> {{ __('Send me pickup and delivery updates on WhatsApp / SMS') }}</label></div>
                        @include('partials.form-bits', ['purpose' => 'pickup'])
                        <button class="btn btn-amber btn-lg mt-4 btn-icon" type="submit"><i class="bi bi-calendar-check"></i>{{ __('Request pickup') }}</button>
                    </form>
                </div>
                <aside class="col-lg-4">
                    <div class="sticky-aside d-grid gap-3">
                        <div class="tile"><i class="bi bi-calculator ico"></i><h4>{{ __('Know the price first') }}</h4><p>{{ __('Use the instant quote to see the exact charges before you book.') }}</p><a class="link-arrow mt-2" href="{{ lroute('quote') }}">{{ __('Instant quote') }} <i class="bi bi-arrow-right"></i></a></div>
                        <div class="tile"><i class="bi bi-file-earmark-text ico"></i><h4>{{ __('Keep ready') }}</h4><p>{{ __('Tax invoice, e-way bill (if goods are worth over ₹50,000) and packed, labelled cartons.') }}</p></div>
                        <div class="tile"><i class="bi bi-building ico"></i><h4>{{ __('Shipping every week?') }}</h4><p>{{ __('Open a business account for credit terms, contract rates and the customer portal.') }}</p><a class="link-arrow mt-2" href="{{ lroute('rfq') }}">{{ __('Talk to sales') }} <i class="bi bi-arrow-right"></i></a></div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
