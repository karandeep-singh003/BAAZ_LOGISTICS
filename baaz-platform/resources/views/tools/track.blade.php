@extends('layouts.site', ['title' => __('Track your shipment'), 'description' => __('Track BAAZ Logistics shipments by AWB, LR or docket number. Track up to 25 shipments at once.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Tracking'), 'image' => 'road-truck', 'compact' => true,
        'title' => __('Where is my shipment?'),
        'lead' => __('Enter AWB, LR or docket numbers: one or many (up to 25), separated by commas or new lines.'),
        'crumbs' => [[__('Track'), null]],
    ])

    <section class="section pt-5">
        <div class="container">
            <form action="{{ lroute('track') }}" method="get" class="form-card mb-5" data-track-form>
                <div class="row g-3 align-items-end">
                    <div class="col-lg-9">
                        <label class="form-label" for="numbers">{{ __('AWB / LR / docket numbers') }}</label>
                        <textarea class="form-control big-input" id="numbers" name="numbers" rows="2" placeholder="BZ1234567890, LR2612000451…" required>{{ $numbers->implode(', ') }}</textarea>
                        <div class="small text-steel mt-1"><span data-track-count></span>
                            @if ($numbers->isEmpty() && $sample->isNotEmpty())
                                {{ __('Try a demo number:') }} @foreach ($sample as $a)<a href="{{ lroute('track', ['numbers' => $a]) }}" class="fw-bold me-2">{{ $a }}</a>@endforeach
                                <a href="{{ lroute('track', ['numbers' => $sample->implode(',')]) }}">({{ __('all three') }})</a>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-3"><button class="btn btn-primary btn-lg w-100 btn-icon justify-content-center" type="submit"><i class="bi bi-search"></i>{{ __('Track') }}</button></div>
                </div>
            </form>

            @foreach ($results as $r)
                @php($s = $r['shipment'])
                @if (! $s)
                    <div class="alert alert-warning rounded-4 d-flex gap-3"><i class="bi bi-question-circle fs-4"></i><div><strong>{{ $r['number'] }}</strong>: {{ __('we could not find this number. Please check it, or call us if it was booked in the last hour.') }}</div></div>
                    @continue
                @endif
                <article class="form-card mb-4" data-reveal>
                    <div class="d-flex flex-wrap justify-content-between gap-3 align-items-start">
                        <div>
                            <div class="small text-steel">{{ $s->serviceLabel() }}{{ $s->lr_number ? ' · LR '.$s->lr_number : '' }}</div>
                            <h2 class="h3 mb-1">{{ $s->awb }}</h2>
                            <div class="fs-5 fw-semibold">{{ $s->origin_city }} <i class="bi bi-arrow-right text-amber mx-1"></i> {{ $s->destination_city }}</div>
                        </div>
                        <div class="text-lg-end">
                            <span class="status-badge s-{{ $s->status }} fs-6"><i class="bi bi-{{ $s->statusIcon() }}"></i>{{ $s->statusLabel() }}</span>
                            <div class="mt-2 small text-steel">
                                @if ($s->isDelivered())
                                    {{ __('Delivered') }} {{ $s->delivered_at->format('d M Y, h:i A') }}@if ($s->maskedReceiver()) · {{ __('received by') }} {{ $s->maskedReceiver() }}@endif
                                @else
                                    {{ __('Expected by') }} <strong class="text-dark">{{ $s->expected_delivery_at?->format('D, d M') }}</strong>
                                @endif
                            </div>
                        </div>
                    </div>

                    @php($step = $s->step())
                    <div class="progress-steps">
                        <div class="bar" style="width: {{ max(0, ($step - 1) / 5 * 92) }}%"></div>
                        @foreach (['booked' => 'journal-check', 'picked_up' => 'box-seam', 'in_transit' => 'truck', 'at_hub' => 'building', 'out_for_delivery' => 'signpost-split', 'delivered' => 'check2'] as $st => $ico)
                            @php($n = \App\Models\Shipment::STATUSES[$st]['step'])
                            <div class="step {{ $n < $step || $s->isDelivered() ? 'done' : ($n === $step ? 'current' : '') }}"><i class="bi bi-{{ $ico }}"></i>{{ __(\App\Models\Shipment::STATUSES[$st]['label']) }}</div>
                        @endforeach
                    </div>

                    <div class="row g-4 mt-2">
                        <div class="col-lg-7">
                            <ol class="timeline mt-3">
                                @foreach ($s->events as $i => $e)
                                    <li class="{{ $e->status === 'exception' ? 'warn' : ($i === 0 && ! $s->isDelivered() ? 'current' : 'done') }}">
                                        <span class="dot"><i class="bi bi-{{ $e->status === 'exception' ? 'exclamation' : 'check' }}"></i></span>
                                        <div class="what">{{ $e->description }}</div>
                                        <div class="when">{{ $e->location }} · {{ $e->occurred_at->format('d M Y, h:i A') }}</div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                        <div class="col-lg-5">
                            <div class="bg-paper rounded-4 p-4">
                                <dl class="row small mb-0">
                                    <dt class="col-5 text-steel fw-normal">{{ __('Consignee') }}</dt><dd class="col-7">{{ $s->maskedConsignee() }}</dd>
                                    <dt class="col-5 text-steel fw-normal">{{ __('Pieces') }}</dt><dd class="col-7">{{ $s->pieces }}</dd>
                                    <dt class="col-5 text-steel fw-normal">{{ __('Booked') }}</dt><dd class="col-7">{{ $s->booked_at->format('d M Y') }}</dd>
                                    @if ($s->is_temperature_controlled)<dt class="col-5 text-steel fw-normal">{{ __('Temperature') }}</dt><dd class="col-7"><i class="bi bi-thermometer-snow text-info"></i> {{ $s->temperature_range }}</dd>@endif
                                </dl>
                                @unless ($s->isDelivered())
                                    <hr>
                                    <form method="post" action="{{ lroute('track.subscribe') }}">
                                        @csrf
                                        <input type="hidden" name="awb" value="{{ $s->awb }}">
                                        <label class="form-label small" for="ph{{ $s->id }}"><i class="bi bi-whatsapp text-success me-1"></i>{{ __('Get updates on WhatsApp / SMS') }}</label>
                                        <div class="input-group input-group-sm">
                                            <input class="form-control" id="ph{{ $s->id }}" name="phone" placeholder="{{ __('Mobile number') }}" required>
                                            <button class="btn btn-success" type="submit">{{ __('Notify me') }}</button>
                                        </div>
                                        <div class="form-check small mt-2"><input class="form-check-input" type="checkbox" name="consent" value="1" id="cs{{ $s->id }}" required><label class="form-check-label" for="cs{{ $s->id }}">{{ __('Send updates for this shipment to this number.') }} <a href="{{ lroute('legal', 'privacy') }}">{{ __('Privacy') }}</a></label></div>
                                        @error('phone')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                                    </form>
                                @endunless
                                <div class="small text-steel mt-3"><i class="bi bi-lock me-1"></i>{{ __('Full consignee details and POD are available in the customer portal.') }}</div>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach

            @if ($numbers->isEmpty())
                <div class="row g-4">
                    @foreach ([['phone', __('Call 1800 210 2229'), __('Toll-free, 8 AM to 9 PM, in Hindi, English and Punjabi.')], ['person-circle', __('Customer portal'), __('Business accounts track every shipment, download PODs and export MIS.')], ['code-slash', __('Tracking API'), __('Pull status into your ERP or send it to your customers automatically.')]] as [$ico, $t, $d])
                        <div class="col-md-4"><div class="tile"><i class="bi bi-{{ $ico }} ico"></i><h4>{{ $t }}</h4><p>{{ $d }}</p></div></div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
