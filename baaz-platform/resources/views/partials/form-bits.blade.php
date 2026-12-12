{{-- Shared by every public form: CSRF, honeypot + timing trap, and the DPDP consent block.
     @include('partials.form-bits', ['purpose' => 'lead_contact', 'marketing' => true]) --}}
@csrf
<input type="hidden" name="_t" value="{{ time() }}">
<div class="honey" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="consent-box mt-4">
    <div class="form-check">
        <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" name="consent" value="1" id="consent-{{ $purpose }}" required @checked(old('consent'))>
        <label class="form-check-label" for="consent-{{ $purpose }}">
            {{ __(\App\Services\ConsentRecorder::PURPOSES[$purpose]) }}.
            {{ __('I agree that BAAZ Logistics may use the details above for this purpose, as described in the') }}
            <a href="{{ lroute('legal', 'privacy') }}" target="_blank">{{ __('privacy notice') }}</a> (v{{ config('baaz.privacy_notice_version') }}).
            {{ __('I can withdraw consent at any time.') }}
        </label>
        @error('consent')<div class="invalid-feedback">{{ __('Please give consent so we can respond.') }}</div>@enderror
    </div>
    @if ($marketing ?? false)
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="marketing" value="1" id="mk-{{ $purpose }}" @checked(old('marketing'))>
            <label class="form-check-label" for="mk-{{ $purpose }}">{{ __('Optional: send me occasional offers and industry updates.') }}</label>
        </div>
    @endif
</div>
