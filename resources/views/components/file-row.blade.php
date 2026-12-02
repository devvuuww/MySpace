@props(['name', 'meta' => '', 'url' => '#'])
<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 p-3.5 rounded-xl border border-[#E6E8F0] bg-[#F9FAFC] hover:bg-white transition-colors']) }}>
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-lg bg-[#F3EEFF] text-[#5B2BD6] flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
        </div>
        <div class="min-w-0">
            <div class="text-sm font-bold text-[#1F0B3D] truncate">{{ $name }}</div>
            @if($meta)
                <div class="text-xs text-[#6B7280] mt-0.5">{{ $meta }}</div>
            @endif
        </div>
    </div>
    <a href="{{ $url }}" class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-[#E6E8F0] bg-white text-xs font-bold text-[#5B2BD6] hover:bg-[#F3EEFF] transition-colors">
        View
    </a>
</div>
