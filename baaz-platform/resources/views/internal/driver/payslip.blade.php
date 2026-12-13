@extends('internal.layout', ['team' => 'driver'])

@section('content')
    <a class="small" href="{{ route('internal.driver.pay', array_filter(['driver' => request('driver')])) }}">← {{ __('My pay') }}</a>
    <div class="payslip panel mt-2">
        <div class="panel-b">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                <div><span class="brand-word text-navy fs-5">BAAZ<span class="brand-mark"></span></span><div class="small text-steel">BAAZ Logistics Pvt. Ltd. · Gurugram</div></div>
                <div class="text-end"><div class="h5 mb-0">{{ __('Payslip') }} · {{ $s->month->format('F Y') }}</div><div class="small text-steel">{{ $d->name }} · {{ $d->employee_code }}</div></div>
            </div>
            <div class="row g-4">
                <div class="col-md-6">
                    <h3 class="h6 text-success">{{ __('Earnings') }}</h3>
                    <table class="table table-sm"><tbody>
                        <tr><td>{{ __('Base salary') }}</td><td class="text-end">{{ inr($s->base) }}</td></tr>
                        <tr><td>{{ __('Kilometre pay') }} <span class="small text-steel">({{ number_format($s->km) }} km)</span></td><td class="text-end">{{ inr($s->km_pay) }}</td></tr>
                        <tr><td>{{ __('Trip allowance (batta)') }} <span class="small text-steel">({{ $s->trips }} {{ __('trips') }})</span></td><td class="text-end">{{ inr($s->allowances) }}</td></tr>
                        <tr><td>{{ __('Incentives (on-time, fuel)') }}</td><td class="text-end">{{ inr($s->incentives) }}</td></tr>
                        <tr class="fw-bold"><td>{{ __('Gross') }}</td><td class="text-end">{{ inr($s->gross()) }}</td></tr>
                    </tbody></table>
                </div>
                <div class="col-md-6">
                    <h3 class="h6 text-danger">{{ __('Deductions') }}</h3>
                    <table class="table table-sm"><tbody>
                        <tr><td>{{ __('PF, ESI and advances') }}</td><td class="text-end">{{ inr($s->deductions) }}</td></tr>
                    </tbody></table>
                    <div class="net-box"><span>{{ __('Net pay') }}</span><strong>{{ inr($s->net) }}</strong><small>{{ $s->status === 'paid' ? __('Credited on :date', ['date' => $s->paid_on->format('d M Y')]) : __('Month in progress: final on the last day') }}</small></div>
                </div>
            </div>
            <h3 class="h6 mt-3">{{ __('Trips in this month') }} ({{ $trips->count() }})</h3>
            <div class="table-responsive"><table class="table table-portal table-sm mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Trip') }}</th><th>{{ __('Route') }}</th><th class="text-end">km</th><th class="text-end">{{ __('Batta') }}</th></tr></thead>
                <tbody>@foreach ($trips as $t)<tr><td>{{ $t->completed_at->format('d M') }}</td><td class="small">{{ $t->trip_code }}</td><td>{{ $t->from_city }} → {{ $t->to_city }}</td><td class="text-end">{{ number_format($t->distance_km) }}</td><td class="text-end">{{ inr($t->trip_allowance) }}</td></tr>@endforeach</tbody>
            </table></div>
            <button class="btn btn-outline-secondary btn-sm mt-3 d-print-none" type="button" data-print><i class="bi bi-printer"></i> {{ __('Print / save PDF') }}</button>
        </div>
    </div>
@endsection
