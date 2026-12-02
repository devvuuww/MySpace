@props([
    'variant' => 'dark',
    'size' => 'md',
])

@php
    $src = $variant === 'light'
        ? asset('assets/img/brand/myspace-logo-on-light.png')
        : asset('assets/img/brand/myspace-logo-transparent.png');

    $sizeClass = match ($size) {
        'sm' => 'h-7',
        'md' => 'h-9',
        'h-10' => 'h-10',
        'lg' => 'h-12',
        default => 'h-9',
    };
@endphp

<img src="{{ $src }}" alt="MySpace" {{ $attributes->merge(['class' => $sizeClass . ' w-auto']) }}>
