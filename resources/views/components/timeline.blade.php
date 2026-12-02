@props(['items' => []])
<div {{ $attributes->merge(['class' => 'relative pl-6 space-y-5 before:content-[""] before:absolute before:left-[9px] before:top-2 before:bottom-2 before:w-[2px] before:bg-[#E6E8F0]']) }}>
    @foreach($items as $item)
        @php
            $dotColor = match($item['color'] ?? 'gray') {
                'green', 'APPROVED' => 'bg-emerald-500 ring-emerald-100',
                'red', 'REJECTED' => 'bg-red-500 ring-red-100',
                'purple', 'review', 'PENDING' => 'bg-[#5B2BD6] ring-purple-100',
                'orange' => 'bg-[#FF6B1A] ring-orange-100',
                default => 'bg-gray-400 ring-gray-100',
            };
            $titleColor = ($item['color'] ?? '') === 'red' || ($item['color'] ?? '') === 'REJECTED'
                ? 'text-red-700'
                : 'text-[#1F0B3D]';
        @endphp
        <div class="relative">
            <span class="absolute -left-6 top-1 w-3.5 h-3.5 rounded-full ring-4 {{ $dotColor }}"></span>
            <div class="text-xs text-[#6B7280] font-medium">{{ $item['time'] ?? '' }}</div>
            <div class="text-sm font-bold {{ $titleColor }} mt-0.5">{{ $item['title'] ?? '' }}</div>
            @if(!empty($item['actor']))
                <div class="text-xs text-[#6B7280] mt-0.5">{{ $item['actor'] }}</div>
            @endif
            @if(!empty($item['quote']))
                @if(($item['color'] ?? '') === 'red' || ($item['color'] ?? '') === 'REJECTED')
                    <div class="mt-2 p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800">
                        <div class="italic font-medium">"{{ $item['quote'] }}"</div>
                        @if(!empty($item['quote_sub']))
                            <div class="text-[11px] text-red-600 mt-1">{{ $item['quote_sub'] }}</div>
                        @endif
                    </div>
                @else
                    <div class="mt-2 p-2.5 rounded-lg bg-gray-50 border border-gray-200 text-xs text-gray-700 italic">
                        "{{ $item['quote'] }}"
                    </div>
                @endif
            @endif
        </div>
    @endforeach
    {{ $slot }}
</div>
