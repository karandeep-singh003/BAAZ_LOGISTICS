@extends('layouts.site', ['title' => tr($job, 'title').' · '.$job->location, 'description' => tr($job, 'summary')])

@push('head')
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'JobPosting', 'title' => tr($job, 'title'), 'description' => tr($job, 'summary'),
        'datePosted' => $job->posted_on->toDateString(), 'validThrough' => $job->posted_on->copy()->addDays(60)->toDateString(), 'employmentType' => 'FULL_TIME',
        'hiringOrganization' => ['@type' => 'Organization', 'name' => config('baaz.company.legal_name'), 'sameAs' => url('/')],
        'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => \Illuminate\Support\Str::before($job->location, ','), 'addressCountry' => 'IN']],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @include('partials.page-hero', [
        'kicker' => $job->department, 'image' => $job->category === 'driver' ? 'careers-driver' : 'svc-warehousing', 'compact' => true,
        'title' => tr($job, 'title'),
        'lead' => tr($job, 'summary'),
        'crumbs' => [[__('Careers'), lroute('careers.index')], [tr($job, 'title'), null]],
    ])
    <section class="section pt-4">
        <div class="container">
            <div class="d-flex flex-wrap gap-2 mb-4">
                <span class="badge-soft"><i class="bi bi-geo-alt me-1"></i>{{ $job->location }}</span>
                <span class="badge-soft"><i class="bi bi-cash me-1"></i>{{ $job->salary_range }}</span>
                <span class="badge-soft"><i class="bi bi-people me-1"></i>{{ $job->openings }} {{ __('openings') }}</span>
                <span class="badge-soft"><i class="bi bi-calendar me-1"></i>{{ __('Posted') }} {{ $job->posted_on->diffForHumans() }}</span>
                @foreach (config('baaz.locales') as $code => $l)
                    @if ($code !== app()->getLocale())<a class="badge-soft text-decoration-none" href="{{ switch_locale_url($code) }}" lang="{{ $code }}"><i class="bi bi-translate me-1"></i>{{ $l['native'] }}</a>@endif
                @endforeach
            </div>
            <div class="row g-5">
                <div class="col-lg-6">
                    @foreach (['benefits' => [__('What you get'), 'gift'], 'requirements' => [__('What you need'), 'clipboard-check'], 'responsibilities' => [__('Your work'), 'list-task']] as $field => [$label, $ico])
                        @if ($items = tr($job, $field))
                            <div class="job-block mb-3"><h2 class="h5 mb-3"><i class="bi bi-{{ $ico }} text-amber me-2"></i>{{ $label }}</h2>
                            <ul class="check-list mb-0">@foreach ($items as $it)<li>{{ $it }}</li>@endforeach</ul></div>
                        @endif
                    @endforeach
                </div>
                <div class="col-lg-6">
                    <h2 class="h4 mb-3">{{ __('Apply in 1 minute') }}</h2>
                    @include('forms.careers.apply-form', ['job' => $job])
                </div>
            </div>
        </div>
    </section>
@endsection
