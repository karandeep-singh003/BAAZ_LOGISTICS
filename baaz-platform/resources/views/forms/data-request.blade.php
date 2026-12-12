@extends('layouts.site', ['title' => __('Privacy request (DPDP Act 2023)'), 'description' => __('Access, correct or erase your personal data, withdraw consent or raise a grievance with BAAZ Logistics.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Your data rights'), 'compact' => true,
        'title' => __('Your data. Your rights.'),
        'lead' => __('Under the Digital Personal Data Protection Act, 2023 you can ask us what we hold, correct it, erase it, or withdraw consent. We respond within :days days.', ['days' => config('baaz.company.grievance_officer.response_days')]),
        'crumbs' => [[__('Privacy request'), null]],
    ])
    <section class="section pt-5">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    @include('partials.submitted')
                    <form method="post" action="{{ lroute('data-request.store') }}" class="form-card">
                        @csrf
                        <input type="hidden" name="_t" value="{{ time() }}">
                        <div class="honey" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                        <label class="form-label">{{ __('What would you like to do?') }}</label>
                        <div class="choice-grid mb-4">
                            @foreach (['access' => ['eye', __('See my data')], 'correction' => ['pencil', __('Correct my data')], 'erasure' => ['trash', __('Erase my data')], 'withdraw' => ['x-octagon', __('Withdraw consent')], 'nominate' => ['person-plus', __('Nominate someone')], 'grievance' => ['megaphone', __('Raise a grievance')]] as $k => [$ico, $l])
                                <div class="choice"><input type="radio" name="request_type" id="dr-{{ $k }}" value="{{ $k }}" @checked(old('request_type', 'access') === $k) required><label for="dr-{{ $k }}"><i class="bi bi-{{ $ico }}"></i>{{ $l }}</label></div>
                            @endforeach
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="dN">{{ __('Full name') }}</label><input class="form-control" id="dN" name="name" value="{{ old('name') }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="dE">{{ __('Email used with us') }}</label><input class="form-control @error('email') is-invalid @enderror" id="dE" type="email" name="email" value="{{ old('email') }}" required></div>
                            <div class="col-md-6"><label class="form-label" for="dP">{{ __('Mobile used with us (optional)') }}</label><input class="form-control" id="dP" name="phone" value="{{ old('phone') }}"></div>
                            <div class="col-12"><label class="form-label" for="dD">{{ __('Details') }}</label><textarea class="form-control @error('details') is-invalid @enderror" id="dD" name="details" rows="4" required placeholder="{{ __('e.g. I requested a quote in October and would like my details deleted.') }}">{{ old('details') }}</textarea></div>
                        </div>
                        <div class="consent-box mt-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="declaration" value="1" id="dDecl" required><label class="form-check-label" for="dDecl">{{ __('I confirm I am the person this data is about (or authorised to act for them). BAAZ may contact me to verify my identity.') }}</label></div></div>
                        <button class="btn btn-primary btn-lg mt-4" type="submit">{{ __('Submit request') }}</button>
                    </form>
                </div>
                <aside class="col-lg-5">
                    <div class="tile mb-3"><i class="bi bi-person-badge ico"></i><h4>{{ __('Grievance Officer') }}</h4><p>{{ config('baaz.company.grievance_officer.name') }}<br>{{ config('baaz.company.grievance_officer.email') }}<br>{{ config('baaz.company.grievance_officer.phone') }}</p></div>
                    <div class="tile mb-3"><i class="bi bi-hourglass-split ico"></i><h4>{{ __('What happens next') }}</h4><p>{{ __('We verify your identity, act on the request and reply by email. If you are not satisfied you may approach the Data Protection Board of India.') }}</p></div>
                    <a href="{{ lroute('legal', 'privacy') }}" class="link-arrow">{{ __('Read our privacy notice') }} <i class="bi bi-arrow-right"></i></a>
                </aside>
            </div>
        </div>
    </section>
@endsection
