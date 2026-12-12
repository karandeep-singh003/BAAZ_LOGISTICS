<section class="section-sm">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div class="row align-items-center g-4 position-relative" style="z-index:2">
                <div class="col-lg-7">
                    <span class="kicker on-dark">{{ $kicker ?? __('Ready when you are') }}</span>
                    <h2 class="mt-3 mb-2">{{ $title ?? __('Get a price in 30 seconds. Or talk to a logistics expert.') }}</h2>
                    <p class="mb-0">{{ $text ?? __('Instant rates for any pincode in India, or a tailored proposal for your lanes within 24 hours.') }}</p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ lroute('quote') }}" class="btn btn-amber btn-lg btn-icon" data-event="cta_quote" data-label="band"><i class="bi bi-calculator"></i>{{ __('Instant quote') }}</a>
                    <a href="{{ lroute('rfq') }}" class="btn btn-ghost btn-lg text-white">{{ __('Request a proposal') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
