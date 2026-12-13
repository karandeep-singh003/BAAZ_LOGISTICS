{{-- Full-page fallback for a pop-up card (direct link, new tab, no JavaScript). --}}
@extends('layouts.portal', ['title' => $title ?? ''])

@section('content')
    <a class="small" href="{{ $back }}"><i class="bi bi-arrow-left"></i> {{ __('Back') }}</a>
    <div class="panel mt-2"><div class="panel-b p-4">@include($partial)</div></div>
@endsection
