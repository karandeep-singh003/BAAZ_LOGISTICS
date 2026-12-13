<div class="dm">
    <div class="dm-head"><div><div class="small text-steel">{{ __('Lane report') }} · {{ $from->format('d M') }} – {{ $to->format('d M Y') }}</div><h2 class="dm-title">{{ $o }} <i class="bi bi-arrow-right text-amber"></i> {{ $d }}</h2></div>
        <div class="dm-eta"><span>{{ __('Shipments') }}</span><strong>{{ $rows->count() }}</strong><em>{{ inr($rows->sum('freight_amount')) }}</em></div></div>
    <div class="table-responsive"><table class="table table-portal table-hover mb-0">
        <thead><tr><th>AWB</th><th>{{ __('Booked') }}</th><th>{{ __('Consignee') }}</th><th class="text-end">{{ __('Weight') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Freight') }}</th></tr></thead>
        <tbody>@foreach ($rows as $s)<tr class="row-click" data-detail="{{ route('portal.shipments.show', $s) }}"><td class="fw-bold">{{ $s->awb }}</td><td class="small">{{ $s->booked_at->format('d M') }}</td><td class="small">{{ $s->consignee_name }}</td><td class="text-end small">{{ number_format($s->chargeable_weight) }} kg</td><td><span class="status-badge s-{{ $s->status }}">{{ $s->statusLabel() }}</span></td><td class="text-end">{{ inr($s->freight_amount) }}</td></tr>@endforeach</tbody>
    </table></div>
</div>
