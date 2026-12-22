@extends('layouts.app')

@section('content')
<div class="error-page">
    <div class="error-page__top">
        <x-application-logo class="error-logo" />
        <div class="error-code">422</div>
        <div class="eyebrow">Request not accepted</div>
        <h1>This change cannot be applied</h1>
    </div>
    <div class="error-page__body">
        <p class="lede">The submitted request is not valid for the current workflow state, so no changes were saved.</p>
        <a class="button primary" href="{{ auth()->check() ? (auth()->user()->hasRole('admin') ? route('admin.users') : route('dashboard')) : route('login') }}">Return to workspace</a>
    </div>
</div>
@endsection
