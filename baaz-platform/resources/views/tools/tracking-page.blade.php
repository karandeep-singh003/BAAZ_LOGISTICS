@php
    $locale = app()->getLocale();
    $title = $s ? __('Shipment :awb', ['awb' => $s->awb]) : __('Track your shipment');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} · BAAZ Logistics</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b2a6b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="tp-body">
<main class="tp">
    <header class="tp-head">
        <a class="brand" href="{{ lroute('home') }}"><span class="brand-word text-white">BAAZ<span class="brand-mark"></span></span><span class="brand-sub" style="color:rgba(255,255,255,.6)">LOGISTICS</span></a>
        <div class="dropdown">
            <button class="btn btn-sm btn-ghost text-white dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="{{ __('Language') }}"><i class="bi bi-translate"></i> {{ config("baaz.locales.$locale.native") }}</button>
            <ul class="dropdown-menu dropdown-menu-end">
                @foreach (config('baaz.locales') as $code => $l)
                    <li><a class="dropdown-item {{ $code === $locale ? 'active' : '' }}" href="{{ route('track.short', $number) }}?lang={{ $code }}" lang="{{ $code }}">{{ $l['native'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </header>

    @if (! $s)
        <section class="tp-card text-center">
            <i class="bi bi-search fs-1 text-steel"></i>
            <h1 class="h4 mt-3">{{ $number }}</h1>
            <p class="text-steel">{{ __('we could not find this number. Please check it, or call us if it was booked in the last hour.') }}</p>
            <form action="{{ lroute('track') }}" method="get" class="d-flex gap-2 mt-3">
                <input class="form-control" name="numbers" placeholder="BZ1234567890" required>
                <button class="btn btn-primary" type="submit">{{ __('Track') }}</button>
            </form>
        </section>
    @else
        @php($step = $s->step())
        <section class="tp-hero">
            <div class="small text-white-50">{{ __('Shipped by') }} <strong class="text-white">{{ $s->consignor_name }}</strong></div>
            <div class="tp-status s-{{ $s->status }}"><i class="bi bi-{{ $s->statusIcon() }}"></i> {{ $s->statusLabel() }}</div>
            <div class="tp-eta">
                @if ($s->isDelivered())
                    {{ __('Delivered') }} <strong>{{ $s->delivered_at->translatedFormat('D, d M · h:i A') }}</strong>
                @else
                    {{ __('Expected by') }} <strong>{{ $s->expected_delivery_at?->translatedFormat('l, d M') }}</strong>
                @endif
            </div>
            <div class="tp-route"><span>{{ $s->origin_city }}</span><i class="bi bi-arrow-right"></i><span>{{ $s->destination_city }}</span></div>
        </section>

        <section class="tp-card">
            <div class="progress-steps mt-0">
                <div class="bar" style="width: {{ max(0, ($step - 1) / 5 * 92) }}%"></div>
                @foreach (['booked' => 'journal-check', 'picked_up' => 'box-seam', 'in_transit' => 'truck', 'at_hub' => 'building', 'out_for_delivery' => 'signpost-split', 'delivered' => 'check2'] as $st => $ico)
                    @php($n = \App\Models\Shipment::STATUSES[$st]['step'])
                    <div class="step {{ $n < $step || $s->isDelivered() ? 'done' : ($n === $step ? 'current' : '') }}"><i class="bi bi-{{ $ico }}"></i><span class="d-none d-sm-block">{{ __(\App\Models\Shipment::STATUSES[$st]['label']) }}</span></div>
                @endforeach
            </div>
            <dl class="tp-facts">
                <div><dt>AWB</dt><dd>{{ $s->awb }}</dd></div>
                <div><dt>{{ __('Pieces') }}</dt><dd>{{ $s->pieces }}</dd></div>
                <div><dt>{{ __('Service') }}</dt><dd>{{ $s->serviceLabel() }}</dd></div>
                <div><dt>{{ __('Consignee') }}</dt><dd>{{ $s->maskedConsignee() }}</dd></div>
            </dl>
        </section>

        <section class="tp-card">
            <h2 class="h6 fw-bold mb-3">{{ __('Tracking history') }}</h2>
            <ol class="timeline">
                @foreach ($s->events as $i => $e)
                    <li class="{{ $e->status === 'exception' ? 'warn' : ($i === 0 && ! $s->isDelivered() ? 'current' : 'done') }}">
                        <span class="dot"><i class="bi bi-{{ $e->status === 'exception' ? 'exclamation' : 'check' }}"></i></span>
                        <div class="what">{{ $e->description }}</div>
                        <div class="when">{{ $e->location }} · {{ $e->occurred_at->translatedFormat('d M, h:i A') }}</div>
                    </li>
                @endforeach
            </ol>
        </section>

        @unless ($s->isDelivered())
            <section class="tp-card">
                <form method="post" action="{{ lroute('track.subscribe') }}">
                    @csrf
                    <input type="hidden" name="awb" value="{{ $s->awb }}">
                    <label class="form-label fw-bold" for="tpPhone"><i class="bi bi-whatsapp text-success me-1"></i>{{ __('Get updates on WhatsApp / SMS') }}</label>
                    <div class="input-group">
                        <input class="form-control" id="tpPhone" name="phone" inputmode="tel" placeholder="{{ __('Mobile number') }}" required>
                        <button class="btn btn-success" type="submit">{{ __('Notify me') }}</button>
                    </div>
                    <div class="form-check small mt-2"><input class="form-check-input" type="checkbox" name="consent" value="1" id="tpConsent" required><label class="form-check-label" for="tpConsent">{{ __('Send updates for this shipment to this number.') }}</label></div>
                    @error('phone')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                </form>
            </section>
        @endunless
    @endif

    <footer class="tp-foot">
        <a href="tel:{{ preg_replace('/\s/', '', config('baaz.company.phone')) }}" data-event="call_click" data-label="tracking-page"><i class="bi bi-telephone me-1"></i>{{ config('baaz.company.phone') }}</a>
        <span>·</span>
        <span>{{ __('Powered by') }} <a href="{{ lroute('home') }}">BAAZ Logistics</a></span>
    </footer>
</main>
@if (session('flash'))<div data-flash="{{ session('flash') }}" data-tone="success" hidden></div>@endif
</body>
</html>
