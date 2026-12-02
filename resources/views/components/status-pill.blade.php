@props(['status', 'size' => 'md'])
@php
    $norm = strtoupper(trim($status ?? 'PENDING'));
    $sizeClasses = $size === 'sm' ? 'px-2.5 py-0.5 text-xs' : 'px-3 py-1 text-xs';
@endphp

@if($norm === 'APPROVED')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-semibold bg-sky-100 text-sky-800 border border-sky-200 {$sizeClasses}"]) }}>
        <svg class="w-3.5 h-3.5 shrink-0 text-sky-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <polyline points="20 6 9 17 4 12"/>
        </svg>
        <span>Approved</span>
    </span>
@elseif($norm === 'PENDING' || $norm === 'PENDING REVIEW')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-semibold bg-amber-100 text-amber-800 border border-amber-200 {$sizeClasses}"]) }}>
        <svg class="w-3.5 h-3.5 shrink-0 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/>
        </svg>
        <span>Pending Review</span>
    </span>
@elseif($norm === 'REJECTED')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-semibold bg-red-100 text-red-800 border border-red-200 {$sizeClasses}"]) }}>
        <svg class="w-3.5 h-3.5 shrink-0 text-red-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
        <span>Rejected</span>
    </span>
@elseif($norm === 'CANCELLED')
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-semibold bg-gray-100 text-gray-600 border border-gray-200 {$sizeClasses}"]) }}>
        <svg class="w-3.5 h-3.5 shrink-0 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/><line x1="5.7" y1="5.7" x2="18.3" y2="18.3"/>
        </svg>
        <span>Cancelled</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-semibold bg-purple-100 text-purple-800 border border-purple-200 {$sizeClasses}"]) }}>
        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <span>{{ ucfirst(strtolower($status)) }}</span>
    </span>
@endif