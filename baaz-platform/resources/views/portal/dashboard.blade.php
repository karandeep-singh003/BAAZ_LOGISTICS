@extends('layouts.portal', ['title' => __('Dashboard')])

@section('content')
    <div class="portal-top">
        <div>
            <div class="small text-steel">{{ now()->format('l, d F Y') }}</div>
            <h1>{{ __('Good :time, :name', ['time' => now()->hour < 12 ? __('morning') : (now()->hour < 17 ? __('afternoon') : __('evening')), 'name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')]) }}</h1>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Active shipments') }}<i class="bi bi-truck"></i></div><div class="v">{{ $kpi['active'] }}</div><div class="d">{{ $kpi['out'] }} {{ __('out for delivery today') }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Delivered (30 days)') }}<i class="bi bi-check2-circle"></i></div><div class="v">{{ $kpi['delivered30'] }}</div><div class="d">@if ($kpi['ontime'] !== null)<span class="text-success fw-bold">{{ $kpi['ontime'] }}%</span> {{ __('on time') }}@endif</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Freight (30 days)') }}<i class="bi bi-currency-rupee"></i></div><div class="v">{{ inr($kpi['spend30']) }}</div><div class="d">{{ __('incl. GST') }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="k">{{ __('Amount due') }}<i class="bi bi-receipt"></i></div><div class="v {{ $kpi['due'] ? 'text-danger' : '' }}">{{ inr($kpi['due']) }}</div><div class="d"><a href="{{ route('portal.invoices') }}">{{ __('View invoices') }}</a></div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="panel h-100">
                <div class="panel-h"><h2>{{ __('Bookings, last 14 days') }}</h2><a class="small" href="{{ route('portal.reports') }}">{{ __('MIS reports') }} →</a></div>
                <div class="panel-b pb-5">
                    @php($max = max(1, $chart->max('c')))
                    <div class="bar-chart">
                        @foreach ($chart as $d)
                            <div class="b" style="height: {{ max(3, $d['c'] / $max * 100) }}%" data-bs-toggle="tooltip" title="{{ $d['d']->format('d M') }}: {{ $d['c'] }}"><span>{{ $d['d']->format('d') }}</span></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="panel h-100">
                <div class="panel-h"><h2>{{ __('Needs attention') }}</h2>@if ($kpi['exceptions'])<span class="status-badge s-exception">{{ $kpi['exceptions'] }} {{ __('delayed') }}</span>@endif</div>
                <div class="panel-b p-0">
                    @forelse ($attention as $s)
                        <a class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom text-decoration-none text-dark" href="{{ route('portal.shipments.show', $s) }}" data-detail>
                            <div><div class="fw-bold">{{ $s->awb }}</div><div class="small text-steel">{{ $s->origin_city }} → {{ $s->destination_city }}</div></div>
                            <span class="status-badge s-{{ $s->status }}">{{ $s->statusLabel() }}</span>
                        </a>
                    @empty
                        <div class="p-4 text-center text-steel"><i class="bi bi-emoji-smile fs-2"></i><div class="mt-2">{{ __('All shipments on track.') }}</div></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Recent shipments') }}</h2><a class="small" href="{{ route('portal.shipments') }}">{{ __('View all') }} →</a></div>
                <div class="table-responsive">
                    <table class="table table-portal table-hover">
                        <thead><tr><th>AWB</th><th>{{ __('Route') }}</th><th>{{ __('Service') }}</th><th>{{ __('Booked') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Freight') }}</th></tr></thead>
                        <tbody>
                        @foreach ($recent as $s)
                            <tr class="row-click" data-detail="{{ route('portal.shipments.show', $s) }}">
                                <td><a href="{{ route('portal.shipments.show', $s) }}" data-detail class="fw-bold">{{ $s->awb }}</a></td>
                                <td>{{ $s->origin_city }} → {{ $s->destination_city }}</td>
                                <td class="small">{{ $s->serviceLabel() }}</td>
                                <td class="small text-steel">{{ $s->booked_at->format('d M') }}</td>
                                <td><span class="status-badge s-{{ $s->status }}">{{ $s->statusLabel() }}</span></td>
                                <td class="text-end">{{ inr($s->freight_amount) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4 d-grid gap-3 align-content-start">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Mix (30 days)') }}</h2></div>
                <div class="panel-b">
                    @php($total = max(1, $byService->sum()))
                    @foreach ($byService as $code => $n)
                        <div class="d-flex justify-content-between small mb-1"><span>{{ __(\App\Models\Shipment::SERVICES[$code] ?? $code) }}</span><span class="fw-bold">{{ $n }}</span></div>
                        <div class="progress mb-3" style="height:6px"><div class="progress-bar" style="width: {{ $n / $total * 100 }}%"></div></div>
                    @endforeach
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Unpaid invoices') }}</h2></div>
                <div class="panel-b p-0">
                    @forelse ($invoices as $inv)
                        <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom row-click" data-detail="{{ route('portal.invoices.show', $inv) }}">
                            <div><div class="fw-bold small">{{ $inv->number }}</div><div class="small text-steel">{{ __('Due') }} {{ $inv->due_date->format('d M') }}</div></div>
                            <div class="text-end"><div class="fw-bold">{{ inr($inv->total) }}</div><span class="status-badge s-{{ $inv->displayStatus() }}">{{ __(ucfirst($inv->displayStatus())) }}</span></div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-steel">{{ __('Nothing due. Thank you!') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
