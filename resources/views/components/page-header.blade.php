@props(['title', 'subtitle' => null, 'backUrl' => null, 'backLabel' => null])
<div {{ $attributes->merge(['class' => 'mb-6']) }}>
    @if($backUrl)
        <div>
            <x-back-link :href="$backUrl" :label="$backLabel ?: 'Back'" />
        </div>
    @endif
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight leading-tight">{{ $title }}</h1>
            @if($subtitle)
                <p class="text-sm text-[#6B7280] mt-1">{{ $subtitle }}</p>
            @endif
        </div>
        @if(isset($actions) || !$slot->isEmpty())
            <div class="flex items-center gap-3 shrink-0">
                {{ $actions ?? $slot }}
            </div>
        @endif
    </div>
</div>
