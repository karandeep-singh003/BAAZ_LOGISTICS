@php([$sl, $si, $sc] = $t->statusMeta())
<div class="trip-card st-{{ $t->status }}">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-steel">{{ $t->trip_code }} · {{ $t->scheduled_at->format('D d M, h:i A') }}</span>
        <span class="badge text-bg-{{ $sc }}"><i class="bi bi-{{ $si }} me-1"></i>{{ __($sl) }}</span>
    </div>
    <div class="trip-route">
        <div><strong>{{ $t->from_city }}</strong><span>{{ $t->started_at?->format('h:i A') ?? __('Start') }}</span></div>
        <div class="line"><i class="bi bi-truck"></i><em>{{ number_format($t->distance_km) }} km</em></div>
        <div class="text-end"><strong>{{ $t->to_city }}</strong><span>{{ $t->completed_at?->format('h:i A') ?? __('Drop') }}</span></div>
    </div>
    <div class="d-flex flex-wrap gap-2 small mt-2">
        <span class="chip"><i class="bi bi-truck-front me-1"></i>{{ $t->vehicle_number }}</span>
        <span class="chip"><i class="bi bi-cash me-1"></i>{{ __('Batta') }} {{ inr($t->trip_allowance) }}</span>
        @if ($t->toll_advance)<span class="chip"><i class="bi bi-sign-turn-right me-1"></i>{{ __('Toll') }} {{ inr($t->toll_advance) }}</span>@endif
        @if ($t->shipment)<span class="chip">AWB {{ $t->shipment->awb }}</span>@endif
        @if ($t->pod_received_by)<span class="chip text-success"><i class="bi bi-check2 me-1"></i>POD: {{ $t->pod_received_by }}</span>@endif
    </div>
    @if (($actions ?? false) && ! auth()->user()->isAdmin())
        @if ($t->status === 'planned')
            <form method="post" action="{{ route('internal.driver.trips.update', $t) }}" class="mt-3">@csrf @method('patch')<input type="hidden" name="action" value="start"><button class="btn btn-amber w-100 btn-lg"><i class="bi bi-play-fill"></i> {{ __('Start trip') }}</button></form>
        @elseif ($t->status === 'in_progress')
            <form method="post" action="{{ route('internal.driver.trips.update', $t) }}" class="mt-3 d-flex gap-2">@csrf @method('patch')<input type="hidden" name="action" value="complete">
                <input class="form-control" name="pod_received_by" placeholder="{{ __('Received by (name / role)') }}" required maxlength="80">
                <button class="btn btn-success text-nowrap"><i class="bi bi-check2-circle"></i> {{ __('Delivered') }}</button></form>
        @endif
    @endif
</div>
