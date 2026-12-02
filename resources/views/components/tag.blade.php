@props(['variant' => 'gray', 'icon' => null])
@php
    $styles = match($variant) {
        'qr', 'orange' => 'bg-[#FFF3EC] text-[#D9530F] border border-[#FFD8B8]',
        'setup', 'yellow', 'amber' => 'bg-amber-50 text-amber-800 border border-amber-300',
        'purple', 'primary' => 'bg-[#F3EEFF] text-[#5B2BD6] border border-[#DDD0FF]',
        'dark-purple' => 'bg-[#1F0B3D] text-white border border-[#1F0B3D]',
        'green', 'success' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'red', 'danger' => 'bg-red-50 text-red-700 border border-red-200',
        'blue' => 'bg-sky-50 text-sky-700 border border-sky-200',
        default => 'bg-gray-100 text-gray-700 border border-gray-200',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold {$styles}"]) }}>
    @if($icon === 'qr')
        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3z"/></svg>
    @elseif($icon === 'setup')
        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    @elseif($icon === 'pin')
        <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
    @endif
    {{ $slot }}
</span>
