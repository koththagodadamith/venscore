@extends('layouts.app')

@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-card__header">
            <x-application-logo class="auth-logo" />
            <div class="eyebrow">Secure workspace access</div>
            <h1>Sign in to quotation evaluation</h1>
            <p class="lede">Access your assigned buyer, reviewer or administrator workspace.</p>
        </div>
        <div class="auth-card__body">
            <form method="POST" action="{{ route('login.store') }}" class="stack">
                @csrf
                <label>Email<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
                <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
                <label class="checkbox"><input type="checkbox" name="remember"> Keep me signed in</label>
                <button class="button primary" type="submit">Sign in</button>
            </form>
            <p class="auth-footnote">Accounts are created and managed by an administrator.</p>
        </div>
    </div>
</div>
@endsection
