<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Sign in') }} · BAAZ {{ __('Customer Portal') }}</title>
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
<div class="auth-wrap">
    <div class="auth-art">
        <img src="{{ img('yard-docks', 1600) }}" alt="">
        <div class="inner">
            <a class="brand" href="{{ lroute('home') }}"><span class="brand-word text-white">BAAZ<span class="brand-mark"></span></span><span class="brand-sub" style="color:rgba(255,255,255,.6)">LOGISTICS</span></a>
            <div>
                <span class="kicker on-dark">{{ __('Customer portal') }}</span>
                <h2 class="mt-3 display-6">{{ __('Book, track, download PODs and pay invoices, without a single email.') }}</h2>
                <div class="d-flex gap-4 mt-4 text-white-50 small">
                    <span><i class="bi bi-shield-lock text-amber me-1"></i>ISO 27001</span>
                    <span><i class="bi bi-lock text-amber me-1"></i>{{ __('Encrypted') }}</span>
                    <span><i class="bi bi-code-slash text-amber me-1"></i>{{ __('API access') }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="auth-form">
        <div>
            <h1 class="h2 mb-2">{{ __('Sign in') }}</h1>
            <p class="text-steel mb-4">{{ __('For BAAZ business customers. New here?') }} <a href="{{ lroute('rfq') }}">{{ __('Open an account') }}</a></p>
            @if (session('flash'))<div class="alert alert-success">{{ session('flash') }}</div>@endif
            @if (! empty($signedInStaff))
                <div class="alert alert-warning small">
                    <i class="bi bi-person-badge me-1"></i>{{ __('You are signed in to the admin panel as :email. Signing in here switches to the customer account.', ['email' => $signedInStaff->email]) }}
                    <a href="/admin">{{ __('Back to admin') }}</a>
                </div>
            @endif
            <form method="post" action="{{ route('portal.login.attempt') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">{{ __('Work email') }}</label>
                    <input class="form-control form-control-lg @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">{{ __('Password') }}</label>
                    <input class="form-control form-control-lg" id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">{{ __('Keep me signed in') }}</label></div>
                    <a class="small" href="{{ lroute('contact') }}">{{ __('Forgot password?') }}</a>
                </div>
                <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Sign in') }}</button>
            </form>
            <div class="demo-ribbon mt-4">
                <div class="fw-bold mb-1"><i class="bi bi-person-video3 me-1"></i>{{ __('Demo account') }}</div>
                <div class="small">demo@baazlogistics.in · Demo@2026</div>
            </div>
            <p class="small text-steel mt-4 mb-0">{{ __('BAAZ staff:') }} <a href="/admin">{{ __('admin panel') }}</a> · <a href="{{ lroute('legal', 'privacy') }}">{{ __('Privacy') }}</a></p>
        </div>
    </div>
</div>
</body>
</html>
