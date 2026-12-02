@props(['current' => 1, 'steps' => ['Event', 'Setup', 'Equipment', 'Vendor', 'Documents', 'Review', 'Sent'], 'clickable' => false])
<nav aria-label="Booking progress" {{ $attributes->merge(['class' => 'bg-white border border-[#E6E8F0] rounded-[14px] px-4 py-3.5 mb-6 overflow-x-auto']) }}>
    <ol class="flex items-center justify-between min-w-[640px] w-full">
        @foreach($steps as $index => $label)
            @php
                $stepNum = $index + 1;
                $isCompleted = $stepNum < $current;
                $isCurrent = $stepNum === (int) $current;
            @endphp
            <li class="flex items-center {{ !$loop->last ? 'flex-1' : '' }}" data-stepper-item="{{ $index }}">
                <button type="button"
                    @if($clickable && $stepNum < 7) onclick="if(typeof goToStep === 'function') goToStep({{ $index }})" @else disabled @endif
                    class="group flex items-center gap-2 text-left focus:outline-none disabled:cursor-default">
                    <span data-stepper-circle="{{ $index }}"
                        class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 transition-colors
                        {{ $isCompleted ? 'bg-[#1F0B3D] text-white' : ($isCurrent ? 'bg-[#FF6B1A] text-white shadow-sm' : 'bg-white border border-gray-300 text-gray-500') }}">
                        @if($isCompleted)
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                        @else
                            {{ $stepNum }}
                        @endif
                    </span>
                    <span data-stepper-label="{{ $index }}"
                        class="text-xs font-semibold whitespace-nowrap
                        {{ $isCurrent ? 'text-[#FF6B1A] font-bold' : ($isCompleted ? 'text-[#1F0B3D]' : 'text-[#6B7280]') }}">
                        {{ $label }}
                    </span>
                </button>
                @if(!$loop->last)
                    <div data-stepper-line="{{ $index }}" class="flex-1 h-[1.5px] mx-3 {{ $isCompleted ? 'bg-[#1F0B3D]' : 'bg-gray-200' }}"></div>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
