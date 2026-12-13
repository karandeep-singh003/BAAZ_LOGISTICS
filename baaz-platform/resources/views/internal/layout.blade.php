@php
    $u = auth()->user();
    $team = $team ?? 'sales';
    $menus = [
        'sales' => [__('Sales'), [['internal.sales.dashboard', 'speedometer2', __('Dashboard')], ['internal.sales.leads', 'people', __('Leads')], ['internal.sales.accounts', 'buildings', __('Accounts')]]],
        'marketing' => [__('Marketing'), [['internal.marketing.dashboard', 'speedometer2', __('Dashboard')], ['internal.marketing.campaigns', 'megaphone', __('Campaigns')], ['internal.marketing.funnel', 'funnel', __('Funnel & forms')]]],
        'driver' => [__('Driver'), [['internal.driver.today', 'sun', __('Today')], ['internal.driver.trips', 'signpost-split', __('My trips')], ['internal.driver.pay', 'wallet2', __('My pay')], ['internal.driver.profile', 'person-vcard', __('Documents')]]],
    ];
    [$teamLabel, $menu] = $menus[$team];
    $q = $u->isAdmin() && request('driver') ? ['driver' => request('driver')] : [];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? '' }} · BAAZ {{ $teamLabel }}</title>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="portal-body team-{{ $team }}">
<div class="portal-shell">
    <aside class="portal-side">
        <a class="brand mb-4 px-2" href="{{ route($menu[0][0], $q) }}"><span class="brand-word">BAAZ<span class="brand-mark"></span></span><span class="brand-sub" style="color:rgba(255,255,255,.55)">{{ strtoupper($teamLabel) }} · {{ __('TEAM') }}</span></a>
        <div class="team-me px-2 mb-4">
            <div class="avatar">{{ collect(explode(' ', $u->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</div>
            <div class="min-w-0">
                <div class="text-white fw-bold text-truncate">{{ $u->name }}</div>
                <div class="small opacity-50 text-truncate">{{ $u->designation ?: $u->roleLabel() }}</div>
            </div>
        </div>
        <nav class="nav flex-column gap-1">
            @foreach ($menu as [$r, $ico, $label])
                <a class="nav-link {{ request()->routeIs($r) || ($r !== $menu[0][0] && request()->routeIs($r.'.*')) ? 'active' : '' }}" href="{{ route($r, $q) }}"><i class="bi bi-{{ $ico }}"></i>{{ $label }}</a>
            @endforeach
            @if ($u->isAdmin())
                <div class="side-label">{{ __('Owner view') }}</div>
                <a class="nav-link" href="{{ route('internal.sales.dashboard') }}"><i class="bi bi-graph-up-arrow"></i>{{ __('Sales portal') }}</a>
                <a class="nav-link" href="{{ route('internal.marketing.dashboard') }}"><i class="bi bi-megaphone"></i>{{ __('Marketing portal') }}</a>
                <a class="nav-link" href="{{ route('internal.driver.today') }}"><i class="bi bi-truck"></i>{{ __('Driver portal') }}</a>
                <a class="nav-link" href="/admin"><i class="bi bi-grid-1x2"></i>{{ __('Admin panel') }}</a>
            @endif
        </nav>
        <div class="mt-auto pt-4 small px-2 opacity-75">
            <div class="d-flex align-items-center gap-2"><i class="bi bi-shield-check text-success"></i>{{ __('Signed in with email code') }}</div>
            <div class="opacity-50 mt-1">{{ $u->employee_code }} · {{ $u->department }}</div>
        </div>
    </aside>
    <div class="portal-main">
        <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-side-toggle aria-label="{{ __('Menu') }}"><i class="bi bi-list"></i></button>
            <div class="small text-steel d-none d-md-block"><i class="bi bi-lock me-1"></i>{{ __('Internal · do not share screenshots outside BAAZ') }}</div>
            <div class="d-flex align-items-center gap-2 ms-auto">
                @yield('actions')
                @if ($team === 'driver')
                    <form method="post" action="{{ route('internal.locale') }}">@csrf
                        <select class="form-select form-select-sm" name="locale" data-autosubmit aria-label="{{ __('Language') }}">@foreach (config('baaz.locales') as $code => $l)<option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $l['native'] }}</option>@endforeach</select>
                    </form>
                @endif
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="bi bi-person-circle me-1"></i>{{ explode(' ', $u->name)[0] }}</button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                        <li><span class="dropdown-item-text small text-steel">{{ $u->email }}</span></li>
                        <li><span class="dropdown-item-text small"><span class="badge text-bg-light">{{ $u->roleLabel() }}</span></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="post" action="{{ route('internal.logout') }}">@csrf<button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Sign out') }}</button></form></li>
                    </ul>
                </div>
            </div>
        </div>
        @yield('content')
    </div>
</div>
@if (session('flash'))<div data-flash="{{ session('flash') }}" data-tone="success" hidden></div>@endif
@if ($errors->any())<div data-flash="{{ $errors->first() }}" data-tone="danger" hidden></div>@endif
@stack('scripts')
</body>
</html>
