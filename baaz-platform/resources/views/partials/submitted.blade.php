{{-- Success panel after a form post; also fires the conversion event for GA4 / GTM. --}}
@if ($s = session('submitted'))
    <div class="alert alert-success border-0 rounded-4 p-4 d-flex gap-3 align-items-start mb-4" role="status"
         data-conversion="{{ $s['event'] }}" data-params='@json(['reference' => $s['reference']])'>
        <i class="bi bi-check-circle-fill fs-3 text-success"></i>
        <div>
            <div class="fw-bold fs-5 mb-1">{{ __('Received') }} · {{ $s['reference'] }}</div>
            <div>{{ $s['message'] }}</div>
        </div>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger border-0 rounded-4" role="alert">
        <strong>{{ __('Please check the highlighted fields.') }}</strong>
    </div>
@endif
