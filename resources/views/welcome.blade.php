@extends('layouts.app')

@section('content')
<div class="landing-shell">
    <div class="landing-shell__top">
        <x-application-logo class="landing-logo" />
        <div class="eyebrow">Supplier quotation evaluation</div>
        <h1>Decisions you can explain.</h1>
    </div>
    <div class="landing-shell__body">
        <p class="lede">Venscora LK brings quotation capture, evidence, weighted scoring and reviewer decisions into one controlled workspace.</p>
        @if(Route::has('login'))
            <a class="button primary" href="{{ route('login') }}">Sign in to workspace</a>
        @endif
    </div>
</div>
@endsection
