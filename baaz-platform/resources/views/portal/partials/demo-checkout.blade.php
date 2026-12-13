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
