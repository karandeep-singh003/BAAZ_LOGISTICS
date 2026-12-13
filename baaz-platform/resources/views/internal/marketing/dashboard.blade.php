@extends('internal.layout', ['team' => 'marketing'])

@section('actions')
    <a class="btn btn-amber btn-sm" href="{{ route('internal.marketing.campaigns') }}#new"><i class="bi bi-plus-lg"></i> {{ __('New campaign') }}</a>
@endsection

@section('content')
    <div class="portal-top">
        <div><div class="small text-steel">{{ __('Last 30 days unless noted') }}</div><h1>{{ __('Marketing dashboard') }}</h1></div>
        <span class="small text-steel"><i class="bi bi-incognito me-1"></i>{{ __('Aggregates only: no personal data') }}</span>
    </div>

    @php($delta = $kpi['leads_prev'] ? round(($kpi['leads_30'] - $kpi['leads_prev']) * 100 / $kpi['leads_prev']) : null)
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl"><div class="kpi kpi-accent"><div class="k">{{ __('Enquiries') }}<i class="bi bi-inbox"></i></div><div class="v">{{ $kpi['leads_30'] }}</div><div class="d">@if ($delta !== null)<span class="{{ $delta >= 0 ? 'text-success' : 'text-danger' }} fw-bold">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}%</span> {{ __('vs previous 30 days') }}@endif</div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="k">{{ __('Media spend') }}<i class="bi bi-cash-stack"></i></div><div class="v">{{ inr_short($kpi['spend']) }}</div><div class="d">{{ __('all campaigns to date') }}</div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="k">{{ __('Cost per lead') }}<i class="bi bi-tag"></i></div><div class="v">{{ inr($kpi['cpl']) }}</div><div class="d">{{ __('paid campaigns') }}</div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="k">{{ __('Click-through') }}<i class="bi bi-cursor"></i></div><div class="v">{{ $kpi['ctr'] }}%</div><div class="d">{{ $kpi['won'] }} {{ __('deals won from enquiries') }}</div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <div class="panel h-100">
                <div class="panel-h"><h2>{{ __('Enquiries per week') }}</h2>
                    <div class="legend small"><span class="lg-rfq">RFQ</span><span class="lg-quote">{{ __('Quote') }}</span><span class="lg-contact">{{ __('Contact') }}</span><span class="lg-callback">{{ __('Callback') }}</span></div></div>
                <div class="panel-b pb-5">
                    @php($max = max(1, collect($weekly)->max(fn ($w) => $w['rfq'] + $w['quote'] + $w['contact'] + $w['callback'])))
                    <div class="stack-chart">
                        @foreach ($weekly as $w)
                            @php($tot = $w['rfq'] + $w['quote'] + $w['contact'] + $w['callback'])
                            <div class="col-s" data-bs-toggle="tooltip" title="{{ __('Week of') }} {{ $w['label'] }}: {{ $tot }}">
                                <div class="stack" style="height: {{ max(2, $tot / $max * 100) }}%">
                                    @foreach (['callback', 'contact', 'quote', 'rfq'] as $t)
                                        @if ($w[$t])<i class="lg-{{ $t }}" style="flex: {{ $w[$t] }}"></i>@endif
                                    @endforeach
                                </div>
                                <span>{{ $w['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="panel h-100">
                <div class="panel-h"><h2>{{ __('Where enquiries come from') }}</h2><a class="small" href="{{ route('internal.marketing.funnel') }}">{{ __('Funnel') }} →</a></div>
                <div class="panel-b">
                    @php($smax = max(1, $sources->max('c')))
                    @foreach ($sources as $s)
                        <div class="src-row">
                            <span class="src-name"><i class="bi bi-{{ ['google' => 'google', 'linkedin' => 'linkedin', 'whatsapp' => 'whatsapp', 'newsletter' => 'envelope', 'bing' => 'search', 'direct' => 'cursor'][$s->src] ?? 'link-45deg' }} me-2"></i>{{ $s->src }}</span>
                            <span class="src-bar"><i style="width: {{ $s->c / $smax * 100 }}%"></i></span>
                            <span class="src-n">{{ $s->c }}<small class="text-success ms-1">{{ $s->won ? '· '.$s->won.' '.__('won') : '' }}</small></span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-h"><h2>{{ __('Campaign performance') }}</h2><a class="small" href="{{ route('internal.marketing.campaigns') }}">{{ __('Manage') }} →</a></div>
        <div class="table-responsive">
            <table class="table table-portal mb-0 align-middle">
                <thead><tr><th>{{ __('Campaign') }}</th><th>{{ __('Status') }}</th><th>{{ __('Budget used') }}</th><th class="text-end">{{ __('Clicks') }}</th><th class="text-end">{{ __('Leads') }}</th><th class="text-end">{{ __('Hot') }}</th><th class="text-end">{{ __('CPL') }}</th></tr></thead>
                <tbody>
                @foreach ($campaigns as $c)
                    @php($p = $per[$c->utm_campaign] ?? null)
                    <tr>
                        <td><strong>{{ $c->name }}</strong><div class="small text-steel">{{ \App\Models\Campaign::CHANNELS[$c->channel] ?? $c->channel }} · {{ $c->owner?->name }}</div></td>
                        <td><span class="camp-status cs-{{ $c->status }}">{{ __(\App\Models\Campaign::STATUSES[$c->status]) }}</span></td>
                        <td style="min-width:150px">@php($used = $c->budget ? min(100, $c->spend * 100 / $c->budget) : 0)<div class="d-flex justify-content-between small"><span>{{ inr_short($c->spend) }}</span><span class="text-steel">{{ inr_short($c->budget) }}</span></div><div class="progress" style="height:6px"><div class="progress-bar {{ $used > 90 ? 'bg-danger' : 'bg-warning' }}" style="width: {{ $used }}%"></div></div></td>
                        <td class="text-end">{{ number_format($c->clicks) }}</td>
                        <td class="text-end fw-bold">{{ $p->leads ?? 0 }}</td>
                        <td class="text-end">{{ $p->hot ?? 0 }}</td>
                        <td class="text-end">{{ ($p->leads ?? 0) && $c->spend ? inr(round($c->spend / $p->leads)) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
