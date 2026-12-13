@extends('layouts.portal', ['title' => __('My account')])

@section('content')
    <div class="portal-top"><h1>{{ __('My account') }}</h1></div>

    <div class="account-hero mb-4">
        <div class="avatar xl">{{ collect(explode(' ', \Illuminate\Support\Str::before($user->name, ' (')))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</div>
        <div class="min-w-0">
            <div class="h4 mb-0 text-white">{{ \Illuminate\Support\Str::before($user->name, ' (') }}</div>
            <div class="small opacity-75">{{ $user->email }} · {{ $c->company_name }}</div>
            <div class="small opacity-75">{{ __('Last sign-in') }}: {{ $user->last_login_at?->diffForHumans() ?? '—' }}</div>
        </div>
        <div class="ms-auto d-none d-md-flex gap-4 text-center">
            <div><strong>{{ $c->code }}</strong><span>{{ __('Customer code') }}</span></div>
            <div><strong>{{ $c->credit_days }}d</strong><span>{{ __('Credit') }}</span></div>
            <div><strong>{{ $tokens }}</strong><span>{{ __('API keys') }}</span></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7 d-grid gap-3 align-content-start">
            <div class="panel">
                <div class="panel-h"><h2><i class="bi bi-person me-1"></i>{{ __('Your details') }}</h2></div>
                <div class="panel-b">
                    <form method="post" action="{{ route('portal.account.update') }}" class="row g-3">
                        @csrf @method('patch')
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" for="aName">{{ __('Full name') }}</label>
                            <input class="form-control @error('name') is-invalid @enderror" id="aName" name="name" value="{{ old('name', $user->name) }}" {{ $user->canChangeName() ? '' : 'readonly' }} required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">
                                @if ($user->canChangeName())
                                    <i class="bi bi-exclamation-circle text-amber"></i> {{ __('You can change your name only once. It appears on PODs and invoices.') }}
                                @else
                                    <i class="bi bi-lock"></i> {{ __('Name already changed on :date. Ask your account manager for another change.', ['date' => $user->name_changed_at->format('d M Y')]) }}
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" for="aPhone">{{ __('Mobile') }}</label>
                            <input class="form-control @error('phone') is-invalid @enderror" id="aPhone" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="tel">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" for="aEmail">{{ __('Sign-in email') }}</label>
                            <input class="form-control @error('email') is-invalid @enderror" id="aEmail" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" for="aLocale">{{ __('Portal language') }}</label>
                            <select class="form-select" id="aLocale" name="locale">@foreach (config('baaz.locales') as $code => $l)<option value="{{ $code }}" @selected(old('locale', $user->locale) === $code)>{{ $l['native'] }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" for="aCur">{{ __('Current password') }} <span class="fw-normal text-steel">({{ __('only to change email') }})</span></label>
                            <input class="form-control @error('current_password') is-invalid @enderror" id="aCur" type="password" name="current_password" autocomplete="current-password">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>{{ __('Save details') }}</button></div>
                    </form>
                </div>
            </div>

            <div class="panel">
                <div class="panel-h"><h2><i class="bi bi-shield-lock me-1"></i>{{ __('Password') }}</h2></div>
                <div class="panel-b">
                    <form method="post" action="{{ route('portal.account.password') }}" class="row g-3">
                        @csrf @method('patch')
                        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('Current password') }}</label><input class="form-control @error('current_password', 'default') is-invalid @enderror" type="password" name="current_password" autocomplete="current-password" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('New password') }}</label><input class="form-control @error('password') is-invalid @enderror" type="password" name="password" autocomplete="new-password" minlength="10" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('Repeat new password') }}</label><input class="form-control" type="password" name="password_confirmation" autocomplete="new-password" required></div>
                        <div class="col-12 d-flex align-items-center gap-3"><button class="btn btn-outline-primary" type="submit">{{ __('Change password') }}</button><span class="small text-steel">{{ __('At least 10 characters with letters and numbers. Other devices will be signed out.') }}</span></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-5 d-grid gap-3 align-content-start">
            <div class="panel">
                <div class="panel-h"><h2><i class="bi bi-building me-1"></i>{{ __('Company') }}</h2><span class="small text-steel"><i class="bi bi-lock"></i> {{ __('managed by BAAZ') }}</span></div>
                <div class="panel-b">
                    <dl class="row small mb-0">
                        @foreach ([__('Company') => $c->company_name, 'GSTIN' => $c->gstin, __('Industry') => tr($c->industry, 'title'), __('Billing address') => $c->billing_address.', '.$c->city.', '.$c->state.' '.$c->pincode,
                            __('Billing contact') => $c->contact_name.' · '.$c->email, __('Credit terms') => $c->credit_days.' '.__('days').' · '.__('limit').' '.inr($c->credit_limit)] as $k => $v)
                            <dt class="col-4 text-steel fw-normal">{{ $k }}</dt><dd class="col-8">{{ $v }}</dd>
                        @endforeach
                    </dl>
                    <div class="ind-desk mt-3"><i class="bi bi-person-badge"></i><div><strong>{{ __('Your account manager') }}</strong><span class="text-white fw-bold">{{ $c->account_manager }}</span></div></div>
                    <div class="small text-steel mt-2">{{ __('To change company, GSTIN or billing details, write to your account manager (GST rules need a document check).') }}</div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2><i class="bi bi-people me-1"></i>{{ __('People on this account') }}</h2></div>
                <div class="panel-b p-0">
                    @foreach ($team as $t)
                        <div class="row-link"><div class="min-w-0"><div class="fw-bold text-truncate">{{ \Illuminate\Support\Str::before($t->name, ' (') }} @if ($t->id === $user->id)<span class="badge text-bg-light">{{ __('you') }}</span>@endif</div><div class="small text-steel text-truncate">{{ $t->email }}</div></div><div class="small text-steel text-end">{{ $t->last_login_at?->diffForHumans() ?? __('never signed in') }}</div></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
