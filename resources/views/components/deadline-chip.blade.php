@props(['days' => 3, 'suffix' => ''])
@php
    $daysInt = (int) $days;
    $isH5 = $daysInt >= 5;
    $classes = $isH5
        ? 'bg-sky-100 text-sky-800 border border-sky-200'
        : 'bg-gray-100 text-gray-700 border border-gray-200';
    $label = 'H-' . $daysInt . ($suffix ? ' ' . $suffix : '');
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold tracking-tight {$classes}"]) }}>
    {{ $label }}
</span>
