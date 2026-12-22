<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0d2e48">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <title>{{ $title ?? 'Venscora LK' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@auth
    @php($isAdmin = auth()->user()->hasRole('admin'))
    <header class="site-header">
        <div class="site-header__inner">
            <a class="brand-link" href="{{ $isAdmin ? route('admin.users') : route('dashboard') }}" aria-label="Venscora LK {{ $isAdmin ? 'user administration' : 'dashboard' }}">
                <x-application-logo class="brand-logo" />
            </a>
            <span class="workspace-title">{{ $isAdmin ? 'Account administration' : 'Quotation evaluation workspace' }}</span>
            <div class="user-area">
                <div class="user-meta">
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <span class="role-chip">{{ ucfirst(auth()->user()->role) }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="link-button" type="submit">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Sign out</span>
                    </button>
                </form>
            </div>
        </div>
    </header>
    <nav class="primary-nav" aria-label="Main navigation">
        <div class="primary-nav__inner">
        @if($isAdmin)
            <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Users</span>
            </a>
            <span class="nav-note">Administrator access is limited to account management</span>
        @else
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('suppliers.index') }}" @if(request()->routeIs('suppliers.*')) aria-current="page" @endif>
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h1"/><path d="M9 13h1"/><path d="M9 17h1"/></svg>
                <span>Suppliers</span>
            </a>
            <a href="{{ route('rounds.index') }}" @if(request()->routeIs('rounds.*')) aria-current="page" @endif>
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h4"/></svg>
                <span>Quotation rounds</span>
            </a>
            <span class="nav-note">Reports open from a saved run</span>
        @endif
        </div>
    </nav>
@endauth

<main class="page-shell">
    @if(session('success'))
        <div class="alert success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please review the form.</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="site-footer__inner">
        <span>Venscora LK <span aria-hidden="true">·</span> CSE5015 quotation evaluation</span>
        <span>Controlled procurement evaluation workspace</span>
    </div>
</footer>
</body>
</html>
