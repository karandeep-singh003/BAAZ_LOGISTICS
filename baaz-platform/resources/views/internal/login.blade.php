<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Team sign-in') }} · BAAZ</title>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="team-login">
<main class="team-login-card">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <span class="brand-word text-navy">BAAZ<span class="brand-mark"></span></span>
        <span class="badge rounded-pill text-bg-dark"><i class="bi bi-shield-lock me-1"></i>{{ __('Team access') }}</span>
    </div>

    @if (($step ?? 'password') === 'code')
        <h1 class="h3 mb-1">{{ __('Check your email') }}</h1>
        <p class="text-steel small mb-4">{{ __('We sent a 6-digit code to :email. It expires in 10 minutes.', ['email' => $email]) }}</p>
        @if (session('demo_code'))
            <div class="alert alert-warning small py-2"><i class="bi bi-info-circle me-1"></i>{{ __('Demo mode (no mail server yet): your code is') }} <strong class="font-monospace fs-6">{{ session('demo_code') }}</strong></div>
        @endif
        <form method="post" action="{{ route('internal.verify.attempt') }}" class="d-grid gap-3">
            @csrf
            <input class="form-control form-control-lg text-center font-monospace otp-input @error('code') is-invalid @enderror" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" placeholder="••••••" required autofocus>
            @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <button class="btn btn-primary btn-lg" type="submit">{{ __('Verify and continue') }}</button>
        </form>
        <a class="small d-inline-block mt-3" href="{{ route('internal.login') }}">← {{ __('Use a different account') }}</a>
    @else
        <h1 class="h3 mb-1">{{ __('Sign in') }}</h1>
        <p class="text-steel small mb-4">{{ __('For BAAZ employees only. Your access is limited to your department.') }}</p>
        @if (session('flash'))<div class="alert alert-success small py-2">{{ session('flash') }}</div>@endif
        <form method="post" action="{{ route('internal.login.attempt') }}" class="d-grid gap-3">
            @csrf
            <div>
                <label class="form-label small fw-bold" for="tEmail">{{ __('Work email') }}</label>
                <input class="form-control form-control-lg @error('email') is-invalid @enderror" id="tEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="form-label small fw-bold" for="tPass">{{ __('Password') }}</label>
                <input class="form-control form-control-lg" id="tPass" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-lg" type="submit">{{ __('Continue') }} <i class="bi bi-arrow-right ms-1"></i></button>
        </form>
        <p class="small text-steel mt-4 mb-0"><i class="bi bi-envelope-check me-1"></i>{{ __('After your password we email a one-time code. Forgot your password? Ask your manager or IT.') }}</p>
    @endif
</main>
</body>
</html>
