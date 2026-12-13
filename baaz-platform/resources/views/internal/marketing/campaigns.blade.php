@extends('internal.layout', ['team' => 'marketing'])

@section('content')
    <div class="portal-top">
        <h1>{{ __('Campaigns') }} <span class="text-steel fs-5">{{ $campaigns->count() }}</span></h1>
        <button class="btn btn-amber" type="button" data-bs-toggle="collapse" data-bs-target="#new"><i class="bi bi-plus-lg"></i> {{ __('New campaign') }}</button>
    </div>

    <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="new">
        <div class="panel mb-4"><div class="panel-h"><h2>{{ __('New campaign') }}</h2></div><div class="panel-b">
            @include('internal.marketing.campaign-form', ['c' => null, 'action' => route('internal.marketing.campaigns.store'), 'method' => 'post'])
        </div></div>
    </div>

    <div class="camp-grid">
        @foreach ($campaigns as $c)
            @php($p = $per[$c->utm_campaign] ?? null)
            @php($used = $c->budget ? min(100, round($c->spend * 100 / $c->budget)) : 0)
            <div class="camp-card ch-{{ $c->channel }}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="min-w-0"><div class="small text-steel">{{ \App\Models\Campaign::CHANNELS[$c->channel] }} · <code>{{ $c->utm_campaign }}</code></div><div class="fw-bold fs-6">{{ $c->name }}</div></div>
                    <span class="camp-status cs-{{ $c->status }}">{{ __(\App\Models\Campaign::STATUSES[$c->status]) }}</span>
                </div>
                <div class="budget-ring" style="--p: {{ $used }}"><div><strong>{{ $used }}%</strong><span>{{ __('of budget') }}</span></div></div>
                <div class="camp-stats">
                    <div><strong>{{ inr_short($c->spend) }}</strong><span>{{ __('spent') }}</span></div>
                    <div><strong>{{ number_format($c->clicks) }}</strong><span>{{ __('clicks') }} · {{ $c->ctr() }}%</span></div>
                    <div><strong>{{ $p->leads ?? 0 }}</strong><span>{{ __('leads') }}</span></div>
                    <div><strong>{{ ($p->leads ?? 0) && $c->spend ? inr_short(round($c->spend / $p->leads)) : '—' }}</strong><span>CPL</span></div>
                </div>
                <div class="small text-steel d-flex justify-content-between"><span><i class="bi bi-calendar3 me-1"></i>{{ $c->starts_on->format('d M') }} – {{ $c->ends_on?->format('d M Y') ?? '…' }}</span><span>{{ $c->owner?->name }}</span></div>
                <details class="mt-2"><summary class="small">{{ __('Edit') }}</summary>
                    <div class="pt-3">@include('internal.marketing.campaign-form', ['c' => $c, 'action' => route('internal.marketing.campaigns.update', $c), 'method' => 'patch'])</div>
                </details>
            </div>
        @endforeach
    </div>
@endsection
