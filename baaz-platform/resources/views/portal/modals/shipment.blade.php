{{-- Shipment card: used in the pop-up (ajax) and as the full page. --}}
<div class="dm">
    <div class="dm-head">
        <div>
            <div class="small text-steel">{{ $s->serviceLabel() }}{{ $s->lr_number ? ' · LR '.$s->lr_number : '' }} · {{ __('booked') }} {{ $s->booked_at->format('d M Y') }}</div>
            <h2 class="dm-title">{{ $s->awb }} <span class="status-badge s-{{ $s->status }} align-middle"><i class="bi bi-{{ $s->statusIcon() }}"></i>{{ $s->statusLabel() }}</span></h2>
            <div class="dm-route"><strong>{{ $s->origin_city }}</strong> <small>{{ $s->origin_pincode }}</small><i class="bi bi-arrow-right"></i><strong>{{ $s->destination_city }}</strong> <small>{{ $s->destination_pincode }}</small></div>
        </div>
        <div class="dm-eta">
            <span>{{ $s->isDelivered() ? __('Delivered') : __('Expected') }}</span>
            <strong>{{ ($s->delivered_at ?? $s->expected_delivery_at)?->format('D, d M') }}</strong>
            @if ($s->isDelivered())<em class="{{ $s->delivered_at <= $s->expected_delivery_at ? 'text-success' : 'text-danger' }}">{{ $s->delivered_at <= $s->expected_delivery_at ? __('On time') : __('Late') }}</em>@endif
        </div>
    </div>

    @if (session('detail_flash') || ($flash ?? null))<div class="alert alert-success py-2 small"><i class="bi bi-check2-circle me-1"></i>{{ $flash ?? session('detail_flash') }}</div>@endif

    @include('partials.shipment-journey', ['s' => $s])

    <div class="dm-grid">
        <section class="dm-box">
            <h3><i class="bi bi-box-seam"></i>{{ __('Shipment') }}</h3>
            <dl>
                <dt>{{ __('Pieces') }}</dt><dd>{{ $s->pieces }}</dd>
                <dt>{{ __('Actual weight') }}</dt><dd>{{ number_format($s->actual_weight, 1) }} kg</dd>
                <dt>{{ __('Chargeable') }}</dt><dd>{{ number_format($s->chargeable_weight, 1) }} kg</dd>
                <dt>{{ __('Declared value') }}</dt><dd>{{ inr($s->declared_value) }}</dd>
                @if ($s->invoice_number)<dt>{{ __('Invoice no.') }}</dt><dd>{{ $s->invoice_number }}</dd>@endif
                @if ($s->temperature_range)<dt>{{ __('Temperature') }}</dt><dd><i class="bi bi-thermometer-snow text-info"></i> {{ $s->temperature_range }}</dd>@endif
                @if ($s->vehicle_number)<dt>{{ __('Vehicle') }}</dt><dd>{{ $s->vehicle_number }}</dd>@endif
            </dl>
        </section>
        <section class="dm-box">
            <h3><i class="bi bi-person-lines-fill"></i>{{ __('Consignee') }}</h3>
            <dl>
                <dt>{{ __('Name') }}</dt><dd>{{ $s->consignee_name }}</dd>
                @if ($s->consignee_phone)<dt>{{ __('Phone') }}</dt><dd>{{ $s->consignee_phone }}</dd>@endif
                @if ($s->consignee_address)<dt>{{ __('Address') }}</dt><dd>{{ $s->consignee_address }}</dd>@endif
                @if ($s->pod_received_by)<dt>{{ __('POD signed by') }}</dt><dd>{{ $s->pod_received_by }}</dd>@endif
            </dl>
        </section>
        <section class="dm-box">
            <h3><i class="bi bi-file-earmark-text"></i>{{ __('E-way bill & billing') }}</h3>
            @if ($s->eway_bill_no)
                @php($expiring = ! $s->isDelivered() && $s->eway_bill_valid_until?->lte(now()->addDay()))
                <div class="font-monospace fs-6">{{ trim(chunk_split($s->eway_bill_no, 4, ' ')) }}</div>
                <div class="small text-steel mb-2">{{ __('Valid until') }} {{ $s->eway_bill_valid_until?->format('d M Y, h:i A') }} <span class="status-badge {{ $expiring ? 's-exception' : 's-paid' }}">{{ $expiring ? __('Expiring') : __('Valid') }}</span></div>
            @else
                <div class="small text-steel mb-2">{{ __('No e-way bill (not needed below ₹50,000).') }}</div>
            @endif
            <div class="dm-amount"><span>{{ __('Freight (incl. GST)') }}</span><strong>{{ inr($s->freight_amount) }}</strong></div>
        </section>
    </div>

    <details class="dm-history" {{ ($full ?? false) ? 'open' : '' }}>
        <summary><i class="bi bi-clock-history me-1"></i>{{ __('Scan history') }} ({{ $s->events->count() }})</summary>
        <ol class="timeline mt-3">
            @foreach ($s->events as $i => $e)
                <li class="{{ $e->status === 'exception' ? 'warn' : ($i === 0 && ! $s->isDelivered() ? 'current' : 'done') }}">
                    <span class="dot"><i class="bi bi-{{ $e->status === 'exception' ? 'exclamation' : 'check' }}"></i></span>
                    <div class="what">{{ $e->description }}</div>
                    <div class="when">{{ $e->location }} · {{ $e->occurred_at->format('d M Y, h:i A') }}</div>
                </li>
            @endforeach
        </ol>
    </details>

    <div class="dm-actions">
        @if ($s->isDelivered())<a class="btn btn-primary" href="{{ route('portal.shipments.pod', $s) }}"><i class="bi bi-file-earmark-arrow-down me-1"></i>{{ __('Download POD') }}</a>@endif
        <a class="btn btn-outline-primary" href="{{ route('track.short', $s->awb) }}" target="_blank" rel="noopener"><i class="bi bi-share me-1"></i>{{ __('Tracking link for your customer') }}</a>
        @if ($s->status === 'booked')
            <a class="btn btn-amber ms-md-auto" href="{{ route('portal.shipments.edit', $s) }}" data-detail><i class="bi bi-pencil-square me-1"></i>{{ __('Edit booking') }}</a>
        @else
            <span class="small text-steel ms-md-auto"><i class="bi bi-lock me-1"></i>{{ __('Picked up: changes go through your account manager.') }}</span>
        @endif
    </div>
</div>
