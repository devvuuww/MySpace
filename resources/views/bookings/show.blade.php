@extends('layouts.app')

@php
    $isSentState = str_contains(session('success', ''), 'submitted successfully') || request()->boolean('sent');
    $isSetupResponseView = request()->boolean('setup');

    $buildingText = str_starts_with(strtolower($booking->room->building), 'building') || str_starts_with(strtolower($booking->room->building), 'faculty')
        ? $booking->room->building
        : 'Building ' . $booking->room->building;

    $startCarbon = \Carbon\Carbon::parse($booking->event_date->toDateString() . ' ' . $booking->start_time, 'Asia/Jakarta');
    $endCarbon   = \Carbon\Carbon::parse($booking->event_date->toDateString() . ' ' . $booking->end_time, 'Asia/Jakarta');
    $durationHours = max(1, round($startCarbon->diffInMinutes($endCarbon) / 60, 1));

    // Check-in window calculation for Approved bookings
    $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
    $windowStart = $startCarbon->copy()->subMinutes(15);
    $windowEnd   = $startCarbon->copy()->addMinutes(30);
    $isInsideCheckInWindow = $nowWib->between($windowStart, $windowEnd);

    // Detect if GA proposed a setup change in setup_responses with response = PENDING
    $setupResp = $booking->setupResponse;
    $hasProposedSetup = $setupResp !== null && $setupResp->response === 'PENDING';
    $proposedSetupLabel = $setupResp?->proposed_room_setup ?: ucfirst($booking->room_setup);
    $proposedSetupNote  = $setupResp?->proposed_note ?: 'Please review the proposed floor arrangement.';

    $setupResponseUrl = \Illuminate\Support\Facades\Route::has('bookings.setup')
        ? route('bookings.setup', $booking)
        : route('bookings.show', ['booking' => $booking->id, 'setup' => 1]);

    // Build timeline items for x-timeline
    $timelineItems = [];
    foreach ($booking->statusHistories->sortByDesc('changed_at') as $h) {
        $actorName = $h->changedByUser?->name ?? $booking->user->name;
        $isGaActor = $h->changedByUser && $h->changedByUser->role === 'GA_STAFF';
        $actorRole = $isGaActor ? 'GA Staff' : 'Requester';
        $timeFormatted = ($h->changed_at ?? $h->created_at)?->format('d M Y · H:i') . ' WIB';

        if ($h->to_status === 'APPROVED') {
            $timelineItems[] = [
                'color' => 'green',
                'time'  => $timeFormatted,
                'title' => 'Approved by GA Staff',
                'actor' => "By {$actorName} (GA Staff)",
                'quote' => ($h->reason && $h->reason !== 'Initial booking submission') ? $h->reason : null,
            ];
        } elseif ($h->to_status === 'REJECTED') {
            $timelineItems[] = [
                'color'     => 'red',
                'time'      => $timeFormatted,
                'title'     => 'Rejected by GA Staff',
                'actor'     => "By {$actorName} (GA Staff)",
                'quote'     => $booking->rejection_reason ?: $h->reason,
                'quote_sub' => 'Emailed to you.',
            ];
        } elseif ($h->to_status === 'CANCELLED') {
            $timelineItems[] = [
                'color' => 'gray',
                'time'  => $timeFormatted,
                'title' => 'Booking Cancelled',
                'actor' => "By {$actorName} ({$actorRole})",
                'quote' => $h->reason,
            ];
        } else {
            $timelineItems[] = [
                'color' => 'purple',
                'time'  => $timeFormatted,
                'title' => "Request Submitted, By {$booking->user->name} (Requester)",
                'actor' => 'Awaiting General Affairs review',
            ];
        }
    }
@endphp

@section('title', $isSentState ? 'Request sent' : ($isSetupResponseView ? 'Room setup' : 'Booking ' . $booking->reference_no))
@section('topbar-title', $isSentState ? 'New booking' : ($isSetupResponseView ? 'Room setup' : 'Booking Detail'))

@section('content')
@if($isSetupResponseView)
    {{-- ==============================================================
         9. SETUP RESPONSE (/bookings/{booking}/setup)
         ============================================================== --}}
    @include('bookings.setup-partial', ['booking' => $booking])

@elseif($isSentState)
    {{-- ==============================================================
         STEP 7 — Sent (Section 6 & Section 14 Success State)
         ============================================================== --}}
    <div class="max-w-[820px] mx-auto">
        <x-stepper :current="7" />

        <x-card padding="p-8 sm:p-10" class="max-w-[540px] mx-auto text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto mb-4 flex items-center justify-center">
                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>

            <h1 class="text-2xl font-extrabold text-[#1F0B3D]">Request sent.</h1>
            <p class="text-sm text-[#6B7280] mt-2 leading-relaxed">
                Your booking request has been securely lodged with General Affairs (GA) for facility and schedule verification.
            </p>

            {{-- Summary Box --}}
            <div class="mt-6 mb-6 p-4 rounded-xl bg-[#F9FAFC] border border-[#E6E8F0] divide-y divide-[#E6E8F0] text-sm text-left">
                <div class="py-2.5 first:pt-0 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Reference</span>
                    <span class="font-mono font-extrabold text-[#1F0B3D]">{{ $booking->reference_no }}</span>
                </div>
                <div class="py-2.5 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Status</span>
                    <x-status-pill :status="$booking->status" size="sm" />
                </div>
                <div class="py-2.5 last:pb-0 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Next</span>
                    <span class="font-bold text-[#1F0B3D]">Decision by email</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3">
                <a href="{{ route('bookings.index') }}"
                   class="w-full sm:flex-1 h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center justify-center transition-colors">
                    My Bookings
                </a>
                <a href="{{ route('rooms.index', ['view' => 'grid']) }}"
                   class="w-full sm:flex-1 h-11 px-5 rounded-xl border-2 border-[#5B2BD6] text-[#5B2BD6] hover:bg-[#F3EEFF] text-sm font-extrabold inline-flex items-center justify-center transition-colors">
                    New booking
                </a>
            </div>
        </x-card>
    </div>

@else
    {{-- ==============================================================
         8. BOOKING DETAIL (/bookings/{booking})
         ============================================================== --}}

    {{-- Top Alert for GA Proposed Setup Change Variant --}}
    @if($hasProposedSetup)
        <div class="mb-5 p-4 rounded-[14px] bg-amber-50 border border-amber-200 border-l-4 border-l-[#FF6B1A] flex items-start gap-3" role="alert">
            <svg class="w-5 h-5 text-[#FF6B1A] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <div>
                <h2 class="text-sm font-extrabold text-[#1F0B3D]">GA Proposed Setup Change</h2>
                <p class="text-xs text-[#6B7280] mt-0.5">
                    Please review the proposed floor arrangement to proceed with final approval.
                </p>
            </div>
        </div>
    @endif

    {{-- Header Card --}}
    <x-card padding="p-6" class="mb-6">
        <x-back-link :href="route('bookings.index')" label="Back to bookings" />

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-extrabold text-[#1F0B3D] tracking-tight">{{ $booking->room->name }}</h1>
                    <x-status-pill :status="$booking->status" />
                </div>
                <p class="text-xs sm:text-sm text-[#6B7280] mt-1">
                    <span class="font-mono font-bold text-[#1F0B3D]">Ref: {{ $booking->reference_no }}</span>
                    · {{ $buildingText }}, 2nd Floor · Event: <strong class="text-[#1F0B3D]">{{ $booking->event_name }}</strong>
                </p>
            </div>

            {{-- Variant Right Header Callout --}}
            @if($booking->status === 'APPROVED')
                <div class="px-4 py-2.5 rounded-xl bg-[#FFF3EC] border border-[#FFD8B8] text-right shrink-0">
                    <div class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#1F0B3D]">
                        <span class="w-2 h-2 rounded-full bg-[#FF6B1A]"></span>
                        <span>{{ $isInsideCheckInWindow ? 'Check-in Window Open' : 'Opens 15m before slot start' }}</span>
                    </div>
                    <div class="text-[11px] text-[#6B7280] mt-0.5">
                        @if($booking->check_in_at)
                            Checked in at {{ $booking->check_in_at->format('H:i') }} WIB
                        @elseif($isInsideCheckInWindow)
                            Check-in closes 30 min after start ({{ $windowEnd->format('H:i') }} WIB)
                        @else
                            Check-in opens at {{ $windowStart->format('H:i') }} WIB
                        @endif
                    </div>
                </div>
            @elseif($booking->status === 'REJECTED')
                <div class="text-xs font-semibold text-[#6B7280] shrink-0">
                    Decided: {{ ($booking->decided_at ?? $booking->updated_at)->format('d M Y · H:i') }} WIB
                </div>
            @elseif($hasProposedSetup)
                <div class="text-xs font-semibold text-amber-800 shrink-0">
                    Awaiting your setup confirmation
                </div>
            @endif
        </div>
    </x-card>

    {{-- Highlighted Card when GA Proposed Setup Change --}}
    @if($hasProposedSetup)
        <div class="bg-white border-2 border-[#FF6B1A] rounded-[14px] p-6 mb-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <h2 class="text-base font-extrabold text-[#1F0B3D]">Proposed Setup Change by GA</h2>
                <a href="{{ $setupResponseUrl }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-xs font-extrabold transition-colors">
                    <span>Respond to Setup</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#6B7280]">CURRENT SETUP REQUESTED</div>
                    <div class="text-sm font-extrabold text-[#1F0B3D] mt-1">{{ ucfirst($booking->room_setup) }}</div>
                    <p class="text-xs text-[#6B7280] mt-1">{{ $booking->setup_note ?: 'Standard requested floor layout.' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-[#FFF3EC] border border-[#FFD8B8]">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#FF6B1A]">PROPOSED SETUP BY GA</div>
                    <div class="text-sm font-extrabold text-[#1F0B3D] mt-1">{{ $proposedSetupLabel }}</div>
                    <p class="text-xs italic text-[#1F0B3D] mt-1">"{{ $proposedSetupNote }}"</p>
                </div>
            </div>
        </div>
    @endif

    {{-- Main Two-Column Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- LEFT COLUMN (7 cols) --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Reservation Details Card --}}
            <x-card padding="p-6">
                <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">Reservation Details</h2>
                <dl class="divide-y divide-[#F1F2F6] text-sm">
                    <div class="py-3 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Date</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ $booking->event_date->format('D d M Y') }}</dd>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Time</dt>
                        <dd class="font-bold text-[#1F0B3D]">
                            {{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }} WIB ({{ $durationHours }} {{ Str::plural('hour', $durationHours) }})
                        </dd>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Participants</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ $booking->participant_count }} attendees (Max {{ $booking->room->capacity }})</dd>
                    </div>
                    @if($booking->status !== 'REJECTED')
                        <div class="py-3 flex items-center justify-between gap-4">
                            <dt class="text-[#6B7280] font-medium">Setup</dt>
                            <dd class="font-bold text-[#1F0B3D]">{{ ucfirst($booking->room_setup) }}</dd>
                        </div>
                        <div class="py-3 flex items-center justify-between gap-4">
                            <dt class="text-[#6B7280] font-medium">Activity</dt>
                            <dd class="flex flex-wrap justify-end gap-1.5">
                                @foreach($booking->activities ?? ['Presentation'] as $act)
                                    <x-tag variant="purple">{{ $act }}</x-tag>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    <div class="pt-3 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Event type</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ ucfirst($booking->event_type) }}</dd>
                    </div>
                </dl>
            </x-card>

            {{-- Equipment Reserved Card (shown on non-rejected or when equipment exists) --}}
            @if($booking->status !== 'REJECTED' || $booking->bookingEquipments->isNotEmpty())
                <x-card padding="p-6">
                    <div class="mb-4">
                        <h2 class="text-base font-extrabold text-[#1F0B3D]">Equipment Reserved</h2>
                        <p class="text-xs text-[#6B7280]">Bound to room reservation.</p>
                    </div>

                    @if($booking->bookingEquipments->isEmpty())
                        <p class="text-sm text-[#6B7280]">No additional borrowable equipment requested.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="border-b border-[#E6E8F0] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                        <th class="pb-2.5">Item name</th>
                                        <th class="pb-2.5">Quantity</th>
                                        <th class="pb-2.5 text-right">Location</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#F1F2F6]">
                                    @foreach($booking->bookingEquipments as $eq)
                                        <tr>
                                            <td class="py-3 font-bold text-[#1F0B3D]">{{ $eq->equipmentItem->standard_name }}</td>
                                            <td class="py-3 font-semibold text-[#1F0B3D]">{{ $eq->quantity }}×</td>
                                            <td class="py-3 text-right text-[#6B7280]">{{ $eq->usage_location }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>
            @endif

            {{-- Attached Documents / Submitted Documents Card --}}
            <x-card padding="p-6">
                <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">
                    {{ $booking->status === 'REJECTED' ? 'Submitted Documents' : 'Attached Documents' }}
                </h2>

                @if($booking->documents->isEmpty())
                    <p class="text-sm text-[#6B7280]">No documents attached to this reservation.</p>
                @else
                    <div class="space-y-3">
                        @foreach($booking->documents as $doc)
                            @php
                                $typeLabel = match($doc->document_type) {
                                    'ROOM_PERMISSION_FORM', 'room_permission' => 'Signed Room Permission Form',
                                    'EVENT_LAYOUT', 'event_layout'            => 'Event Layout',
                                    'EVENT_RUNDOWN', 'event_rundown'          => 'Event Rundown',
                                    'WORK_PERMIT_FORM', 'work_permit'         => 'Work Permit Form',
                                    'JSA', 'jsa'                              => 'JSA',
                                    'WORKER_ID', 'ktp'                        => 'KTP per worker',
                                    'GOODS_IN_OUT_FORM', 'goods_in_out'       => 'Goods In/Out Form',
                                    default                                   => ucwords(strtolower(str_replace('_', ' ', $doc->document_type))),
                                };
                                $sizeFormatted = $doc->size_bytes >= 1048576
                                    ? round($doc->size_bytes / 1048576, 1) . ' MB'
                                    : max(1, round($doc->size_bytes / 1024, 0)) . ' KB';
                            @endphp
                            <x-file-row
                                :name="$doc->original_name"
                                :meta="$typeLabel . ' · ' . $sizeFormatted . ' · Verified sign-off'"
                                :url="route('documents.download', $doc)" />
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- RIGHT COLUMN (5 cols): History + Actions --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- Approval History / History Card --}}
            <x-card padding="p-6">
                <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">
                    {{ $booking->status === 'REJECTED' ? 'History' : 'Approval History' }}
                </h2>
                <x-timeline :items="$timelineItems" />

                @if($booking->status === 'REJECTED')
                    <div class="mt-5 pt-4 border-t border-[#F1F2F6]">
                        <p class="text-xs text-[#6B7280] leading-relaxed mb-3">
                            This request was not approved. You can submit a new booking for an alternate slot.
                        </p>
                        <a href="{{ route('rooms.index', ['view' => 'grid']) }}"
                           class="inline-flex items-center gap-1 text-xs font-extrabold text-[#FF6B1A] hover:underline">
                            <span>Book another room</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    </div>
                @endif
            </x-card>

            {{-- Actions Card (for Approved or Pending bookings) --}}
            @if(in_array($booking->status, ['APPROVED', 'PENDING']) && (int) $booking->user_id === (int) auth()->id())
                <x-card padding="p-6">
                    <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">Actions</h2>
                    <div class="space-y-3">
                        @if($booking->status === 'APPROVED')
                            <a href="{{ route('checkin.scan', ['booking_id' => $booking->id]) }}"
                               class="w-full h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center justify-center gap-2 transition-colors shadow-xs">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3z"/>
                                </svg>
                                <span>Scan QR to Check In</span>
                            </a>
                        @elseif($hasProposedSetup)
                            <a href="{{ $setupResponseUrl }}"
                               class="w-full h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center justify-center gap-2 transition-colors shadow-xs">
                                <span>Respond to Setup Change</span>
                            </a>
                        @endif

                        <form autocomplete="off" action="{{ route('bookings.cancel', $booking) }}" method="POST">
                            @csrf
                            @if($daysBeforeEvent === 0)
                                <input autocomplete="off" type="hidden" name="confirm_dday" value="1">
                                <button type="submit"
                                        data-confirm
                                        data-confirm-title="Cancel on the event day?"
                                        data-confirm-message="This cancellation will be recorded as a violation under the campus penalty rules."
                                        data-confirm-label="Cancel and record violation"
                                        data-confirm-variant="danger"
                                        class="w-full h-11 px-5 rounded-xl border-2 border-red-500 text-red-600 hover:bg-red-50 text-sm font-extrabold inline-flex items-center justify-center transition-colors cursor-pointer">
                                    Cancel Booking
                                </button>
                            @else
                                <button type="submit"
                                        data-confirm
                                        data-confirm-title="Cancel this booking?"
                                        data-confirm-message="Booking {{ $booking->reference_no }} will be cancelled and the room slot will be released. No penalty applies."
                                        data-confirm-label="Cancel booking"
                                        data-confirm-variant="danger"
                                        class="w-full h-11 px-5 rounded-xl border-2 border-red-500 text-red-600 hover:bg-red-50 text-sm font-extrabold inline-flex items-center justify-center transition-colors cursor-pointer">
                                    Cancel Booking
                                </button>
                            @endif
                        </form>
                    </div>

                    <p class="text-xs text-[#6B7280] mt-3 text-center">
                        @if($booking->status === 'PENDING')
                            Booking stays Pending until GA decides.
                        @else
                            Cancelling on H-1 or earlier carries no penalty.
                        @endif
                    </p>
                </x-card>
            @endif
        </div>
    </div>
@endif
@endsection
