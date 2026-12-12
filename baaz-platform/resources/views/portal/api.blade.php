@extends('layouts.portal', ['title' => __('API keys')])

@section('content')
    <div class="portal-top"><h1>{{ __('API keys') }}</h1><a class="btn btn-outline-primary btn-sm" href="{{ lroute('developers') }}" target="_blank"><i class="bi bi-book me-1"></i>{{ __('API documentation') }}</a></div>

    @if (session('new_token'))
        <div class="alert alert-success rounded-4">
            <div class="fw-bold mb-2"><i class="bi bi-key me-1"></i>{{ __('Your new API key. Copy it now: it will not be shown again.') }}</div>
            <div class="input-group"><input class="form-control font-monospace" readonly value="{{ session('new_token') }}"><button class="btn btn-success" type="button" data-copy="{{ session('new_token') }}"><i class="bi bi-clipboard"></i></button></div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Active keys') }}</h2></div>
                <div class="table-responsive">
                    <table class="table table-portal align-middle">
                        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Scopes') }}</th><th>{{ __('Created') }}</th><th>{{ __('Last used') }}</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($tokens as $t)
                            <tr>
                                <td class="fw-bold">{{ $t->name }}</td>
                                <td class="small">{{ implode(', ', $t->abilities) }}</td>
                                <td class="small text-steel">{{ $t->created_at->format('d M Y') }}</td>
                                <td class="small text-steel">{{ $t->last_used_at?->diffForHumans() ?? __('never') }}</td>
                                <td class="text-end">
                                    <form method="post" action="{{ route('portal.api.revoke', $t->id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Revoke') }}</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-steel py-4">{{ __('No keys yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="panel">
                <div class="panel-h"><h2>{{ __('Create a key') }}</h2></div>
                <form class="panel-b" method="post" action="{{ route('portal.api.create') }}">
                    @csrf
                    <label class="form-label" for="kn">{{ __('Name (where will you use it?)') }}</label>
                    <input class="form-control mb-3" id="kn" name="name" placeholder="{{ __('e.g. SAP production') }}" required maxlength="60">
                    <button class="btn btn-primary w-100" type="submit">{{ __('Create key') }}</button>
                    <p class="small text-steel mt-3 mb-0">{{ __('Keys can book and read shipments for your account only. Store them in your server’s secret manager, never in a browser or mobile app.') }}</p>
                </form>
            </div>
        </div>
    </div>
@endsection
