@extends('layouts.app')

@php
    $user = auth()->user();
    $targetBooking = null;
    if (request()->filled('booking_id')) {
        $targetBooking = \App\Models\RoomBooking::with('room')
            ->whereHas('request', fn($q) => $q->where('requester_id', $user->id))
            ->find(request('booking_id'));
    }
    if (!$targetBooking) {
        $targetBooking = \App\Models\RoomBooking::with('room')
            ->whereHas('request', fn($q) => $q->where('requester_id', $user->id)->where('status', 'APPROVED'))
            ->orderBy('event_date')
            ->first();
    }

    $roomLabel = $targetBooking?->room?->name ?? 'B210A Theory Classroom';
    $refLabel  = $targetBooking?->reference_no ?? 'MS-2611-0142';
    $backUrl   = $targetBooking ? route('bookings.show', $targetBooking) : route('bookings.index');
@endphp

@section('title', 'Check in')
@section('topbar-title', 'Check in')

@section('head')
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
@endsection

@section('content')
<div class="max-w-[540px] mx-auto">
    <x-back-link :href="$backUrl" label="Back to booking detail" />

    <div class="mb-6">
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight">Check in</h1>
        <p class="text-sm text-[#6B7280] mt-0.5">
            {{ $roomLabel }} · <span class="font-mono font-semibold text-[#1F0B3D]">Ref: {{ $refLabel }}</span>
        </p>
    </div>

    <x-card padding="p-6 sm:p-8" class="text-center">
        {{-- Square Scanner Frame --}}
        <div class="relative w-full max-w-[320px] aspect-square mx-auto rounded-2xl bg-[#1F0B3D] overflow-hidden flex flex-col items-center justify-center p-6 shadow-inner">
            {{-- Live Camera Mount Point --}}
            <div id="qr-reader" class="absolute inset-0 w-full h-full object-cover"></div>

            {{-- Orange Corner Brackets --}}
            <span class="pointer-events-none absolute top-5 left-5 w-8 h-8 border-t-4 border-l-4 border-[#FF6B1A] rounded-tl-lg"></span>
            <span class="pointer-events-none absolute top-5 right-5 w-8 h-8 border-t-4 border-r-4 border-[#FF6B1A] rounded-tr-lg"></span>
            <span class="pointer-events-none absolute bottom-5 left-5 w-8 h-8 border-b-4 border-l-4 border-[#FF6B1A] rounded-bl-lg"></span>
            <span class="pointer-events-none absolute bottom-5 right-5 w-8 h-8 border-b-4 border-r-4 border-[#FF6B1A] rounded-br-lg"></span>

            {{-- Animated Orange Laser Scanning Line --}}
            <div class="qr-laser-line"></div>

            {{-- Center Icon & Instructions Overlay --}}
            <div id="qrOverlayPrompt" class="relative z-10 flex flex-col items-center justify-center text-white pointer-events-none">
                <div class="w-14 h-14 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center mb-3 text-[#FF6B1A]">
                    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 18h2v3h-2zM18 14h3v2h-3z"/>
                    </svg>
                </div>
                <div class="text-sm font-extrabold tracking-tight">Align QR code inside the frame</div>
                <div class="text-xs text-purple-300 mt-1">UPH Classroom Door Scanner</div>
            </div>
        </div>

        <p class="text-xs font-semibold text-[#6B7280] mt-4">
            Opens 15 min before start. Closes 30 min after.
        </p>

        {{-- Camera Trigger & Token Form (POST /check-in) --}}
        <form autocomplete="off" action="{{ route('checkin.store') }}" method="POST" id="checkInForm" class="mt-5 pt-5 border-t border-[#F1F2F6] text-left">
            @csrf
            <div class="flex flex-col sm:flex-row gap-2.5">
                <input autocomplete="off" type="text" id="qr_token_input" name="token" required
                       placeholder="Scan QR or enter classroom token..."
                       aria-label="Classroom QR code token"
                       class="flex-1 h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-xs font-mono font-semibold text-[#1F0B3D]">
                <button type="submit"
                        class="h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-xs font-extrabold shrink-0 cursor-pointer transition-colors">
                    Scan QR
                </button>
            </div>
            @error('token')
                <x-inline-error :message="$message" />
            @enderror
        </form>
    </x-card>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Html5Qrcode !== 'undefined') {
        try {
            var html5QrCode = new Html5Qrcode("qr-reader");
            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                function(decodedText) {
                    var tokenValue = decodedText;
                    try {
                        var parsedUrl = new URL(decodedText);
                        if (parsedUrl.searchParams.has('token')) {
                            tokenValue = parsedUrl.searchParams.get('token');
                        }
                    } catch (e) {}

                    var input = document.getElementById('qr_token_input');
                    if (input) {
                        input.value = tokenValue;
                        html5QrCode.stop().catch(function(){});
                        document.getElementById('checkInForm').submit();
                    }
                },
                function() {}
            ).catch(function() {
                // Camera permission not granted or no camera device on desktop; keep frame visible
            });
        } catch (err) {}
    }
});
</script>
@endsection
