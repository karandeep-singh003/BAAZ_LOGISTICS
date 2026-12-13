@php($user = auth()->user())
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('Portal') }} · BAAZ {{ __('Customer Portal') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ Vite::cspNonce() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="portal-body">
<div class="portal-shell">
    <aside class="portal-side">
        <a class="brand mb-4 px-2" href="{{ route('portal.dashboard') }}"><span class="brand-word">BAAZ<span class="brand-mark"></span></span><span class="brand-sub" style="color:rgba(255,255,255,.5)">{{ __('CUSTOMER PORTAL') }}</span></a>
        <div class="px-2 mb-3 small">
            <div class="text-white fw-bold text-truncate">{{ $user->customer->company_name }}</div>
            <div class="opacity-50">{{ $user->customer->code }} · {{ $user->customer->gstin }}</div>
        </div>
        <nav class="nav flex-column gap-1">
            @foreach ([
                ['portal.dashboard', 'speedometer2', __('Dashboard')],
                ['portal.book', 'plus-square', __('Book shipment')],
                ['portal.shipments', 'truck', __('Shipments')],
                ['portal.pickups', 'box-seam', __('Pickups')],
            ] as [$r, $ico, $label])
                <a class="nav-link {{ request()->routeIs($r.'*') ? 'active' : '' }}" href="{{ route($r) }}"><i class="bi bi-{{ $ico }}"></i>{{ $label }}</a>
            @endforeach
            <div class="side-label">{{ __('Documents') }}</div>
            @foreach ([['portal.invoices', 'receipt', __('Invoices & payments')], ['portal.eway', 'file-earmark-text', __('E-way bills')], ['portal.reports', 'bar-chart-line', __('MIS reports')]] as [$r, $ico, $label])
                <a class="nav-link {{ request()->routeIs($r.'*') ? 'active' : '' }}" href="{{ route($r) }}"><i class="bi bi-{{ $ico }}"></i>{{ $label }}</a>
            @endforeach
            <div class="side-label">{{ __('Integrations') }}</div>
            <a class="nav-link {{ request()->routeIs('portal.api*') ? 'active' : '' }}" href="{{ route('portal.api') }}"><i class="bi bi-key"></i>{{ __('API keys') }}</a>
            <a class="nav-link" href="{{ lroute('developers') }}" target="_blank"><i class="bi bi-code-slash"></i>{{ __('API docs') }}</a>
            <div class="side-label">{{ __('Account') }}</div>
            <a class="nav-link {{ request()->routeIs('portal.account*') ? 'active' : '' }}" href="{{ route('portal.account') }}"><i class="bi bi-person-gear"></i>{{ __('My account') }}</a>
        </nav>
        <div class="mt-4 pt-3 border-top border-secondary-subtle small px-2">
            <div class="opacity-50 mb-1">{{ __('Account manager') }}</div>
            <div class="text-white">{{ $user->customer->account_manager }}</div>
            <a href="tel:18002102229" class="text-amber text-decoration-none">1800 210 2229</a>
        </div>
    </aside>
    <div class="portal-main">
        <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-side-toggle aria-label="{{ __('Menu') }}"><i class="bi bi-list"></i></button>
            <form class="d-none d-md-block flex-grow-1 me-3" action="{{ route('portal.shipments') }}" style="max-width:420px">
                <div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input class="form-control" name="q" placeholder="{{ __('Search AWB, LR, consignee, invoice…') }}" value="{{ request('q') }}"></div>
            </form>
            <div class="d-flex align-items-center gap-2 ms-auto">
                <form method="post" action="{{ route('portal.locale') }}" class="d-none d-sm-block">@csrf
                    <select class="form-select form-select-sm" name="locale" data-autosubmit aria-label="{{ __('Language') }}">@foreach (config('baaz.locales') as $code => $l)<option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $l['native'] }}</option>@endforeach</select>
                </form>
                <a class="btn btn-amber btn-sm" href="{{ route('portal.book') }}"><i class="bi bi-plus-lg"></i> {{ __('Book') }}</a>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="bi bi-person-circle me-1"></i>{{ \Illuminate\Support\Str::before($user->name, ' (') }}</button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                        <li><span class="dropdown-item-text small text-steel">{{ $user->email }}</span></li>
                        <li><a class="dropdown-item" href="{{ route('portal.account') }}"><i class="bi bi-person-gear me-2"></i>{{ __('My account') }}</a></li>
                        <li><a class="dropdown-item" href="{{ lroute('home') }}"><i class="bi bi-globe me-2"></i>{{ __('Public website') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="post" action="{{ route('portal.logout') }}">@csrf<button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Sign out') }}</button></form></li>
                    </ul>
                </div>
            </div>
        </div>
        @yield('content')
    </div>
</div>
@include('portal.partials.demo-checkout')
{{-- pop-up detail card: any link or row with data-detail opens here; the X (or Esc) closes it without leaving the page --}}
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true" aria-label="{{ __('Details') }}">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content detail-modal">
            <button type="button" class="detail-x" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
            <div class="modal-body" data-detail-body></div>
        </div>
    </div>
</div>
@if (session('flash'))<div data-flash="{{ session('flash') }}" data-tone="success" hidden></div>@endif
@stack('scripts')
</body>
</html>
