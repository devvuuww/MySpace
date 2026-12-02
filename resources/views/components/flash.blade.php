@props(['type' => null, 'message' => null])
@if($message)
    @php
        $styles = match($type) {
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            'error', 'danger' => 'bg-red-50 border-red-200 text-red-900',
            'WARNING' => 'bg-amber-50 border-amber-200 text-amber-900',
            default => 'bg-sky-50 border-sky-200 text-sky-900',
        };
    @endphp
    <div {{ $attributes->merge(['class' => "flex items-start gap-3 p-4 rounded-[14px] border mb-5 text-sm font-medium {$styles}"]) }} role="alert">
        <span class="shrink-0 mt-0.5">
            @if($type === 'success')
                <svg class="w-5 h-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            @elseif($type === 'error' || $type === 'danger')
                <svg class="w-5 h-5 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            @else
                <svg class="w-5 h-5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            @endif
        </span>
        <div class="flex-1">{{ $message }}</div>
    </div>
@else
    @if(session('success') && !str_contains(session('success'), 'submitted successfully'))
        <div class="flex items-center justify-between gap-3 p-4 rounded-[14px] border bg-emerald-50 border-emerald-200 text-emerald-900 mb-5 text-sm font-medium" role="alert">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold text-lg leading-none" aria-label="Dismiss">×</button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center justify-between gap-3 p-4 rounded-[14px] border bg-red-50 border-red-200 text-red-900 mb-5 text-sm font-medium" role="alert">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-700 hover:text-red-950 font-bold text-lg leading-none" aria-label="Dismiss">×</button>
        </div>
    @endif
    @if(session('WARNING'))
        <div class="flex items-center justify-between gap-3 p-4 rounded-[14px] border bg-amber-50 border-amber-200 text-amber-900 mb-5 text-sm font-medium" role="alert">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-amber-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>{{ session('WARNING') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-700 hover:text-amber-950 font-bold text-lg leading-none" aria-label="Dismiss">×</button>
        </div>
    @endif
    @if(session('info'))
        <div class="flex items-center justify-between gap-3 p-4 rounded-[14px] border bg-sky-50 border-sky-200 text-sky-900 mb-5 text-sm font-medium" role="alert">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-sky-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-sky-700 hover:text-sky-950 font-bold text-lg leading-none" aria-label="Dismiss">×</button>
        </div>
    @endif
@endif
