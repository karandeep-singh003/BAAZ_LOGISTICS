@extends('internal.layout', ['team' => 'driver'])

@section('content')
    @if (auth()->user()->isAdmin())
        <div class="alert alert-info small py-2"><i class="bi bi-eye me-1"></i>{{ __('Owner view: you are seeing') }} <strong>{{ $d->name }}</strong>. <a href="{{ route('internal.driver.today', ['driver' => \App\Models\User::where('role', 'driver')->where('id', '>', $d->id)->orderBy('id')->value('employee_code') ?? \App\Models\User::where('role', 'driver')->orderBy('id')->value('employee_code')]) }}">{{ __('Next driver') }} →</a></div>
    @endif
    <div class="driver-hero">
        <div>
            <div class="small opacity-75">{{ now()->format('l, d F') }}</div>
            <h1>{{ __('Namaste, :name', ['name' => explode(' ', $d->name)[0]]) }} 🙏</h1>
            <div class="small opacity-75">{{ $d->driverProfile?->vehicle_number }} · {{ tr($d->driverProfile?->vehicleType, 'name') }} · {{ $d->driverProfile?->homeBranch?->name }}</div>
        </div>
        <div class="rating"><i class="bi bi-star-fill"></i> {{ number_format($d->driverProfile?->rating ?? 0, 1) }}</div>
    </div>

    @foreach ($alerts as $a)
        <div class="alert alert-warning d-flex gap-2 align-items-start"><i class="bi bi-exclamation-triangle-fill mt-1"></i><div>{{ $a }}</div></div>
    @endforeach

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="kpi kpi-accent"><div class="k">{{ __('Trips this month') }}<i class="bi bi-signpost-split"></i></div><div class="v">{{ $monthTrips }}</div><div class="d">{{ number_format($monthKm) }} km</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Earned so far') }}<i class="bi bi-wallet2"></i></div><div class="v text-success">{{ $slip ? inr($slip->net) : '—' }}</div><div class="d">{{ __('paid on the 7th') }}</div></div></div>
        <div class="col-12 col-xl-6">
            <div class="kpi"><div class="k">{{ __('Last 7 days (km)') }}<i class="bi bi-speedometer"></i></div>
                @php($mx = max(1, $week->max() ?? 1))
                <div class="mini-bars">@for ($i = 6; $i >= 0; $i--)@php($day = now()->subDays($i)->toDateString())<div style="--h: {{ ($week[$day] ?? 0) / $mx * 100 }}%" title="{{ $week[$day] ?? 0 }} km"><span>{{ now()->subDays($i)->format('D') }}</span></div>@endfor</div>
            </div>
        </div>
    </div>

    <h2 class="h5 mb-3">{{ __('Today\'s trips') }}</h2>
    <div class="d-grid gap-3 mb-4">
        @forelse ($today as $t)
            @include('internal.driver.trip-card', ['t' => $t, 'actions' => true])
        @empty
            <div class="panel p-4 text-center text-steel"><i class="bi bi-cup-hot fs-2"></i><div class="mt-2">{{ __('No trip today. Rest well!') }}</div></div>
        @endforelse
    </div>

    @if ($next)
        <h2 class="h5 mb-3">{{ __('Next trip') }}</h2>
        @include('internal.driver.trip-card', ['t' => $next])
    @endif

    <div class="panel mt-4"><div class="panel-b d-flex flex-wrap gap-3 justify-content-between align-items-center">
        <div><strong>{{ __('Help on the road') }}</strong><div class="small text-steel">{{ __('Breakdown, accident or police check: call the control tower first.') }}</div></div>
        <div class="d-flex gap-2"><a class="btn btn-danger" href="tel:18002102229"><i class="bi bi-telephone-fill"></i> {{ __('Control tower') }}</a><a class="btn btn-outline-secondary" href="tel:112">112</a></div>
    </div></div>
@endsection
