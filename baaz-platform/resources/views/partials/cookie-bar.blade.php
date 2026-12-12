<div class="cookie-bar" data-cookie-bar role="dialog" aria-live="polite" aria-label="{{ __('Cookie choices') }}">
    <div class="d-flex flex-column flex-md-row gap-3 align-items-md-center">
        <div class="flex-grow-1">
            <strong class="text-white d-block mb-1"><i class="bi bi-cookie me-1 text-amber"></i>{{ __('Your privacy, your choice') }}</strong>
            {{ __('We use necessary cookies to run this site. With your consent we also use analytics to see which pages help visitors, and marketing cookies to measure our ads.') }}
            <a href="{{ lroute('legal', 'cookies') }}">{{ __('Cookie policy') }}</a>
            <div class="d-flex gap-3 mt-2 small">
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" checked disabled id="ckNec"><label class="form-check-label" for="ckNec">{{ __('Necessary') }}</label></div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="analytics" id="ckAn"><label class="form-check-label" for="ckAn">{{ __('Analytics') }}</label></div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="marketing" id="ckMk"><label class="form-check-label" for="ckMk">{{ __('Marketing') }}</label></div>
            </div>
        </div>
        <div class="d-flex flex-md-column gap-2 flex-none">
            <button class="btn btn-amber btn-sm" type="button" data-accept-all>{{ __('Accept all') }}</button>
            <button class="btn btn-ghost btn-sm text-white" type="button" data-save>{{ __('Save choice') }}</button>
            <button class="btn btn-link btn-sm text-white-50" type="button" data-reject>{{ __('Only necessary') }}</button>
        </div>
    </div>
</div>
