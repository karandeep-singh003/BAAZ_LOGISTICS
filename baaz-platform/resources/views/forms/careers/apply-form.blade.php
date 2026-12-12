{{-- Driver-friendly application: few fields, big inputs, works in every language. --}}
@include('partials.submitted')
<form method="post" action="{{ lroute('careers.apply') }}" enctype="multipart/form-data" class="form-card">
    @if ($job)<input type="hidden" name="job_opening_id" value="{{ $job->id }}">@endif
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="aN">{{ __('Your name') }}</label><input class="form-control form-control-lg @error('name') is-invalid @enderror" id="aN" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
        <div class="col-md-6"><label class="form-label" for="aP">{{ __('Mobile number') }}</label><input class="form-control form-control-lg @error('phone') is-invalid @enderror" id="aP" name="phone" value="{{ old('phone') }}" required inputmode="tel" autocomplete="tel">@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="aC">{{ __('Your city') }}</label><input class="form-control form-control-lg" id="aC" name="city" value="{{ old('city') }}" required></div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="aL">{{ __('Licence') }}</label>
            <select class="form-select form-select-lg" id="aL" name="license_type">
                <option value="">{{ __('None') }}</option>
                @foreach (['LMV', 'HMV', 'HGMV', 'HPMV', 'HTV'] as $l)<option @selected(old('license_type', $job?->category === 'driver' ? 'HMV' : '') === $l)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-3"><label class="form-label" for="aX">{{ __('Experience (years)') }}</label><input class="form-control form-control-lg" id="aX" type="number" min="0" max="45" name="experience_years" value="{{ old('experience_years', 3) }}" required></div>
        <div class="col-12"><label class="form-label" for="aR">{{ __('Routes you know (optional)') }}</label><input class="form-control" id="aR" name="preferred_routes" value="{{ old('preferred_routes') }}" placeholder="{{ __('e.g. Ludhiana – Delhi – Jaipur') }}"></div>
        <div class="col-12"><label class="form-label" for="aF">{{ __('Photo of licence or CV (optional)') }}</label><input class="form-control" id="aF" type="file" name="resume" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></div>
    </div>
    <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" role="switch" name="whatsapp_opt_in" value="1" id="aWa" checked><label class="form-check-label" for="aWa"><i class="bi bi-whatsapp text-success"></i> {{ __('Contact me on WhatsApp') }}</label></div>
    @include('partials.form-bits', ['purpose' => 'careers'])
    <button class="btn btn-amber btn-lg w-100 mt-4" type="submit"><i class="bi bi-send me-2"></i>{{ __('Send application') }}</button>
    <p class="small text-steel text-center mt-3 mb-0"><i class="bi bi-telephone me-1"></i>{{ __('Or call our hiring line: :phone', ['phone' => '1800 210 2230']) }}</p>
</form>
