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
            <div class="perk-grid mb-5">
                @foreach ([['calendar-check', __('Salary on the 1st'), __('Every month, straight to your bank account. No delays, no cuts.')], ['heart-pulse', __('Family insurance'), __('₹10 lakh accident cover + health cover for your family.')], ['house-heart', __('Home every 10–12 days'), __('Route rotation planned so you get time with family.')], ['cup-hot', __('Rest & food at hubs'), __('Clean rest rooms, showers and meals at every BAAZ hub.')]] as $i => [$ico, $t, $d])
                    <div class="perk perk-{{ $i }}" data-reveal="{{ $i }}"><i class="bi bi-{{ $ico }}"></i><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
                @endforeach
            </div>

            @foreach (['driver' => __('Driver jobs'), 'warehouse' => __('Warehouse jobs'), 'operations' => __('Operations'), 'corporate' => __('Corporate')] as $cat => $label)
                @continue(! $byCategory->has($cat))
                <h2 class="h3 mb-3 mt-4">{{ $label }} <span class="text-steel fs-6">{{ $byCategory[$cat]->sum('openings') }} {{ __('openings') }}</span></h2>
                <div class="job-grid">
                    @foreach ($byCategory[$cat] as $job)
                        <a class="job-card" href="{{ lroute('careers.show', $job->slug) }}">
                            <span class="jc-ico"><i class="bi bi-{{ $cat === 'driver' ? 'truck' : ($cat === 'warehouse' ? 'box-seam' : 'briefcase') }}"></i></span>
                            <span class="jc-body">
                                <strong>{{ tr($job, 'title') }}</strong>
                                <span class="jc-meta"><span><i class="bi bi-geo-alt"></i>{{ $job->location }}</span><span><i class="bi bi-cash-coin"></i>{{ $job->salary_range }}</span></span>
                            </span>
                            <span class="jc-side"><span class="badge-amber">{{ $job->openings }} {{ __('openings') }}</span><span class="jc-apply">{{ __('Apply') }} <i class="bi bi-arrow-right"></i></span></span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

@endsection
