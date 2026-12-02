@extends('layouts.app')

@php
    $roomLabel = $room?->name ?? ($booking?->room?->name ?? 'B210A Theory Classroom');
    $refLabel  = $booking?->reference_no ?? 'MS-2611-0142';
    $backUrl   = $booking ? route('bookings.show', $booking) : route('bookings.index');
    $checkInTime = $booking?->check_in_at ? $booking->check_in_at->format('H:i') . ' WIB' : now('Asia/Jakarta')->format('H:i') . ' WIB';
@endphp

@section('title', 'Check in')
@section('topbar-title', 'Check in')

@section('content')
<div class="max-w-[540px] mx-auto">
    <x-back-link :href="$backUrl" label="Back to booking detail" />

    <div class="mb-5">
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight">Check in</h1>
        <p class="text-sm text-[#6B7280] mt-0.5">
            {{ $roomLabel }} · <span class="font-mono font-semibold text-[#1F0B3D]">Ref: {{ $refLabel }}</span>
        </p>
    </div>

    {{-- Server Result Flash Card --}}
    @if($success)
        <x-flash type="success" :message="'Checked in at ' . $checkInTime . ' — ' . ($message ?? '')" />
    @else
        <x-flash type="error" :message="$error ?? 'Unable to verify classroom check-in.'" />
    @endif

    <x-card padding="p-6 sm:p-8" class="text-center">
        <div class="w-14 h-14 rounded-full mx-auto mb-3 flex items-center justify-center {{ $success ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
            @if($success)
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
            @else
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            @endif
        </div>

        <h2 class="text-xl font-extrabold text-[#1F0B3D]">
            {{ $success ? 'Checked in at ' . $checkInTime : 'Check-in Could Not Be Completed' }}
        </h2>
        <p class="text-sm text-[#6B7280] mt-1.5">
            {{ $success ? $message : $error }}
        </p>

        @if($booking)
            <div class="mt-5 p-4 rounded-xl bg-[#F9FAFC] border border-[#E6E8F0] divide-y divide-[#E6E8F0] text-xs text-left">
                <div class="py-2 first:pt-0 flex justify-between gap-3">
                    <span class="text-[#6B7280]">Reference</span>
                    <span class="font-mono font-bold text-[#1F0B3D]">{{ $booking->reference_no }}</span>
                </div>
                <div class="py-2 flex justify-between gap-3">
                    <span class="text-[#6B7280]">Room</span>
                    <span class="font-bold text-[#1F0B3D]">{{ $booking->room?->name }}</span>
                </div>
                <div class="py-2 last:pb-0 flex justify-between gap-3">
                    <span class="text-[#6B7280]">Schedule</span>
                    <span class="font-bold text-[#1F0B3D]">{{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }} WIB</span>
                </div>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 mt-6">
            @if(!$success)
                <a href="{{ route('checkin.scan', $booking ? ['booking_id' => $booking->id] : []) }}"
                   class="w-full sm:flex-1 h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center justify-center transition-colors">
                    Scan Again
                </a>
            @endif
            <x-back-link :href="$backUrl" label="Back to booking detail" />
        </div>
    </x-card>
</div>
@endsection
