@extends('layouts.site', ['title' => tr($page, 'title'), 'description' => tr($page, 'meta_description')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Legal'), 'compact' => true,
        'title' => tr($page, 'title'),
        'lead' => __('Version :v · effective :date', ['v' => $page->version, 'date' => optional($page->effective_from)->format('d M Y')]),
        'crumbs' => [[tr($page, 'title'), null]],
    ])
    <section class="section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-8 prose">{!! safe_html(tr($page, 'body')) !!}</div>
                <aside class="col-lg-4">
                    <div class="sticky-aside form-card">
                        <h2 class="h5">{{ __('Your data rights') }}</h2>
                        <p class="small text-steel">{{ __('Access, correct or erase your data, withdraw consent or raise a grievance under the DPDP Act, 2023.') }}</p>
                        <a href="{{ lroute('data-request') }}" class="btn btn-primary w-100">{{ __('Make a privacy request') }}</a>
                        <hr>
                        <div class="small"><strong>{{ config('baaz.company.grievance_officer.name') }}</strong><br>{{ config('baaz.company.grievance_officer.title') }}<br><a href="mailto:{{ config('baaz.company.grievance_officer.email') }}">{{ config('baaz.company.grievance_officer.email') }}</a></div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
