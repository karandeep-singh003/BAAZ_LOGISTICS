{{-- @include('partials.page-hero', ['kicker' => .., 'title' => .., 'lead' => .., 'image' => 'fleet-front', 'crumbs' => [[label, url], ...]]) --}}
<section class="page-hero {{ $compact ?? false ? 'compact' : '' }}">
    @if (! empty($image))
        <div class="bg" style="background-image:url('{{ img($image, 1600) }}')"></div>
    @endif
    <div class="container">
        @if (! empty($crumbs))
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ lroute('home') }}">{{ __('Home') }}</a></li>
                    @foreach ($crumbs as [$label, $url])
                        <li class="breadcrumb-item {{ $url ? '' : 'active' }}" @if (! $url) aria-current="page" @endif>
                            @if ($url)<a href="{{ $url }}">{{ $label }}</a>@else{{ $label }}@endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        @if (! empty($kicker))<span class="kicker on-dark">{{ $kicker }}</span>@endif
        <h1 class="mt-3 mb-3 text-balance">{{ $title }}</h1>
        @if (! empty($lead))<p class="lead mb-0">{{ $lead }}</p>@endif
        {{ $slot ?? '' }}
        @isset($actions)
            <div class="d-flex flex-wrap gap-2 mt-4">{!! $actions !!}</div>
        @endisset
    </div>
</section>
@if (! empty($crumbs))
    @push('head')
        <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode([
            '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
            'itemListElement' => collect([[__('Home'), lroute('home')], ...$crumbs])->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?: url()->current()])->all(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush
@endif
