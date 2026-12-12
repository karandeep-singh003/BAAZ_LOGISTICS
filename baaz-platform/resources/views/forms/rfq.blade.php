@extends('layouts.site', ['title' => __('Request for quotation (RFQ)'), 'description' => __('Tell us your lanes, volumes and timelines. A BAAZ logistics specialist will send a tailored proposal within 24 hours.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Request for quotation'), 'image' => 'yard-docks', 'compact' => true,
        'title' => __('A proposal for your lanes, within 24 hours.'),
        'lead' => __('Four short steps. The more you tell us, the sharper the price.'),
        'crumbs' => [[__('RFQ'), null]],
    ])

    <section class="section pt-5">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8">
                    @include('partials.submitted')
                    <form method="post" action="{{ lroute('rfq.store') }}" class="form-card" data-stepper novalidate>
                        <div class="d-flex justify-content-between align-items-center mb-2"><span class="kicker">{{ __('Step') }} <span data-step-label>1 / 4</span></span></div>
                        <div class="stepper"><span class="s on"></span><span class="s"></span><span class="s"></span><span class="s"></span></div>

                        {{-- step 1: what --}}
                        <div data-step>
                            <h2 class="h4 mb-3">{{ __('What do you need to move?') }}</h2>
                            <label class="form-label">{{ __('Service') }}</label>
                            <div class="choice-grid mb-4">
                                @foreach ($services as $s)
                                    <div class="choice"><input type="radio" name="service_code" id="rs-{{ $s->code }}" value="{{ $s->code }}" required @checked(old('service_code', request('service', 'ftl')) === $s->code)><label for="rs-{{ $s->code }}"><i class="bi bi-{{ $s->icon }}"></i>{{ tr($s, 'title') }}</label></div>
                                @endforeach
                            </div>
                            <label class="form-label">{{ __('Industry') }}</label>
                            <select class="form-select mb-4 @error('industry') is-invalid @enderror" name="industry" required>
                                <option value="">{{ __('Select…') }}</option>
                                @foreach ($industries as $ind)<option value="{{ $ind->slug }}" @selected(old('industry', request('industry')) === $ind->slug)>{{ tr($ind, 'title') }}</option>@endforeach
                                @foreach (['textiles' => __('Textiles & apparel'), 'chemicals' => __('Chemicals'), 'electronics' => __('Electronics'), 'agri' => __('Agri & food'), 'other' => __('Other')] as $k => $v)<option value="{{ $k }}" @selected(old('industry') === $k)>{{ $v }}</option>@endforeach
                            </select>
                            <div class="row g-3">
                                <div class="col-sm-6 form-check form-switch ms-2"><input class="form-check-input" type="checkbox" role="switch" name="needs_temperature_control" value="1" id="rTemp" @checked(old('needs_temperature_control'))><label class="form-check-label" for="rTemp">{{ __('Temperature-controlled') }}</label></div>
                                <div class="col-sm-5 form-check form-switch ms-2"><input class="form-check-input" type="checkbox" role="switch" name="needs_insurance" value="1" id="rIns" @checked(old('needs_insurance'))><label class="form-check-label" for="rIns">{{ __('Need transit insurance') }}</label></div>
                            </div>
                            <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary btn-lg" type="button" data-next>{{ __('Next') }} <i class="bi bi-arrow-right ms-1"></i></button></div>
                        </div>

                        {{-- step 2: where --}}
                        <div data-step class="d-none">
                            <h2 class="h4 mb-3">{{ __('Which lanes?') }}</h2>
                            <p class="text-steel">{{ __('City or pincode is fine. Add up to 6 lanes.') }}</p>
                            <div data-lanes class="d-grid gap-2">
                                @foreach (old('lanes', [['from' => '', 'to' => '']]) as $i => $lane)
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                        <input class="form-control" name="lanes[{{ $i }}][from]" data-lane="from" placeholder="{{ __('From (e.g. Ludhiana)') }}" value="{{ $lane['from'] ?? '' }}" @if ($i === 0) required @endif>
                                        <span class="input-group-text"><i class="bi bi-arrow-right"></i></span>
                                        <input class="form-control" name="lanes[{{ $i }}][to]" data-lane="to" placeholder="{{ __('To (e.g. Chennai)') }}" value="{{ $lane['to'] ?? '' }}" @if ($i === 0) required @endif>
                                    </div>
                                @endforeach
                            </div>
                            <button class="btn btn-link px-0 mt-2" type="button" data-add-lane><i class="bi bi-plus-circle me-1"></i>{{ __('Add another lane') }}</button>
                            <div class="d-flex justify-content-between mt-4"><button class="btn btn-outline-primary" type="button" data-prev>{{ __('Back') }}</button><button class="btn btn-primary btn-lg" type="button" data-next>{{ __('Next') }} <i class="bi bi-arrow-right ms-1"></i></button></div>
                        </div>

                        {{-- step 3: how much --}}
                        <div data-step class="d-none">
                            <h2 class="h4 mb-3">{{ __('How much and how often?') }}</h2>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Shipments / trucks per month') }}</label>
                                    <select class="form-select" name="monthly_volume" required>
                                        @foreach (['<5' => __('Less than 5'), '5-20' => '5 – 20', '20-100' => '20 – 100', '100-500' => '100 – 500', '500+' => __('500 or more')] as $k => $v)<option value="{{ $k }}" @selected(old('monthly_volume', '20-100') === $k)>{{ $v }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="rWt">{{ __('Typical weight per shipment (kg)') }}</label>
                                    <input class="form-control" id="rWt" type="number" name="weight_per_shipment" min="1" value="{{ old('weight_per_shipment') }}" placeholder="1200">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Frequency') }}</label>
                                    <select class="form-select" name="frequency" required>
                                        @foreach (['daily' => __('Daily'), 'weekly' => __('Weekly'), 'monthly' => __('Monthly'), 'one-time' => __('One-time')] as $k => $v)<option value="{{ $k }}" @selected(old('frequency', 'weekly') === $k)>{{ $v }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('When do you want to start?') }}</label>
                                    <select class="form-select" name="timeline" required>
                                        @foreach (['immediate' => __('Immediately'), '1-month' => __('Within a month'), '3-months' => __('In 1–3 months'), 'exploring' => __('Just exploring')] as $k => $v)<option value="{{ $k }}" @selected(old('timeline', '1-month') === $k)>{{ $v }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="rMsg">{{ __('Anything else? (cargo type, special handling, current pain points)') }}</label>
                                    <textarea class="form-control" id="rMsg" name="message" rows="3">{{ old('message') }}</textarea>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4"><button class="btn btn-outline-primary" type="button" data-prev>{{ __('Back') }}</button><button class="btn btn-primary btn-lg" type="button" data-next>{{ __('Next') }} <i class="bi bi-arrow-right ms-1"></i></button></div>
                        </div>

                        {{-- step 4: who --}}
                        <div data-step class="d-none">
                            <h2 class="h4 mb-3">{{ __('Who should we send the proposal to?') }}</h2>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="rN">{{ __('Full name') }}</label><input class="form-control @error('name') is-invalid @enderror" id="rN" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
                                <div class="col-md-6"><label class="form-label" for="rD">{{ __('Designation') }}</label><input class="form-control" id="rD" name="designation" value="{{ old('designation') }}" autocomplete="organization-title"></div>
                                <div class="col-md-6"><label class="form-label" for="rC">{{ __('Company') }}</label><input class="form-control @error('company') is-invalid @enderror" id="rC" name="company" value="{{ old('company') }}" required autocomplete="organization"></div>
                                <div class="col-md-6"><label class="form-label" for="rE">{{ __('Work email') }}</label><input class="form-control @error('email') is-invalid @enderror" id="rE" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div class="col-md-6"><label class="form-label" for="rP">{{ __('Mobile') }}</label><input class="form-control @error('phone') is-invalid @enderror" id="rP" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+91 98xxx xxxxx">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            </div>
                            @include('partials.form-bits', ['purpose' => 'lead_contact', 'marketing' => true])
                            <div class="d-flex justify-content-between mt-4"><button class="btn btn-outline-primary" type="button" data-prev>{{ __('Back') }}</button><button class="btn btn-amber btn-lg btn-icon" type="submit"><i class="bi bi-send"></i>{{ __('Send RFQ') }}</button></div>
                        </div>
                    </form>
                </div>
                <aside class="col-lg-4">
                    <div class="sticky-aside d-grid gap-3">
                        <div class="tile"><i class="bi bi-stopwatch ico"></i><h4>{{ __('Reply in 2 working hours') }}</h4><p>{{ __('A specialist for your industry calls you; the full proposal follows within 24 hours.') }}</p></div>
                        <div class="tile"><i class="bi bi-file-earmark-spreadsheet ico"></i><h4>{{ __('Have a lane sheet?') }}</h4><p>{!! __('Email it to :email and quote your RFQ number.', ['email' => '<a href="mailto:'.config('baaz.company.sales_email').'">'.config('baaz.company.sales_email').'</a>']) !!}</p></div>
                        <div class="tile"><i class="bi bi-shield-lock ico"></i><h4>{{ __('Your data stays private') }}</h4><p>{{ __('Used only to prepare your proposal. Never sold or shared.') }}</p></div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
