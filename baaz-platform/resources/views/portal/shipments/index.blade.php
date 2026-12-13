@extends('layouts.portal', ['title' => __('Shipments')])

@section('content')
    <div class="portal-top">
        <h1>{{ __('Shipments') }}</h1>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('portal.reports.export', ['format' => 'csv']) }}"><i class="bi bi-download me-1"></i>{{ __('Export 30 days') }}</a>
    </div>
    <div class="panel">
        <form class="panel-h flex-wrap" method="get">
            <div class="d-flex flex-wrap gap-2 flex-grow-1">
                <input class="form-control form-control-sm" style="max-width:260px" name="q" value="{{ request('q') }}" placeholder="{{ __('AWB, LR, consignee, city, invoice') }}">
                <select class="form-select form-select-sm" style="max-width:190px" name="status" data-autosubmit>
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Active (not delivered)') }}</option>
                    @foreach (\App\Models\Shipment::STATUSES as $k => $st)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __($st['label']) }}</option>@endforeach
                </select>
                <select class="form-select form-select-sm" style="max-width:190px" name="service" data-autosubmit>
                    <option value="">{{ __('All services') }}</option>
                    @foreach (\App\Models\Shipment::SERVICES as $k => $l)<option value="{{ $k }}" @selected(request('service') === $k)>{{ __($l) }}</option>@endforeach
                </select>
                <button class="btn btn-primary btn-sm" type="submit">{{ __('Filter') }}</button>
                @if (request()->hasAny(['q', 'status', 'service']))<a class="btn btn-link btn-sm" href="{{ route('portal.shipments') }}">{{ __('Clear') }}</a>@endif
            </div>
            <span class="small text-steel">{{ $shipments->total() }} {{ __('shipments') }}</span>
        </form>
        <div class="table-responsive">
            <table class="table table-portal table-hover">
                <thead><tr><th>AWB / LR</th><th>{{ __('Route') }}</th><th>{{ __('Consignee') }}</th><th>{{ __('Service') }}</th><th class="text-end">{{ __('Weight') }}</th><th>{{ __('Booked') }}</th><th>{{ __('ETA / Delivered') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Freight') }}</th><th></th></tr></thead>
                <tbody>
                @forelse ($shipments as $s)
                    <tr class="row-click" data-detail="{{ route('portal.shipments.show', $s) }}">
                        <td><a href="{{ route('portal.shipments.show', $s) }}" data-detail class="fw-bold">{{ $s->awb }}</a>@if ($s->lr_number)<div class="small text-steel">{{ $s->lr_number }}</div>@endif</td>
                        <td>{{ $s->origin_city }} → {{ $s->destination_city }}<div class="small text-steel">{{ $s->origin_pincode }} → {{ $s->destination_pincode }}</div></td>
                        <td class="small">{{ $s->consignee_name }}</td>
                        <td class="small">{{ $s->serviceLabel() }}@if ($s->is_temperature_controlled) <i class="bi bi-snow text-info"></i>@endif</td>
                        <td class="text-end small">{{ number_format($s->chargeable_weight) }} kg</td>
                        <td class="small text-steel">{{ $s->booked_at->format('d M y') }}</td>
                        <td class="small">{{ $s->delivered_at ? $s->delivered_at->format('d M, H:i') : $s->expected_delivery_at?->format('d M') }}</td>
                        <td><span class="status-badge s-{{ $s->status }}">{{ $s->statusLabel() }}</span></td>
                        <td class="text-end">{{ inr($s->freight_amount) }}</td>
                        <td class="text-end">@if ($s->isDelivered())<a class="btn btn-sm btn-light" href="{{ route('portal.shipments.pod', $s) }}" title="{{ __('Download POD') }}" data-bs-toggle="tooltip"><i class="bi bi-file-earmark-arrow-down"></i></a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-steel py-5">{{ __('No shipments match these filters.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $shipments->links() }}</div>
    </div>
@endsection
