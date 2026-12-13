<div class="dm">
    <div class="dm-head"><div><div class="small text-steel">{{ __('Edit pickup') }}</div><h2 class="dm-title">{{ $p->reference }}</h2></div></div>
    <form method="post" action="{{ route('portal.pickups.update', $p) }}" class="row g-3" data-detail-form>
        @csrf @method('patch')
        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Pickup date') }}</label><input class="form-control" type="date" name="pickup_date" min="{{ today()->toDateString() }}" max="{{ today()->addDays(30)->toDateString() }}" value="{{ $p->pickup_date->toDateString() }}" required></div>
        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Slot') }}</label><select class="form-select" name="slot">@foreach (['09-12' => '9 AM – 12 PM', '12-15' => '12 – 3 PM', '15-18' => '3 – 6 PM'] as $k => $v)<option value="{{ $k }}" @selected($p->slot === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Contact name') }}</label><input class="form-control" name="name" value="{{ $p->name }}" required maxlength="120"></div>
        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('Contact phone') }}</label><input class="form-control" name="phone" value="{{ $p->phone }}" required maxlength="20"></div>
        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('Pieces') }}</label><input class="form-control" type="number" min="1" max="9999" name="pieces" value="{{ $p->pieces }}" required></div>
        <div class="col-md-4"><label class="form-label small fw-bold">{{ __('Weight (kg)') }}</label><input class="form-control" type="number" min="0" step="0.1" name="weight" value="{{ $p->weight }}"></div>
        <div class="col-12"><label class="form-label small fw-bold">{{ __('Notes for the driver') }}</label><textarea class="form-control" name="notes" rows="2" maxlength="500">{{ $p->notes }}</textarea></div>
        <div class="col-12 dm-actions">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>{{ __('Save changes') }}</button>
            <a class="btn btn-light" href="{{ route('portal.pickups.show', $p) }}" data-detail>{{ __('Cancel') }}</a>
        </div>
    </form>
</div>
