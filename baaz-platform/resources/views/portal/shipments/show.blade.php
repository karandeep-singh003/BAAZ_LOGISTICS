@extends('layouts.portal', ['title' => $s->awb])

@section('content')
    <div class="portal-top">
        <div>
            <a class="small" href="{{ route('portal.shipments') }}"><i class="bi bi-arrow-left"></i> {{ __('Shipments') }}</a>
            <h1 class="mt-1">{{ $s->awb }} <span class="status-badge s-{{ $s->status }} align-middle fs-6 ms-2"><i class="bi bi-{{ $s->statusIcon() }}"></i>{{ $s->statusLabel() }}</span></h1>
        </div>
        <div class="d-flex gap-2">
            @if ($s->isDelivered())<a class="btn btn-primary btn-sm" href="{{ route('portal.shipments.pod', $s) }}"><i class="bi bi-file-earmark-arrow-down me-1"></i>{{ __('Download POD') }}</a>@endif
            <a class="btn btn-outline-primary btn-sm" href="{{ lroute('track', ['numbers' => $s->awb]) }}" target="_blank"><i class="bi bi-share me-1"></i>{{ __('Public tracking link') }}</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel mb-3">
                <div class="panel-b">
                    <div class="d-flex flex-wrap justify-content-between gap-3">
                        <div><div class="small text-steel">{{ __('From') }}</div><div class="fs-5 fw-bold">{{ $s->origin_city }}</div><div class="small">{{ $s->origin_pincode }}</div></div>
                        <div class="align-self-center text-amber fs-3"><i class="bi bi-arrow-right"></i></div>
                        <div><div class="small text-steel">{{ __('To') }}</div><div class="fs-5 fw-bold">{{ $s->destination_city }}</div><div class="small">{{ $s->destination_pincode }}</div></div>
                        <div class="ms-md-auto text-md-end">
                            <div class="small text-steel">{{ $s->isDelivered() ? __('Delivered') : __('Expected') }}</div>
                            <div class="fs-5 fw-bold">{{ ($s->delivered_at ?? $s->expected_delivery_at)?->format('D, d M Y') }}</div>
                            @if ($s->isDelivered())<div class="small {{ $s->delivered_at <= $s->expected_delivery_at ? 'text-success' : 'text-danger' }}">{{ $s->delivered_at <= $s->expected_delivery_at ? __('On time') : __('Late') }}</div>@endif
                        </div>
                    </div>
                    @php($step = $s->step())
                    <div class="progress-steps mt-4">
                        <div class="bar" style="width: {{ max(0, ($step - 1) / 5 * 92) }}%"></div>
                        @foreach (['booked' => 'journal-check', 'picked_up' => 'box-seam', 'in_transit' => 'truck', 'at_hub' => 'building', 'out_for_delivery' => 'signpost-split', 'delivered' => 'check2'] as $st => $ico)
                            @php($n = \App\Models\Shipment::STATUSES[$st]['step'])
                            <div class="step {{ $n < $step || $s->isDelivered() ? 'done' : ($n === $step ? 'current' : '') }}"><i class="bi bi-{{ $ico }}"></i>{{ __(\App\Models\Shipment::STATUSES[$st]['label']) }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Tracking history') }}</h2></div>
                <div class="panel-b">
                    <ol class="timeline">
                        @foreach ($s->events as $i => $e)
                            <li class="{{ $e->status === 'exception' ? 'warn' : ($i === 0 && ! $s->isDelivered() ? 'current' : 'done') }}">
                                <span class="dot"><i class="bi bi-{{ $e->status === 'exception' ? 'exclamation' : 'check' }}"></i></span>
                                <div class="what">{{ $e->description }}</div>
                                <div class="when">{{ $e->location }} · {{ $e->occurred_at->format('d M Y, h:i A') }}</div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
        <div class="col-xl-4 d-grid gap-3 align-content-start">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Shipment details') }}</h2></div>
                <div class="panel-b">
                    <dl class="row small mb-0">
                        @foreach ([
                            __('Service') => $s->serviceLabel(), 'LR' => $s->lr_number, __('Consignee') => $s->consignee_name, __('Phone') => $s->consignee_phone,
                            __('Address') => $s->consignee_address, __('Pieces') => $s->pieces, __('Actual weight') => number_format($s->actual_weight, 1).' kg',
                            __('Chargeable weight') => number_format($s->chargeable_weight, 1).' kg', __('Declared value') => inr($s->declared_value),
                            __('Invoice no.') => $s->invoice_number, __('Vehicle') => $s->vehicle_number ? $s->vehicle_number.' · '.tr($s->vehicleType, 'name') : null,
                            __('Temperature') => $s->temperature_range, __('Booked via') => ['portal' => __('Customer portal'), 'api' => 'API', 'sales' => __('Sales'), 'web' => __('Public website')][$s->booking_source] ?? $s->booking_source, __('POD signed by') => $s->pod_received_by,
                        ] as $k => $v)
                            @if ($v !== null && $v !== '')<dt class="col-5 text-steel fw-normal">{{ $k }}</dt><dd class="col-7">{{ $v }}</dd>@endif
                        @endforeach
                    </dl>
                </div>
            </div>
            @if ($s->eway_bill_no)
                <div class="panel">
                    <div class="panel-h"><h2>{{ __('E-way bill') }}</h2>
                        @php($expiring = ! $s->isDelivered() && $s->eway_bill_valid_until?->lte(now()->addDay()))
                        <span class="status-badge {{ $expiring ? 's-exception' : 's-paid' }}">{{ $expiring ? __('Expiring') : __('Valid') }}</span></div>
                    <div class="panel-b small">
                        <div class="font-monospace fs-5 mb-1">{{ trim(chunk_split($s->eway_bill_no, 4, ' ')) }}</div>
                        <div class="text-steel">{{ __('Valid until') }} {{ $s->eway_bill_valid_until?->format('d M Y, h:i A') }}</div>
                        <div class="demo-ribbon mt-3">{{ __('Auto-extension via the NIC e-way bill API is available once your GSP credentials are linked.') }}</div>
                    </div>
                </div>
            @endif
            <div class="panel"><div class="panel-b d-flex justify-content-between align-items-center"><div><div class="small text-steel">{{ __('Freight (incl. GST)') }}</div><div class="fs-4 font-display">{{ inr($s->freight_amount) }}</div></div><a class="btn btn-light btn-sm" href="{{ route('portal.invoices') }}">{{ __('Invoices') }}</a></div></div>
        </div>
    </div>
@endsection
