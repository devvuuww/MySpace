@props([
    'src' => null,
    'alt' => '',
    'class' => '',
    'fallbackClass' => '',
])

@php
    $normalizedSrc = is_string($src) ? ltrim(trim($src), '/') : '';
    $hasFile = $normalizedSrc !== '' && file_exists(public_path($normalizedSrc));
@endphp

@if($hasFile)
    <img src="{{ asset($normalizedSrc) }}" alt="{{ $alt }}" loading="lazy" class="{{ $class }}">
@else
    <div role="img"
         aria-label="{{ $alt }}"
         class="flex items-center justify-center text-center text-xs font-medium text-gray-400 bg-gray-50 border border-dashed border-gray-300 select-none {{ $class }} {{ $fallbackClass }}">
        Image not found
    </div>
@endif
