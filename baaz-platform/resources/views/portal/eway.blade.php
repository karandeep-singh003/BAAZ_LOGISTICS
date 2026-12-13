@extends('layouts.portal', ['title' => __('E-way bills')])

@section('content')
    <div class="portal-top">
        <h1>{{ __('E-way bills') }}</h1>
        <div class="btn-group btn-group-sm">
            <a class="btn {{ request('filter') ? 'btn-outline-primary' : 'btn-primary' }}" href="{{ route('portal.eway') }}">{{ __('All') }}</a>
            <a class="btn {{ request('filter') === 'expiring' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('portal.eway', ['filter' => 'expiring']) }}">{{ __('Expiring in 24 h') }} @if ($expiring)<span class="badge text-bg-danger ms-1">{{ $expiring }}</span>@endif</a>
        </div>
    </div>
    <div class="demo-ribbon mb-3"><i class="bi bi-plug me-1"></i>{{ __('Generation and auto-extension through the NIC e-way bill system need your GSP (GST Suvidha Provider) credentials. Until then, numbers entered at booking are tracked here with validity alerts.') }}</div>
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-portal">
                <thead><tr><th>{{ __('E-way bill') }}</th><th>AWB</th><th>{{ __('Invoice') }}</th><th class="text-end">{{ __('Value') }}</th><th>{{ __('Route') }}</th><th>{{ __('Valid until') }}</th><th>{{ __('Shipment') }}</th></tr></thead>
                <tbody>
                @forelse ($shipments as $s)
                    @php($exp = ! $s->isDelivered() && $s->eway_bill_valid_until?->lte(now()->addDay()))
                    <tr class="row-click {{ $exp ? 'table-danger' : '' }}" data-detail="{{ route('portal.shipments.show', $s) }}">
                        <td class="font-monospace">{{ trim(chunk_split($s->eway_bill_no, 4, ' ')) }}</td>
                        <td><a href="{{ route('portal.shipments.show', $s) }}" data-detail class="fw-bold">{{ $s->awb }}</a></td>
                        <td class="small">{{ $s->invoice_number }}</td>
                        <td class="text-end">{{ inr($s->declared_value) }}</td>
                        <td class="small">{{ $s->origin_city }} → {{ $s->destination_city }}</td>
                        <td class="small {{ $exp ? 'text-danger fw-bold' : '' }}">{{ $s->eway_bill_valid_until?->format('d M, h:i A') }}</td>
                        <td><span class="status-badge s-{{ $s->status }}">{{ $s->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-steel py-5">{{ __('No e-way bills here.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $shipments->links() }}</div>
    </div>
@endsection
