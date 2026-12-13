@php($items = collect($s->journey())->map(fn ($j) => [
    'label' => __($j['label']),
    'icon' => $j['icon'],
    'state' => $j['state'],
    'sub' => e($j['place'] ?? '').($j['at'] ? '<br>'.($j['expected'] ? '<em>'.e(__('expected')).'</em> ' : '').e($j['at']->format('d M, h:i A')) : ''),
])->all())
<div class="journey-wrap">
    @include('partials.journey', ['items' => $items, 'per' => 3, 'variant' => 'track'])
    <div class="journey-legend small"><span class="lg-done">{{ __('Done') }}</span><span class="lg-current">{{ __('Now') }}</span><span class="lg-next">{{ __('Coming up') }}</span></div>
</div>
