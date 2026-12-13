@extends('internal.layout', ['team' => 'driver'])

@section('content')
    @php($p = $d->driverProfile)
    <div class="portal-top"><h1>{{ __('My documents') }}</h1></div>
    <div class="row g-3">
        <div class="col-xl-5">
            <div class="id-card">
                <div class="d-flex justify-content-between"><span class="brand-word">BAAZ<span class="brand-mark"></span></span><span class="small opacity-75">{{ __('DRIVER ID') }}</span></div>
                <div class="d-flex gap-3 align-items-center my-3">
                    <div class="avatar xl">{{ collect(explode(' ', $d->name))->map(fn ($x) => mb_substr($x, 0, 1))->take(2)->implode('') }}</div>
                    <div><div class="h4 mb-0 text-white">{{ $d->name }}</div><div class="small opacity-75">{{ $d->designation }}</div><div class="small opacity-75">{{ $d->employee_code }} · {{ __('since') }} {{ $p?->joined_on->format('M Y') }}</div></div>
                </div>
                <div class="d-flex justify-content-between small"><span>{{ $p?->homeBranch?->name }}</span><span><i class="bi bi-star-fill text-amber"></i> {{ number_format($p?->rating ?? 0, 1) }}</span></div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-6"><div class="kpi"><div class="k">{{ __('Trips done') }}</div><div class="v">{{ number_format($lifetime['trips']) }}</div></div></div>
                <div class="col-6"><div class="kpi"><div class="k">{{ __('Kilometres') }}</div><div class="v">{{ number_format($lifetime['km']) }}</div></div></div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="panel"><div class="panel-h"><h2>{{ __('Documents') }}</h2></div><div class="panel-b p-0">
                @foreach ([
                    [__('Driving licence'), $p?->licence_no.' · '.$p?->licence_class, $p?->licence_valid_until, 'person-vcard'],
                    [__('Medical fitness'), __('Form 1-A'), $p?->medical_valid_until, 'heart-pulse'],
                    [__('Vehicle'), $p?->vehicle_number.' · '.tr($p?->vehicleType, 'name'), null, 'truck-front'],
                    [__('Emergency contact'), $p?->emergency_contact, null, 'telephone-plus'],
                ] as [$label, $value, $until, $icon])
                    @php($soon = $until && $until->lte(now()->addDays(60)))
                    <div class="doc-row">
                        <i class="bi bi-{{ $icon }}"></i>
                        <div class="min-w-0"><div class="fw-bold">{{ $label }}</div><div class="small text-steel text-truncate">{{ $value }}</div></div>
                        @if ($until)<span class="badge {{ $soon ? 'text-bg-warning' : 'text-bg-success' }}">{{ $soon ? __('Renew by') : __('Valid till') }} {{ $until->format('d M Y') }}</span>@endif
                    </div>
                @endforeach
            </div></div>
            <p class="small text-steel mt-3"><i class="bi bi-info-circle me-1"></i>{{ __('To change a document, bring the original to your hub office. Your details are visible only to you, fleet and HR.') }}</p>
        </div>
    </div>
@endsection
