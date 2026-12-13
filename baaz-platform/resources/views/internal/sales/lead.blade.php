@extends('internal.layout', ['team' => 'sales'])

@section('content')
    <a class="small" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('internal.sales.leads') }}">← {{ __('Back') }}</a>
    <div class="portal-top mt-2">
        <div>
            <div class="small text-steel">{{ $lead->reference }} · {{ strtoupper($lead->type) }} · {{ __('received') }} {{ $lead->created_at->format('d M Y, h:i A') }}</div>
            <h1>{{ $lead->company ?: $lead->name }} <span class="grade grade-{{ $lead->grade }} align-middle">{{ $lead->grade }}</span></h1>
        </div>
        <div class="score-ring lg" style="--p: {{ $lead->score }}"><span>{{ $lead->score }}</span></div>
    </div>

    {{-- stage stepper --}}
    @php($keys = array_keys(\App\Models\Lead::PIPELINE))
    @php($at = array_search($lead->status, $keys))
    <div class="stage-steps mb-4">
        @foreach (\App\Models\Lead::PIPELINE as $k => $label)
            @continue($k === 'lost' && $lead->status !== 'lost')
            @continue($k === 'won' && $lead->status === 'lost')
            <div class="s {{ $loop->index < $at ? 'done' : '' }} {{ $k === $lead->status ? 'now stage-'.$k : '' }}"><span></span>{{ __($label) }}</div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-xl-8 d-grid gap-3 align-content-start">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Requirement') }}</h2></div>
                <div class="panel-b">
                    <div class="facts-grid">
                        <div><span>{{ __('Service') }}</span><strong>{{ strtoupper($lead->service_code ?? '—') }}</strong></div>
                        <div><span>{{ __('Lanes') }}</span><strong>{{ $lead->lanes ? implode(', ', $lead->lanes) : (($lead->origin ?: '—').' → '.($lead->destination ?: '—')) }}</strong></div>
                        <div><span>{{ __('Monthly volume') }}</span><strong>{{ $lead->monthly_volume ?: '—' }} {{ $lead->monthly_volume ? __('t') : '' }}</strong></div>
                        <div><span>{{ __('Frequency') }}</span><strong>{{ ucfirst($lead->frequency ?? '—') }}</strong></div>
                        <div><span>{{ __('Timeline') }}</span><strong>{{ ucfirst(str_replace('-', ' ', $lead->timeline ?? '—')) }}</strong></div>
                        <div><span>{{ __('Weight / shipment') }}</span><strong>{{ $lead->weight_per_shipment ? number_format($lead->weight_per_shipment).' kg' : '—' }}</strong></div>
                        <div><span>{{ __('Industry') }}</span><strong>{{ ucwords(str_replace('-', ' ', $lead->industry ?? '—')) }}</strong></div>
                        <div><span>{{ __('Temperature control') }}</span><strong>{{ $lead->needs_temperature_control ? __('Yes') : __('No') }}</strong></div>
                    </div>
                    @if ($lead->message)<div class="quote-box mt-3"><i class="bi bi-chat-left-quote me-2"></i>{{ $lead->message }}</div>@endif
                    @if (! empty($lead->details['score_reasons']))
                        <div class="small text-steel mt-3"><strong>{{ __('Why this score') }}:</strong> {{ implode(' · ', $lead->details['score_reasons']) }}</div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-h"><h2>{{ __('Activity') }}</h2></div>
                <div class="panel-b">
                    <form method="post" action="{{ route('internal.sales.leads.activity', $lead) }}" class="log-form mb-4">
                        @csrf
                        <select class="form-select" name="type" aria-label="{{ __('Type') }}">@foreach (['call' => __('Call'), 'email' => __('Email'), 'meeting' => __('Meeting'), 'whatsapp' => 'WhatsApp', 'note' => __('Note')] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <input class="form-control" name="note" maxlength="1000" placeholder="{{ __('What happened? e.g. Spoke to Mr Rao, wants rates by Friday') }}" required>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> {{ __('Log') }}</button>
                    </form>
                    <ul class="activity">
                        @forelse ($lead->activities as $a)
                            <li><i class="bi bi-{{ \App\Models\LeadActivity::TYPES[$a->type] ?? 'dot' }}"></i><div><strong>{{ ucfirst($a->type) }}</strong> · <span class="small text-steel">{{ $a->user?->name }}, {{ $a->happened_at->format('d M, h:i A') }}</span><div class="small">{{ $a->note }}</div></div></li>
                        @empty
                            <li class="text-steel small">{{ __('No activity yet. Make the first call!') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4 d-grid gap-3 align-content-start">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Contact') }}</h2></div>
                <div class="panel-b">
                    <div class="fw-bold">{{ $lead->name }}</div>
                    <div class="small text-steel mb-3">{{ $lead->designation }}</div>
                    <div class="d-grid gap-2">
                        <a class="btn btn-outline-primary btn-sm text-start" href="tel:{{ preg_replace('/\s+/', '', $lead->phone) }}"><i class="bi bi-telephone me-2"></i>{{ $lead->phone }}</a>
                        @if ($lead->email)<a class="btn btn-outline-primary btn-sm text-start text-truncate" href="mailto:{{ $lead->email }}"><i class="bi bi-envelope me-2"></i>{{ $lead->email }}</a>@endif
                    </div>
                    <div class="small text-steel mt-3"><i class="bi bi-shield-check me-1"></i>{{ __('Consent recorded for contact. Use only for this enquiry.') }}</div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Update') }}</h2></div>
                <div class="panel-b">
                    <form method="post" action="{{ route('internal.sales.leads.update', $lead) }}" class="d-grid gap-3">
                        @csrf @method('patch')
                        <div><label class="form-label small fw-bold">{{ __('Stage') }}</label><select class="form-select" name="status">@foreach (\App\Models\Lead::PIPELINE as $k => $v)<option value="{{ $k }}" @selected($lead->status === $k)>{{ __($v) }}</option>@endforeach</select></div>
                        <div><label class="form-label small fw-bold">{{ __('Next follow-up') }}</label><input class="form-control" type="datetime-local" name="next_follow_up_at" value="{{ $lead->next_follow_up_at?->format('Y-m-d\TH:i') }}"></div>
                        <div><label class="form-label small fw-bold">{{ __('Expected monthly billing (₹)') }}</label><input class="form-control" type="number" min="0" step="1000" name="deal_value" value="{{ $lead->deal_value }}"></div>
                        @if ($reps->isNotEmpty())
                            <div><label class="form-label small fw-bold">{{ __('Owner') }}</label><select class="form-select" name="owner_id">@foreach ($reps as $r)<option value="{{ $r->id }}" @selected($lead->owner_id === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
                        @endif
                        <button class="btn btn-primary" type="submit">{{ __('Save') }}</button>
                    </form>
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Source') }}</h2></div>
                <div class="panel-b small">
                    <div class="d-flex justify-content-between"><span class="text-steel">{{ __('Channel') }}</span><span>{{ $lead->utm_source ?: 'direct' }} / {{ $lead->utm_medium ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-steel">{{ __('Campaign') }}</span><span>{{ $lead->utm_campaign ?: '—' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-steel">{{ __('Landing page') }}</span><span class="text-truncate ms-2">{{ $lead->landing_page ?: '/' }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-steel">{{ __('Language') }}</span><span>{{ strtoupper($lead->locale) }}</span></div>
                </div>
            </div>
        </div>
    </div>
@endsection
