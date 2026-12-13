@extends('internal.layout', ['team' => 'sales'])

@section('actions')
    <a class="btn btn-amber btn-sm" href="{{ route('internal.sales.leads', ['due' => 'today']) }}"><i class="bi bi-alarm"></i> {{ __('Today\'s follow-ups') }}</a>
@endsection

@section('content')
    <div class="portal-top">
        <div>
            <div class="small text-steel">{{ now()->format('l, d F Y') }} · {{ $seesTeam ? __('Whole sales team') : __('Your pipeline') }}</div>
            <h1>{{ __('Good :time, :name', ['time' => now()->hour < 12 ? __('morning') : (now()->hour < 17 ? __('afternoon') : __('evening')), 'name' => explode(' ', auth()->user()->name)[0]]) }}</h1>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl"><div class="kpi kpi-accent"><div class="k">{{ __('Open leads') }}<i class="bi bi-people"></i></div><div class="v">{{ $kpi['open'] }}</div><div class="d">+{{ $kpi['new_week'] }} {{ __('this week') }}</div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="k">{{ __('Pipeline value') }}<i class="bi bi-graph-up-arrow"></i></div><div class="v">{{ inr_short($kpi['pipeline']) }}</div><div class="d">{{ __('expected monthly billing') }}</div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="k">{{ __('Won value') }}<i class="bi bi-trophy"></i></div><div class="v text-success">{{ inr_short($kpi['won_value']) }}</div><div class="d">{{ __('per month, signed') }}</div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="k">{{ __('Win rate') }}<i class="bi bi-bullseye"></i></div><div class="v">{{ $kpi['win_rate'] }}%</div><div class="d">{{ __('won ÷ closed') }}</div></div></div>
    </div>

    {{-- pipeline strip --}}
    <div class="panel mb-4">
        <div class="panel-h"><h2>{{ __('Pipeline') }}</h2><a class="small" href="{{ route('internal.sales.leads') }}">{{ __('All leads') }} →</a></div>
        <div class="panel-b">
            <div class="pipeline">
                @foreach (\App\Models\Lead::PIPELINE as $key => $label)
                    @php($row = $byStatus[$key] ?? null)
                    <a class="stage stage-{{ $key }}" href="{{ route('internal.sales.leads', ['status' => $key]) }}">
                        <span class="n">{{ $row->c ?? 0 }}</span>
                        <span class="l">{{ __($label) }}</span>
                        <span class="v">{{ $row && $row->v ? inr_short($row->v) : '—' }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <div class="panel h-100">
                <div class="panel-h"><h2><i class="bi bi-alarm text-amber me-1"></i>{{ __('Follow up today') }}</h2><span class="small text-steel">{{ $followUps->count() }}</span></div>
                <div class="panel-b p-0">
                    @forelse ($followUps as $l)
                        <a class="row-link" href="{{ route('internal.sales.leads.show', $l) }}">
                            <div class="min-w-0">
                                <div class="fw-bold text-truncate">{{ $l->company ?: $l->name }} <span class="grade grade-{{ $l->grade }}">{{ $l->grade }}</span></div>
                                <div class="small text-steel">{{ $l->reference }} · {{ __(\App\Models\Lead::PIPELINE[$l->status]) }}@if ($seesTeam) · {{ $l->owner?->name }}@endif</div>
                            </div>
                            <div class="text-end small {{ $l->next_follow_up_at->isPast() ? 'text-danger fw-bold' : 'text-steel' }}">
                                {{ $l->next_follow_up_at->isPast() ? __('Overdue') : $l->next_follow_up_at->format('h:i A') }}<div class="opacity-75">{{ $l->next_follow_up_at->diffForHumans() }}</div>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-steel"><i class="bi bi-check2-all fs-2"></i><div class="mt-2">{{ __('No follow-ups due. Great work!') }}</div></div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="panel h-100">
                <div class="panel-h"><h2><i class="bi bi-fire text-danger me-1"></i>{{ __('Hot leads') }}</h2></div>
                <div class="panel-b p-0">
                    @forelse ($hot as $l)
                        <a class="row-link" href="{{ route('internal.sales.leads.show', $l) }}">
                            <div class="min-w-0"><div class="fw-bold text-truncate">{{ $l->company ?: $l->name }}</div><div class="small text-steel">{{ strtoupper($l->service_code ?? '') }} · {{ $l->origin }} → {{ $l->destination }}</div></div>
                            <div class="score-ring" style="--p: {{ $l->score }}"><span>{{ $l->score }}</span></div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-steel">{{ __('No hot leads right now.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @if ($seesTeam)
            <div class="col-xl-7">
                <div class="panel h-100">
                    <div class="panel-h"><h2>{{ __('Team scoreboard') }}</h2></div>
                    <div class="table-responsive">
                        <table class="table table-portal mb-0">
                            <thead><tr><th>{{ __('Rep') }}</th><th class="text-center">{{ __('Open') }}</th><th class="text-center">{{ __('Hot') }}</th><th class="text-center">{{ __('Won') }}</th><th>{{ __('Win share') }}</th><th class="text-end">{{ __('Pipeline') }}</th></tr></thead>
                            <tbody>
                            @php($maxWon = max(1, $team->max('won')))
                            @foreach ($team as $i => $r)
                                <tr>
                                    <td><span class="medal">{{ $i + 1 }}</span><strong>{{ $r->name }}</strong><div class="small text-steel">{{ $r->designation }}</div></td>
                                    <td class="text-center">{{ $r->open }}</td>
                                    <td class="text-center">{{ $r->hot }}</td>
                                    <td class="text-center fw-bold text-success">{{ $r->won }}</td>
                                    <td style="min-width:120px"><div class="progress" style="height:6px"><div class="progress-bar bg-success" style="width: {{ $r->won / $maxWon * 100 }}%"></div></div></td>
                                    <td class="text-end">{{ inr_short((int) $r->pipeline) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
        <div class="{{ $seesTeam ? 'col-xl-5' : 'col-12' }}">
            <div class="panel h-100">
                <div class="panel-h"><h2>{{ __('Recent activity') }}</h2></div>
                <div class="panel-b">
                    <ul class="activity">
                        @foreach ($recent as $a)
                            <li><i class="bi bi-{{ \App\Models\LeadActivity::TYPES[$a->type] ?? 'dot' }}"></i>
                                <div><a href="{{ route('internal.sales.leads.show', $a->lead) }}" class="fw-bold">{{ $a->lead->company ?: $a->lead->name }}</a> · <span class="small text-steel">{{ $a->user?->name }}, {{ $a->happened_at->diffForHumans() }}</span>
                                <div class="small">{{ $a->note }}</div></div></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
