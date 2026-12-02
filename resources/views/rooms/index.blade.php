@extends('layouts.app')

@php
    $user = auth()->user();
    $readOnly = !empty($readOnly);

    // Determine whether this request should render HOME (/) or ROOMS (/rooms)
    $isHome = !$readOnly && (
        request()->routeIs('home')
        || request('section') === 'home'
        || (request()->hasAny(['from', 'to']) && !request()->has('view') && request()->routeIs('home'))
        || (!request()->hasAny(['view', 'sort', 'category', 'capacity', 'date', 'start_time', 'end_time', 'from', 'to', 'section', 'bookable', 'q'])
            && in_array(session()->previousRoute(), ['home', 'login', 'dev.login', 'auth.google.callback']))
    );

    // Active blacklist check for Home alert banner
    $activeBlacklist = $user ? app(\App\Services\PenaltyService::class)->getActiveBlacklist($user) : null;
    $blacklistReasonText = 'Booking permissions suspended due to repeated policy violations.';
    if ($activeBlacklist) {
        $vType = $activeBlacklist->violation?->violation_type
            ?? \App\Models\Violation::where('user_id', $user->id)->latest('confirmed_at')->value('violation_type');
        if ($vType === 'D_DAY_CANCELLATION') {
            $blacklistReasonText = 'Cancelled on the day of the event';
        } elseif ($vType === 'NO_SHOW') {
            $blacklistReasonText = 'Confirmed classroom no-show';
        }
    }

    // Today's date in WIB and chosen availability date (defaults to earliest bookable date across active rooms)
    $todayWib = \Carbon\Carbon::now('Asia/Jakarta');
    $chosenDateObj = isset($chosenDate) && $chosenDate instanceof \Carbon\Carbon
        ? $chosenDate->copy()->startOfDay()
        : \App\Support\BookingWindow::earliestBookableDateAny();
    $targetScheduleDate = $chosenDateObj->toDateString();
    $chosenDateFormatted = $chosenDateObj->format('d M Y');
    $earliestAnyDateStr = \App\Support\BookingWindow::earliestBookableDateAny()->toDateString();
    $latestAnyDateStr = \App\Support\BookingWindow::latestBookableDate()->toDateString();

    // 30-minute time marks for Home and Rooms search From / To dropdowns (07:00–22:00 WIB)
    $homeFromMarks = \App\Support\RoomHours::marksBetween(420, 1290); // 07:00 to 21:30
    $homeToMarks   = \App\Support\RoomHours::marksBetween(450, 1320); // 07:30 to 22:00
    $selectedFilterFrom = isset($startTime) && $startTime !== null ? (string) $startTime : (string) request('from', request('start_time', ''));
    $selectedFilterTo   = isset($endTime) && $endTime !== null ? (string) $endTime : (string) request('to', request('end_time', ''));
    $selectedHomeFrom = $selectedFilterFrom;
    $selectedHomeTo   = $selectedFilterTo;
    $filterQ            = isset($q) ? (string) $q : trim((string) request('q', ''));
    $isSearchingTime    = !empty($isSearchingTime);

    // Optional sort for Rooms page
    $sortBy = $sortBy ?? request('sort', 'name');
    $sortedRooms = $rooms->values();

    // Precompute schedule summary per room via AvailabilityService if not already passed by RoomSearch
    $roomSummaries = $roomSummaries ?? app(\App\Services\AvailabilityService::class)->summaryForDate($sortedRooms, $chosenDateObj, $readOnly);
    $onlyBookable = !$readOnly && (!empty($onlyBookable) || (string) request()->query('bookable', '') === '1');
    $bookableCount = isset($bookableCount)
        ? (int) $bookableCount
        : $sortedRooms->filter(fn ($r) => \App\Support\RoomBookability::forDate($r, $chosenDateObj, $roomSummaries[$r->id] ?? null))->count();

    $currentView = request('view', 'grid');
    $indexRouteUrl = $readOnly ? route('ga.availability.index') : route('rooms.index');
    $withoutBookableQuery = request()->except(['bookable', 'section']);
    $withoutBookableUrl = $isHome ? route('home', $withoutBookableQuery) : route('rooms.index', $withoutBookableQuery);
@endphp

@section('title', $readOnly ? 'Room Availability' : ($isHome ? 'Home' : 'Rooms'))
@section('topbar-title', $readOnly ? 'Room Availability' : ($isHome ? 'Home' : 'Rooms'))

@section('content')
@if($isHome)
    {{-- ==============================================================
         3. HOME (/)
         ============================================================== --}}

    {{-- Blacklist Alert (Only when user is blacklisted) --}}
    @if($activeBlacklist)
        <div class="bg-white border border-[#E6E8F0] border-l-4 border-l-amber-400 rounded-[14px] p-4 sm:p-5 mb-6 flex items-center justify-between gap-4 shadow-xs" role="alert">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-full bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-[#1F0B3D]">
                        Blacklisted until {{ $activeBlacklist->end_date->format('d M Y') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-[#6B7280] mt-0.5">
                        {{ $blacklistReasonText }}
                    </p>
                </div>
            </div>
            <a href="{{ route('blacklist.index') }}" class="shrink-0 text-sm font-bold text-[#5B2BD6] hover:text-[#4A20B8] whitespace-nowrap">
                Details →
            </a>
        </div>
    @endif

    {{-- Heading & Today's Date --}}
    <div class="mb-5">
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight">Home</h1>
        <p class="text-sm text-[#6B7280] font-medium mt-0.5">{{ $todayWib->format('D d M Y') }} · WIB</p>
    </div>

    {{-- Search Card & Schedule Header inside the same GET form --}}
    <form autocomplete="off" action="{{ route('home') }}" method="GET" id="homeSearchForm">
        <x-card class="mb-8" padding="p-5 sm:p-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5 items-end">
                <div>
                    <label for="home_date" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Date</label>
                    <input autocomplete="off" type="date" id="home_date" name="date"
                           value="{{ $targetScheduleDate }}"
                           min="{{ $earliestAnyDateStr }}"
                           max="{{ $latestAnyDateStr }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                </div>

                <div>
                    <label for="home_from" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">From</label>
                    <select autocomplete="off" id="home_from" name="from"
                            class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="" {{ $selectedHomeFrom === '' ? 'selected' : '' }}>Any start time</option>
                        @foreach($homeFromMarks as $fMark)
                            <option value="{{ $fMark }}" {{ $selectedHomeFrom === $fMark ? 'selected' : '' }}>
                                {{ $fMark }} WIB
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home_to" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">To</label>
                    <select autocomplete="off" id="home_to" name="to"
                            class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="" {{ $selectedHomeTo === '' ? 'selected' : '' }}>Any end time</option>
                        @foreach($homeToMarks as $tMark)
                            <option value="{{ $tMark }}" {{ $selectedHomeTo === $tMark ? 'selected' : '' }}>
                                {{ $tMark }} WIB
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home_category" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Category</label>
                    <select autocomplete="off" id="home_category" name="category"
                            class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="">All Categories</option>
                        @foreach($categories as $key => $lbl)
                            <option value="{{ $key }}" {{ request('category') === $key || request('category') === $lbl ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="home_capacity" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Capacity</label>
                    <select autocomplete="off" id="home_capacity" name="capacity"
                            class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="" {{ !request()->filled('capacity') ? 'selected' : '' }}>Any capacity</option>
                        <option value="30" {{ request('capacity') == '30' ? 'selected' : '' }}>30–50 seats</option>
                        <option value="51" {{ request('capacity') == '51' ? 'selected' : '' }}>51–100 seats</option>
                        <option value="101" {{ request('capacity') == '101' ? 'selected' : '' }}>101–250 seats</option>
                        <option value="250" {{ request('capacity') == '250' ? 'selected' : '' }}>250+ seats</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="w-full h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <span>Search</span>
                    </button>
                </div>
            </div>

            <div class="mt-4 pt-3.5 border-t border-[#F1F2F6] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <a href="{{ route('rooms.index', ['view' => 'grid']) }}" class="text-sm font-bold text-[#5B2BD6] hover:text-[#4A20B8] inline-flex items-center gap-1">
                    <span>Browse all rooms</span>
                    <span aria-hidden="true">→</span>
                </a>
                <span class="text-xs text-[#6B7280]">Regular booking deadline: H-3 (H-5 for Auditoriums)</span>
            </div>
        </x-card>

        {{-- "Schedule for {d M Y}" Section Header + Bookable Toggle + Legend --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 class="text-lg font-extrabold text-[#1F0B3D]">Schedule for {{ $chosenDateFormatted }}</h2>
            <div class="flex flex-wrap items-center gap-3">
                <label for="home_only_bookable" class="inline-flex flex-wrap items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-[#E6E8F0] text-[#1F0B3D] cursor-pointer select-none">
                    <input autocomplete="off" type="checkbox" id="home_only_bookable" name="bookable" value="1"
                           {{ $onlyBookable ? 'checked' : '' }}
                           class="sr-only peer js-bookable-toggle">
                    <span data-toggle-track="1"
                          class="relative inline-block w-11 h-6 flex-shrink-0 rounded-full bg-gray-200 transition-colors peer-checked:bg-[#6D28D9] peer-checked:*:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-[#6D28D9] peer-focus-visible:ring-offset-2 focus-visible:ring-2">
                        <span data-toggle-knob="1"
                              class="pointer-events-none absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-xs transition-transform {{ $onlyBookable ? 'translate-x-5' : '' }} peer-checked:translate-x-5"></span>
                    </span>
                    <span class="whitespace-nowrap font-medium text-sm">Bookable</span>
                    <span data-bookable-count="1" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ $onlyBookable ? 'bg-[#F3EEFF] text-[#6D28D9]' : 'bg-gray-100 text-[#6B7280]' }}">
                        {{ $bookableCount }} bookable
                    </span>
                </label>

                <div class="inline-flex flex-wrap items-center gap-4 px-3.5 py-2 rounded-xl bg-white border border-[#E6E8F0] text-xs font-semibold text-[#1F0B3D]">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Legend:</span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-sm bg-emerald-50 border-2 border-emerald-500 inline-block"></span>
                        <span>Available</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-sm bg-hatched-amber inline-block"></span>
                        <span>Pending</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-sm bg-sky-300 border border-sky-500 inline-block"></span>
                        <span>Approved</span>
                    </span>
                </div>
            </div>
        </div>
    </form>

    {{-- Today Table Card (Desktop Table + Mobile Stacked Cards) --}}
    <x-card padding="p-0" class="overflow-hidden">
        @if($sortedRooms->isEmpty())
            @if($onlyBookable)
                <div class="p-10 text-center">
                    <p class="text-sm font-bold text-[#1F0B3D]">No rooms are bookable on this date. Try another date.</p>
                    <a href="{{ $withoutBookableUrl }}" class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#5B2BD6] hover:bg-[#4A20B8] text-white text-xs font-extrabold transition-colors">
                        Show all rooms
                    </a>
                </div>
            @else
                <x-empty-state title="No rooms available" description="No active campus spaces found." />
            @endif
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                            <th class="py-3.5 px-6">Room</th>
                            <th class="py-3.5 px-4">Building</th>
                            <th class="py-3.5 px-4">Free hours</th>
                            <th class="py-3.5 px-4">Next free</th>
                            <th class="py-3.5 px-6 w-[320px]">Schedule</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F2F6] text-sm">
                        @foreach($sortedRooms as $room)
                            @php $sum = $roomSummaries[$room->id]; @endphp
                            <tr onclick="window.location='{{ route('rooms.show', $room) }}'"
                                class="hover:bg-[#F9FAFC] cursor-pointer transition-colors">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <x-safe-image :src="$room->photo"
                                                      :alt="$room->name"
                                                      class="w-10 h-10 rounded-lg object-cover shrink-0 border border-[#E6E8F0] bg-gray-100"
                                                      fallbackClass="text-[9px] leading-tight p-0.5" />
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('rooms.show', $room) }}" class="font-bold text-[#1F0B3D] hover:text-[#5B2BD6]">
                                                    {{ $room->name }}
                                                </a>
                                                @if($room->status === 'UNDER_RENOVATION')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Under Renovation</span>
                                                @elseif($room->status === 'CLOSED')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-800 border border-red-200">Closed</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-[#6B7280]">{{ $room->category?->name ?? 'Room' }} · {{ $room->capacity }} seats</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-[#6B7280]">
                                    {{ str_starts_with(strtolower($room->building), 'building') || str_starts_with(strtolower($room->building), 'faculty') ? $room->building : 'Building ' . $room->building }}
                                </td>
                                <td class="py-4 px-4 font-medium text-[#1F0B3D]">
                                    @if($room->status === 'UNDER_RENOVATION')
                                        <span class="text-gray-400">Under renovation</span>
                                    @elseif($room->status === 'CLOSED')
                                        <span class="text-gray-400">Closed</span>
                                    @elseif(!$sum['is_bookable_on_date'])
                                        <span class="text-gray-400">Not bookable until {{ $sum['earliest_formatted'] }}</span>
                                    @elseif($sum['free_minutes'] > 0)
                                        {{ $sum['free_hours_display'] }} {{ $sum['free_hours'] == 1 ? 'hr' : 'hrs' }}
                                    @else
                                        0 hrs
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    @if($room->status === 'UNDER_RENOVATION')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-500">
                                            Under renovation
                                        </span>
                                    @elseif($room->status === 'CLOSED')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-500">
                                            Closed
                                        </span>
                                    @elseif(!$sum['is_bookable_on_date'])
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-500">
                                            Not bookable until {{ $sum['earliest_formatted'] }}
                                        </span>
                                    @elseif($sum['free_minutes'] === 0 || empty($sum['next_free_start']))
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-600">
                                            Fully Booked
                                        </span>
                                    @elseif($sum['free_minutes'] <= 120)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            {{ $sum['next_free_start'] }} WIB
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ $sum['next_free_start'] }} WIB
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-6">
                                    @if($room->status !== 'UNDER_RENOVATION')
                                        <div data-schedule-bar="1" class="flex items-center h-2.5 rounded-full overflow-hidden border border-[#E6E8F0] bg-gray-50 gap-px" title="{{ $sum['operating_hours']['label'] }} WIB Schedule">
                                            @foreach($sum['cells'] as $seg)
                                                @if(!$sum['is_bookable_on_date'] || $seg['status'] === 'closed')
                                                    <div data-cell-status="closed" class="flex-1 h-full bg-gray-200" title="Not bookable until {{ $sum['earliest_formatted'] }}"></div>
                                                @elseif(strtolower($seg['status']) === 'approved')
                                                    <div data-cell-status="approved" class="flex-1 h-full bg-sky-300" title="{{ $seg['start'] }}–{{ $seg['end'] }} WIB: Approved"></div>
                                                @elseif(strtolower($seg['status']) === 'pending')
                                                    <div data-cell-status="pending" class="flex-1 h-full bg-hatched-amber" title="{{ $seg['start'] }}–{{ $seg['end'] }} WIB: Pending"></div>
                                                @else
                                                    <div data-cell-status="available" class="flex-1 h-full bg-emerald-100 border-y border-emerald-400" title="{{ $seg['start'] }}–{{ $seg['end'] }} WIB: Available"></div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Stacked Cards (< 768px) --}}
            <div class="md:hidden divide-y divide-[#E6E8F0]">
                @foreach($sortedRooms as $room)
                    @php $sum = $roomSummaries[$room->id]; @endphp
                    <a href="{{ route('rooms.show', $room) }}" class="block p-4 hover:bg-[#F9FAFC] transition-colors">
                        <div class="flex items-start justify-between gap-2 mb-1.5">
                            <div>
                                <div class="font-bold text-[#1F0B3D] text-sm">{{ $room->name }}</div>
                                <div class="text-xs text-[#6B7280]">
                                    {{ str_starts_with(strtolower($room->building), 'building') ? $room->building : 'Building ' . $room->building }}
                                </div>
                            </div>
                            @if($room->status === 'UNDER_RENOVATION')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-500">Under renovation</span>
                            @elseif($room->status === 'CLOSED')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-500">Closed</span>
                            @elseif(!$sum['is_bookable_on_date'])
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-500">Not bookable until {{ $sum['earliest_formatted'] }}</span>
                            @elseif($sum['free_minutes'] === 0 || empty($sum['next_free_start']))
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-100 text-gray-600">Fully Booked</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $sum['next_free_start'] }} WIB</span>
                            @endif
                        </div>
                        <div class="text-xs text-[#1F0B3D] font-medium mb-2">
                            @if($room->status === 'UNDER_RENOVATION')
                                <span class="text-gray-400">Under renovation</span>
                            @elseif($room->status === 'CLOSED')
                                <span class="text-gray-400">Closed</span>
                            @elseif(!$sum['is_bookable_on_date'])
                                <span class="text-gray-400">Not bookable until {{ $sum['earliest_formatted'] }}</span>
                            @else
                                Free hours: {{ $sum['free_hours_display'] }} {{ $sum['free_hours'] == 1 ? 'hr' : 'hrs' }}
                            @endif
                        </div>
                        @if($room->status !== 'UNDER_RENOVATION')
                            <div class="flex items-center h-2.5 rounded-full overflow-hidden border border-[#E6E8F0] gap-px">
                                @foreach($sum['cells'] as $seg)
                                    @if(!$sum['is_bookable_on_date'] || $seg['status'] === 'closed')
                                        <div class="flex-1 h-full bg-gray-200"></div>
                                    @elseif(strtolower($seg['status']) === 'approved')
                                        <div class="flex-1 h-full bg-sky-300"></div>
                                    @elseif(strtolower($seg['status']) === 'pending')
                                        <div class="flex-1 h-full bg-hatched-amber"></div>
                                    @else
                                        <div class="flex-1 h-full bg-emerald-100 border-y border-emerald-400"></div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </x-card>

@else
    {{-- ==============================================================
         4. ROOMS (/rooms)
         ============================================================== --}}

    {{-- Header with List | Grid Segmented Toggle --}}
    <x-page-header :title="$readOnly ? 'Room Availability' : 'Rooms'" :subtitle="$readOnly ? 'Read-only view for GA Staff.' : 'Explore bookable facilities across UPH campus.'">
        <div class="inline-flex items-center p-1 rounded-xl bg-white border border-[#E6E8F0]" role="group" aria-label="View mode toggle">
            <button type="button" id="btnViewList" onclick="setRoomsView('list')"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer {{ $currentView === 'list' ? 'bg-[#1F0B3D] text-white' : 'text-[#6B7280] hover:text-[#1F0B3D]' }}">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                <span>List</span>
            </button>
            <button type="button" id="btnViewGrid" onclick="setRoomsView('grid')"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer {{ $currentView !== 'list' ? 'bg-[#1F0B3D] text-white' : 'text-[#6B7280] hover:text-[#1F0B3D]' }}">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                <span>Grid</span>
            </button>
        </div>
    </x-page-header>

    {{-- Search & Filter Card: q, Date, From, To, Category, Capacity, Sort, Search button (submits only on Search button or Enter) --}}
    <x-card class="mb-6" padding="p-5">
        <form autocomplete="off" action="{{ $indexRouteUrl }}" method="GET" id="roomsFilterForm">
            <input autocomplete="off" type="hidden" name="view" id="rooms_view_input" value="{{ $currentView }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end mb-4">
                <div class="sm:col-span-2">
                    <label for="filter_q" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Search</label>
                    <input autocomplete="off" type="text" id="filter_q" name="q"
                           value="{{ $filterQ }}"
                           placeholder="Search room code, name, or building..."
                           class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                </div>

                <div>
                    <label for="filter_date" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Date</label>
                    <input autocomplete="off" type="date" id="filter_date" name="date"
                           value="{{ $targetScheduleDate }}"
                           @if(!$readOnly)
                               min="{{ $earliestAnyDateStr }}"
                               max="{{ $latestAnyDateStr }}"
                           @endif
                           class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                </div>

                <div>
                    <label for="filter_sort" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Sort</label>
                    <select autocomplete="off" id="filter_sort" name="sort"
                            class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="name" {{ $sortBy === 'name' ? 'selected' : '' }}>Name A–Z</option>
                        <option value="capacity" {{ $sortBy === 'capacity' ? 'selected' : '' }}>Capacity</option>
                        <option value="building" {{ $sortBy === 'building' ? 'selected' : '' }}>Building</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label for="filter_from" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">From</label>
                    <select autocomplete="off" id="filter_from" name="from"
                            class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="">Any start time</option>
                        @foreach($homeFromMarks as $fMark)
                            <option value="{{ $fMark }}" {{ $selectedFilterFrom === $fMark ? 'selected' : '' }}>{{ $fMark }} WIB</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_to" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">To</label>
                    <select autocomplete="off" id="filter_to" name="to"
                            class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="">Any end time</option>
                        @foreach($homeToMarks as $tMark)
                            <option value="{{ $tMark }}" {{ $selectedFilterTo === $tMark ? 'selected' : '' }}>{{ $tMark }} WIB</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_category" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Category</label>
                    <select autocomplete="off" id="filter_category" name="category"
                            class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="">All Categories</option>
                        @foreach($categories as $key => $lbl)
                            <option value="{{ $key }}" {{ request('category') === $key || request('category') === $lbl ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_capacity" class="block text-[11px] font-bold uppercase tracking-wider text-[#1F0B3D] mb-1.5">Capacity</label>
                    <select autocomplete="off" id="filter_capacity" name="capacity"
                            class="w-full h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <option value="">All Capacities</option>
                        <option value="30" {{ request('capacity') == '30' ? 'selected' : '' }}>30+ seats</option>
                        <option value="50" {{ request('capacity') == '50' ? 'selected' : '' }}>50+ seats</option>
                        <option value="51" {{ request('capacity') == '51' ? 'selected' : '' }}>51–100 seats</option>
                        <option value="100" {{ request('capacity') == '100' ? 'selected' : '' }}>100+ seats</option>
                        <option value="101" {{ request('capacity') == '101' ? 'selected' : '' }}>101–250 seats</option>
                        <option value="250" {{ request('capacity') == '250' ? 'selected' : '' }}>250+ seats</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" id="roomsSearchBtn"
                            class="flex-1 h-10 px-4 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 transition-colors shadow-xs cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <span>Search</span>
                    </button>
                    @if($filterQ !== '' || $selectedFilterFrom !== '' || $selectedFilterTo !== '' || request()->filled('category') || request()->filled('capacity') || $onlyBookable)
                        <a href="{{ $indexRouteUrl . '?view=' . $currentView }}"
                           class="h-10 px-3 rounded-xl border border-[#E6E8F0] bg-white hover:bg-gray-50 text-xs font-bold text-[#6B7280] inline-flex items-center justify-center whitespace-nowrap">
                            Clear
                        </a>
                    @endif
                </div>
            </div>

            @if(!$readOnly)
                <div class="mt-4 pt-3.5 border-t border-[#F1F2F6] flex flex-wrap items-center justify-between gap-3">
                    <label for="rooms_only_bookable" class="inline-flex flex-wrap items-center gap-2 text-[#1F0B3D] cursor-pointer select-none">
                        <input autocomplete="off" type="checkbox" id="rooms_only_bookable" name="bookable" value="1"
                               {{ $onlyBookable ? 'checked' : '' }}
                               class="sr-only peer js-bookable-toggle">
                        <span data-toggle-track="1"
                              class="relative inline-block w-11 h-6 flex-shrink-0 rounded-full bg-gray-200 transition-colors peer-checked:bg-[#6D28D9] peer-checked:*:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-[#6D28D9] peer-focus-visible:ring-offset-2 focus-visible:ring-2">
                            <span data-toggle-knob="1"
                                  class="pointer-events-none absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-xs transition-transform {{ $onlyBookable ? 'translate-x-5' : '' }} peer-checked:translate-x-5"></span>
                        </span>
                        <span class="whitespace-nowrap font-medium text-sm">Bookable</span>
                        <span data-bookable-count="1" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $onlyBookable ? 'bg-[#F3EEFF] text-[#6D28D9]' : 'bg-gray-100 text-[#6B7280]' }}">
                            {{ $bookableCount }} bookable
                        </span>
                    </label>
                    <span class="text-xs text-[#6B7280]">Regular booking deadline: H-3 (H-5 for Auditoriums)</span>
                </div>
            @endif
        </form>
    </x-card>

    @if($sortedRooms->isEmpty())
        <x-card>
            @if($onlyBookable)
                <div class="p-8 text-center">
                    <p class="text-sm font-bold text-[#1F0B3D]">No rooms are bookable on this date. Try another date.</p>
                    <a href="{{ $withoutBookableUrl }}" class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#5B2BD6] hover:bg-[#4A20B8] text-white text-xs font-extrabold transition-colors">
                        Show all rooms
                    </a>
                </div>
            @else
                <x-empty-state
                    title="No rooms match your filters"
                    description="Try clearing or adjusting the category, capacity, or date filter."
                    actionLabel="Reset Filters"
                    :actionUrl="$readOnly ? route('ga.availability.index', ['view' => $currentView]) : route('rooms.index', ['view' => $currentView])" />
            @endif
        </x-card>
    @else
        {{-- GRID VIEW (3 per row on desktop, 2 on tablet, 1 on mobile) --}}
        <div id="roomsGridContainer" class="{{ $currentView === 'list' ? 'hidden' : 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5' }}">
            @foreach($sortedRooms as $room)
                @php
                    $sum = $roomSummaries[$room->id];
                    $leadDays = (int) $room->lead_time_days;
                    $buildingText = str_starts_with(strtolower($room->building), 'building') || str_starts_with(strtolower($room->building), 'faculty')
                        ? $room->building
                        : 'Building ' . $room->building;
                    $isBookable = $room->status === 'AVAILABLE';
                @endphp
                <x-card padding="p-5" class="flex flex-col justify-between hover:border-[#5B2BD6]/50 transition-colors">
                    <div>
                        <div class="relative mb-3.5 overflow-hidden rounded-xl border border-[#E6E8F0] bg-gray-100">
                            <x-safe-image :src="$room->photo"
                                          :alt="$room->name"
                                          class="w-full h-40 object-cover"
                                          fallbackClass="rounded-xl" />
                            @if($room->status === 'UNDER_RENOVATION')
                                <span class="absolute top-2.5 left-2.5 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300 shadow-xs">
                                    Under Renovation
                                </span>
                            @elseif($room->status === 'CLOSED')
                                <span class="absolute top-2.5 left-2.5 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold bg-red-100 text-red-900 border border-red-300 shadow-xs">
                                    Closed
                                </span>
                            @endif
                        </div>

                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-base font-extrabold text-[#1F0B3D] leading-snug">{{ $room->name }}</h2>
                                <span class="inline-block text-[11px] font-bold text-[#5B2BD6] mt-0.5">{{ $room->category?->name ?? 'Room' }}</span>
                            </div>
                            <x-deadline-chip :days="$leadDays" />
                        </div>
                        <p class="text-xs text-[#6B7280] font-medium mt-1">
                            {{ $buildingText }} · {{ $room->capacity }} seats
                        </p>

                        <hr class="my-4 border-[#F1F2F6]">

                        @if($isSearchingTime && $selectedFilterFrom && $selectedFilterTo)
                            <div class="mb-2.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Available {{ $selectedFilterFrom }}–{{ $selectedFilterTo }} WIB</span>
                            </div>
                        @endif

                        <div class="flex items-center justify-between text-xs mb-2">
                            <span class="font-semibold text-[#6B7280]">Availability on {{ $chosenDateFormatted }}</span>
                            @if($room->status === 'UNDER_RENOVATION')
                                <span class="font-bold text-amber-700">Under renovation</span>
                            @elseif($room->status === 'CLOSED')
                                <span class="font-bold text-red-700">Closed</span>
                            @elseif(!$sum['is_bookable_on_date'])
                                <span class="font-bold text-gray-500">Not bookable until {{ $sum['earliest_formatted'] }}</span>
                            @elseif($sum['free_minutes'] === 0)
                                <span class="font-bold text-gray-500">0 free hours</span>
                            @elseif($sum['free_minutes'] <= 120)
                                <span class="font-bold text-[#FF6B1A]">{{ $sum['free_hours_display'] }} free {{ $sum['free_hours'] == 1 ? 'hour' : 'hours' }}</span>
                            @else
                                <span class="font-bold text-emerald-600">{{ $sum['free_hours_display'] }} free {{ $sum['free_hours'] == 1 ? 'hour' : 'hours' }}</span>
                            @endif
                        </div>

                        {{-- 30-Minute Availability Bar (hidden for UNDER_RENOVATION) --}}
                        @if($room->status !== 'UNDER_RENOVATION')
                            <div data-schedule-bar="1" class="flex items-center h-2.5 rounded-full overflow-hidden border border-[#E6E8F0] bg-gray-50 gap-px mb-5">
                                @foreach($sum['cells'] as $seg)
                                    @if(!$isBookable || !$sum['is_bookable_on_date'] || $seg['status'] === 'closed')
                                        <div data-cell-status="closed" class="flex-1 h-full bg-gray-200" title="Not bookable until {{ $sum['earliest_formatted'] }}"></div>
                                    @elseif(strtolower($seg['status']) === 'approved')
                                        <div data-cell-status="approved" class="flex-1 h-full bg-sky-300" title="{{ $seg['start'] }}–{{ $seg['end'] }} WIB: Approved"></div>
                                    @elseif(strtolower($seg['status']) === 'pending')
                                        <div data-cell-status="pending" class="flex-1 h-full bg-hatched-amber" title="{{ $seg['start'] }}–{{ $seg['end'] }} WIB: Pending"></div>
                                    @else
                                        <div data-cell-status="available" class="flex-1 h-full bg-emerald-100 border-y border-emerald-400" title="{{ $seg['start'] }}–{{ $seg['end'] }} WIB: Available"></div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <div class="mb-5"></div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <a href="{{ $readOnly ? route('ga.availability.show', ['room' => $room->id, 'date' => $targetScheduleDate]) : route('rooms.show', ['room' => $room->id, 'date' => $targetScheduleDate]) }}"
                           class="inline-flex items-center gap-1 text-xs font-extrabold text-[#5B2BD6] hover:text-[#4A20B8]">
                            <span>View Room Details</span>
                            <span aria-hidden="true">→</span>
                        </a>
                        @if(!$isBookable && !$readOnly)
                            <span class="text-[11px] font-bold text-gray-400 cursor-not-allowed">Booking disabled</span>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>

        {{-- LIST VIEW (Table on desktop, stacked cards on mobile) --}}
        <div id="roomsListContainer" class="{{ $currentView === 'list' ? 'block' : 'hidden' }}">
            <x-card padding="p-0" class="overflow-hidden">
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                <th class="py-3.5 px-6">Room</th>
                                <th class="py-3.5 px-4">Building & Capacity</th>
                                <th class="py-3.5 px-4">Deadline</th>
                                <th class="py-3.5 px-4">Availability on {{ $chosenDateFormatted }}</th>
                                <th class="py-3.5 px-4 w-56">Schedule Bar</th>
                                <th class="py-3.5 px-6 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F2F6] text-sm">
                            @foreach($sortedRooms as $room)
                                @php
                                    $sum = $roomSummaries[$room->id];
                                    $leadDays = (int) $room->lead_time_days;
                                    $buildingText = str_starts_with(strtolower($room->building), 'building') || str_starts_with(strtolower($room->building), 'faculty')
                                        ? $room->building
                                        : 'Building ' . $room->building;
                                @endphp
                                <tr class="hover:bg-[#F9FAFC] transition-colors">
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            <x-safe-image :src="$room->photo"
                                                          :alt="$room->name"
                                                          class="w-11 h-11 rounded-lg object-cover shrink-0 border border-[#E6E8F0] bg-gray-100"
                                                          fallbackClass="text-[9px] leading-tight p-0.5" />
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-[#1F0B3D]">{{ $room->name }}</span>
                                                    @if($room->status === 'UNDER_RENOVATION')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Under Renovation</span>
                                                    @elseif($room->status === 'CLOSED')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-800 border border-red-200">Closed</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-[#6B7280]">{{ $room->category?->name ?? 'Room' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 text-[#6B7280]">{{ $buildingText }} · {{ $room->capacity }} seats</td>
                                    <td class="py-4 px-4"><x-deadline-chip :days="$leadDays" /></td>
                                    <td class="py-4 px-4">
                                        @if($room->status === 'UNDER_RENOVATION')
                                            <span class="font-bold text-amber-700 text-xs">Under renovation</span>
                                        @elseif($room->status === 'CLOSED')
                                            <span class="font-bold text-red-700 text-xs">Closed</span>
                                        @elseif(!$sum['is_bookable_on_date'])
                                            <span class="font-bold text-gray-500 text-xs">Not bookable until {{ $sum['earliest_formatted'] }}</span>
                                        @elseif($sum['free_minutes'] === 0)
                                            <span class="font-bold text-gray-500 text-xs">0 free hours</span>
                                        @elseif($sum['free_minutes'] <= 120)
                                            <span class="font-bold text-[#FF6B1A] text-xs">{{ $sum['free_hours_display'] }} free {{ $sum['free_hours'] == 1 ? 'hour' : 'hours' }}</span>
                                        @else
                                            <span class="font-bold text-emerald-600 text-xs">{{ $sum['free_hours_display'] }} free {{ $sum['free_hours'] == 1 ? 'hour' : 'hours' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        @if($room->status !== 'UNDER_RENOVATION')
                                            <div class="flex items-center h-2.5 rounded-full overflow-hidden border border-[#E6E8F0] gap-px">
                                                @foreach($sum['cells'] as $seg)
                                                    @if(!$sum['is_bookable_on_date'] || $seg['status'] === 'closed')
                                                        <div class="flex-1 h-full bg-gray-200"></div>
                                                    @elseif(strtolower($seg['status']) === 'approved')
                                                        <div class="flex-1 h-full bg-sky-300"></div>
                                                    @elseif(strtolower($seg['status']) === 'pending')
                                                        <div class="flex-1 h-full bg-hatched-amber"></div>
                                                    @else
                                                        <div class="flex-1 h-full bg-emerald-100 border-y border-emerald-400"></div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <a href="{{ $readOnly ? route('ga.availability.show', ['room' => $room->id, 'date' => $targetScheduleDate]) : route('rooms.show', ['room' => $room->id, 'date' => $targetScheduleDate]) }}" class="text-xs font-extrabold text-[#5B2BD6] hover:text-[#4A20B8]">
                                            View Room Details →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile stacked cards for list view --}}
                <div class="md:hidden divide-y divide-[#E6E8F0]">
                    @foreach($sortedRooms as $room)
                        @php
                            $sum = $roomSummaries[$room->id];
                            $leadDays = (int) $room->lead_time_days;
                            $buildingText = str_starts_with(strtolower($room->building), 'building') ? $room->building : 'Building ' . $room->building;
                        @endphp
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-bold text-[#1F0B3D] text-sm">{{ $room->name }}</div>
                                <x-deadline-chip :days="$leadDays" />
                            </div>
                            <div class="text-xs text-[#6B7280] mt-0.5">{{ $buildingText }} · {{ $room->capacity }} seats</div>
                            <div class="flex items-center justify-between text-xs mt-3 mb-1.5">
                                <span class="text-[#6B7280]">Availability on {{ $chosenDateFormatted }}</span>
                                @if($room->status === 'UNDER_RENOVATION')
                                    <span class="font-bold text-amber-700">Under renovation</span>
                                @elseif($room->status === 'CLOSED')
                                    <span class="font-bold text-red-700">Closed</span>
                                @elseif(!$sum['is_bookable_on_date'])
                                    <span class="font-bold text-gray-500">Not bookable until {{ $sum['earliest_formatted'] }}</span>
                                @else
                                    <span class="font-bold {{ $sum['free_minutes'] <= 120 && $sum['free_minutes'] > 0 ? 'text-[#FF6B1A]' : ($sum['free_minutes'] === 0 ? 'text-gray-500' : 'text-emerald-600') }}">
                                        {{ $sum['free_hours_display'] }} free {{ $sum['free_hours'] == 1 ? 'hour' : 'hours' }}
                                    </span>
                                @endif
                            </div>
                            @if($room->status !== 'UNDER_RENOVATION')
                                <div class="flex items-center h-2 rounded-full overflow-hidden border border-[#E6E8F0] gap-px mb-3">
                                    @foreach($sum['cells'] as $seg)
                                        <div class="flex-1 h-full {{ !$sum['is_bookable_on_date'] || $seg['status'] === 'closed' ? 'bg-gray-200' : (strtolower($seg['status']) === 'approved' ? 'bg-sky-300' : (strtolower($seg['status']) === 'pending' ? 'bg-hatched-amber' : 'bg-emerald-100')) }}"></div>
                                    @endforeach
                                </div>
                            @endif
                            <a href="{{ $readOnly ? route('ga.availability.show', ['room' => $room->id, 'date' => $targetScheduleDate]) : route('rooms.show', ['room' => $room->id, 'date' => $targetScheduleDate]) }}" class="text-xs font-extrabold text-[#5B2BD6]">View Room Details →</a>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>
    @endif
@endif
@endsection

@section('scripts')
<script>
if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

function saveMySpaceScrollPosition() {
    try {
        sessionStorage.setItem('myspace-scroll-' + window.location.pathname, String(Math.round(window.scrollY || window.pageYOffset || 0)));
    } catch (e) {}
}

function syncHomeTimeSlot(val) {
    if (!val) return;
    var parts = val.split('-');
    if (parts.length === 2) {
        var st = document.getElementById('home_start_time');
        var et = document.getElementById('home_end_time');
        if (st) st.value = parts[0];
        if (et) et.value = parts[1];
    }
}

function setRoomsView(mode) {
    var grid = document.getElementById('roomsGridContainer');
    var list = document.getElementById('roomsListContainer');
    var btnGrid = document.getElementById('btnViewGrid');
    var btnList = document.getElementById('btnViewList');
    var input = document.getElementById('rooms_view_input');

    if (input) input.value = mode;
    try { localStorage.setItem('myspace_rooms_view', mode); } catch (e) {}

    if (grid && list) {
        if (mode === 'list') {
            grid.classList.add('hidden');
            list.classList.remove('hidden');
            btnList.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer bg-[#1F0B3D] text-white';
            btnGrid.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer text-[#6B7280] hover:text-[#1F0B3D]';
        } else {
            list.classList.add('hidden');
            grid.classList.remove('hidden');
            grid.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5';
            btnGrid.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer bg-[#1F0B3D] text-white';
            btnList.className = 'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer text-[#6B7280] hover:text-[#1F0B3D]';
        }
    }

    var url = new URL(window.location.href);
    url.searchParams.set('view', mode);
    window.history.replaceState({}, '', url.toString());
}

document.addEventListener('DOMContentLoaded', function() {
    var url = new URL(window.location.href);
    if (!url.searchParams.has('view') && document.getElementById('roomsGridContainer')) {
        try {
            var savedView = localStorage.getItem('myspace_rooms_view');
            if (savedView === 'list' || savedView === 'grid') {
                setRoomsView(savedView);
            }
        } catch (e) {}
    }

    ['homeSearchForm', 'roomsFilterForm'].forEach(function(formId) {
        var form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', function() {
            saveMySpaceScrollPosition();
        });

        var toggle = form.querySelector('input[type="checkbox"][name="bookable"]');
        if (toggle) {
            toggle.addEventListener('change', function() {
                saveMySpaceScrollPosition();
                form.submit();
            });
        }
    });

    var scrollKey = 'myspace-scroll-' + window.location.pathname;
    try {
        var savedScroll = sessionStorage.getItem(scrollKey);
        if (savedScroll !== null) {
            sessionStorage.removeItem(scrollKey);
            var y = parseInt(savedScroll, 10);
            if (!isNaN(y) && y >= 0) {
                window.scrollTo(0, y);
            }
        }
    } catch (e) {}
});
</script>
@endsection
