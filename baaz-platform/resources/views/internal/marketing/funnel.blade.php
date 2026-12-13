@extends('internal.layout', ['team' => 'marketing'])

@section('content')
    <div class="portal-top"><h1>{{ __('Funnel & forms') }}</h1><span class="small text-steel">{{ __('All time · counts only') }}</span></div>

    <div class="panel mb-4">
        <div class="panel-h"><h2>{{ __('Enquiry funnel') }}</h2></div>
        <div class="panel-b">
            @php($top = max(1, $stages[0][1]))
            <div class="funnel">
                @foreach ($stages as $i => [$label, $n])
                    <div class="f-step" style="--w: {{ max(18, $n / $top * 100) }}%">
                        <div class="f-bar"><strong>{{ $n }}</strong> {{ __($label) }}</div>
                        <span class="f-pct">{{ round($n * 100 / $top) }}%@if ($i > 0 && $stages[$i - 1][1]) <small>({{ round($n * 100 / $stages[$i - 1][1]) }}% {{ __('of previous') }})</small>@endif</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-6">
            <div class="panel h-100"><div class="panel-h"><h2>{{ __('Top landing pages') }}</h2></div>
                <div class="table-responsive"><table class="table table-portal mb-0">
                    <thead><tr><th>{{ __('Page') }}</th><th class="text-end">{{ __('Enquiries') }}</th><th class="text-end">{{ __('Hot') }}</th></tr></thead>
                    <tbody>@foreach ($pages as $p)<tr><td><code>{{ $p->page }}</code></td><td class="text-end fw-bold">{{ $p->c }}</td><td class="text-end">{{ $p->hot }}</td></tr>@endforeach</tbody>
                </table></div>
            </div>
        </div>
        <div class="col-xl-6 d-grid gap-3 align-content-start">
            <div class="panel"><div class="panel-h"><h2>{{ __('By form') }}</h2></div><div class="panel-b">
                <div class="tile-stats">
                    @foreach (['rfq' => ['RFQ', 'file-earmark-text'], 'quote' => [__('Quote'), 'calculator'], 'contact' => [__('Contact'), 'chat-dots'], 'callback' => [__('Callback'), 'telephone-inbound']] as $k => [$l, $i])
                        <div><i class="bi bi-{{ $i }}"></i><strong>{{ $types[$k] ?? 0 }}</strong><span>{{ $l }}</span></div>
                    @endforeach
                    @foreach ($forms as $l => $n)
                        <div><i class="bi bi-ui-checks"></i><strong>{{ $n }}</strong><span>{{ __($l) }}</span></div>
                    @endforeach
                </div>
            </div></div>
            <div class="panel"><div class="panel-h"><h2>{{ __('By language & industry') }}</h2></div><div class="panel-b">
                <div class="d-flex flex-wrap gap-2 mb-3">@foreach ($locales as $l => $n)<span class="chip"><strong>{{ strtoupper($l) }}</strong> {{ $n }}</span>@endforeach</div>
                <div class="d-flex flex-wrap gap-2">@foreach ($industries as $l => $n)<span class="chip">{{ ucwords(str_replace('-', ' ', $l)) }} <strong>{{ $n }}</strong></span>@endforeach</div>
            </div></div>
        </div>
    </div>
@endsection
