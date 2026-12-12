@extends('layouts.site', ['title' => __('Instant freight quote'), 'description' => __('Get an instant, itemised price for part truck load, express, cold chain or full truck load between any two Indian pincodes.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Instant quote'), 'image' => 'fleet-front', 'compact' => true,
        'title' => __('Your price in 30 seconds. Every rupee explained.'),
        'lead' => __('Enter two pincodes and the weight. We show freight, fuel, insurance, GST and transit time: no hidden charges.'),
        'crumbs' => [[__('Instant quote'), null]],
    ])

    <section class="section pt-5" data-quote>
        <div class="container">
            @include('partials.submitted')
            <div class="row g-4">
                <div class="col-lg-6">
                    <form class="form-card" data-quote-form novalidate>
                        <div class="choice-grid mb-4" role="radiogroup" aria-label="{{ __('Service') }}">
                            @foreach (['ptl' => ['boxes', __('Part load'), __('20 kg – 5 t, surface')], 'express' => ['lightning-charge', __('Express'), __('By air, next day')], 'cold-chain' => ['thermometer-snow', __('Cold chain'), __('2–8 °C / frozen')], 'ftl' => ['truck-front', __('Full truck'), __('Dedicated vehicle')]] as $code => [$ico, $label, $sub])
                                <div class="choice"><input type="radio" name="service" id="sv-{{ $code }}" value="{{ $code }}" @checked($code === request('service', 'ptl'))><label for="sv-{{ $code }}"><i class="bi bi-{{ $ico }}"></i>{{ $label }}<small>{{ $sub }}</small></label></div>
                            @endforeach
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="qFrom">{{ __('From pincode') }}</label>
                                <input class="form-control form-control-lg" id="qFrom" name="origin" inputmode="numeric" maxlength="6" placeholder="122001" value="{{ request('from') }}" required data-pincode>
                                <div class="pin-hint"></div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="qTo">{{ __('To pincode') }}</label>
                                <input class="form-control form-control-lg" id="qTo" name="destination" inputmode="numeric" maxlength="6" placeholder="400059" value="{{ request('to') }}" required data-pincode>
                                <div class="pin-hint"></div>
                            </div>
                            <div class="col-sm-6" data-parcel-only>
                                <label class="form-label" for="qW">{{ __('Total weight (kg)') }}</label>
                                <input class="form-control" id="qW" name="weight" type="number" min="0.1" step="0.1" placeholder="180">
                            </div>
                            <div class="col-sm-6" data-parcel-only>
                                <label class="form-label" for="qP">{{ __('Pieces') }}</label>
                                <input class="form-control" id="qP" name="pieces" type="number" min="1" value="1">
                            </div>
                            <div class="col-12" data-parcel-only>
                                <label class="form-label">{{ __('Size per piece (cm), optional') }}</label>
                                <div class="input-group">
                                    <input class="form-control" name="length" type="number" min="1" placeholder="{{ __('L') }}" aria-label="{{ __('Length') }}">
                                    <span class="input-group-text">×</span>
                                    <input class="form-control" name="width" type="number" min="1" placeholder="{{ __('W') }}" aria-label="{{ __('Width') }}">
                                    <span class="input-group-text">×</span>
                                    <input class="form-control" name="height" type="number" min="1" placeholder="{{ __('H') }}" aria-label="{{ __('Height') }}">
                                </div>
                                <div class="form-text">{{ __('We charge the higher of actual and volumetric weight.') }}</div>
                            </div>
                            <div class="col-12 d-none" data-ftl-only>
                                <label class="form-label" for="qV">{{ __('Vehicle') }}</label>
                                <select class="form-select" id="qV" name="vehicle_type">
                                    @foreach ($vehicles as $v)<option value="{{ $v->code }}" @selected($v->code === '32ft-mxl')>{{ tr($v, 'name') }} · {{ rtrim(rtrim(number_format($v->capacity_tonnes, 1), '0'), '.') }} t</option>@endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="qD">{{ __('Declared goods value (₹), optional') }}</label>
                                <input class="form-control" id="qD" name="declared_value" type="number" min="0" placeholder="95000">
                                <div class="form-text">{{ __('Adds carrier-risk cover (FOV). E-way bill needed above ₹50,000.') }}</div>
                            </div>
                        </div>
                        <button class="btn btn-amber btn-lg w-100 mt-4 btn-icon justify-content-center" type="submit"><i class="bi bi-calculator"></i>{{ __('Calculate price') }}</button>
                    </form>
                </div>

                <div class="col-lg-6">
                    <div class="form-card h-100">
                        <div data-quote-empty class="text-center py-5 text-steel">
                            <i class="bi bi-receipt" style="font-size:4rem;color:var(--baaz-line)"></i>
                            <p class="mt-3 mb-0">{{ __('Your itemised price will appear here.') }}</p>
                        </div>
                        <div data-quote-result class="d-none" aria-live="polite"></div>

                        <form method="post" action="{{ lroute('quote.store') }}" class="d-none mt-4 pt-4 border-top" data-quote-request>
                            <h3 class="h5">{{ __('Happy with the price? Book it.') }}</h3>
                            <p class="small text-steel">{{ __('We will call to confirm pickup time and lock this rate for 7 days.') }}</p>
                            <input type="hidden" name="quote_payload">
                            <div class="row g-2">
                                <div class="col-sm-6"><input class="form-control @error('name') is-invalid @enderror" name="name" placeholder="{{ __('Your name') }}" value="{{ old('name') }}" required></div>
                                <div class="col-sm-6"><input class="form-control @error('phone') is-invalid @enderror" name="phone" placeholder="{{ __('Mobile number') }}" value="{{ old('phone') }}" required></div>
                                <div class="col-sm-6"><input class="form-control" name="company" placeholder="{{ __('Company (optional)') }}" value="{{ old('company') }}"></div>
                                <div class="col-sm-6"><input class="form-control" name="email" type="email" placeholder="{{ __('Email (optional)') }}" value="{{ old('email') }}"></div>
                            </div>
                            @include('partials.form-bits', ['purpose' => 'lead_contact'])
                            <button class="btn btn-primary btn-lg w-100 mt-3" type="submit">{{ __('Request pickup at this price') }}</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <h2 class="h4 mb-3">{{ __('How zones work') }}</h2>
                <div class="table-responsive border rounded-4">
                    <table class="table table-portal mb-0">
                        <thead><tr><th>{{ __('Zone') }}</th><th>{{ __('Route') }}</th><th>{{ __('Part load ₹/kg') }}</th><th>{{ __('Express ₹/kg') }}</th><th>{{ __('Transit (PTL)') }}</th><th>{{ __('Transit (Express)') }}</th></tr></thead>
                        <tbody>@foreach ($zones as $z => [$label, $ptl, $exp, $tp, $te])<tr><td class="fw-bold">{{ $z }}</td><td>{{ __($label) }}</td><td>₹{{ number_format($ptl, 2) }}</td><td>₹{{ $exp }}</td><td>{{ $tp }} {{ __('days') }}</td><td>{{ $te }} {{ __('days') }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
                <p class="small text-steel mt-2">{{ __('Plus docket ₹150, fuel surcharge 12.5%, FOV 0.1% of declared value (min ₹100), ODA ₹850 for remote pincodes, and 18% GST. Contract customers get lane-specific rates.') }}</p>
            </div>
        </div>
    </section>
@endsection
