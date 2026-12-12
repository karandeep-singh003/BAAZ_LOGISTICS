@php($locale = app()->getLocale())
<header class="site-nav">
    <nav class="navbar navbar-expand-xl" aria-label="{{ __('Main') }}">
        <div class="container">
            <a class="brand me-4" href="{{ lroute('home') }}" aria-label="BAAZ Logistics home">
                <span class="brand-word">BAAZ<span class="brand-mark"></span></span>
                <span class="brand-sub">LOGISTICS</span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="{{ __('Menu') }}">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto gap-xl-1">
                    <li class="nav-item dropdown position-static position-xl-relative">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('services.*', 'l.services.*') ? 'active' : '' }}" href="{{ lroute('services.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('Services') }}</a>
                        <div class="dropdown-menu mega">
                            <div class="row g-1">
                                @foreach ($navServices ?? [] as $s)
                                    <div class="col-md-6">
                                        <a class="mega-item" href="{{ lroute('services.show', $s->slug) }}">
                                            <i class="bi bi-{{ $s->icon }}"></i>
                                            <span><strong>{{ tr($s, 'title') }}</strong><small>{{ \Illuminate\Support\Str::limit(tr($s, 'tagline'), 58) }}</small></span>
                                        </a>
                                    </div>
                                @endforeach
                                <div class="col-md-6">
                                    <a class="mega-item" href="{{ lroute('services.index') }}"><i class="bi bi-grid"></i><span><strong>{{ __('All services') }}</strong><small>{{ __('Compare every way we move freight') }}</small></span></a>
                                </div>
                            </div>
                        </div>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('industries.*', 'l.industries.*') ? 'active' : '' }}" href="{{ lroute('industries.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('Industries') }}</a>
                        <div class="dropdown-menu mega" style="min-width: 380px">
                            @foreach ($navIndustries ?? [] as $i)
                                <a class="mega-item" href="{{ lroute('industries.show', $i->slug) }}"><i class="bi bi-{{ $i->icon }}"></i><span><strong>{{ tr($i, 'title') }}</strong><small>{{ \Illuminate\Support\Str::limit(tr($i, 'tagline'), 60) }}</small></span></a>
                            @endforeach
                        </div>
                    </li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('network', 'l.network', 'branches.*', 'l.branches.*') ? 'active' : '' }}" href="{{ lroute('network') }}">{{ __('Network') }}</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('case-studies.*', 'l.case-studies.*') ? 'active' : '' }}" href="{{ lroute('case-studies.index') }}">{{ __('Case studies') }}</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="{{ lroute('about') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('Company') }}</a>
                        <ul class="dropdown-menu border-0 shadow-lg rounded-4 p-2">
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('about') }}"><i class="bi bi-flag me-2"></i>{{ __('About & leadership') }}</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('fleet') }}"><i class="bi bi-truck me-2"></i>{{ __('Fleet & infrastructure') }}</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('certifications') }}"><i class="bi bi-patch-check me-2"></i>{{ __('Certifications') }}</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('sustainability') }}"><i class="bi bi-tree me-2"></i>{{ __('Sustainability (ESG)') }}</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('careers.index') }}"><i class="bi bi-person-badge me-2"></i>{{ __('Careers') }}</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('partner') }}"><i class="bi bi-people me-2"></i>{{ __('Attach your truck') }}</a></li>
                            <li><a class="dropdown-item rounded-3 py-2" href="{{ lroute('developers') }}"><i class="bi bi-code-slash me-2"></i>{{ __('API for developers') }}</a></li>
                        </ul>
                    </li>
                </ul>
                <div class="nav-tools d-flex align-items-center gap-2 mt-3 mt-xl-0">
                    <div class="dropdown lang-menu">
                        <button class="btn btn-link nav-link dropdown-toggle px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}">
                            <i class="bi bi-translate me-1"></i>{{ config("baaz.locales.$locale.native") }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-2">
                            @foreach (config('baaz.locales') as $code => $l)
                                <li><a class="dropdown-item rounded-3 {{ $code === $locale ? 'active' : '' }}" href="{{ switch_locale_url($code) }}" hreflang="{{ $code }}" lang="{{ $code }}">{{ $l['native'] }} <span class="small opacity-50 ms-1">{{ $l['name'] }}</span></a></li>
                            @endforeach
                        </ul>
                    </div>
                    <a class="nav-link d-none d-xxl-inline-flex align-items-center gap-1" href="{{ lroute('track') }}"><i class="bi bi-search"></i>{{ __('Track') }}</a>
                    <a class="btn btn-amber btn-icon" href="{{ lroute('quote') }}" data-event="cta_quote" data-label="nav"><i class="bi bi-calculator"></i>{{ __('Get a quote') }}</a>
                </div>
            </div>
        </div>
    </nav>
</header>
