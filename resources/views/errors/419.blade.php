@extends('layouts.app')

@section('content')
<div class="error-page">
    <div class="error-page__top">
        <x-application-logo class="error-logo" />
        <div class="error-code">419</div>
        <div class="eyebrow">Session expired</div>
        <h1>Please refresh and try again</h1>
    </div>
    <div class="error-page__body">
        <p class="lede">Your form session expired for security. No changes were saved.</p>
        <a class="button primary" href="{{ auth()->check() ? (auth()->user()->hasRole('admin') ? route('admin.users') : route('dashboard')) : route('login') }}">Return to workspace</a>
    </div>
</div>
@endsection
