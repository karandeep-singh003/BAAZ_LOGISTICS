@php($st = $inv->displayStatus())
<div class="dm">
    <div class="dm-head">
        <div>
            <div class="small text-steel">{{ __('Tax invoice') }} · {{ $inv->period_from->format('d M') }} – {{ $inv->period_to->format('d M Y') }}</div>
            <h2 class="dm-title">{{ $inv->number }} <span class="status-badge s-{{ $st }} align-middle">{{ __(ucfirst($st)) }}</span></h2>
            <div class="small">{{ __('Issued') }} {{ $inv->issue_date->format('d M Y') }} · {{ __('Due') }} <strong class="{{ $st === 'overdue' ? 'text-danger' : '' }}">{{ $inv->due_date->format('d M Y') }}</strong></div>
        </div>
        <div class="dm-eta"><span>{{ __('Total') }}</span><strong>{{ inr($inv->total) }}</strong>@if ($inv->paid_at)<em class="text-success">{{ __('Paid') }} {{ $inv->paid_at->format('d M') }}</em>@endif</div>
    </div>
    <div class="table-responsive">
        <table class="table table-portal mb-0">
            <thead><tr><th>{{ __('Description') }}</th><th>SAC</th><th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Rate') }}</th><th class="text-end">{{ __('Amount') }}</th></tr></thead>
            <tbody>
            @foreach ($inv->lines as $l)
                <tr><td>{{ $l['description'] }}</td><td class="small text-steel">{{ $l['sac'] ?? '996511' }}</td><td class="text-end">{{ $l['qty'] ?? 1 }}</td><td class="text-end">{{ inr($l['rate'] ?? $l['amount']) }}</td><td class="text-end">{{ inr($l['amount']) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="text-end text-steel">{{ __('Subtotal') }}</td><td class="text-end">{{ inr($inv->subtotal) }}</td></tr>
                <tr><td colspan="4" class="text-end text-steel">GST</td><td class="text-end">{{ inr($inv->gst_amount) }}</td></tr>
                <tr class="fw-bold"><td colspan="4" class="text-end">{{ __('Total') }}</td><td class="text-end">{{ inr($inv->total) }}</td></tr>
            </tfoot>
        </table>
    </div>
    @if ($inv->payments->isNotEmpty())
        <h3 class="h6 mt-4">{{ __('Payments') }}</h3>
        <ul class="list-unstyled small mb-0">@foreach ($inv->payments as $p)<li class="d-flex justify-content-between border-bottom py-2"><span>{{ $p->paid_at?->format('d M Y, h:i A') ?? $p->created_at->format('d M Y') }} · {{ strtoupper($p->method ?? $p->gateway) }}</span><span class="status-badge s-{{ $p->status }}">{{ inr($p->amount) }} · {{ __(ucfirst($p->status)) }}</span></li>@endforeach</ul>
    @endif
    <div class="dm-actions">
        <a class="btn btn-outline-primary" href="{{ route('portal.invoices.pdf', $inv) }}"><i class="bi bi-file-earmark-pdf me-1"></i>{{ __('Download PDF') }}</a>
        @if ($st !== 'paid')<button class="btn btn-amber ms-md-auto" type="button" data-checkout data-start="{{ route('portal.invoices.pay', $inv) }}"><i class="bi bi-credit-card me-1"></i>{{ __('Pay :amount', ['amount' => inr($inv->total)]) }}</button>@endif
    </div>
</div>
