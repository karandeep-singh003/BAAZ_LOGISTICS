<div class="dm">
    <div class="dm-head"><div><div class="small text-steel">{{ __('Edit booking') }}</div><h2 class="dm-title">{{ $s->awb }}</h2><div class="small text-steel">{{ __('You can change these until the shipment is picked up.') }}</div></div></div>
    <form method="post" action="{{ route('portal.shipments.update', $s) }}" class="row g-3" data-detail-form>
        @csrf @method('patch')
        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Consignee name') }}</label><input class="form-control" name="consignee_name" value="{{ $s->consignee_name }}" required maxlength="120"></div>
        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Consignee phone') }}</label><input class="form-control" name="consignee_phone" value="{{ $s->consignee_phone }}" maxlength="20"></div>
        <div class="col-12"><label class="form-label small fw-bold">{{ __('Delivery address') }}</label><input class="form-control" name="consignee_address" value="{{ $s->consignee_address }}" maxlength="255"></div>
        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('Pieces') }}</label><input class="form-control" type="number" min="1" max="9999" name="pieces" value="{{ $s->pieces }}" required></div>
        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('Invoice no.') }}</label><input class="form-control" name="invoice_number" value="{{ $s->invoice_number }}" maxlength="40"></div>
        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('E-way bill no.') }}</label><input class="form-control font-monospace" name="eway_bill_no" value="{{ $s->eway_bill_no }}" pattern="\d{12}" maxlength="12" inputmode="numeric"></div>
        <div class="col-12"><label class="form-label small fw-bold">{{ __('Remarks for the pickup team') }}</label><textarea class="form-control" name="remarks" rows="2" maxlength="500">{{ $s->remarks }}</textarea></div>
        <div class="col-12 dm-actions">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>{{ __('Save changes') }}</button>
            <a class="btn btn-light" href="{{ route('portal.shipments.show', $s) }}" data-detail>{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
