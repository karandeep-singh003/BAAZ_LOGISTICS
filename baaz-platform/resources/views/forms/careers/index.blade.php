@extends('layouts.site', ['title' => __('Careers: driver and logistics jobs'), 'description' => __('Truck driver, warehouse and logistics jobs at BAAZ Logistics. Salary on the 1st, insurance and home every 10–12 days. Apply in your language.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Careers'), 'image' => 'careers-driver',
        'title' => __('Good drivers deserve a good company.'),
        'lead' => __('Salary on the 1st of every month. Insurance for your family. Home every 10–12 days. Apply in Hindi, Punjabi, Marathi, Gujarati or English.'),
        'crumbs' => [[__('Careers'), null]],
    ])

    <section class="section-sm bg-paper">
        <div class="container">
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-center">
                <span class="fw-bold me-2"><i class="bi bi-translate me-1"></i>{{ __('Read this page in') }}:</span>
                @foreach (config('baaz.locales') as $code => $l)
                    <a class="btn btn-sm {{ app()->getLocale() === $code ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ switch_locale_url($code) }}" lang="{{ $code }}">{{ $l['native'] }}</a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-4 mb-5">
                @foreach ([['calendar-check', __('Salary on the 1st'), __('Every month, straight to your bank account. No delays, no cuts.')], ['heart-pulse', __('Family insurance'), __('₹10 lakh accident cover + health cover for your family.')], ['house-heart', __('Home every 10–12 days'), __('Route rotation planned so you get time with family.')], ['cup-hot', __('Rest & food at hubs'), __('Clean rest rooms, showers and meals at every BAAZ hub.')]] as [$ico, $t, $d])
                    <div class="col-md-6 col-lg-3"><div class="tile"><i class="bi bi-{{ $ico }} ico"></i><h4>{{ $t }}</h4><p>{{ $d }}</p></div></div>
                @endforeach
            </div>

            @foreach (['driver' => __('Driver jobs'), 'warehouse' => __('Warehouse jobs'), 'operations' => __('Operations'), 'corporate' => __('Corporate')] as $cat => $label)
                @continue(! $byCategory->has($cat))
                <h2 class="h3 mb-3 mt-5">{{ $label }}</h2>
                <div class="d-grid gap-3">
                    @foreach ($byCategory[$cat] as $job)
                        <a class="card-svc p-4 flex-md-row align-items-md-center gap-3" href="{{ lroute('careers.show', $job->slug) }}">
                            <span class="ico flex-none"><i class="bi bi-{{ $cat === 'driver' ? 'truck' : ($cat === 'warehouse' ? 'box-seam' : 'briefcase') }}"></i></span>
                            <span class="flex-grow-1">
                                <span class="d-block fw-bold fs-5">{{ tr($job, 'title') }}</span>
                                <span class="d-block small text-steel"><i class="bi bi-geo-alt me-1"></i>{{ $job->location }} · <i class="bi bi-cash me-1"></i>{{ $job->salary_range }}</span>
                            </span>
                            <span class="badge-amber flex-none">{{ $job->openings }} {{ __('openings') }}</span>
                            <span class="btn btn-primary flex-none">{{ __('Apply') }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <div class="row justify-content-center"><div class="col-lg-8">
                <h2 class="h3 text-center mb-2">{{ __('No matching job? Leave your details.') }}</h2>
                <p class="text-center text-steel mb-4">{{ __('We hire drivers every week. We will call you when there is an opening on your route.') }}</p>
                @include('forms.careers.apply-form', ['job' => null])
            </div></div>
        </div>
    </section>
@endsection
