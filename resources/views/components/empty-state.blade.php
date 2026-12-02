@props(['title' => 'No records found', 'description' => '', 'actionLabel' => null, 'actionUrl' => null, 'icon' => 'box'])
<div {{ $attributes->merge(['class' => 'py-12 px-6 text-center']) }}>
    <div class="w-12 h-12 rounded-full bg-[#F6F7FB] border border-[#E6E8F0] text-[#5B2BD6] mx-auto mb-3.5 flex items-center justify-center">
        @if($icon === 'check')
            <svg class="w-6 h-6 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        @elseif($icon === 'calendar')
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        @elseif($icon === 'flag')
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
        @else
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        @endif
    </div>
    <h3 class="text-base font-bold text-[#1F0B3D]">{{ $title }}</h3>
    @if($description)
        <p class="text-sm text-[#6B7280] mt-1 max-w-md mx-auto">{{ $description }}</p>
    @endif
    @if($actionLabel && $actionUrl)
        <div class="mt-4">
            <a href="{{ $actionUrl }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-bold bg-[#FF6B1A] hover:bg-[#E85A0C] text-white transition-colors">
                <span>{{ $actionLabel }}</span>
                <span aria-hidden="true">→</span>
            </a>
        </div>
    @endif
    {{ $slot }}
</div>
