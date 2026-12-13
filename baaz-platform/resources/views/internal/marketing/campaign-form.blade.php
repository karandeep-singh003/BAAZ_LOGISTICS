<form method="post" action="{{ $action }}" class="row g-2">
    @csrf @if ($method !== 'post') @method($method) @endif
    <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Name') }}</label><input class="form-control" name="name" value="{{ old('name', $c?->name) }}" required maxlength="120"></div>
    <div class="col-md-3"><label class="form-label small fw-bold">{{ __('Channel') }}</label><select class="form-select" name="channel">@foreach (\App\Models\Campaign::CHANNELS as $k => $v)<option value="{{ $k }}" @selected(old('channel', $c?->channel) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label small fw-bold">{{ __('Status') }}</label><select class="form-select" name="status">@foreach (\App\Models\Campaign::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $c?->status ?? 'draft') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label small fw-bold">utm_campaign</label><input class="form-control font-monospace" name="utm_campaign" value="{{ old('utm_campaign', $c?->utm_campaign) }}" required pattern="[A-Za-z0-9_\-]+"></div>
    <div class="col-6 col-md-4"><label class="form-label small fw-bold">{{ __('Starts') }}</label><input class="form-control" type="date" name="starts_on" value="{{ old('starts_on', $c?->starts_on?->toDateString() ?? now()->toDateString()) }}" required></div>
    <div class="col-6 col-md-4"><label class="form-label small fw-bold">{{ __('Ends') }}</label><input class="form-control" type="date" name="ends_on" value="{{ old('ends_on', $c?->ends_on?->toDateString()) }}"></div>
    <div class="col-6 col-md-3"><label class="form-label small fw-bold">{{ __('Budget ₹') }}</label><input class="form-control" type="number" min="0" name="budget" value="{{ old('budget', $c?->budget ?? 0) }}" required></div>
    <div class="col-6 col-md-3"><label class="form-label small fw-bold">{{ __('Spend ₹') }}</label><input class="form-control" type="number" min="0" name="spend" value="{{ old('spend', $c?->spend ?? 0) }}"></div>
    <div class="col-6 col-md-3"><label class="form-label small fw-bold">{{ __('Impressions') }}</label><input class="form-control" type="number" min="0" name="impressions" value="{{ old('impressions', $c?->impressions ?? 0) }}"></div>
    <div class="col-6 col-md-3"><label class="form-label small fw-bold">{{ __('Clicks') }}</label><input class="form-control" type="number" min="0" name="clicks" value="{{ old('clicks', $c?->clicks ?? 0) }}"></div>
    <div class="col-12"><button class="btn btn-primary" type="submit">{{ $c ? __('Save changes') : __('Create campaign') }}</button></div>
</form>
