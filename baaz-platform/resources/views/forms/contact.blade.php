@extends('layouts.site', ['title' => __('Contact BAAZ Logistics'), 'description' => __('Call 1800 210 2229, email or write to BAAZ Logistics. Sales, customer support, billing and partnerships.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Contact'), 'image' => 'gate-real', 'compact' => true,
        'title' => __('Talk to a human. Quickly.'),
        'lead' => __('Our phone lines are answered by people, in Hindi, English and Punjabi, from 8 AM to 9 PM.'),
        'crumbs' => [[__('Contact'), null]],
    ])
    @php($c = config('baaz.company'))
    <section class="section pt-5">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-md-6 col-lg-3"><div class="tile"><i class="bi bi-telephone ico"></i><h4>{{ __('Toll-free') }}</h4><p><a class="fw-bold fs-5 text-decoration-none" href="tel:{{ preg_replace('/\s/', '', $c['phone']) }}" data-event="call_click" data-label="contact">{{ $c['phone'] }}</a><br>{{ $c['phone_hours'] }}</p></div></div>
                <div class="col-md-6 col-lg-3"><div class="tile"><i class="bi bi-briefcase ico"></i><h4>{{ __('Sales') }}</h4><p><a href="mailto:{{ $c['sales_email'] }}">{{ $c['sales_email'] }}</a><br>{{ __('Proposals within 24 hours') }}</p></div></div>
                <div class="col-md-6 col-lg-3"><div class="tile"><i class="bi bi-whatsapp ico"></i><h4>WhatsApp</h4><p><a href="#" data-whatsapp data-event="whatsapp_click" data-label="contact">{{ $c['whatsapp'] }}</a><br>{{ __('Tracking, POD and quick questions') }}</p></div></div>
                <div class="col-md-6 col-lg-3"><div class="tile"><i class="bi bi-building ico"></i><h4>{{ __('Head office') }}</h4><p>{{ $c['address'] }}</p></div></div>
            </div>
            <div class="row g-5">
                <div class="col-lg-7">
                    @include('partials.submitted')
                    <form method="post" action="{{ lroute('contact.store') }}" class="form-card">
                        <h2 class="h4 mb-4">{{ __('Send us a message') }}</h2>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="cN">{{ __('Name') }}</label><input class="form-control @error('name') is-invalid @enderror" id="cN" name="name" value="{{ old('name') }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="cC">{{ __('Company') }}</label><input class="form-control" id="cC" name="company" value="{{ old('company') }}"></div>
                            <div class="col-md-6"><label class="form-label" for="cE">{{ __('Email') }}</label><input class="form-control @error('email') is-invalid @enderror" id="cE" type="email" name="email" value="{{ old('email') }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="cP">{{ __('Mobile') }}</label><input class="form-control @error('phone') is-invalid @enderror" id="cP" name="phone" value="{{ old('phone') }}" required>@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-12">
                                <label class="form-label" for="cT">{{ __('Topic') }}</label>
                                <select class="form-select" id="cT" name="topic">
                                    @foreach (['sales' => __('New business / pricing'), 'support' => __('Existing shipment'), 'billing' => __('Billing & invoices'), 'partnership' => __('Partnership'), 'media' => __('Media'), 'other' => __('Something else')] as $k => $v)<option value="{{ $k }}" @selected(old('topic') === $k)>{{ $v }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label" for="cM">{{ __('Message') }}</label><textarea class="form-control @error('message') is-invalid @enderror" id="cM" name="message" rows="5" required>{{ old('message') }}</textarea></div>
                        </div>
                        <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" role="switch" name="callback" value="1" id="cCb" @checked(old('callback'))><label class="form-check-label" for="cCb">{{ __('Please call me back') }}</label></div>
                        @include('partials.form-bits', ['purpose' => 'lead_contact', 'marketing' => true])
                        <button class="btn btn-amber btn-lg mt-4" type="submit">{{ __('Send message') }}</button>
                    </form>
                </div>
                <div class="col-lg-5">
                    <div class="contact-map sticky-aside">
                        <iframe src="https://maps.google.com/maps?q=28.4595,77.0266&z=14&output=embed" title="{{ __('BAAZ head office map') }}" loading="lazy"></iframe>
                        <div class="cm-card">
                            <div class="d-flex gap-3 align-items-start">
                                <span class="cm-pin"><i class="bi bi-geo-alt-fill"></i></span>
                                <div><strong>{{ __('BAAZ head office, Gurugram') }}</strong><div class="small text-steel">{{ $c['address'] }}</div><div class="small mt-1"><i class="bi bi-clock me-1"></i>{{ __('Mon–Sat, 9:00 AM – 7:00 PM') }}</div></div>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <a class="btn btn-primary btn-sm flex-fill" href="https://maps.google.com/?q=28.4595,77.0266" target="_blank" rel="noopener"><i class="bi bi-sign-turn-right me-1"></i>{{ __('Directions') }}</a>
                                <a class="btn btn-outline-primary btn-sm flex-fill" href="{{ lroute('branches.index') }}"><i class="bi bi-pin-map me-1"></i>{{ __('Nearest branch') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
