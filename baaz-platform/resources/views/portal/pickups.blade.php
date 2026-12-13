@extends('layouts.portal', ['title' => __('Pickups')])

@section('content')
    <div class="portal-top"><h1>{{ __('Pickups') }}</h1><a class="btn btn-primary btn-sm" href="{{ lroute('pickup') }}"><i class="bi bi-plus-lg me-1"></i>{{ __('Request pickup') }}</a></div>
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-portal">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date & slot') }}</th><th>{{ __('Address') }}</th><th>{{ __('Service') }}</th><th class="text-end">{{ __('Pieces') }}</th><th class="text-end">{{ __('Weight') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ($pickups as $p)
                    <tr class="row-click" data-detail="{{ route('portal.pickups.show', $p) }}">
                        <td class="fw-bold">{{ $p->reference }}</td>
                        <td>{{ $p->pickup_date->format('d M Y') }}<div class="small text-steel">{{ str_replace('-', ':00 – ', $p->slot) }}:00</div></td>
                        <td class="small">{{ $p->pickup_address }} · {{ $p->pickup_pincode }}</td>
                        <td class="small">{{ __(\App\Models\Shipment::SERVICES[$p->service_code] ?? $p->service_code) }}</td>
                        <td class="text-end">{{ $p->pieces }}</td>
                        <td class="text-end">{{ $p->weight ? number_format($p->weight).' kg' : '–' }}</td>
                        <td><span class="status-badge s-{{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-steel py-5">{{ __('No pickups yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $pickups->links() }}</div>
    </div>
@endsection
