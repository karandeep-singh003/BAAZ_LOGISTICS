@extends('internal.layout', ['team' => 'sales'])

@section('content')
    <div class="portal-top"><h1>{{ $seesTeam ? __('All accounts') : __('My accounts') }} <span class="text-steel fs-5">{{ $accounts->count() }}</span></h1><span class="small text-steel">{{ __('Last 90 days') }}</span></div>
    <div class="account-grid">
        @forelse ($accounts as $c)
            @php($st = $stats[$c->id] ?? null)
            <div class="account-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="min-w-0"><div class="small text-steel">{{ $c->code }} · {{ tr($c->industry, 'title') }}</div><div class="fw-bold fs-6 text-truncate">{{ $c->company_name }}</div><div class="small">{{ $c->city }}, {{ $c->state }}</div></div>
                    <span class="badge {{ $c->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($c->status) }}</span>
                </div>
                <div class="account-stats">
                    <div><strong>{{ $st->shipments ?? 0 }}</strong><span>{{ __('shipments') }}</span></div>
                    <div><strong>{{ inr_short($st->revenue ?? 0) }}</strong><span>{{ __('freight') }}</span></div>
                    <div><strong>{{ $st && $st->shipments ? round($st->delivered * 100 / $st->shipments) : 0 }}%</strong><span>{{ __('delivered') }}</span></div>
                </div>
                <div class="small d-flex justify-content-between border-top pt-2"><span><i class="bi bi-person me-1"></i>{{ $c->contact_name }}</span><span class="text-steel">{{ __('Credit') }} {{ $c->credit_days }}d · {{ inr_short($c->credit_limit) }}</span></div>
                @if ($seesTeam)<div class="small text-steel mt-1"><i class="bi bi-person-badge me-1"></i>{{ $c->account_manager }}</div>@endif
            </div>
        @empty
            <div class="panel p-5 text-center text-steel">{{ __('No accounts assigned to you yet.') }}</div>
        @endforelse
    </div>
@endsection
