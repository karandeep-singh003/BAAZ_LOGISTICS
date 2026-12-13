@extends('internal.layout', ['team' => 'sales'])

@section('content')
    <div class="portal-top">
        <h1>{{ __('Leads') }} <span class="text-steel fs-5">{{ $leads->total() }}</span></h1>
        @if ($seesTeam)
            <div class="btn-group btn-group-sm">
                <a class="btn {{ request('view') !== 'mine' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ request()->fullUrlWithQuery(['view' => null, 'page' => null]) }}">{{ __('Team') }}</a>
                <a class="btn {{ request('view') === 'mine' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ request()->fullUrlWithQuery(['view' => 'mine', 'page' => null]) }}">{{ __('Mine') }}</a>
            </div>
        @endif
    </div>

    <form class="filters mb-3" method="get">
        @if (request('view'))<input type="hidden" name="view" value="{{ request('view') }}">@endif
        <div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('Company, contact or reference') }}"></div>
        <select class="form-select" name="status" data-autosubmit><option value="">{{ __('Any stage') }}</option>@foreach (\App\Models\Lead::PIPELINE as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __($l) }}</option>@endforeach</select>
        <select class="form-select" name="grade" data-autosubmit><option value="">{{ __('Any grade') }}</option>@foreach (['hot', 'warm', 'cold'] as $g)<option value="{{ $g }}" @selected(request('grade') === $g)>{{ ucfirst($g) }}</option>@endforeach</select>
        <select class="form-select" name="type" data-autosubmit><option value="">{{ __('Any form') }}</option>@foreach (['rfq' => 'RFQ', 'quote' => 'Quote', 'contact' => 'Contact', 'callback' => 'Callback'] as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
        @if (request()->hasAny(['q', 'status', 'grade', 'type', 'due']))<a class="btn btn-link" href="{{ route('internal.sales.leads', request()->only('view')) }}">{{ __('Clear') }}</a>@endif
    </form>

    <div class="lead-grid">
        @forelse ($leads as $l)
            <a class="lead-card" href="{{ route('internal.sales.leads.show', $l) }}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <div class="small text-steel">{{ $l->reference }} · {{ strtoupper($l->type) }}</div>
                        <div class="fw-bold fs-6 text-truncate">{{ $l->company ?: $l->name }}</div>
                        <div class="small text-truncate">{{ $l->name }}@if ($l->designation), {{ $l->designation }}@endif</div>
                    </div>
                    <div class="score-ring sm" style="--p: {{ $l->score }}"><span>{{ $l->score }}</span></div>
                </div>
                <div class="d-flex flex-wrap gap-1 my-2">
                    <span class="stage-pill stage-{{ $l->status }}">{{ __(\App\Models\Lead::PIPELINE[$l->status]) }}</span>
                    <span class="grade grade-{{ $l->grade }}">{{ $l->grade }}</span>
                    @if ($l->service_code)<span class="chip">{{ strtoupper($l->service_code) }}</span>@endif
                </div>
                <div class="small text-steel"><i class="bi bi-signpost-2 me-1"></i>{{ $l->origin ?: '—' }} → {{ $l->destination ?: '—' }}</div>
                <div class="d-flex justify-content-between small mt-2 pt-2 border-top">
                    <span>@if ($l->next_follow_up_at)<i class="bi bi-alarm me-1"></i><span class="{{ $l->next_follow_up_at->isPast() ? 'text-danger fw-bold' : '' }}">{{ $l->next_follow_up_at->format('d M, h:i A') }}</span>@else<span class="text-steel">{{ $l->created_at->diffForHumans() }}</span>@endif</span>
                    <span class="fw-bold">{{ $l->deal_value ? inr_short($l->deal_value).'/mo' : '' }}</span>
                </div>
                @if ($seesTeam)<div class="small text-steel mt-1"><i class="bi bi-person me-1"></i>{{ $l->owner?->name }}</div>@endif
            </a>
        @empty
            <div class="panel p-5 text-center text-steel w-100">{{ __('No leads match these filters.') }}</div>
        @endforelse
    </div>
    <div class="mt-3">{{ $leads->links() }}</div>
@endsection
