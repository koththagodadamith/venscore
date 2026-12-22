@extends('layouts.app')

@section('content')
<div class="error-page">
    <div class="error-page__top">
        <x-application-logo class="error-logo" />
        <div class="error-code">500</div>
        <div class="eyebrow">Temporary service problem</div>
        <h1>Venscora LK could not complete that request</h1>
    </div>
    <div class="error-page__body">
        <p class="lede">Nothing in this page exposes internal details. Return to your workspace and try again.</p>
        <a class="button primary" href="{{ auth()->check() ? (auth()->user()->hasRole('admin') ? route('admin.users') : route('dashboard')) : route('login') }}">Return to workspace</a>
    </div>
</div>
@endsection
