@extends('internal.layout', ['team' => 'driver'])

@section('content')
    <div class="portal-top"><h1>{{ __('My trips') }} <span class="text-steel fs-5">{{ $trips->total() }}</span></h1></div>
    <div class="btn-group btn-group-sm mb-3 flex-wrap">
        <a class="btn {{ ! request('status') ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}">{{ __('All') }}</a>
        @foreach (\App\Models\DriverTrip::STATUSES as $k => [$l])
            <a class="btn {{ request('status') === $k ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}">{{ __($l) }}</a>
        @endforeach
    </div>
    <div class="trip-grid">
        @foreach ($trips as $t)
            @include('internal.driver.trip-card', ['t' => $t, 'actions' => true])
        @endforeach
    </div>
    <div class="mt-3">{{ $trips->links() }}</div>
@endsection
