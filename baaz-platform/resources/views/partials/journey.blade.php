{{--
  Serpentine "board-game" path. Items: [['label','sub','icon','state' => done|current|warn|next, 'badge' => optional floating text]]
  @include('partials.journey', ['items' => [...], 'per' => 3, 'variant' => 'track|story'])
--}}
@php($per = $per ?? 3)
@php($rows = array_chunk($items, $per))
<div class="journey j-{{ $variant ?? 'track' }}" style="--per: {{ $per }}">
    @foreach ($rows as $r => $row)
        @php($nextFirst = $rows[$r + 1][0] ?? null)
        <div class="j-row {{ $r % 2 ? 'rev' : '' }} {{ $nextFirst ? 'has-curve curve-'.($nextFirst['state'] === 'next' ? 'next' : 'done') : '' }}">
            @foreach ($row as $k => $it)
                <div class="j-stop st-{{ $it['state'] }} {{ $k === 0 ? 'first' : '' }} {{ $r === 0 && $k === 0 ? 'origin' : '' }}" data-reveal="{{ ($r * $per + $k) % 4 }}">
                    @if (! empty($it['badge']))<span class="j-badge">{{ $it['badge'] }}</span>@endif
                    <span class="j-dot"><i class="bi bi-{{ $it['state'] === 'current' ? 'truck' : ($it['state'] === 'warn' ? 'exclamation-lg' : ($it['state'] === 'done' ? 'check-lg' : $it['icon'])) }}"></i></span>
                    <div class="j-label">
                        <strong>{{ $it['label'] }}</strong>
                        @if (! empty($it['sub']))<small>{!! $it['sub'] !!}</small>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
