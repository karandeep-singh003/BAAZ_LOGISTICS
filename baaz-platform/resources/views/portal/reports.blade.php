@extends('layouts.portal', ['title' => __('MIS reports')])

@section('content')
    <div class="portal-top">
        <h1>{{ __('MIS reports') }}</h1>
        <form class="d-flex gap-2 align-items-center" method="get">
            <input class="form-control form-control-sm" type="date" name="from" value="{{ $from->toDateString() }}" aria-label="{{ __('From') }}">
            <span class="text-steel">–</span>
            <input class="form-control form-control-sm" type="date" name="to" value="{{ $to->toDateString() }}" aria-label="{{ __('To') }}">
            <button class="btn btn-primary btn-sm" type="submit">{{ __('Apply') }}</button>
        </form>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Shipments') }}</div><div class="v">{{ number_format($totals['shipments']) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Freight') }}</div><div class="v">{{ inr($totals['freight']) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Chargeable weight') }}</div><div class="v">{{ number_format($totals['weight'] / 1000, 1) }} t</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('On-time delivery') }}</div><div class="v text-success">{{ $totals['ontime'] !== null ? $totals['ontime'].'%' : '–' }}</div></div></div>
    </div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Top lanes') }}</h2>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-primary" href="{{ route('portal.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'format' => 'csv']) }}">CSV</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-portal">
                        <thead><tr><th>{{ __('Lane') }}</th><th class="text-end">{{ __('Shipments') }}</th><th class="text-end">{{ __('Delivered') }}</th><th class="text-end">{{ __('On time') }}</th><th class="text-end">{{ __('Freight') }}</th></tr></thead>
                        <tbody>
                        @forelse ($lanes as $l)
                            <tr class="row-click" data-detail="{{ route('portal.reports.lane', ['o' => $l->origin_city, 'd' => $l->destination_city, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">
                                <td>{{ $l->origin_city }} → {{ $l->destination_city }}</td>
                                <td class="text-end">{{ $l->c }}</td>
                                <td class="text-end">{{ $l->delivered }}</td>
                                <td class="text-end">@if ($l->delivered){{ round($l->ontime / $l->delivered * 100) }}%@else – @endif</td>
                                <td class="text-end">{{ inr($l->amt) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-steel py-4">{{ __('No shipments in this period.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('By service') }}</h2></div>
                <div class="panel-b">
                    @foreach ($services as $s)
                        <div class="d-flex justify-content-between"><strong>{{ __(\App\Models\Shipment::SERVICES[$s->service_code] ?? $s->service_code) }}</strong><span>{{ inr($s->amt) }}</span></div>
                        <div class="small text-steel mb-3">{{ $s->c }} {{ __('shipments') }} · {{ number_format($s->kg / 1000, 1) }} t · {{ inr($s->kg ? $s->amt / $s->kg : 0) }}/kg</div>
                    @endforeach
                    <div class="demo-ribbon small mt-2"><i class="bi bi-leaf me-1"></i>{{ __('Carbon (CO₂e per shipment) can be added to this report on request.') }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
