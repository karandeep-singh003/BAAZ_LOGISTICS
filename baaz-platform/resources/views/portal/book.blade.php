@extends('layouts.portal', ['title' => __('Book shipment')])

@section('content')
    <div class="portal-top"><h1>{{ __('Book a shipment') }}</h1></div>
    @if ($errors->any())<div class="alert alert-danger">{{ __('Please check the highlighted fields.') }}</div>@endif
    <form method="post" action="{{ route('portal.book.store') }}" class="row g-3">
        @csrf
        <div class="col-xl-8">
            <div class="panel mb-3">
                <div class="panel-h"><h2>1. {{ __('Service & route') }}</h2></div>
                <div class="panel-b">
                    <div class="choice-grid mb-3">
                        @foreach (['ptl' => ['boxes', __('Part load')], 'express' => ['lightning-charge', __('Express')], 'cold-chain' => ['thermometer-snow', __('Cold chain')], 'ftl' => ['truck-front', __('Full truck')]] as $code => [$ico, $l])
                            <div class="choice"><input type="radio" name="service_code" id="b-{{ $code }}" value="{{ $code }}" @checked(old('service_code', 'ptl') === $code)><label for="b-{{ $code }}"><i class="bi bi-{{ $ico }}"></i>{{ $l }}</label></div>
                        @endforeach
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="bO">{{ __('Pickup pincode') }}</label><input class="form-control @error('origin_pincode') is-invalid @enderror" id="bO" name="origin_pincode" value="{{ old('origin_pincode', $customer->pincode) }}" maxlength="6" inputmode="numeric" required data-pincode><div class="pin-hint"></div></div>
                        <div class="col-md-6"><label class="form-label" for="bD">{{ __('Delivery pincode') }}</label><input class="form-control @error('destination_pincode') is-invalid @enderror" id="bD" name="destination_pincode" value="{{ old('destination_pincode') }}" maxlength="6" inputmode="numeric" required data-pincode><div class="pin-hint"></div></div>
                        <div class="col-md-6"><label class="form-label" for="bPd">{{ __('Pickup date') }}</label><input class="form-control" id="bPd" type="date" name="pickup_date" min="{{ now()->toDateString() }}" value="{{ old('pickup_date', now()->toDateString()) }}" required></div>
                    </div>
                </div>
            </div>
            <div class="panel mb-3">
                <div class="panel-h"><h2>2. {{ __('Consignee') }}</h2></div>
                <div class="panel-b row g-3">
                    <div class="col-md-6"><label class="form-label" for="bCn">{{ __('Name / company') }}</label><input class="form-control @error('consignee_name') is-invalid @enderror" id="bCn" name="consignee_name" value="{{ old('consignee_name') }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="bCp">{{ __('Phone') }}</label><input class="form-control @error('consignee_phone') is-invalid @enderror" id="bCp" name="consignee_phone" value="{{ old('consignee_phone') }}" required></div>
                    <div class="col-12"><label class="form-label" for="bCa">{{ __('Delivery address') }}</label><input class="form-control @error('consignee_address') is-invalid @enderror" id="bCa" name="consignee_address" value="{{ old('consignee_address') }}" required></div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2>3. {{ __('Goods & documents') }}</h2></div>
                <div class="panel-b row g-3">
                    <div class="col-6 col-md-3"><label class="form-label" for="bPc">{{ __('Pieces') }}</label><input class="form-control" id="bPc" type="number" min="1" name="pieces" value="{{ old('pieces', 1) }}" required></div>
                    <div class="col-6 col-md-3"><label class="form-label" for="bW">{{ __('Weight (kg)') }}</label><input class="form-control @error('actual_weight') is-invalid @enderror" id="bW" type="number" step="0.1" min="0.1" name="actual_weight" value="{{ old('actual_weight') }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="bV">{{ __('Invoice value (₹)') }}</label><input class="form-control" id="bV" type="number" min="1" name="declared_value" value="{{ old('declared_value') }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="bI">{{ __('Invoice number') }}</label><input class="form-control" id="bI" name="invoice_number" value="{{ old('invoice_number') }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="bE">{{ __('E-way bill no. (12 digits)') }}</label><input class="form-control @error('eway_bill_no') is-invalid @enderror" id="bE" name="eway_bill_no" maxlength="12" inputmode="numeric" value="{{ old('eway_bill_no') }}">@error('eway_bill_no')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">{{ __('Required for consignments worth ₹50,000 or more.') }}</div></div>
                    <div class="col-12"><label class="form-label" for="bR">{{ __('Remarks') }}</label><input class="form-control" id="bR" name="remarks" value="{{ old('remarks') }}"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="panel sticky-top" style="top:1.5rem">
                <div class="panel-h"><h2>{{ __('Summary') }}</h2></div>
                <div class="panel-b">
                    <p class="small text-steel">{{ __('Freight is calculated at your contract rate when you book. Final charges use the weight measured at pickup.') }}</p>
                    <ul class="breakdown small mb-3">
                        <li><span>{{ __('Billing') }}</span><span>{{ __('Credit') }} · {{ $customer->credit_days }} {{ __('days') }}</span></li>
                        <li><span>{{ __('Consignor') }}</span><span class="text-end">{{ $customer->company_name }}</span></li>
                        <li><span>{{ __('Alerts') }}</span><span>WhatsApp + SMS</span></li>
                    </ul>
                    <button class="btn btn-amber btn-lg w-100" type="submit"><i class="bi bi-check2-circle me-1"></i>{{ __('Confirm booking') }}</button>
                    <div class="small text-steel mt-3"><i class="bi bi-info-circle me-1"></i>{{ __('You will get an AWB instantly; print the label from the shipment page.') }}</div>
                </div>
            </div>
        </div>
    </form>
@endsection
