@extends('layouts.app')

@php
    $readOnly = !empty($readOnly);

    $buildingText = str_starts_with(strtolower($room->building), 'building') || str_starts_with(strtolower($room->building), 'faculty')
        ? $room->building
        : 'Building ' . $room->building;

    $availabilityService = app(\App\Services\AvailabilityService::class);
    $bookingTimeRules = app(\App\Services\BookingTimeRules::class);

    $calendarData = $calendarData ?? $availabilityService->monthGrid($room, $selectedDate->format('Y-m'), $readOnly);
    $dayData = $dayData ?? $availabilityService->dayGrid($room, $selectedDate, $bookings ?? null, $readOnly);

    $calMonthStart = $selectedDate->copy()->startOfMonth();
    $prevMonthStr  = $calendarData['prev_month'] ?? $calMonthStart->copy()->subMonth()->format('Y-m');
    $nextMonthStr  = $calendarData['next_month'] ?? $calMonthStart->copy()->addMonth()->format('Y-m');

    $cells = $dayData['cells'] ?? [];
    $blocks = $dayData['blocks'] ?? [];
    $operatingHours = $dayData['operating_hours'] ?? \App\Support\RoomHours::forRoom($room);
    $timeRulesMatrix = $dayData['time_rules_matrix'] ?? null;

    $isRoomBookable = $room->status === 'AVAILABLE';
    $detailBaseRoute = $readOnly ? route('ga.availability.show', $room) : route('rooms.show', $room);

    $reqStartParam = request('start', request('start_time'));
    $reqEndParam = request('end', request('end_time'));
    $hasExplicitStartParam = !$readOnly && $reqStartParam !== null && trim((string) $reqStartParam) !== '';
    $hasExplicitEndParam = !$readOnly && $reqEndParam !== null && trim((string) $reqEndParam) !== '';

    $initialStart = '';
    $initialEnd = '';
    $initialTimeError = null;
    $isInitialSelectionValid = false;
    $initialDurationLabel = '';

    if (!$readOnly && $isDateAllowed && $isRoomBookable) {
        if ($hasExplicitStartParam && $hasExplicitEndParam) {
            $initialStart = trim((string) $reqStartParam);
            $initialEnd = trim((string) $reqEndParam);
            $initialTimeError = $bookingTimeRules->validate($room, $initialStart, $initialEnd, $cells);
        } elseif ($hasExplicitStartParam) {
            $initialStart = trim((string) $reqStartParam);
        } elseif ($hasExplicitEndParam) {
            $initialEnd = trim((string) $reqEndParam);
            $initialTimeError = $bookingTimeRules->validate($room, $initialStart, $initialEnd, $cells);
        }

        if ($initialTimeError === null && $initialStart !== '' && $initialEnd !== '') {
            $isInitialSelectionValid = true;
            $sMin = \App\Support\RoomHours::toMinutes($initialStart) ?? 0;
            $eMin = \App\Support\RoomHours::toMinutes($initialEnd) ?? 0;
            $initialDurationLabel = \App\Services\BookingTimeRules::formatDurationLabel(max(30, $eMin - $sMin));
        }
    }

    if (!$readOnly && $initialTimeError === null) {
        if ($errors->has('start_time')) {
            $initialTimeError = $errors->first('start_time');
            $isInitialSelectionValid = false;
        } elseif ($errors->has('end_time')) {
            $initialTimeError = $errors->first('end_time');
            $isInitialSelectionValid = false;
        } elseif (session('error')) {
            $initialTimeError = (string) session('error');
            $isInitialSelectionValid = false;
        }
    }

    // Build initial valid end options for the selected start time (empty on first load when no start is selected)
    $startOptions = $timeRulesMatrix['start_options'] ?? [];
    $suggestedStart = (string) ($timeRulesMatrix['suggested_start'] ?? '');
    $suggestedEnd = (string) ($timeRulesMatrix['suggested_end'] ?? '');
    $initialValidEnds = [];
    if ($initialStart !== '') {
        foreach ($startOptions as $sOpt) {
            if ($sOpt['time'] === $initialStart && empty($sOpt['disabled'])) {
                $initialValidEnds = $sOpt['valid_ends'] ?? [];
                break;
            }
        }
    }

    // Build hour tick marks from open to close
    $openMin = (int) ($operatingHours['open'] ?? 420);
    $closeMin = (int) ($operatingHours['close'] ?? 1020);
    $spanMin = max(30, $closeMin - $openMin);
    $hourTicks = [];
    for ($m = $openMin; $m <= $closeMin; $m += 30) {
        if ($m % 60 === 0) {
            $hourIdx = intdiv($m - $openMin, 60);
            $hourTicks[] = [
                'time' => \App\Support\RoomHours::formatMinutes($m),
                'pct' => round((($m - $openMin) / $spanMin) * 100, 4),
                'show_desktop_label' => ($hourIdx % 2 === 0),
                'show_mobile_label' => ($hourIdx % 3 === 0),
            ];
        }
    }
@endphp

@section('title', $room->name)
@section('topbar-title', $readOnly ? 'Room Availability' : 'Room Detail')

@section('content')
    {{-- Header with Back link --}}
    <div class="mb-4">
        <x-back-link
            :href="$readOnly ? route('ga.availability.index', ['view' => 'grid']) : route('rooms.index', ['view' => 'grid'])"
            :label="$readOnly ? 'Back to Availability' : 'Back to Rooms'" />
    </div>
    <x-page-header
        :title="$room->name"
        :subtitle="$buildingText . ' · ' . ($room->category?->name ?? 'Room') . ' · ' . $room->capacity . ' seats'">
        <div class="flex items-center gap-2">
            @if($room->status === 'UNDER_RENOVATION')
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
                    Under Renovation
                </span>
            @elseif($room->status === 'CLOSED')
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-red-100 text-red-900 border border-red-300">
                    Closed
                </span>
            @endif
            <x-deadline-chip :days="$leadDays" suffix="Deadline" />
        </div>
    </x-page-header>

    {{-- Room Photo at the top of room detail --}}
    <div class="mb-6 overflow-hidden rounded-[14px] border border-[#E6E8F0] bg-white shadow-xs">
        <x-safe-image :src="$room->photo"
                      :alt="$room->name"
                      class="w-full h-56 sm:h-72 object-cover"
                      fallbackClass="rounded-[14px]" />
    </div>

    @if(!$isRoomBookable)
        <div class="flex items-center gap-3 px-4 py-3.5 rounded-[14px] bg-amber-50 border border-amber-300 text-amber-950 text-sm font-bold mb-6" role="alert">
            <svg class="w-5 h-5 text-amber-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>
                This room is currently <strong>{{ $room->status === 'UNDER_RENOVATION' ? 'Under Renovation' : 'Closed' }}</strong> and cannot be booked.
            </span>
        </div>
    @endif

    @if(!$readOnly)
        {{-- Earliest Bookable Info Banner (Light Blue) --}}
        <div class="flex items-center gap-3 px-4 py-3.5 rounded-[14px] bg-sky-50 border border-sky-200 text-sky-900 text-sm font-semibold mb-6">
            <svg class="w-5 h-5 text-sky-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
            <span>
                Earliest bookable: {{ $earliestDate->format('d M Y') }} (minimum {{ $leadDays }} days in advance).
            </span>
        </div>
    @endif

    {{-- Two-Column Layout on Desktop, Stacked on Mobile --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- LEFT COLUMN (5 cols on desktop): Floorplan + Month Calendar --}}
        <div class="lg:col-span-5 space-y-6">
            {{-- ROOM FLOORPLAN Card --}}
            <x-card padding="p-5">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#1F0B3D]">ROOM FLOORPLAN</span>
                    <span class="text-[11px] font-medium text-[#6B7280]">Tap blueprint to zoom</span>
                </div>

                <div onclick="openFloorplanModal()"
                     class="relative border-2 border-dashed border-[#CBD5E1] rounded-xl bg-[#F8FAFC] p-4 min-h-[210px] flex flex-col items-center justify-center cursor-pointer group hover:border-[#5B2BD6] transition-colors">
                    <x-safe-image :src="$room->layout_image"
                                  :alt="'Illustration of ' . $room->name"
                                  class="max-h-44 object-contain rounded-lg"
                                  fallbackClass="w-full h-40 rounded-lg" />

                    <button type="button" onclick="event.stopPropagation(); openFloorplanModal();"
                            class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-[#E6E8F0] shadow-xs text-xs font-bold text-[#1F0B3D] hover:bg-[#F3EEFF] hover:text-[#5B2BD6] transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                        <span>Click to Enlarge</span>
                    </button>
                </div>
                <p class="text-[11px] text-[#6B7280] italic mt-2 text-center">
                    Illustration only, not the official UPH floor plan.
                </p>
            </x-card>

            {{-- MONTH CALENDAR Card --}}
            <div>
                @if($readOnly)
                    <p class="text-sm text-[#6B7280] mb-2">Read-only view for GA Staff.</p>
                @endif
                <x-card padding="p-5">
                    <div class="flex items-center justify-between mb-4">
                        <button type="button"
                                id="calPrevMonthBtn"
                                data-target-month="{{ $prevMonthStr }}"
                                onclick="navigateCalendarMonth(this.getAttribute('data-target-month'))"
                                class="w-8 h-8 rounded-lg border border-[#E6E8F0] flex items-center justify-center text-[#1F0B3D] hover:bg-[#F6F7FB] cursor-pointer"
                                aria-label="Previous month">
                            ‹
                        </button>
                        <h2 id="calMonthHeading" class="text-sm font-extrabold text-[#1F0B3D]">{{ $calendarData['month_label'] ?? $calMonthStart->format('F Y') }}</h2>
                        <button type="button"
                                id="calNextMonthBtn"
                                data-target-month="{{ $nextMonthStr }}"
                                onclick="navigateCalendarMonth(this.getAttribute('data-target-month'))"
                                class="w-8 h-8 rounded-lg border border-[#E6E8F0] flex items-center justify-center text-[#1F0B3D] hover:bg-[#F6F7FB] cursor-pointer"
                                aria-label="Next month">
                            ›
                        </button>
                    </div>

                    {{-- Day Headers Sun to Sat --}}
                    <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-bold text-[#6B7280] mb-2">
                        <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                    </div>

                    @php
                        $startDayOfWeek = (int) ($calendarData['start_day_of_week'] ?? $calMonthStart->dayOfWeek);
                    @endphp
                    <div id="calDayGrid" class="grid grid-cols-7 gap-1.5 text-center text-xs">
                        @for($blank = 0; $blank < $startDayOfWeek; $blank++)
                            <div class="h-9"></div>
                        @endfor

                        @foreach($calendarData['days'] as $dayItem)
                            @php
                                $dayStr = $dayItem['date'];
                                $d = $dayItem['day'];
                                $inRange = (bool) $dayItem['bookable'];
                                $isSelected = $dayStr === $selectedDateStr;
                                $hasPending = $dayItem['status'] === 'pending';
                                $hasApproved = $dayItem['status'] === 'approved';
                                $isPastDay = !empty($dayItem['is_past']);
                            @endphp

                            @if(!$inRange)
                                <span data-cal-day="{{ $dayStr }}"
                                      data-day-status="{{ $dayItem['status'] }}"
                                      data-cal-closed="1"
                                      onclick="onCalendarClosedDayClick('{{ $dayStr }}')"
                                      class="h-9 rounded-lg flex items-center justify-center bg-gray-100 text-gray-400 cursor-not-allowed select-none"
                                      title="{{ $dayItem['reason'] }}">
                                    {{ $d }}
                                </span>
                            @elseif($isSelected)
                                <a href="{{ $detailBaseRoute . '?date=' . $dayStr }}"
                                   data-cal-day="{{ $dayStr }}"
                                   data-day-status="{{ $dayItem['status'] }}"
                                   @if($isPastDay) data-cal-past="1" @endif
                                   onclick="onCalendarBookableDayClick('{{ $dayStr }}', event)"
                                   class="h-9 rounded-lg flex items-center justify-center font-extrabold bg-[#FF6B1A] text-white shadow-xs {{ $isPastDay ? 'opacity-70' : '' }}"
                                   aria-current="date">
                                    {{ $d }}
                                </a>
                            @elseif($hasPending)
                                <a href="{{ $detailBaseRoute . '?date=' . $dayStr }}"
                                   data-cal-day="{{ $dayStr }}"
                                   data-day-status="{{ $dayItem['status'] }}"
                                   @if($isPastDay) data-cal-past="1" @endif
                                   onclick="onCalendarBookableDayClick('{{ $dayStr }}', event)"
                                   class="h-9 rounded-lg flex items-center justify-center font-bold bg-amber-50 border border-amber-400 text-amber-900 hover:bg-amber-100 transition-colors {{ $isPastDay ? 'opacity-60' : '' }}"
                                   title="{{ $dayItem['reason'] }}">
                                    {{ $d }}
                                </a>
                            @elseif($hasApproved)
                                <a href="{{ $detailBaseRoute . '?date=' . $dayStr }}"
                                   data-cal-day="{{ $dayStr }}"
                                   data-day-status="{{ $dayItem['status'] }}"
                                   @if($isPastDay) data-cal-past="1" @endif
                                   onclick="onCalendarBookableDayClick('{{ $dayStr }}', event)"
                                   class="h-9 rounded-lg flex items-center justify-center font-bold bg-sky-50 border border-sky-400 text-sky-900 hover:bg-sky-100 transition-colors {{ $isPastDay ? 'opacity-60' : '' }}"
                                   title="{{ $dayItem['reason'] }}">
                                    {{ $d }}
                                </a>
                            @else
                                <a href="{{ $detailBaseRoute . '?date=' . $dayStr }}"
                                   data-cal-day="{{ $dayStr }}"
                                   data-day-status="{{ $dayItem['status'] }}"
                                   @if($isPastDay) data-cal-past="1" @endif
                                   onclick="onCalendarBookableDayClick('{{ $dayStr }}', event)"
                                   class="h-9 rounded-lg flex items-center justify-center font-bold bg-white border-2 border-emerald-500 text-[#1F0B3D] hover:bg-emerald-50 transition-colors {{ $isPastDay ? 'opacity-60' : '' }}"
                                   title="{{ $dayItem['reason'] }}">
                                    {{ $d }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </x-card>
            </div>
        </div>

        {{-- RIGHT COLUMN (7 cols on desktop): Room Specifications + Timeline + (Requester only) Your Selection --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Room Specifications Card --}}
            <x-card padding="p-6">
                <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">Room Specifications</h2>
                <dl class="divide-y divide-[#F1F2F6] text-sm">
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Capacity</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ $room->capacity }} seats</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Size</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ $room->dimensions }}</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Operating Hours</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ $room->operating_hours ?: ($operatingHours['label'] . ' WIB') }}</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <dt class="text-[#6B7280] font-medium">Lead time</dt>
                        <dd class="font-bold text-[#1F0B3D]">{{ $leadDays }} days in advance (H-{{ $leadDays }})</dd>
                    </div>
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                        <dt class="text-[#6B7280] font-medium">Fixed assets</dt>
                        <dd class="sm:text-right">
                            <span class="font-bold text-[#1F0B3D]">{{ $room->fixed_assets ?: 'Whiteboard, Ceiling Projector, AC' }}</span>
                            <span class="block text-xs text-[#6B7280]">Not borrowable</span>
                        </dd>
                    </div>
                    @if($room->description)
                        <div class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                            <dt class="text-[#6B7280] font-medium shrink-0">Description</dt>
                            <dd class="font-medium text-[#1F0B3D] sm:text-right">{{ $room->description }}</dd>
                        </div>
                    @endif
                    @if($room->facility_rules)
                        <div class="pt-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                            <dt class="text-[#6B7280] font-medium shrink-0">Facility Rules</dt>
                            <dd class="text-xs font-medium text-[#1F0B3D] sm:text-right whitespace-pre-line">{{ $room->facility_rules }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            {{-- Timeline · {selected date} Card --}}
            <x-card padding="p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <h2 id="timelineCardHeading" class="text-base font-extrabold text-[#1F0B3D]">
                        Timeline · {{ $selectedDate->format('D d M Y') }}
                    </h2>
                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-[#6B7280]">
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs border-2 border-emerald-500 bg-emerald-50 inline-block"></span> Available</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-hatched-amber inline-block"></span> Pending</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-sky-300 border border-sky-500 inline-block"></span> Approved</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-xs bg-gray-200 border border-gray-300 inline-block"></span> Closed</span>
                    </div>
                </div>

                <div id="timelineCardBody" class="{{ ($readOnly && !empty($dayData['is_past'])) ? 'opacity-80' : '' }}" @if($readOnly && !empty($dayData['is_past'])) data-past-timeline="1" @endif>
                    @if(!$isDateAllowed)
                        <div id="timelineClosedReasonBox" class="p-4 rounded-xl bg-gray-50 border border-[#E6E8F0] text-xs font-semibold text-[#6B7280]">
                            {{ $dayData['reason'] }}
                        </div>
                    @else
                        {{-- One 30-Minute Bar for the Selected Day (with Closed outside operating hours and hour tick marks) --}}
                        <div class="mb-6">
                            <div class="flex items-center justify-between text-[11px] font-bold text-[#6B7280] mb-1.5">
                                <span>{{ $operatingHours['open_time'] }} WIB</span>
                                <span>{{ $dayData['free_hours_display'] ?? 0 }} free {{ ($dayData['free_hours'] ?? 0) == 1 ? 'hour' : 'hours' }}</span>
                                <span>{{ $operatingHours['close_time'] }} WIB</span>
                            </div>

                            <div id="dayTimelineBar" data-schedule-bar="1" class="flex items-center h-6 rounded-xl overflow-hidden border border-[#E6E8F0] bg-gray-50 gap-px p-0.5">
                                <div data-timeline-closed="before"
                                     data-status="closed"
                                     title="Before {{ $operatingHours['open_time'] }} WIB: Closed"
                                     class="px-2 h-full flex items-center justify-center bg-gray-200 text-gray-600 text-[10px] font-bold select-none shrink-0 rounded-l-lg">
                                    Closed
                                </div>

                                <div id="dayTimelineCellsTrack" class="flex-1 flex items-center h-full gap-px min-w-0">
                                    @foreach($cells as $cell)
                                        @php
                                            $cStatus = strtolower((string) ($cell['status'] ?? 'closed'));
                                            $isCellSelected = $isInitialSelectionValid
                                                && $cell['start'] >= $initialStart
                                                && $cell['end'] <= $initialEnd
                                                && $cStatus === 'available';

                                            $cColorClass = 'bg-gray-200';
                                            if ($isCellSelected) {
                                                $cColorClass = 'bg-[#FFF3EC] ring-2 ring-[#FF6B1A] border-y border-[#FF6B1A] z-10';
                                            } elseif ($cStatus === 'available') {
                                                $cColorClass = 'bg-emerald-100 border-y border-emerald-500';
                                            } elseif ($cStatus === 'pending') {
                                                $cColorClass = 'bg-hatched-amber';
                                            } elseif ($cStatus === 'approved') {
                                                $cColorClass = 'bg-sky-300 border-y border-sky-500';
                                            }
                                        @endphp
                                        <div data-timeline-cell="1"
                                             data-start="{{ $cell['start'] }}"
                                             data-end="{{ $cell['end'] }}"
                                             data-status="{{ $cStatus }}"
                                             @if($isCellSelected) data-selected="1" @endif
                                             title="{{ $cell['start'] }}–{{ $cell['end'] }} WIB: {{ ucfirst($cStatus) }}"
                                             class="flex-1 h-full transition-colors {{ $cColorClass }}"></div>
                                    @endforeach
                                </div>

                                <div data-timeline-closed="after"
                                     data-status="closed"
                                     title="After {{ $operatingHours['close_time'] }} WIB: Closed"
                                     class="px-2 h-full flex items-center justify-center bg-gray-200 text-gray-600 text-[10px] font-bold select-none shrink-0 rounded-r-lg">
                                    Closed
                                </div>
                            </div>

                            {{-- Hour tick marks (every hour) and labels (every 2h on desktop, every 3h on mobile) --}}
                            <div id="dayTimelineTicks" class="relative h-5 mt-1 mx-12 select-none">
                                @foreach($hourTicks as $tick)
                                    <div data-hour-tick="{{ $tick['time'] }}"
                                         style="left: {{ $tick['pct'] }}%;"
                                         class="absolute top-0 -translate-x-1/2 flex flex-col items-center">
                                        <span class="block w-px h-1.5 bg-[#CBD5E1]"></span>
                                        @if($tick['show_desktop_label'])
                                            <span class="hidden sm:inline text-[10px] font-bold text-[#6B7280] leading-none mt-0.5">{{ $tick['time'] }}</span>
                                        @endif
                                        @if($tick['show_mobile_label'])
                                            <span class="inline sm:hidden text-[10px] font-bold text-[#6B7280] leading-none mt-0.5">{{ $tick['time'] }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if(!$readOnly)
                            {{-- Start time and End time selects (30-minute steps inside operating hours, no rule text) --}}
                            <div class="mb-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="startTimeSelect" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                                            Start time
                                        </label>
                                        <select autocomplete="off" id="startTimeSelect" name="start_time_select"
                                                onchange="onStartTimeChange()"
                                                class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-semibold text-[#1F0B3D]">
                                            <option value="">Select start time</option>
                                            @foreach($startOptions as $sOpt)
                                                @if(!$sOpt['disabled'])
                                                    <option value="{{ $sOpt['time'] }}"
                                                            {{ $initialStart === $sOpt['time'] ? 'selected' : '' }}>
                                                        {{ $sOpt['label'] }}
                                                    </option>
                                                @else
                                                    <option value="{{ $sOpt['time'] }}" disabled>
                                                        {{ $sOpt['label'] }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="endTimeSelect" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                                            End time
                                        </label>
                                        <select autocomplete="off" id="endTimeSelect" name="end_time_select"
                                                onchange="onEndTimeChange()"
                                                class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-semibold text-[#1F0B3D]">
                                            <option value="">Select end time</option>
                                            @foreach($initialValidEnds as $eOpt)
                                                <option value="{{ $eOpt['time'] }}"
                                                        {{ $initialEnd === $eOpt['time'] ? 'selected' : '' }}>
                                                    {{ $eOpt['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                @if($suggestedStart !== '' && $suggestedEnd !== '')
                                    <div class="mt-2.5">
                                        <button type="button"
                                                id="suggestedSlotBtn"
                                                onclick="applySuggestedSlot('{{ $suggestedStart }}', '{{ $suggestedEnd }}')"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F3EEFF] hover:bg-[#E9E0FF] text-[#5B2BD6] text-xs font-bold transition-colors cursor-pointer">
                                            <span>Saran: {{ $suggestedStart }}–{{ $suggestedEnd }}</span>
                                        </button>
                                    </div>
                                @endif

                                {{-- Short note when start change adjusts end to first valid option --}}
                                <p id="timeSelectionNote"
                                   class="text-xs text-[#6B7280] font-semibold mt-2 hidden"></p>

                                {{-- 13px danger error below selects --}}
                                <p id="timeSelectionError"
                                   role="alert"
                                   class="text-[13px] text-red-600 font-semibold mt-2 {{ $initialTimeError ? 'block' : 'hidden' }}">{{ $initialTimeError }}</p>
                            </div>
                        @endif

                        {{-- Pending and Approved Blocks in Timeline --}}
                        @if(!empty($blocks))
                            <div class="space-y-2 mt-4 pt-4 border-t border-[#F1F2F6]" id="timelineBlockList">
                                @foreach($blocks as $block)
                                    @php
                                        $bStatus = strtolower((string) ($block['status'] ?? 'pending'));
                                        $otherBookings = $block['other_bookings'] ?? [];
                                    @endphp
                                    @if($bStatus === 'approved')
                                        <div>
                                            @if($readOnly && !empty($block['review_url']))
                                                <a href="{{ $block['review_url'] }}"
                                                   class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-sky-100/80 border border-sky-300 text-sky-950 hover:bg-sky-100 transition-colors no-underline">
                                                    <span class="text-sm font-bold font-mono">{{ $block['label'] }}</span>
                                                    <span class="text-xs font-bold text-sky-800">
                                                        Approved ({{ $block['event_name'] ?: $block['reference_no'] }}@if(!empty($block['requester_type'])) · {{ $block['requester_type'] }}@endif)
                                                    </span>
                                                </a>
                                            @else
                                                <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-sky-100/80 border border-sky-300 text-sky-950 select-none">
                                                    <span class="text-sm font-bold font-mono">{{ $block['label'] }}</span>
                                                    <span class="text-xs font-bold text-sky-800">Approved</span>
                                                </div>
                                            @endif

                                            @if($readOnly && !empty($otherBookings))
                                                <div class="mt-1 px-3 text-[11px] text-[#6B7280]">
                                                    Also overlapping:
                                                    @foreach($otherBookings as $ob)
                                                        <a href="{{ $ob['review_url'] }}" class="font-semibold text-[#5B2BD6] hover:underline">
                                                            {{ $ob['reference_no'] }} ({{ $ob['event_name'] }} · {{ $ob['requester_type'] }})
                                                        </a>@if(!$loop->last), @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <div>
                                            @if($readOnly && !empty($block['review_url']))
                                                <a href="{{ $block['review_url'] }}"
                                                   class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-hatched-amber text-amber-950 hover:opacity-95 transition-opacity no-underline">
                                                    <span class="text-sm font-bold font-mono">{{ $block['label'] }}</span>
                                                    <span class="text-xs font-bold text-amber-900">
                                                        Pending ({{ $block['event_name'] ?: $block['reference_no'] }}@if(!empty($block['requester_type'])) · {{ $block['requester_type'] }}@endif)
                                                    </span>
                                                </a>
                                            @else
                                                <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-hatched-amber text-amber-950 select-none">
                                                    <span class="text-sm font-bold font-mono">{{ $block['label'] }}</span>
                                                    <span class="text-xs font-bold text-amber-900">Pending</span>
                                                </div>
                                            @endif

                                            @if($readOnly && !empty($otherBookings))
                                                <div class="mt-1 px-3 text-[11px] text-[#6B7280]">
                                                    Also overlapping:
                                                    @foreach($otherBookings as $ob)
                                                        <a href="{{ $ob['review_url'] }}" class="font-semibold text-[#5B2BD6] hover:underline">
                                                            {{ $ob['reference_no'] }} ({{ $ob['event_name'] }} · {{ $ob['requester_type'] }})
                                                        </a>@if(!$loop->last), @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @elseif($readOnly)
                            <div class="text-xs font-semibold text-emerald-700 bg-emerald-50/50 border border-emerald-200 rounded-xl px-4 py-3">
                                Available across all operating hours ({{ $operatingHours['label'] }} WIB).
                            </div>
                        @endif
                    @endif
                </div>
            </x-card>

            @if(!$readOnly)
                {{-- "Your selection" Card (Requester only) --}}
                <x-card padding="p-6" class="border-[#E6E8F0]">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#6B7280]">Your selection</span>
                        <span id="selectionEligibleChip" class="{{ $isInitialSelectionValid ? 'inline-flex' : 'hidden' }} items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Eligible Slot
                        </span>
                    </div>

                    <div id="selectionTimeDisplay" class="text-xl font-extrabold text-[#1F0B3D] mt-1">
                        @if($isInitialSelectionValid)
                            Selected: {{ $initialStart }}–{{ $initialEnd }} ({{ $initialDurationLabel }})
                        @else
                            Pilih jam mulai dan selesai untuk melanjutkan.
                        @endif
                    </div>

                    <p class="text-xs text-[#6B7280] mt-1.5 mb-5">
                        Proceed to fill equipment, banner requirements, and event permit details.
                    </p>

                    <form autocomplete="off" action="{{ route('bookings.create', $room) }}" method="GET" id="bookSlotForm">
                        <input autocomplete="off" type="hidden" name="date" id="selected_date_input" value="{{ $selectedDateStr }}">
                        <input autocomplete="off" type="hidden" name="start" id="selected_start_time" value="{{ $isInitialSelectionValid ? $initialStart : '' }}">
                        <input autocomplete="off" type="hidden" name="end" id="selected_end_time" value="{{ $isInitialSelectionValid ? $initialEnd : '' }}">

                        <button type="submit" id="bookSlotBtn"
                                {{ $isInitialSelectionValid ? '' : 'disabled' }}
                                class="w-full h-11 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed text-white text-sm font-extrabold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer shadow-xs">
                            @if(!$isRoomBookable)
                                <span>{{ $room->status === 'UNDER_RENOVATION' ? 'Under Renovation — Cannot be booked' : 'Closed — Cannot be booked' }}</span>
                            @else
                                <span>Book slot</span>
                                <span aria-hidden="true">→</span>
                            @endif
                        </button>
                    </form>
                </x-card>
            @endif
        </div>
    </div>

    {{-- Floorplan Zoom Modal --}}
    <div id="floorplanModal" onclick="closeFloorplanModal()" class="hidden fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div onclick="event.stopPropagation()" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-extrabold text-[#1F0B3D]">{{ $room->name }} — Floorplan Blueprint</h3>
                    <p class="text-xs text-[#6B7280]">{{ $buildingText }} · {{ $room->dimensions }} · {{ $room->capacity }} seats</p>
                </div>
                <button type="button" onclick="closeFloorplanModal()" class="w-8 h-8 rounded-lg bg-gray-100 text-gray-700 font-bold hover:bg-gray-200" aria-label="Close floorplan modal">×</button>
            </div>
            <div class="border-2 border-dashed border-[#CBD5E1] rounded-xl bg-[#F8FAFC] p-6 flex items-center justify-center">
                <x-safe-image :src="$room->layout_image"
                              :alt="'Illustration of ' . $room->name"
                              class="max-h-[420px] object-contain"
                              fallbackClass="w-full h-64 rounded-lg" />
            </div>
            <p class="text-xs text-[#6B7280] italic mt-3 text-center">
                Illustration only, not the official UPH floor plan.
            </p>
        </div>
    </div>
@endsection

@section('scripts')
<script>
var isReadOnlyView = @json($readOnly);
var roomShowBaseUrl = @json($detailBaseRoute);
var roomCalendarEndpoint = @json(route('rooms.calendar', $room));
var roomDayEndpoint = @json(route('rooms.day', $room));
var isRoomBookableFlag = @json($isRoomBookable);
var currentCalendarData = @json($calendarData);
var currentDayData = @json($dayData);
var currentSelectedDate = @json($selectedDateStr ?: null);

function escapeHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function setTimeSelectionError(msg) {
    var errEl = document.getElementById('timeSelectionError');
    if (!errEl) return;
    if (msg) {
        errEl.textContent = msg;
        errEl.classList.remove('hidden');
        errEl.classList.add('block');
    } else {
        errEl.textContent = '';
        errEl.classList.add('hidden');
        errEl.classList.remove('block');
    }
}

function setTimeSelectionNote(msg) {
    var noteEl = document.getElementById('timeSelectionNote');
    if (!noteEl) return;
    if (msg) {
        noteEl.textContent = msg;
        noteEl.classList.remove('hidden');
        noteEl.classList.add('block');
    } else {
        noteEl.textContent = '';
        noteEl.classList.add('hidden');
        noteEl.classList.remove('block');
    }
}

function highlightSelectedTimelineCells(startTime, endTime, isValid) {
    var cells = document.querySelectorAll('[data-timeline-cell="1"]');
    cells.forEach(function(cellEl) {
        var cStart = cellEl.getAttribute('data-start') || '';
        var cEnd = cellEl.getAttribute('data-end') || '';
        var cStatus = (cellEl.getAttribute('data-status') || 'closed').toLowerCase();

        var isSelected = !!(isValid && startTime && endTime && cStatus === 'available' && cStart >= startTime && cEnd <= endTime);
        if (isSelected) {
            cellEl.setAttribute('data-selected', '1');
            cellEl.className = 'flex-1 h-full transition-colors bg-[#FFF3EC] ring-2 ring-[#FF6B1A] border-y border-[#FF6B1A] z-10';
        } else {
            cellEl.removeAttribute('data-selected');
            var colorCls = 'bg-gray-200';
            if (cStatus === 'available') {
                colorCls = 'bg-emerald-100 border-y border-emerald-500';
            } else if (cStatus === 'pending') {
                colorCls = 'bg-hatched-amber';
            } else if (cStatus === 'approved') {
                colorCls = 'bg-sky-300 border-y border-sky-500';
            }
            cellEl.className = 'flex-1 h-full transition-colors ' + colorCls;
        }
    });
}

function getStartOptionEntry(startTime) {
    var matrix = currentDayData && currentDayData.time_rules_matrix ? currentDayData.time_rules_matrix : null;
    if (!matrix || !matrix.start_options) return null;
    for (var i = 0; i < matrix.start_options.length; i++) {
        if (matrix.start_options[i].time === startTime) {
            return matrix.start_options[i];
        }
    }
    return null;
}

function getValidEndEntry(startTime, endTime) {
    var sEntry = getStartOptionEntry(startTime);
    if (!sEntry || !sEntry.valid_ends) return null;
    for (var i = 0; i < sEntry.valid_ends.length; i++) {
        if (sEntry.valid_ends[i].time === endTime) {
            return sEntry.valid_ends[i];
        }
    }
    return null;
}

function updateSelectionCard(dateStr, startTime, endTime, durationLabel, isValidSelection) {
    if (isReadOnlyView) return;

    var dateInput = document.getElementById('selected_date_input');
    var startInput = document.getElementById('selected_start_time');
    var endInput = document.getElementById('selected_end_time');
    var timeDisplay = document.getElementById('selectionTimeDisplay');
    var chip = document.getElementById('selectionEligibleChip');
    var bookBtn = document.getElementById('bookSlotBtn');

    var ok = !!(isRoomBookableFlag && isValidSelection && dateStr && startTime && endTime);

    if (dateInput) dateInput.value = dateStr || '';
    if (startInput) startInput.value = ok ? startTime : '';
    if (endInput) endInput.value = ok ? endTime : '';

    if (timeDisplay) {
        timeDisplay.textContent = ok
            ? ('Selected: ' + startTime + '–' + endTime + (durationLabel ? ' (' + durationLabel + ')' : ''))
            : 'Pilih jam mulai dan selesai untuk melanjutkan.';
    }

    if (chip) {
        if (ok) {
            chip.textContent = 'Eligible Slot';
            chip.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        } else {
            chip.className = 'hidden items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        }
    }

    if (bookBtn) {
        bookBtn.disabled = !ok;
    }

    highlightSelectedTimelineCells(startTime, endTime, ok);
}

function populateEndOptionsForStart(startTime, preferredEndTime, autoPickFirstWhenInvalid) {
    var endSelect = document.getElementById('endTimeSelect');
    if (!endSelect) return { chosenEnd: '', adjusted: false };

    var sEntry = getStartOptionEntry(startTime);
    var validEnds = (sEntry && !sEntry.disabled && sEntry.valid_ends) ? sEntry.valid_ends : [];
    var chosenEnd = '';
    var adjusted = false;

    var html = '<option value="">Select end time</option>';
    validEnds.forEach(function(eOpt) {
        if (preferredEndTime && eOpt.time === preferredEndTime) {
            chosenEnd = eOpt.time;
        }
        html += '<option value="' + escapeHtml(eOpt.time) + '">' + escapeHtml(eOpt.label) + '</option>';
    });

    if (!chosenEnd && preferredEndTime && autoPickFirstWhenInvalid && validEnds.length > 0) {
        chosenEnd = validEnds[0].time;
        adjusted = true;
    }

    endSelect.innerHTML = html;
    endSelect.value = chosenEnd;

    return { chosenEnd: chosenEnd, adjusted: adjusted };
}

function validateAndApplyCurrentSelects(shouldVerifyWithServerOnUnknown) {
    if (isReadOnlyView) return;

    var startSelect = document.getElementById('startTimeSelect');
    var endSelect = document.getElementById('endTimeSelect');
    var startTime = startSelect ? startSelect.value : '';
    var endTime = endSelect ? endSelect.value : '';
    var dateStr = currentSelectedDate || (currentDayData ? currentDayData.date : '');

    if (!startTime || !endTime) {
        updateSelectionCard(dateStr, '', '', '', false);
        return;
    }

    var validEntry = getValidEndEntry(startTime, endTime);
    if (validEntry) {
        setTimeSelectionError('');
        updateSelectionCard(dateStr, startTime, endTime, validEntry.duration_label, true);
        return;
    }

    // Lookup precomputed BookingTimeRules error from server matrix
    var matrix = currentDayData && currentDayData.time_rules_matrix ? currentDayData.time_rules_matrix : null;
    var pairKey = startTime + '-' + endTime;
    if (matrix && matrix.errors_by_pair && matrix.errors_by_pair[pairKey]) {
        setTimeSelectionError(matrix.errors_by_pair[pairKey]);
        updateSelectionCard(dateStr, startTime, endTime, '', false);
        return;
    }

    // For any non-30-minute mark or unindexed pair, query the server BookingTimeRules via rooms.day
    updateSelectionCard(dateStr, startTime, endTime, '', false);
    if (shouldVerifyWithServerOnUnknown && dateStr) {
        fetch(roomDayEndpoint + '?date=' + encodeURIComponent(dateStr) + '&start=' + encodeURIComponent(startTime) + '&end=' + encodeURIComponent(endTime), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(r) { return r.json(); })
        .then(function(payload) {
            if (payload && payload.validation_error) {
                setTimeSelectionError(payload.validation_error);
            }
        })
        .catch(function() {});
    }
}

function onStartTimeChange() {
    if (isReadOnlyView) return;
    setTimeSelectionError('');
    setTimeSelectionNote('');

    var startSelect = document.getElementById('startTimeSelect');
    var endSelect = document.getElementById('endTimeSelect');
    var startTime = startSelect ? startSelect.value : '';
    var prevEnd = endSelect ? endSelect.value : '';

    if (!startTime) {
        if (endSelect) endSelect.innerHTML = '<option value="">Select end time</option>';
        updateSelectionCard(currentSelectedDate, '', '', '', false);
        return;
    }

    var sEntry = getStartOptionEntry(startTime);
    if (!sEntry || sEntry.disabled) {
        if (endSelect) endSelect.innerHTML = '<option value="">Select end time</option>';
        validateAndApplyCurrentSelects(true);
        return;
    }

    var res = populateEndOptionsForStart(startTime, prevEnd, true);
    if (res.adjusted && res.chosenEnd) {
        setTimeSelectionNote('End time adjusted to ' + res.chosenEnd + ' WIB.');
    }
    validateAndApplyCurrentSelects(true);
}

function onEndTimeChange() {
    if (isReadOnlyView) return;
    setTimeSelectionError('');
    setTimeSelectionNote('');
    validateAndApplyCurrentSelects(true);
}

function applySuggestedSlot(startTime, endTime) {
    if (isReadOnlyView || !startTime || !endTime) return;
    setTimeSelectionError('');
    setTimeSelectionNote('');

    var startSelect = document.getElementById('startTimeSelect');
    if (startSelect) {
        startSelect.value = startTime;
    }
    populateEndOptionsForStart(startTime, endTime, false);
    validateAndApplyCurrentSelects(false);
}

function renderCalendarDayGrid(calData, selectedDateStr) {
    var grid = document.getElementById('calDayGrid');
    if (!grid || !calData) return;

    var html = '';
    var blanks = parseInt(calData.start_day_of_week || 0, 10);
    for (var b = 0; b < blanks; b++) {
        html += '<div class="h-9"></div>';
    }

    (calData.days || []).forEach(function(dayItem) {
        var dayStr = dayItem.date;
        var dayNum = dayItem.day;
        var status = escapeHtml(dayItem.status || '');
        var reason = escapeHtml(dayItem.reason || '');
        var isSelected = selectedDateStr && dayStr === selectedDateStr;
        var isPastDay = !!dayItem.is_past;
        var pastAttr = isPastDay ? ' data-cal-past="1"' : '';
        var pastClass = isPastDay ? ' opacity-60' : '';

        if (!dayItem.bookable) {
            html += '<span data-cal-day="' + dayStr + '" data-day-status="' + status + '" data-cal-closed="1" onclick="onCalendarClosedDayClick(\'' + dayStr + '\')" ' +
                'class="h-9 rounded-lg flex items-center justify-center bg-gray-100 text-gray-400 cursor-not-allowed select-none" ' +
                'title="' + reason + '">' + dayNum + '</span>';
        } else if (isSelected) {
            html += '<a href="' + roomShowBaseUrl + '?date=' + dayStr + '" data-cal-day="' + dayStr + '" data-day-status="' + status + '"' + pastAttr + ' ' +
                'onclick="onCalendarBookableDayClick(\'' + dayStr + '\', event)" ' +
                'class="h-9 rounded-lg flex items-center justify-center font-extrabold bg-[#FF6B1A] text-white shadow-xs' + (isPastDay ? ' opacity-70' : '') + '" ' +
                'aria-current="date">' + dayNum + '</a>';
        } else if (dayItem.status === 'pending') {
            html += '<a href="' + roomShowBaseUrl + '?date=' + dayStr + '" data-cal-day="' + dayStr + '" data-day-status="' + status + '"' + pastAttr + ' ' +
                'onclick="onCalendarBookableDayClick(\'' + dayStr + '\', event)" ' +
                'class="h-9 rounded-lg flex items-center justify-center font-bold bg-amber-50 border border-amber-400 text-amber-900 hover:bg-amber-100 transition-colors' + pastClass + '" ' +
                'title="' + reason + '">' + dayNum + '</a>';
        } else if (dayItem.status === 'approved') {
            html += '<a href="' + roomShowBaseUrl + '?date=' + dayStr + '" data-cal-day="' + dayStr + '" data-day-status="' + status + '"' + pastAttr + ' ' +
                'onclick="onCalendarBookableDayClick(\'' + dayStr + '\', event)" ' +
                'class="h-9 rounded-lg flex items-center justify-center font-bold bg-sky-50 border border-sky-400 text-sky-900 hover:bg-sky-100 transition-colors' + pastClass + '" ' +
                'title="' + reason + '">' + dayNum + '</a>';
        } else {
            html += '<a href="' + roomShowBaseUrl + '?date=' + dayStr + '" data-cal-day="' + dayStr + '" data-day-status="' + status + '"' + pastAttr + ' ' +
                'onclick="onCalendarBookableDayClick(\'' + dayStr + '\', event)" ' +
                'class="h-9 rounded-lg flex items-center justify-center font-bold bg-white border-2 border-emerald-500 text-[#1F0B3D] hover:bg-emerald-50 transition-colors' + pastClass + '" ' +
                'title="' + reason + '">' + dayNum + '</a>';
        }
    });

    grid.innerHTML = html;
}

function renderOtherBookingsNote(otherBookings) {
    if (!isReadOnlyView || !otherBookings || !otherBookings.length) return '';
    var links = otherBookings.map(function(ob) {
        return '<a href="' + escapeHtml(ob.review_url) + '" class="font-semibold text-[#5B2BD6] hover:underline">' +
            escapeHtml(ob.reference_no) + ' (' + escapeHtml(ob.event_name) + ' · ' + escapeHtml(ob.requester_type) + ')</a>';
    }).join(', ');
    return '<div class="mt-1 px-3 text-[11px] text-[#6B7280]">Also overlapping: ' + links + '</div>';
}

function renderTimelineCard(dayPayload, activeDateForForm) {
    var headingEl = document.getElementById('timelineCardHeading');
    var bodyEl = document.getElementById('timelineCardBody');
    if (!bodyEl || !dayPayload) return;

    currentDayData = dayPayload;

    if (isReadOnlyView && dayPayload.is_past) {
        bodyEl.classList.add('opacity-80');
        bodyEl.setAttribute('data-past-timeline', '1');
    } else {
        bodyEl.classList.remove('opacity-80');
        bodyEl.removeAttribute('data-past-timeline');
    }

    if (headingEl && dayPayload.date_label) {
        headingEl.textContent = 'Timeline · ' + dayPayload.date_label;
    }

    if (!dayPayload.bookable) {
        bodyEl.innerHTML = '<div id="timelineClosedReasonBox" class="p-4 rounded-xl bg-gray-50 border border-[#E6E8F0] text-xs font-semibold text-[#6B7280]">' +
            escapeHtml(dayPayload.reason || 'This date is outside the allowed booking window.') +
            '</div>';
        updateSelectionCard('', '', '', '', false);
        return;
    }

    var opHours = dayPayload.operating_hours || { open: 420, close: 1020, open_time: '07:00', close_time: '17:00', label: '07:00–17:00' };
    var freeHrsText = (dayPayload.free_hours_display || '0') + ' free ' + (dayPayload.free_hours == 1 ? 'hour' : 'hours');

    var html = '<div class="mb-6">' +
        '<div class="flex items-center justify-between text-[11px] font-bold text-[#6B7280] mb-1.5">' +
        '<span>' + escapeHtml(opHours.open_time) + ' WIB</span>' +
        '<span>' + escapeHtml(freeHrsText) + '</span>' +
        '<span>' + escapeHtml(opHours.close_time) + ' WIB</span>' +
        '</div>' +
        '<div id="dayTimelineBar" data-schedule-bar="1" class="flex items-center h-6 rounded-xl overflow-hidden border border-[#E6E8F0] bg-gray-50 gap-px p-0.5">' +
        '<div data-timeline-closed="before" data-status="closed" title="Before ' + escapeHtml(opHours.open_time) + ' WIB: Closed" class="px-2 h-full flex items-center justify-center bg-gray-200 text-gray-600 text-[10px] font-bold select-none shrink-0 rounded-l-lg">Closed</div>' +
        '<div id="dayTimelineCellsTrack" class="flex-1 flex items-center h-full gap-px min-w-0">';

    (dayPayload.cells || []).forEach(function(cell) {
        var cStatus = String(cell.status || 'closed').toLowerCase();
        var cColor = 'bg-gray-200';
        if (cStatus === 'available') {
            cColor = 'bg-emerald-100 border-y border-emerald-500';
        } else if (cStatus === 'pending') {
            cColor = 'bg-hatched-amber';
        } else if (cStatus === 'approved') {
            cColor = 'bg-sky-300 border-y border-sky-500';
        }
        var titleStr = escapeHtml(cell.start + '–' + cell.end + ' WIB: ' + (cStatus.charAt(0).toUpperCase() + cStatus.slice(1)));
        html += '<div data-timeline-cell="1" data-start="' + escapeHtml(cell.start) + '" data-end="' + escapeHtml(cell.end) + '" data-status="' + escapeHtml(cStatus) + '" ' +
            'title="' + titleStr + '" class="flex-1 h-full transition-colors ' + cColor + '"></div>';
    });
    html += '</div>' +
        '<div data-timeline-closed="after" data-status="closed" title="After ' + escapeHtml(opHours.close_time) + ' WIB: Closed" class="px-2 h-full flex items-center justify-center bg-gray-200 text-gray-600 text-[10px] font-bold select-none shrink-0 rounded-r-lg">Closed</div>' +
        '</div>';

    var openMin = parseInt(opHours.open || 420, 10);
    var closeMin = parseInt(opHours.close || 1020, 10);
    var spanMin = Math.max(30, closeMin - openMin);
    html += '<div id="dayTimelineTicks" class="relative h-5 mt-1 mx-12 select-none">';
    for (var m = openMin; m <= closeMin; m += 30) {
        if (m % 60 === 0) {
            var hIdx = Math.floor((m - openMin) / 60);
            var hStr = String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
            var pct = (((m - openMin) / spanMin) * 100).toFixed(4);
            html += '<div data-hour-tick="' + hStr + '" style="left: ' + pct + '%;" class="absolute top-0 -translate-x-1/2 flex flex-col items-center">' +
                '<span class="block w-px h-1.5 bg-[#CBD5E1]"></span>';
            if (hIdx % 2 === 0) {
                html += '<span class="hidden sm:inline text-[10px] font-bold text-[#6B7280] leading-none mt-0.5">' + hStr + '</span>';
            }
            if (hIdx % 3 === 0) {
                html += '<span class="inline sm:hidden text-[10px] font-bold text-[#6B7280] leading-none mt-0.5">' + hStr + '</span>';
            }
            html += '</div>';
        }
    }
    html += '</div></div>';

    var matrix = dayPayload.time_rules_matrix || null;

    if (!isReadOnlyView) {
        html += '<div class="mb-4"><div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' +
            '<div><label for="startTimeSelect" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Start time</label>' +
            '<select autocomplete="off" id="startTimeSelect" name="start_time_select" onchange="onStartTimeChange()" class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-semibold text-[#1F0B3D]">' +
            '<option value="">Select start time</option>';

        ((matrix && matrix.start_options) || []).forEach(function(sOpt) {
            var dis = sOpt.disabled ? ' disabled' : '';
            html += '<option value="' + escapeHtml(sOpt.time) + '"' + dis + '>' + escapeHtml(sOpt.label) + '</option>';
        });

        html += '</select></div>' +
            '<div><label for="endTimeSelect" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">End time</label>' +
            '<select autocomplete="off" id="endTimeSelect" name="end_time_select" onchange="onEndTimeChange()" class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-semibold text-[#1F0B3D]">' +
            '<option value="">Select end time</option>' +
            '</select></div></div>';

        if (matrix && matrix.suggested_start && matrix.suggested_end) {
            html += '<div class="mt-2.5"><button type="button" id="suggestedSlotBtn" onclick="applySuggestedSlot(\'' + escapeHtml(matrix.suggested_start) + '\', \'' + escapeHtml(matrix.suggested_end) + '\')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F3EEFF] hover:bg-[#E9E0FF] text-[#5B2BD6] text-xs font-bold transition-colors cursor-pointer"><span>Saran: ' + escapeHtml(matrix.suggested_start) + '–' + escapeHtml(matrix.suggested_end) + '</span></button></div>';
        }

        html += '<p id="timeSelectionNote" class="text-xs text-[#6B7280] font-semibold mt-2 hidden"></p>' +
            '<p id="timeSelectionError" role="alert" class="text-[13px] text-red-600 font-semibold mt-2 hidden"></p></div>';
    }

    var blocks = dayPayload.blocks || [];
    if (blocks.length > 0) {
        html += '<div class="space-y-2 mt-4 pt-4 border-t border-[#F1F2F6]" id="timelineBlockList">';
        blocks.forEach(function(block) {
            var bStatus = String(block.status || 'pending').toLowerCase();
            if (bStatus === 'approved') {
                if (isReadOnlyView && block.review_url) {
                    var detailLabel = escapeHtml(block.event_name || block.reference_no || 'Booked') +
                        (block.requester_type ? (' · ' + escapeHtml(block.requester_type)) : '');
                    html += '<div><a href="' + escapeHtml(block.review_url) + '" class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-sky-100/80 border border-sky-300 text-sky-950 hover:bg-sky-100 transition-colors no-underline">' +
                        '<span class="text-sm font-bold font-mono">' + escapeHtml(block.label) + '</span>' +
                        '<span class="text-xs font-bold text-sky-800">Approved (' + detailLabel + ')</span>' +
                        '</a>' + renderOtherBookingsNote(block.other_bookings) + '</div>';
                } else {
                    html += '<div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-sky-100/80 border border-sky-300 text-sky-950 select-none">' +
                        '<span class="text-sm font-bold font-mono">' + escapeHtml(block.label) + '</span>' +
                        '<span class="text-xs font-bold text-sky-800">Approved</span>' +
                        '</div>';
                }
            } else {
                if (isReadOnlyView && block.review_url) {
                    var pLabel = escapeHtml(block.event_name || block.reference_no || 'Pending') +
                        (block.requester_type ? (' · ' + escapeHtml(block.requester_type)) : '');
                    html += '<div><a href="' + escapeHtml(block.review_url) + '" class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-hatched-amber text-amber-950 hover:opacity-95 transition-opacity no-underline">' +
                        '<span class="text-sm font-bold font-mono">' + escapeHtml(block.label) + '</span>' +
                        '<span class="text-xs font-bold text-amber-900">Pending (' + pLabel + ')</span>' +
                        '</a>' + renderOtherBookingsNote(block.other_bookings) + '</div>';
                } else {
                    html += '<div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-hatched-amber text-amber-950 select-none">' +
                        '<span class="text-sm font-bold font-mono">' + escapeHtml(block.label) + '</span>' +
                        '<span class="text-xs font-bold text-amber-900">Pending</span>' +
                        '</div>';
                }
            }
        });
        html += '</div>';
    } else if (isReadOnlyView) {
        html += '<div class="text-xs font-semibold text-emerald-700 bg-emerald-50/50 border border-emerald-200 rounded-xl px-4 py-3">' +
            'Available across all operating hours (' + escapeHtml(opHours.label) + ' WIB).' +
            '</div>';
    }

    bodyEl.innerHTML = html;

    if (!isReadOnlyView) {
        updateSelectionCard(activeDateForForm || dayPayload.date, '', '', '', false);
    }
}

function fetchAndRenderDay(dateToFetch, activeSelectedDate) {
    if (!dateToFetch) return;
    var url = roomDayEndpoint + '?date=' + encodeURIComponent(dateToFetch) + (isReadOnlyView ? '&ga=1' : '');
    fetch(url, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(res) {
        if (!res.ok) throw new Error('Failed to load day timeline');
        return res.json();
    })
    .then(function(dayPayload) {
        renderTimelineCard(dayPayload, activeSelectedDate);
    })
    .catch(function() {});
}

function navigateCalendarMonth(targetMonth) {
    if (!targetMonth) return;

    fetch(roomCalendarEndpoint + '?month=' + encodeURIComponent(targetMonth) + (isReadOnlyView ? '&ga=1' : ''), {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(res) {
        if (!res.ok) throw new Error('Failed to load calendar month');
        return res.json();
    })
    .then(function(calData) {
        currentCalendarData = calData;

        var headingEl = document.getElementById('calMonthHeading');
        var prevBtn = document.getElementById('calPrevMonthBtn');
        var nextBtn = document.getElementById('calNextMonthBtn');

        if (headingEl) headingEl.textContent = calData.month_label;
        if (prevBtn) prevBtn.setAttribute('data-target-month', calData.prev_month);
        if (nextBtn) nextBtn.setAttribute('data-target-month', calData.next_month);

        // Update URL with history.replaceState to include ?month=YYYY-MM (never pushState)
        if (window.history && typeof window.history.replaceState === 'function') {
            var newUrl = new URL(window.location.href);
            newUrl.searchParams.delete('date');
            newUrl.searchParams.set('month', calData.month);
            window.history.replaceState(null, '', newUrl.pathname + '?' + newUrl.searchParams.toString());
        }

        var keptSelected = null;
        var earliestBookableInMonth = null;

        (calData.days || []).forEach(function(d) {
            if (d.bookable) {
                if (!earliestBookableInMonth) {
                    earliestBookableInMonth = d.date;
                }
                if (currentSelectedDate && d.date === currentSelectedDate) {
                    keptSelected = d.date;
                }
            }
        });

        currentSelectedDate = keptSelected || earliestBookableInMonth || null;

        renderCalendarDayGrid(calData, currentSelectedDate);

        var dayToQuery = currentSelectedDate || ((calData.days && calData.days.length > 0) ? calData.days[0].date : null);
        if (dayToQuery) {
            fetchAndRenderDay(dayToQuery, currentSelectedDate);
        }
    })
    .catch(function() {});
}

function onCalendarBookableDayClick(dateStr, ev) {
    if (ev && typeof ev.preventDefault === 'function') {
        ev.preventDefault();
    }
    currentSelectedDate = dateStr;
    if (currentCalendarData) {
        renderCalendarDayGrid(currentCalendarData, currentSelectedDate);
    }
    fetchAndRenderDay(dateStr, currentSelectedDate);
}

function onCalendarClosedDayClick(dateStr) {
    currentSelectedDate = null;
    if (currentCalendarData) {
        renderCalendarDayGrid(currentCalendarData, null);
    }
    fetchAndRenderDay(dateStr, null);
}

function openFloorplanModal() {
    document.getElementById('floorplanModal').classList.remove('hidden');
}
function closeFloorplanModal() {
    document.getElementById('floorplanModal').classList.add('hidden');
}
</script>
@endsection
