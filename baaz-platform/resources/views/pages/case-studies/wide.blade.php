{{-- Full-width case study: photo · story · results. Used when a page has a single story to tell. --}}
<a href="{{ lroute('case-studies.show', $c->slug) }}" class="case-wide" data-reveal>
    <div class="cw-img" style="background-image:url('{{ img($c->image, 1024) }}')">
        <span class="badge-soft">{{ tr($c->industry, 'title') }}</span>
    </div>
    <div class="cw-body">
        <small class="text-steel">{{ $c->client_alias }}</small>
        <h3 class="h4 mt-2">{{ tr($c, 'title') }}</h3>
        @if ($sum = tr($c, 'summary'))<p class="text-steel mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($sum), 210) }}</p>@endif
        @if ($q = tr($c, 'quote'))
            <blockquote class="cw-quote"><i class="bi bi-quote"></i>{{ $q }}<footer>— {{ $c->quote_by }}</footer></blockquote>
        @endif
        <span class="link-arrow mt-auto">{{ __('Read the story') }} <i class="bi bi-arrow-right"></i></span>
    </div>
    <div class="cw-results">
        @foreach (array_slice($c->results ?? [], 0, 3) as $r)
            <div class="cw-metric">
                <strong>{{ $r['after'] }}</strong>
                <span>{{ $r['label'] }}</span>
                <em>{{ __('was') }} {{ $r['before'] }}</em>
            </div>
        @endforeach
    </div>
</a>
