@props([
    'href',
    'label' => 'Back',
])
<a href="{{ $href }}" class="inline-flex items-center gap-2 bg-white text-[#6D28D9] border-[1.5px] border-[#6D28D9] rounded-[10px] px-4 py-2 text-sm font-medium hover:bg-[#F5F3FF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6D28D9] focus-visible:ring-offset-2 whitespace-nowrap"><i class="ti ti-arrow-left" aria-hidden="true"></i><span>{{ $label }}</span></a>
