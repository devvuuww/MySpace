@extends('layouts.app')

@php
    $currentWhen = $currentWhen ?? 'upcoming';
    $whenCounts = $whenCounts ?? ['upcoming' => 0, 'past' => 0, 'all' => 0];

    $tabs = [
        'all'       => ['label' => 'All',       'count' => $counts['all'] ?? 0,       'url' => route('bookings.index', ['when' => $currentWhen, 'status' => 'all'])],
        'PENDING'   => ['label' => 'Pending',   'count' => $counts['PENDING'] ?? 0,   'url' => route('bookings.index', ['when' => $currentWhen, 'status' => 'PENDING'])],
        'APPROVED'  => ['label' => 'Approved',  'count' => $counts['APPROVED'] ?? 0,  'url' => route('bookings.index', ['when' => $currentWhen, 'status' => 'APPROVED'])],
        'REJECTED'  => ['label' => 'Rejected',  'count' => $counts['REJECTED'] ?? 0,  'url' => route('bookings.index', ['when' => $currentWhen, 'status' => 'REJECTED'])],
        'CANCELLED' => ['label' => 'Cancelled', 'count' => $counts['CANCELLED'] ?? 0, 'url' => route('bookings.index', ['when' => $currentWhen, 'status' => 'CANCELLED'])],
    ];

    // Check which bookings have a pending setup response in setup_responses
    $setupConflictMap = [];
    foreach ($bookings->getCollection() as $pb) {
        if ($pb->setupResponse && $pb->setupResponse->response === 'PENDING') {
            $setupConflictMap[$pb->id] = $pb->setupResponse;
        }
    }
@endphp

@section('title', 'Bookings')
@section('topbar-title', 'Bookings')

@section('content')
    {{-- Page Header --}}
    <x-page-header title="Bookings" subtitle="Track and manage your academic room and facility reservations.">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white border border-[#E6E8F0] text-[#1F0B3D]">
            AY 2026/2027
        </span>
    </x-page-header>

    {{-- When Toggle (Upcoming | Past | All) --}}
    <div class="mb-4 flex items-center">
        <div class="inline-flex items-center p-1 rounded-xl bg-white border border-[#E6E8F0] shadow-xs" role="group" aria-label="Booking time period">
            @foreach(['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $whenKey => $whenLabel)
                @php
                    $isWhenActive = $currentWhen === $whenKey;
                    $wCount = $whenCounts[$whenKey] ?? 0;
                @endphp
                <a href="{{ route('bookings.index', ['when' => $whenKey, 'status' => $currentStatus]) }}"
                   class="px-4 py-1.5 rounded-lg text-xs font-extrabold transition-colors whitespace-nowrap {{ $isWhenActive ? 'bg-[#1F0B3D] text-white shadow-xs' : 'text-[#6B7280] hover:text-[#1F0B3D]' }}"
                   @if($isWhenActive) aria-current="page" @endif>
                    {{ $whenLabel }} ({{ $wCount }})
                </a>
            @endforeach
        </div>
    </div>

    {{-- Status Tabs --}}
    <x-tab-bar :tabs="$tabs" :active="$currentStatus" />

    {{-- Bookings Table Card --}}
    <x-card padding="p-0" class="overflow-hidden">
        @if($bookings->isEmpty())
            @php
                $emptyTitle = match($currentWhen) {
                    'upcoming' => 'No upcoming bookings.',
                    'past' => 'No past bookings.',
                    default => 'No bookings in this view',
                };
            @endphp
            <x-empty-state
                :title="$emptyTitle"
                :description="$currentStatus === 'all' ? 'You have not submitted any room booking requests yet.' : 'No ' . $currentStatus . ' reservations found.'"
                actionLabel="Explore Rooms"
                :actionUrl="route('rooms.index', ['view' => 'grid'])"
                icon="calendar" />
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                            <th class="py-3.5 px-6">Reference</th>
                            <th class="py-3.5 px-4">Date</th>
                            <th class="py-3.5 px-4">Time (WIB)</th>
                            <th class="py-3.5 px-4">Room</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-6 text-right whitespace-nowrap" style="min-width: 140px; white-space: nowrap;">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F2F6] text-sm">
                        @foreach($bookings as $booking)
                            @php
                                $isEligibleQr = $booking->status === 'APPROVED' && $booking->room?->requiresCheckin();
                                $hasSetupProposed = isset($setupConflictMap[$booking->id]);
                                $setupUrl = \Illuminate\Support\Facades\Route::has('bookings.setup')
                                    ? route('bookings.setup', $booking)
                                    : route('bookings.show', ['booking' => $booking->id, 'setup' => 1]);
                            @endphp
                            <tr class="hover:bg-[#F9FAFC] transition-colors">
                                <td class="py-4 px-6">
                                    <a href="{{ route('bookings.show', $booking) }}"
                                       class="font-mono text-sm font-bold text-[#5B2BD6] hover:underline block">
                                        {{ $booking->reference_no }}
                                    </a>
                                    @if($isEligibleQr)
                                        <div class="mt-1">
                                            <x-tag variant="qr" icon="qr">Eligible for QR</x-tag>
                                        </div>
                                    @elseif($hasSetupProposed)
                                        <div class="mt-1">
                                            <x-tag variant="setup" icon="setup">Setup proposed</x-tag>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 font-semibold text-[#1F0B3D]">
                                    {{ $booking->event_date->format('D d M Y') }}
                                </td>
                                <td class="py-4 px-4 font-medium text-[#6B7280]">
                                    {{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }} WIB
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-bold text-[#1F0B3D]">{{ $booking->room?->name }}</div>
                                    <div class="text-xs text-[#6B7280]">{{ $booking->event_name }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <x-status-pill :status="$booking->status" />
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap" style="min-width: 140px; white-space: nowrap;">
                                    @if($hasSetupProposed)
                                        <a href="{{ $setupUrl }}"
                                           class="inline-flex items-center justify-center gap-1 px-3.5 py-1.5 rounded-lg border-2 border-[#FF6B1A] text-[#FF6B1A] hover:bg-[#FFF3EC] text-xs font-extrabold transition-colors whitespace-nowrap"
                                           style="white-space: nowrap; min-width: 112px;">
                                            <span>Respond setup</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    @else
                                        <a href="{{ route('bookings.show', $booking) }}"
                                           class="inline-flex items-center justify-end gap-1 text-xs font-extrabold text-[#5B2BD6] hover:text-[#4A20B8] whitespace-nowrap"
                                           style="white-space: nowrap; min-width: 96px;">
                                            <span>View details</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Stacked Cards (< 768px) --}}
            <div class="md:hidden divide-y divide-[#E6E8F0]">
                @foreach($bookings as $booking)
                    @php
                        $isEligibleQr = $booking->status === 'APPROVED' && $booking->room?->requiresCheckin();
                        $hasSetupProposed = isset($setupConflictMap[$booking->id]);
                        $setupUrl = \Illuminate\Support\Facades\Route::has('bookings.setup')
                            ? route('bookings.setup', $booking)
                            : route('bookings.show', ['booking' => $booking->id, 'setup' => 1]);
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('bookings.show', $booking) }}" class="font-mono text-sm font-bold text-[#5B2BD6]">
                                    {{ $booking->reference_no }}
                                </a>
                                <div class="font-bold text-[#1F0B3D] text-sm mt-0.5">{{ $booking->room?->name }}</div>
                            </div>
                            <x-status-pill :status="$booking->status" size="sm" />
                        </div>

                        <div class="text-xs text-[#6B7280]">
                            {{ $booking->event_date->format('D d M Y') }} · {{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }} WIB
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <div>
                                @if($isEligibleQr)
                                    <x-tag variant="qr" icon="qr">Eligible for QR</x-tag>
                                @elseif($hasSetupProposed)
                                    <x-tag variant="setup" icon="setup">Setup proposed</x-tag>
                                @endif
                            </div>
                            @if($hasSetupProposed)
                                <a href="{{ $setupUrl }}" class="px-3 py-1 rounded-lg border border-[#FF6B1A] text-[#FF6B1A] text-xs font-extrabold">
                                    Respond setup →
                                </a>
                            @else
                                <a href="{{ route('bookings.show', $booking) }}" class="text-xs font-extrabold text-[#5B2BD6]">
                                    View details →
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($bookings->hasPages())
                <div class="px-6 py-3.5 border-t border-[#E6E8F0]">
                    {{ $bookings->links() }}
                </div>
            @endif

            {{-- Footer Row --}}
            <div class="px-6 py-3.5 bg-[#F9FAFC] border-t border-[#E6E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs text-[#6B7280]">
                <span>Showing {{ $bookings->count() }} active {{ Str::plural('reservation', $bookings->count()) }}</span>
                <span>All timestamps shown in WIB</span>
            </div>
        @endif
    </x-card>
@endsection
