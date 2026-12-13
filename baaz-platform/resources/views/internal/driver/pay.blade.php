@extends('internal.layout', ['team' => 'driver'])

@section('content')
    <div class="portal-top"><h1>{{ __('My pay') }}</h1><span class="small text-steel">{{ __('Bank a/c ••••:n', ['n' => $d->driverProfile?->bank_account_last4]) }}</span></div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="kpi kpi-accent"><div class="k">{{ __('Paid this year') }}<i class="bi bi-bank"></i></div><div class="v">{{ inr_short($ytd) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Base salary') }}<i class="bi bi-wallet"></i></div><div class="v">{{ inr($d->driverProfile?->base_salary) }}</div><div class="d">+ {{ number_format(($d->driverProfile?->per_km_rate ?? 0) / 100, 2) }} ₹/km</div></div></div>
    </div>
    @php($mx = max(1, $slips->max('net')))
    <div class="pay-grid">
        @foreach ($slips as $s)
            <a class="pay-card {{ $s->status }}" href="{{ route('internal.driver.payslip', array_filter(['payslip' => $s->id, 'driver' => request('driver')])) }}">
                <div class="d-flex justify-content-between"><strong>{{ $s->month->format('F Y') }}</strong><span class="badge {{ $s->status === 'paid' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $s->status === 'paid' ? __('Paid :date', ['date' => $s->paid_on->format('d M')]) : __('In progress') }}</span></div>
                <div class="net">{{ inr($s->net) }}</div>
                <div class="pay-bar"><i style="width: {{ $s->net / $mx * 100 }}%"></i></div>
                <div class="small text-steel d-flex justify-content-between mt-2"><span>{{ $s->trips }} {{ __('trips') }} · {{ number_format($s->km) }} km</span><span>{{ __('View') }} →</span></div>
            </a>
        @endforeach
    </div>
@endsection
