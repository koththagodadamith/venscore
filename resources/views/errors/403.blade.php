@extends('layouts.app')

@section('content')
@php($dashboardRoute = auth()->check() && auth()->user()->hasRole('admin') ? route('admin.users') : route('dashboard'))
<div class="error-page">
    <div class="error-page__top">
        <x-application-logo class="error-logo" />
        <div class="error-code">403</div>
        <div class="eyebrow">Access restricted</div>
        <h1>You do not have access to this workspace</h1>
    </div>
    <div class="error-page__body">
        <p class="lede">Your current role cannot open this page. Return to the workspace available to your account.</p>
        <a class="button primary" href="{{ $dashboardRoute }}">Back to authorized dashboard</a>
    </div>
</div>
@endsection
