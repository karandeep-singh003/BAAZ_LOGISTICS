@extends('layouts.site', ['title' => __('Attach your truck: vendor & fleet-owner onboarding'), 'description' => __('Fleet owners and transporters: get steady loads on 650+ lanes with payment in 15 days. Register online with BAAZ Logistics.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Fleet partners'), 'image' => 'fleet-side', 'compact' => true,
        'title' => __('Your trucks. Our loads. Paid in 15 days.'),
        'lead' => __('Fleet owners, transporters and owner-drivers: attach your vehicles to the BAAZ network in 10 minutes.'),
        'crumbs' => [[__('Attach your truck'), null]],
    ])

    <section class="section-sm bg-paper">
        <div class="container">
            <div class="row g-3">
                @foreach ([['cash-coin', __('Payment in 15 days'), __('Direct to your bank, every trip, with a clear statement.')], ['signpost-split', __('Return loads'), __('We plan your return trip so the truck never runs empty.')], ['fuel-pump', __('Fuel cards & FASTag'), __('Fleet discounts on diesel and toll tags.')], ['phone', __('BAAZ Driver app'), __('Trips, documents and POD on your driver’s phone.')]] as [$ico, $t, $d])
                    <div class="col-md-6 col-lg-3"><div class="tile"><i class="bi bi-{{ $ico }} ico"></i><h4>{{ $t }}</h4><p>{{ $d }}</p></div></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    @include('partials.submitted')
                    <form method="post" action="{{ lroute('partner.store') }}" enctype="multipart/form-data" class="form-card" data-stepper novalidate>
                        <div class="d-flex justify-content-between align-items-center mb-2"><span class="kicker">{{ __('Step') }} <span data-step-label>1 / 3</span></span></div>
                        <div class="stepper"><span class="s on"></span><span class="s"></span><span class="s"></span></div>

                        <div data-step>
                            <h2 class="h4 mb-3">{{ __('About you') }}</h2>
                            <div class="choice-grid mb-4">
                                @foreach (['fleet_owner' => ['truck', __('Fleet owner'), __('2+ trucks')], 'owner_driver' => ['person', __('Owner-driver'), __('1 truck, I drive')], 'transporter' => ['buildings', __('Transporter'), __('Company with fleet')], 'broker' => ['diagram-3', __('Broker / agent'), __('Arrange vehicles')]] as $k => [$ico, $l, $sub])
                                    <div class="choice"><input type="radio" name="applicant_type" id="at-{{ $k }}" value="{{ $k }}" required @checked(old('applicant_type', 'fleet_owner') === $k)><label for="at-{{ $k }}"><i class="bi bi-{{ $ico }}"></i>{{ $l }}<small>{{ $sub }}</small></label></div>
                                @endforeach
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="vN">{{ __('Your name') }}</label><input class="form-control @error('name') is-invalid @enderror" id="vN" name="name" value="{{ old('name') }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="vP">{{ __('Mobile') }}</label><input class="form-control @error('phone') is-invalid @enderror" id="vP" name="phone" value="{{ old('phone') }}" required>@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div class="col-md-6"><label class="form-label" for="vC">{{ __('Company / firm (optional)') }}</label><input class="form-control" id="vC" name="company" value="{{ old('company') }}"></div>
                                <div class="col-md-6"><label class="form-label" for="vE">{{ __('Email (optional)') }}</label><input class="form-control" id="vE" type="email" name="email" value="{{ old('email') }}"></div>
                                <div class="col-md-6"><label class="form-label" for="vCity">{{ __('City') }}</label><input class="form-control" id="vCity" name="city" value="{{ old('city') }}" required></div>
                                <div class="col-md-6">
                                    <label class="form-label" for="vSt">{{ __('State') }}</label>
                                    <select class="form-select" id="vSt" name="state" required>
                                        <option value="">{{ __('Select…') }}</option>
                                        @foreach (array_keys(\App\Support\IndiaPostal::STATES) as $st)<option @selected(old('state') === $st)>{{ $st }}</option>@endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary btn-lg" type="button" data-next>{{ __('Next') }} <i class="bi bi-arrow-right ms-1"></i></button></div>
                        </div>

                        <div data-step class="d-none">
                            <h2 class="h4 mb-3">{{ __('Your vehicles') }}</h2>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label" for="vCount">{{ __('Number of vehicles') }}</label><input class="form-control" id="vCount" type="number" min="1" name="vehicle_count" value="{{ old('vehicle_count', 1) }}" required></div>
                                <div class="col-md-8 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" name="has_gps" value="1" id="vGps" @checked(old('has_gps'))><label class="form-check-label" for="vGps">{{ __('My vehicles have GPS') }}</label></div></div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('Vehicle types') }}</label>
                                    <div class="choice-grid">
                                        @foreach ($vehicles as $v)
                                            <div class="choice"><input type="checkbox" name="vehicle_types[]" id="vt-{{ $v->code }}" value="{{ $v->code }}" @checked(in_array($v->code, old('vehicle_types', [])))><label for="vt-{{ $v->code }}">{{ tr($v, 'name') }}</label></div>
                                        @endforeach
                                    </div>
                                    @error('vehicle_types')<div class="small text-danger mt-1">{{ __('Select at least one vehicle type.') }}</div>@enderror
                                </div>
                                <div class="col-12"><label class="form-label" for="vR">{{ __('Routes you run (comma separated)') }}</label><input class="form-control" id="vR" name="preferred_routes" value="{{ old('preferred_routes') }}" placeholder="{{ __('Ludhiana → Delhi, Delhi → Mumbai') }}"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-4"><button class="btn btn-outline-primary" type="button" data-prev>{{ __('Back') }}</button><button class="btn btn-primary btn-lg" type="button" data-next>{{ __('Next') }} <i class="bi bi-arrow-right ms-1"></i></button></div>
                        </div>

                        <div data-step class="d-none">
                            <h2 class="h4 mb-3">{{ __('Documents') }}</h2>
                            <p class="text-steel">{{ __('Optional now: you can also share them on WhatsApp after our call. PDF, JPG or PNG, up to 5 MB each.') }}</p>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="vPan">{{ __('PAN') }}</label><input class="form-control text-uppercase @error('pan') is-invalid @enderror" id="vPan" name="pan" maxlength="10" value="{{ old('pan') }}" placeholder="ABCDE1234F">@error('pan')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div class="col-md-6"><label class="form-label" for="vGst">{{ __('GSTIN (if registered)') }}</label><input class="form-control text-uppercase @error('gstin') is-invalid @enderror" id="vGst" name="gstin" maxlength="15" value="{{ old('gstin') }}">@error('gstin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div class="col-12"><label class="form-label" for="vDocs">{{ __('RC, insurance, permit, PAN card (up to 5 files)') }}</label><input class="form-control" id="vDocs" type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png"></div>
                            </div>
                            <div class="small text-steel mt-2"><i class="bi bi-lock me-1"></i>{{ __('Documents are stored privately and used only for verification.') }}</div>
                            @include('partials.form-bits', ['purpose' => 'vendor_onboarding'])
                            <div class="d-flex justify-content-between mt-4"><button class="btn btn-outline-primary" type="button" data-prev>{{ __('Back') }}</button><button class="btn btn-amber btn-lg" type="submit">{{ __('Submit application') }}</button></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
