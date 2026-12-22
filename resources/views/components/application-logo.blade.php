@props([
    'variant' => 'primary',
    'icon' => false,
    'alt' => 'Venscora LK',
])

@php
    // The approved artwork is supplied as raster PNG so its gradients and typography remain exact.
    $asset = $icon ? 'images/branding/logo-icon.png' : 'images/branding/logo.png';
    $classes = trim('application-logo '.($icon ? 'application-logo--icon ' : '').($variant !== 'primary' ? 'application-logo--'.$variant.' ' : '').($attributes->get('class') ?? ''));
@endphp

<img src="{{ asset($asset) }}" class="{{ $classes }}" alt="{{ $icon ? '' : $alt }}" @if($icon) aria-hidden="true" @endif {{ $attributes->except('class') }}>
