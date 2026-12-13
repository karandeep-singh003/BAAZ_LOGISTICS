@extends('layouts.site', ['title' => __('Fleet & infrastructure'), 'description' => __('1,250+ owned vehicles, 3,800 partner trucks and 4.2 million sq ft of Grade-A warehousing across India.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Fleet & infrastructure'), 'image' => 'fleet-side',
        'title' => __('Real trucks. Real docks. Not a booking app.'),
        'lead' => __('BAAZ owns and runs its core fleet and warehouses, so the standard you are promised is the standard you get.'),
        'crumbs' => [[__('Company'), lroute('about')], [__('Fleet & infrastructure'), null]],
    ])

    <section class="stats-band"><div class="container py-3"><div class="row">
        @foreach (['stat_fleet', 'stat_partner_fleet', 'stat_warehouse', 'stat_hubs'] as $k)@php($st = setting($k))<div class="col-6 col-lg-3 stat"><div class="num">{{ $st['value'] }}</div><div class="lbl">{{ __($st['label']) }}</div></div>@endforeach
    </div></div></section>

    <section class="section">
        <div class="container">
            <div class="row g-4 mb-5">
                @foreach (['fleet-front' => __('32 ft MXL container, BS-VI'), 'fleet-rear' => __('Tamper-evident sealed doors'), 'fleet-cab' => __('Day cab, AIS-140 GPS + panic button'), 'fleet-wheel' => __('Tyre-pressure checks before every trip')] as $img => $cap)
                    <div class="col-6 col-lg-3" data-reveal="{{ $loop->index }}">
                        <figure class="mb-0"><img class="ratio-photo" src="{{ img($img, 640) }}" alt="{{ $cap }}" loading="lazy"><figcaption class="small text-steel mt-2">{{ $cap }}</figcaption></figure>
                    </div>
                @endforeach
            </div>

            <span class="kicker">{{ __('The fleet') }}</span>
            <h2 class="mt-3 mb-4">{{ __('The right body for every load.') }}</h2>
            <div class="table-responsive border rounded-4">
                <table class="table table-portal align-middle mb-0">
                    <thead><tr><th>{{ __('Vehicle') }}</th><th>{{ __('Payload') }}</th><th>{{ __('Body') }}</th><th>{{ __('Volume') }}</th><th class="text-end">{{ __('Own') }}</th><th class="text-end">{{ __('Partner') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($vehicles as $v)
                        <tr>
                            <td class="fw-bold">@if ($v->is_ev)<i class="bi bi-lightning-charge-fill text-success me-1"></i>@elseif ($v->is_reefer)<i class="bi bi-snow text-info me-1"></i>@else<i class="bi bi-truck text-primary me-1"></i>@endif{{ tr($v, 'name') }}</td>
                            <td>{{ rtrim(rtrim(number_format($v->capacity_tonnes, 2), '0'), '.') }} t</td>
                            <td>{{ $v->body_length_ft }} ft</td>
                            <td>{{ number_format($v->volume_cft) }} cft</td>
                            <td class="text-end font-display">{{ number_format($v->fleet_count) }}</td>
                            <td class="text-end text-steel">{{ number_format($v->attached_count) }}</td>
                            <td class="text-end"><a class="small fw-bold" href="{{ lroute('quote') }}">{{ __('Quote') }}</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="section bg-paper">
        <div class="container">
            <span class="kicker">{{ __('Infrastructure') }}</span>
            <h2 class="mt-3 mb-5">{{ __('Warehouses, hubs and cold rooms.') }}</h2>
            <div class="row g-4">
                @foreach ($facilities as $f)
                    <div class="col-md-6 col-lg-3" data-reveal="{{ $loop->index % 4 }}">
                        <div class="bg-white border rounded-4 overflow-hidden h-100">
                            <img class="w-100" style="aspect-ratio:16/10;object-fit:cover" src="{{ img($f->image, 640) }}" alt="" loading="lazy">
                            <div class="p-3">
                                <span class="badge-soft text-uppercase">{{ str_replace('-', ' ', $f->type) }}</span>
                                <h3 class="h6 mt-2 mb-1" style="font-family:inherit;font-weight:800">{{ $f->name }}</h3>
                                <div class="small text-steel mb-2">{{ $f->city }}, {{ $f->state }}</div>
                                <div class="d-flex gap-3 small"><span><strong>{{ number_format($f->area_sqft) }}</strong> sq ft</span><span><strong>{{ $f->docks }}</strong> {{ __('docks') }}</span></div>
                                @if ($f->temperature_range)<div class="small mt-1 text-info"><i class="bi bi-thermometer-snow"></i> {{ $f->temperature_range }}</div>@endif
                                <div class="small text-steel mt-2">{{ implode(' · ', array_slice($f->features ?? [], 0, 3)) }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-7"><div class="media-frame fleet-frame"><img src="{{ img('gate-barrier', 1600) }}" srcset="{{ img('gate-barrier', 1024) }} 1024w, {{ img('gate-barrier', 1600) }} 1600w" sizes="(max-width: 992px) 100vw, 58vw" alt="{{ __('BAAZ hub gate with barrier and security') }}" loading="lazy" style="min-height:420px;object-fit:cover">
                    <div class="fleet-chip c1"><i class="bi bi-camera-video"></i><strong>24×7</strong><span>{{ __('CCTV, 90-day retention') }}</span></div>
                    <div class="fleet-chip c2"><i class="bi bi-upc-scan"></i><strong>ANPR</strong><span>{{ __('digital gate passes') }}</span></div>
                </div></div>
                <div class="col-lg-5">
                    <span class="kicker">{{ __('Safety & security') }}</span>
                    <h2 class="mt-3 mb-4 fleet-title">{{ __('Every gate, every truck, every driver: accounted for.') }}</h2>
                    <div class="feature-rows">
                        <div><i class="bi bi-sign-stop"></i><p><strong>{{ __('Controlled gates') }}</strong>{{ __('Boom-barrier gates with ANPR cameras and digital gate passes') }}</p></div>
                        <div><i class="bi bi-camera-video"></i><p><strong>{{ __('Always watched') }}</strong>{{ __('24×7 CCTV with 90-day retention at every hub and warehouse') }}</p></div>
                        <div><i class="bi bi-moon-stars"></i><p><strong>{{ __('Rested drivers') }}</strong>{{ __('Driver fatigue rules: max 10 driving hours, mandatory rest halts') }}</p></div>
                        <div><i class="bi bi-wrench-adjustable"></i><p><strong>{{ __('Fit vehicles') }}</strong>{{ __('Monthly vehicle fitness audits and tyre-pressure checks') }}</p></div>
                        <div><i class="bi bi-fire"></i><p><strong>{{ __('Fire safe') }}</strong>{{ __('Fire NOC, sprinklers and hydrant systems at all Grade-A sites') }}</p></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @include('partials.cta')
@endsection
