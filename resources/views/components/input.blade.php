@props(['autocomplete' => 'off', 'type' => 'text'])
<input type="{{ $type }}" autocomplete="{{ $autocomplete }}" {{ $attributes->merge(['class' => 'w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]']) }}>
