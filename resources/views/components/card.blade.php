@props(['padding' => 'p-6', 'topBorder' => false])
@php
    $borderClass = $topBorder ? 'border-t-[3px] border-t-[#5B2BD6]' : '';
@endphp
<div {{ $attributes->merge(['class' => "bg-white border border-[#E6E8F0] rounded-[14px] shadow-[0_1px_2px_rgba(16,24,40,0.03)] {$borderClass} {$padding}"]) }}>
    {{ $slot }}
</div>
