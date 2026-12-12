@php($c = config('baaz.company'))
<footer class="site-footer">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <a class="brand mb-3" href="{{ lroute('home') }}"><span class="brand-word">BAAZ<span class="brand-mark"></span></span><span class="brand-sub">LOGISTICS</span></a>
                <p class="mt-3 pe-lg-4">{{ __('Trucking, warehousing and express logistics across India since :year. 48 hubs, 312 branches and a control tower that never sleeps.', ['year' => $c['founded']]) }}</p>
                <p class="mb-1"><i class="bi bi-geo-alt me-2 text-amber"></i>{{ $c['address'] }}</p>
                <p class="mb-1"><i class="bi bi-telephone me-2 text-amber"></i><a href="tel:{{ preg_replace('/\s/', '', $c['phone']) }}" data-event="call_click" data-label="footer">{{ $c['phone'] }}</a> · {{ $c['phone_hours'] }}</p>
                <p><i class="bi bi-envelope me-2 text-amber"></i><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></p>
                <div class="social mt-3">
                    <a href="{{ $c['social']['linkedin'] }}" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
                    <a href="{{ $c['social']['youtube'] }}" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    <a href="{{ $c['social']['instagram'] }}" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" data-whatsapp aria-label="WhatsApp" data-event="whatsapp_click"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>{{ __('Services') }}</h6>
                <ul>
                    @foreach ($navServices ?? [] as $s)
                        <li><a href="{{ lroute('services.show', $s->slug) }}">{{ tr($s, 'title') }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>{{ __('Industries') }}</h6>
                <ul>
                    @foreach ($navIndustries ?? [] as $i)
                        <li><a href="{{ lroute('industries.show', $i->slug) }}">{{ tr($i, 'title') }}</a></li>
                    @endforeach
                </ul>
                <h6 class="mt-4">{{ __('Tools') }}</h6>
                <ul>
                    <li><a href="{{ lroute('track') }}">{{ __('Track shipment') }}</a></li>
                    <li><a href="{{ lroute('quote') }}">{{ __('Instant quote') }}</a></li>
                    <li><a href="{{ lroute('pickup') }}">{{ __('Book a pickup') }}</a></li>
                    <li><a href="{{ route('portal.login') }}">{{ __('Customer portal') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>{{ __('Company') }}</h6>
                <ul>
                    <li><a href="{{ lroute('about') }}">{{ __('About us') }}</a></li>
                    <li><a href="{{ lroute('network') }}">{{ __('Network map') }}</a></li>
                    <li><a href="{{ lroute('fleet') }}">{{ __('Fleet & infrastructure') }}</a></li>
                    <li><a href="{{ lroute('case-studies.index') }}">{{ __('Case studies') }}</a></li>
                    <li><a href="{{ lroute('certifications') }}">{{ __('Certifications') }}</a></li>
                    <li><a href="{{ lroute('sustainability') }}">{{ __('Sustainability') }}</a></li>
                    <li><a href="{{ lroute('careers.index') }}">{{ __('Careers') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>{{ __('Work with us') }}</h6>
                <ul>
                    <li><a href="{{ lroute('rfq') }}">{{ __('Request for quotation') }}</a></li>
                    <li><a href="{{ lroute('partner') }}">{{ __('Attach your truck') }}</a></li>
                    <li><a href="{{ lroute('developers') }}">{{ __('API & integrations') }}</a></li>
                    <li><a href="{{ lroute('branches.index') }}">{{ __('Branch locator') }}</a></li>
                    <li><a href="{{ lroute('contact') }}">{{ __('Contact') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="legal d-flex flex-column flex-lg-row justify-content-between gap-3">
            <div>© {{ date('Y') }} {{ $c['legal_name'] }} · CIN {{ $c['cin'] }} · GSTIN {{ $c['gstin'] }}</div>
            <div class="d-flex flex-wrap gap-3">
                <a href="{{ lroute('legal', 'privacy') }}">{{ __('Privacy notice') }}</a>
                <a href="{{ lroute('legal', 'terms') }}">{{ __('Terms') }}</a>
                <a href="{{ lroute('legal', 'cookies') }}">{{ __('Cookies') }}</a>
                <a href="#" data-cookie-settings>{{ __('Cookie settings') }}</a>
                <a href="{{ lroute('data-request') }}">{{ __('Your data rights (DPDP)') }}</a>
                <a href="{{ lroute('credits') }}">{{ __('Photo credits') }}</a>
                <a href="{{ route('sitemap') }}">{{ __('Sitemap') }}</a>
            </div>
        </div>
    </div>
</footer>
