@php($editable = in_array($p->status, ['requested', 'scheduled', 'confirmed'], true) && $p->pickup_date->gte(today()))
<div class="dm">
    <div class="dm-head">
        <div>
            <div class="small text-steel">{{ __('Pickup request') }} · {{ __('raised') }} {{ $p->created_at->format('d M Y') }}</div>
            <h2 class="dm-title">{{ $p->reference }} <span class="status-badge s-{{ $p->status }} align-middle">{{ __(ucfirst($p->status)) }}</span></h2>
        </div>
        <div class="dm-eta"><span>{{ __('Pickup') }}</span><strong>{{ $p->pickup_date->format('D, d M') }}</strong><em>{{ str_replace('-', ':00 – ', $p->slot) }}:00</em></div>
    </div>
    @if ($flash ?? null)<div class="alert alert-success py-2 small"><i class="bi bi-check2-circle me-1"></i>{{ $flash }}</div>@endif
    <div class="dm-grid">
        <section class="dm-box"><h3><i class="bi bi-geo-alt"></i>{{ __('Pickup from') }}</h3><p class="mb-1">{{ $p->pickup_address }}</p><div class="small text-steel">{{ $p->pickup_pincode }}</div></section>
        <section class="dm-box"><h3><i class="bi bi-box-seam"></i>{{ __('Load') }}</h3><dl>
            <dt>{{ __('Service') }}</dt><dd>{{ __(\App\Models\Shipment::SERVICES[$p->service_code] ?? $p->service_code) }}</dd>
            <dt>{{ __('Pieces') }}</dt><dd>{{ $p->pieces }}</dd>
            <dt>{{ __('Weight') }}</dt><dd>{{ $p->weight ? number_format($p->weight).' kg' : '–' }}</dd>
            @if ($p->destination_pincode)<dt>{{ __('Going to') }}</dt><dd>{{ $p->destination_pincode }}</dd>@endif
        </dl></section>
        <section class="dm-box"><h3><i class="bi bi-person"></i>{{ __('Contact at pickup') }}</h3><p class="mb-1">{{ $p->name }}</p><div class="small text-steel">{{ $p->phone }}</div>@if ($p->notes)<div class="quote-box mt-2 small">{{ $p->notes }}</div>@endif</section>
    </div>
    <div class="dm-actions">
        @if ($editable)
            <a class="btn btn-amber" href="{{ route('portal.pickups.edit', $p) }}" data-detail><i class="bi bi-pencil-square me-1"></i>{{ __('Edit pickup') }}</a>
        @else
            <span class="small text-steel"><i class="bi bi-lock me-1"></i>{{ __('This pickup can no longer be changed.') }}</span>
        @endif
    </div>
</div>
