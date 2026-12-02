@props(['label', 'value', 'subtitle' => null, 'variant' => 'default'])
@php
    $accent = match($variant) {
        'danger', 'red' => 'border-l-4 border-l-red-500',
        'WARNING', 'amber' => 'border-l-4 border-l-amber-500',
        'success', 'green' => 'border-l-4 border-l-emerald-500',
        'primary', 'purple' => 'border-l-4 border-l-[#5B2BD6]',
        default => '',
    };
@endphp
<div {{ $attributes->merge(['class' => "bg-white border border-[#E6E8F0] rounded-[14px] p-5 {$accent}"]) }}>
    <div class="text-xs font-bold uppercase tracking-wider text-[#6B7280]">{{ $label }}</div>
    <div class="text-2xl font-extrabold text-[#1F0B3D] mt-1">{{ $value }}</div>
    @if($subtitle)
        <div class="text-xs text-[#6B7280] mt-1">{{ $subtitle }}</div>
    @endif
    {{ $slot }}
</div>
