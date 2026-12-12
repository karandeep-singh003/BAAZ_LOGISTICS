<a href="{{ lroute('case-studies.show', $c->slug) }}" class="card-svc">
    <div class="d-flex justify-content-between align-items-center gap-2">
        <span class="badge-soft">{{ tr($c->industry, 'title') }}</span>
        <small class="text-steel">{{ $c->client_alias }}</small>
    </div>
    <h3 class="h5 mt-3" style="font-family:inherit;font-weight:800;line-height:1.3">{{ tr($c, 'title') }}</h3>
    <div class="d-flex flex-wrap gap-2 my-3">
        @foreach (array_slice($c->results ?? [], 0, 3) as $r)
            <div class="metric-pill flex-fill" style="min-width:120px"><strong class="fs-4">{{ $r['after'] }}</strong><span>{{ $r['label'] }} <span class="text-decoration-line-through opacity-75">({{ $r['before'] }})</span></span></div>
        @endforeach
    </div>
    <span class="link-arrow">{{ __('Read the story') }} <i class="bi bi-arrow-right"></i></span>
</a>
