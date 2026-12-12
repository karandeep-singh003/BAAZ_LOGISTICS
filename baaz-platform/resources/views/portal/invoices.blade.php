@extends('layouts.portal', ['title' => __('Invoices & payments')])

@section('content')
    <div class="portal-top"><h1>{{ __('Invoices & payments') }}</h1></div>
    @if ($demo)
        <div class="demo-ribbon mb-3"><i class="bi bi-cone-striped me-1"></i><strong>{{ __('Test mode.') }}</strong> {{ __('Payments use the built-in demo checkout: no money moves. Add Razorpay keys in .env to go live.') }}</div>
    @endif
    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="kpi"><div class="k">{{ __('Outstanding') }}<i class="bi bi-hourglass-split"></i></div><div class="v {{ $outstanding ? 'text-danger' : '' }}">{{ inr($outstanding) }}</div></div></div>
        <div class="col-md-4"><div class="kpi"><div class="k">{{ __('Paid this year') }}<i class="bi bi-check2-circle"></i></div><div class="v">{{ inr($paidYtd) }}</div></div></div>
        <div class="col-md-4"><div class="kpi"><div class="k">{{ __('Payment methods') }}<i class="bi bi-credit-card"></i></div><div class="v fs-5 mt-3">UPI · {{ __('Cards') }} · {{ __('Net banking') }}</div></div></div>
    </div>
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-portal align-middle">
                <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Period') }}</th><th>{{ __('Issued') }}</th><th>{{ __('Due') }}</th><th class="text-end">{{ __('Taxable') }}</th><th class="text-end">GST</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Status') }}</th><th class="text-end"></th></tr></thead>
                <tbody>
                @foreach ($invoices as $inv)
                    <tr>
                        <td class="fw-bold">{{ $inv->number }}</td>
                        <td class="small">{{ $inv->period_from->format('M Y') }}</td>
                        <td class="small text-steel">{{ $inv->issue_date->format('d M Y') }}</td>
                        <td class="small {{ $inv->isOverdue() ? 'text-danger fw-bold' : 'text-steel' }}">{{ $inv->due_date->format('d M Y') }}</td>
                        <td class="text-end">{{ inr($inv->subtotal) }}</td>
                        <td class="text-end text-steel">{{ inr($inv->gst_amount) }}</td>
                        <td class="text-end fw-bold">{{ inr($inv->total) }}</td>
                        <td><span class="status-badge s-{{ $inv->displayStatus() }}">{{ __(ucfirst($inv->displayStatus())) }}</span>@if ($inv->paid_at)<div class="small text-steel">{{ $inv->paid_at->format('d M') }}</div>@endif</td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-light" href="{{ route('portal.invoices.pdf', $inv) }}" title="PDF" data-bs-toggle="tooltip"><i class="bi bi-file-earmark-pdf"></i></a>
                            @unless ($inv->isPaid())
                                <button class="btn btn-sm btn-amber" type="button" data-checkout data-start="{{ route('portal.invoices.pay', $inv) }}"><i class="bi bi-lightning-charge me-1"></i>{{ __('Pay now') }}</button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $invoices->links() }}</div>
    </div>

    {{-- Demo checkout (PAYMENT_DRIVER=demo). Replaced by Razorpay Checkout when keys are set. --}}
    <div class="modal fade checkout-modal" id="demoCheckout" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="checkout-head d-flex justify-content-between align-items-start">
                    <div><div class="small opacity-75">BAAZ Logistics · <span data-invoice></span></div><div class="fs-3 font-display" data-amount></div></div>
                    <span class="badge-amber">TEST MODE</span>
                </div>
                <div class="modal-body p-4">
                    <label class="pay-option"><input class="form-check-input" type="radio" name="method" value="upi" checked><i class="bi bi-phone"></i><div><strong>UPI</strong><div class="small text-steel">GPay, PhonePe, Paytm, BHIM</div></div></label>
                    <label class="pay-option"><input class="form-check-input" type="radio" name="method" value="card"><i class="bi bi-credit-card"></i><div><strong>{{ __('Card') }}</strong><div class="small text-steel">Visa, Mastercard, RuPay</div></div></label>
                    <label class="pay-option"><input class="form-check-input" type="radio" name="method" value="netbanking"><i class="bi bi-bank"></i><div><strong>{{ __('Net banking') }}</strong><div class="small text-steel">{{ __('All major Indian banks') }}</div></div></label>
                    <button class="btn btn-primary btn-lg w-100 mt-3" type="button" data-pay>{{ __('Pay now') }}</button>
                    <div class="small text-steel text-center mt-3"><i class="bi bi-shield-check me-1"></i>{{ __('Demo checkout: no real payment is taken.') }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
