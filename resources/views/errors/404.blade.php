@extends('layouts.app')

@section('content')
<div class="error-page">
    <div class="error-page__top">
        <x-application-logo class="error-logo" />
        <div class="error-code">404</div>
        <div class="eyebrow">Page not found</div>
        <h1>We could not find that workspace page</h1>
    </div>
    <div class="error-page__body">
        <p class="lede">The link may be outdated, or the requested record may no longer be available.</p>
        <a class="button primary" href="{{ auth()->check() ? (auth()->user()->hasRole('admin') ? route('admin.users') : route('dashboard')) : route('login') }}">Return to workspace</a>
    </div>
</div>
@endsection
