@props(['tabs' => [], 'active' => 'all', 'rightText' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-[#E6E8F0] mb-6 gap-2']) }}>
    <nav class="flex items-center gap-1 overflow-x-auto" aria-label="Status filter tabs">
        @foreach($tabs as $key => $tab)
            @php
                $isActive = (string) $active === (string) $key;
                $label = is_array($tab) ? ($tab['label'] ?? ucfirst($key)) : $tab;
                $count = is_array($tab) ? ($tab['count'] ?? null) : null;
                $url = is_array($tab) ? ($tab['url'] ?? '#') : '#';
            @endphp
            <a href="{{ $url }}"
               class="px-4 py-2.5 text-sm font-semibold whitespace-nowrap border-b-2 transition-colors {{ $isActive ? 'border-[#FF6B1A] text-[#1F0B3D] font-bold' : 'border-transparent text-[#6B7280] hover:text-[#1F0B3D]' }}"
               @if($isActive) aria-current="page" @endif>
                {{ $label }}@if($count !== null) <span class="text-xs {{ $isActive ? 'text-[#FF6B1A]' : 'text-gray-400' }}">({{ $count }})</span>@endif
            </a>
        @endforeach
    </nav>
    @if($rightText)
        <div class="text-xs text-[#6B7280] pb-2 sm:pb-0">{{ $rightText }}</div>
    @endif
</div>
