@extends('layouts.app')

@php
    $user = auth()->user()?->loadMissing('facultyUnit');
    $todayWib = \Carbon\Carbon::now('Asia/Jakarta');
    $leadDays = (int) $room->lead_time_days;

    $chosenDateStr = old('event_date', $chosenDate ?? request('date', $earliestDate->toDateString()));
    try {
        $chosenDateObj = \Carbon\Carbon::parse($chosenDateStr, 'Asia/Jakarta');
    } catch (\Throwable $e) {
        $chosenDateObj = $earliestDate;
        $chosenDateStr = $earliestDate->toDateString();
    }

    $chosenStart = substr((string) old('start_time', $chosenStart ?? request('start', request('start_time', '09:00'))), 0, 5);
    $chosenEnd   = substr((string) old('end_time', $chosenEnd ?? request('end', request('end_time', '11:00'))), 0, 5);

    $eventTypesList = $eventTypes ?? \App\Models\EventType::orderBy('id')->get();
    $eventActivitiesList = $eventActivities ?? \App\Models\EventActivity::orderBy('id')->get();
    $facultyUnitsList = $facultyUnits ?? \App\Models\FacultyUnit::orderBy('id')->get();
    $roomSetupsList = $roomSetups ?? config('room_setups', []);

    $allActivityTags = $eventActivitiesList->pluck('name')->values()->all();
    $quickActivityTags = $eventActivitiesList->take(6)->pluck('name')->values()->all();
    $dropdownActivityTags = $eventActivitiesList->slice(6)->pluck('name')->values()->all();

    $initialActivities = old('activities', array_slice($quickActivityTags, 0, 1));
    if (!is_array($initialActivities)) {
        $initialActivities = array_slice($quickActivityTags, 0, 1);
    }

    $draftDocs = $draftDocs ?? session("booking_draft_docs.{$room->id}", []);
    $hasServerRoomPermission = !empty($draftDocs['room_permission']);

    // Top banner shows non-field errors (overlap, blacklist, lead time, one-month limit, room unavailable, time window)
    $friendlyBannerError = null;
    $isDateBannerError = false;
    $isTimeBannerError = false;

    if ($errors->has('general')) {
        $friendlyBannerError = $errors->first('general');
    } elseif ($errors->has('room_id')) {
        $friendlyBannerError = $errors->first('room_id');
    } elseif ($errors->has('event_date')) {
        $rawErr = $errors->first('event_date');
        if (
            str_contains($rawErr, 'blacklist')
            || str_contains($rawErr, 'days ahead')
            || str_contains($rawErr, '1 month ahead')
        ) {
            $friendlyBannerError = $rawErr;
            $isDateBannerError = true;
        }
    } elseif ($errors->has('start_time') || $errors->has('end_time')) {
        $rawTimeErr = $errors->first('start_time') ?: $errors->first('end_time');
        if ($rawTimeErr !== __('errors_myspace.event.time_required')) {
            $friendlyBannerError = $rawTimeErr;
            $isTimeBannerError = true;
        }
    }

    // Determine initial step when returning from server validation error (A5)
    $initialWizardStep = 0;
    if ($errors->any()) {
        $stepFieldMap = [
            0 => ['name', 'npm_nik', 'faculty_unit', 'faculty_unit_id', 'phone', 'requester_type', 'event_name', 'activities', 'event_type', 'event_type_id', 'description', 'participant_count', 'event_date', 'start_time', 'end_time', 'room_id'],
            1 => ['setup_note', 'multimedia_needs', 'catering_needed', 'musical_instruments', 'vip_guests'],
            2 => ['equipment'],
            3 => ['has_vendor', 'vendor_company', 'pic_name', 'pic_phone', 'rules_confirmed', 'has_goods_in_out'],
            4 => ['room_permission_form', 'event_layout', 'event_rundown', 'work_permit_doc', 'jsa_doc', 'ktp_doc', 'ktp_docs', 'goods_in_out_doc'],
        ];
        foreach ($stepFieldMap as $sIdx => $prefixes) {
            foreach ($errors->keys() as $errKey) {
                foreach ($prefixes as $prefix) {
                    if ($errKey === $prefix || str_starts_with($errKey, $prefix . '.')) {
                        $initialWizardStep = $sIdx;
                        break 3;
                    }
                }
            }
        }
    }
@endphp

@section('title', 'New booking')
@section('topbar-title', 'New booking')

@section('content')
<div class="max-w-[920px] mx-auto">

    <x-back-link :href="route('rooms.show', $room)" label="Back to Room" />

    {{-- Header: Page title on left, Date · WIB and AY pill on right --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight">New booking</h1>
        <div class="flex items-center gap-3 text-xs font-semibold text-[#6B7280]">
            <span>{{ $todayWib->format('D d M Y') }} · WIB</span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#E6E8F0] text-[#1F0B3D] font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                AY 2026/2027
            </span>
        </div>
    </div>

    {{-- Summary Bar under Header (White card: room name with icon, date, time range, H-X Deadline chip on right. No slot hold timer) --}}
    <x-card padding="px-5 py-3.5" class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm">
            <span class="inline-flex items-center gap-2 font-extrabold text-[#1F0B3D]">
                <svg class="w-4 h-4 text-[#5B2BD6]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/>
                </svg>
                <span>{{ $room->name }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 text-[#6B7280] font-medium">
                <svg class="w-4 h-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <span id="summaryBarDateText">{{ $chosenDateObj->format('D d M Y') }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 font-bold text-[#1F0B3D]">
                <svg class="w-4 h-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/>
                </svg>
                <span id="summaryBarTimeText">{{ $chosenStart }}–{{ $chosenEnd }} WIB</span>
            </span>
        </div>
        <x-deadline-chip :days="$leadDays" suffix="Deadline" />
    </x-card>

    {{-- 7-Step Horizontal Stepper: Event, Setup, Equipment, Vendor, Documents, Review, Sent --}}
    <x-stepper :current="1" :clickable="true" />

    @if($friendlyBannerError)
        <x-inline-error :message="$friendlyBannerError" :box="true" class="mb-5" />
    @endif

    <form autocomplete="off" action="{{ route('bookings.store') }}" method="POST" enctype="multipart/form-data" id="bookingWizardForm" novalidate>
        @csrf
        <input autocomplete="off" type="hidden" name="room_id" value="{{ $room->id }}">

        {{-- ==============================================================
             STEP 1 OF 6 — Event
             ============================================================== --}}
        <section data-step-panel="0" class="block">
            <div class="mb-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#5B2BD6]">STEP 1 OF 6</div>
                <h2 class="text-2xl font-extrabold text-[#1F0B3D] mt-0.5">Event</h2>
            </div>

            <x-card padding="p-6" class="space-y-6">
                {{-- "Your details" Card --}}
                <div class="p-5 rounded-xl border border-[#E6E8F0] bg-[#F9FAFC]">
                    <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-[#E6E8F0]">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">Your details</h3>
                        <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#5B2BD6] hover:text-[#4A20B8]">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                            </svg>
                            <span>Edit profile</span>
                        </a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#6B7280]">NAME</div>
                            <div class="font-bold text-[#1F0B3D] mt-0.5">{{ $user->name }}</div>
                            <input autocomplete="off" type="hidden" name="name" value="{{ $user->name }}">
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#6B7280]">NPM / NIK</div>
                            <div class="font-bold text-[#1F0B3D] mt-0.5">{{ $user->npm_nik ?: '03081200045' }}</div>
                            <input autocomplete="off" type="hidden" name="npm_nik" value="{{ $user->npm_nik ?: '03081200045' }}">
                        </div>
                        <div>
                            <label for="faculty_unit_id" class="block text-[10px] font-bold uppercase tracking-wider text-[#6B7280]">FACULTY / UNIT</label>
                            <div class="font-bold text-[#1F0B3D] mt-0.5">{{ $user->facultyUnit?->name ?? '—' }}</div>
                            <select autocomplete="off" id="faculty_unit_id" name="faculty_unit_id"
                                    class="mt-1 w-full h-9 px-2.5 rounded-lg border border-[#E6E8F0] bg-white text-xs font-semibold text-[#1F0B3D]">
                                @foreach($facultyUnitsList as $unit)
                                    <option value="{{ $unit->id }}" {{ (int) old('faculty_unit_id', $user->faculty_unit_id) === (int) $unit->id ? 'selected' : '' }}>
                                        {{ $unit->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#6B7280]">PHONE</div>
                            <div class="font-bold text-[#1F0B3D] mt-0.5">{{ $user->phone ?: '+62 812-9876-5432' }}</div>
                            <input autocomplete="off" type="hidden" name="phone" value="{{ $user->phone ?: '+62 812-9876-5432' }}">
                        </div>
                        <div class="sm:col-span-2">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#6B7280]">EMAIL</div>
                            <div class="font-bold text-[#1F0B3D] mt-0.5">{{ $user->email }}</div>
                        </div>
                    </div>
                </div>

                {{-- Requester type * (Four radio cards in a row) --}}
                <div>
                    <label class="block text-xs font-bold text-[#1F0B3D] mb-2">
                        Requester type <span class="text-[#FF6B1A]">*</span>
                    </label>
                    @php
                        $reqTypes = [
                            'student' => 'Student',
                            'organization' => 'Student organization',
                            'lecturer' => 'Lecturer',
                            'staff' => 'Staff',
                        ];
                        $selectedReqType = old('requester_type', $user->requester_type ?: 'student');
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" id="requesterTypeCards">
                        @foreach($reqTypes as $val => $label)
                            @php $checked = $selectedReqType === $val; @endphp
                            <label data-req-card="{{ $val }}"
                                   class="flex items-center gap-2.5 px-3.5 py-3 rounded-xl border cursor-pointer transition-all text-xs font-bold
                                   {{ $checked ? 'border-2 border-[#FF6B1A] bg-[#FFF3EC]/50 text-[#1F0B3D]' : 'border-[#E6E8F0] bg-white text-[#1F0B3D] hover:border-gray-300' }}">
                                <input autocomplete="off" type="radio" name="requester_type" value="{{ $val }}"
                                       {{ $checked ? 'checked' : '' }}
                                       onchange="updateRequesterTypeCards()"
                                       class="sr-only">
                                <span data-req-dot class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 {{ $checked ? 'border-[#FF6B1A]' : 'border-gray-300' }}">
                                    <span class="w-2 h-2 rounded-full {{ $checked ? 'bg-[#FF6B1A]' : 'bg-transparent' }}"></span>
                                </span>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('requester_type')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>

                {{-- Event name * --}}
                <div>
                    <label for="event_name" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                        Event name <span class="text-[#FF6B1A]">*</span>
                    </label>
                    <input autocomplete="off" type="text" id="event_name" name="event_name"
                           value="{{ old('event_name') }}"
                           placeholder="UPH AI & Systems Engineering Colloquium"
                           required
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                    <div id="err_event_name" class="hidden">
                        <x-inline-error :message="__('errors_myspace.event.event_name_required')" />
                    </div>
                    @error('event_name')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>

                {{-- Activity type * (First 6 as quick-add chips, remaining 16 in a searchable dropdown) --}}
                <div>
                    <label class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                        Activity type <span class="text-[#FF6B1A]">*</span>
                        <span class="font-normal text-[#6B7280]">(Choose applicable activities)</span>
                    </label>

                    {{-- Hidden checkboxes for all 22 event_activities --}}
                    <div id="activityHiddenInputs" class="hidden">
                        @foreach($allActivityTags as $tag)
                            <input autocomplete="off" type="checkbox" name="activities[]" value="{{ $tag }}"
                                   id="act_cb_{{ $tag }}"
                                   data-act-tag="{{ $tag }}"
                                   {{ in_array($tag, $initialActivities) ? 'checked' : '' }}>
                        @endforeach
                    </div>

                    {{-- Selected tags box --}}
                    <div id="selectedActivityPills" class="min-h-[44px] px-3 py-2 rounded-xl border border-[#E6E8F0] bg-white flex flex-wrap items-center gap-2">
                        {{-- Populated by JS --}}
                    </div>
                    <div id="activityClientError" class="hidden mt-1.5">
                        <x-inline-error :message="__('errors_myspace.event.activity_required')" />
                    </div>

                    {{-- Quick-add chips (first 6 items from event_activities) --}}
                    <div id="quickAddActivityChips" class="flex flex-wrap items-center gap-2 mt-2.5">
                        {{-- Populated by JS --}}
                    </div>

                    {{-- Searchable dropdown for remaining 16 items --}}
                    <div class="mt-3 relative">
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input autocomplete="off" type="text" id="activityDropdownSearch"
                                   placeholder="Search more activities..."
                                   oninput="filterMoreActivities(this.value)"
                                   onfocus="openMoreActivitiesDropdown()"
                                   class="flex-1 h-10 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-xs font-medium text-[#1F0B3D]">
                            <select autocomplete="off" id="moreActivitiesSelect"
                                    onchange="if(this.value){ toggleActivityTag(this.value, true); this.value=''; }"
                                    class="sm:w-64 h-10 px-3 rounded-xl border border-[#E6E8F0] bg-white text-xs font-semibold text-[#1F0B3D]">
                                <option value="">+ More activities ({{ count($dropdownActivityTags) }})</option>
                                @foreach($dropdownActivityTags as $dTag)
                                    <option value="{{ $dTag }}" data-act-opt="{{ strtolower($dTag) }}">{{ $dTag }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @error('activities')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>

                {{-- Event type * (21 items from event_types) --}}
                <div>
                    <label for="event_type" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                        Event type <span class="text-[#FF6B1A]">*</span>
                    </label>
                    <select autocomplete="off" id="event_type" name="event_type_id" required
                            class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        @foreach($eventTypesList as $et)
                            <option value="{{ $et->id }}" {{ (string) old('event_type_id', old('event_type')) === (string) $et->id || old('event_type') === $et->name ? 'selected' : '' }}>{{ $et->name }}</option>
                        @endforeach
                    </select>
                    @error('event_type_id')
                        <x-inline-error :message="$message" />
                    @enderror
                    @error('event_type')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>

                {{-- Description * --}}
                <div>
                    <label for="description" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                        Description <span class="text-[#FF6B1A]">*</span>
                    </label>
                    <textarea autocomplete="off" id="description" name="description" rows="3" required
                              placeholder="Annual department student presentation showcasing artificial intelligence research projects, faculty peer evaluations, and collaborative design workshop."
                              class="w-full p-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">{{ old('description') }}</textarea>
                    <div id="err_description" class="hidden">
                        <x-inline-error :message="__('errors_myspace.event.description_required')" />
                    </div>
                    @error('description')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>

                {{-- Participants * + Read-only Start time & End time --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                    <div>
                        <label for="participant_count" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                            Participants <span class="text-[#FF6B1A]">*</span>
                        </label>
                        <input autocomplete="off" type="number" id="participant_count" name="participant_count"
                               value="{{ old('participant_count', min(35, $room->capacity)) }}"
                               min="1" max="{{ $room->capacity }}" step="1" required
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        <p class="text-[11px] text-[#6B7280] mt-1">Max {{ $room->capacity }} people in this room</p>
                        <div id="err_participant_count" class="hidden">
                            <x-inline-error message="" />
                        </div>
                        @error('participant_count')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    <div>
                        <label for="display_start_time" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Start time</label>
                        <input autocomplete="off" type="text" id="display_start_time" value="{{ $chosenStart }} WIB" readonly
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-[#F3F4F6] text-sm font-semibold text-[#6B7280] cursor-not-allowed">
                        <input autocomplete="off" type="hidden" name="start_time" id="input_start_time" value="{{ $chosenStart }}">
                        @if($errors->has('start_time') && !$isTimeBannerError)
                            <x-inline-error :message="$errors->first('start_time')" />
                        @endif
                    </div>

                    <div>
                        <label for="display_end_time" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">End time</label>
                        <input autocomplete="off" type="text" id="display_end_time" value="{{ $chosenEnd }} WIB" readonly
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-[#F3F4F6] text-sm font-semibold text-[#6B7280] cursor-not-allowed">
                        <input autocomplete="off" type="hidden" name="end_time" id="input_end_time" value="{{ $chosenEnd }}">
                        <input autocomplete="off" type="hidden" name="event_date" id="input_event_date" value="{{ $chosenDateStr }}" min="{{ $earliestDate->toDateString() }}" max="{{ $latestDate->toDateString() }}">
                        @if($errors->has('end_time') && !$isTimeBannerError && !$errors->has('start_time'))
                            <x-inline-error :message="$errors->first('end_time')" />
                        @endif
                        @if($errors->has('event_date') && !$isDateBannerError)
                            <x-inline-error :message="$errors->first('event_date')" />
                        @endif
                    </div>
                </div>
            </x-card>

            <div id="step0ClientError" class="hidden mt-4">
                <x-inline-error message="Please complete all required Event fields and select at least one activity." :box="true" />
            </div>

            <div class="flex items-center justify-end mt-5">
                <button type="button" id="step1NextBtn" onclick="nextFromStep(0)"
                        class="h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center gap-2 shadow-xs cursor-pointer transition-colors">
                    <span>Next</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </section>

        {{-- ==============================================================
             STEP 2 OF 6 — Setup
             ============================================================== --}}
        <section data-step-panel="1" class="hidden">
            <div class="mb-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#5B2BD6]">STEP 2 OF 6</div>
                <h2 class="text-2xl font-extrabold text-[#1F0B3D] mt-0.5">Setup</h2>
            </div>

            <x-card padding="p-6" class="space-y-5">
                <div>
                    <label for="setup_note" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                        Setup note (Optional)
                    </label>
                    <textarea autocomplete="off" id="setup_note" name="setup_note" rows="3" maxlength="500"
                              placeholder="Specify extra lectern placement, front row VIP reservation, or stage clearance notes..."
                              class="w-full p-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">{{ old('setup_note') }}</textarea>
                    <div id="err_setup_note" class="hidden">
                        <x-inline-error :message="__('errors_myspace.event.setup_note_max')" />
                    </div>
                    @error('setup_note')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>

                @if((int) ($room->category?->is_auditorium ?? 0) === 1)
                    <div class="pt-4 border-t border-[#E6E8F0] space-y-4">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">Auditorium Technical Requirements</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="multimedia_needs" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Multimedia needs</label>
                                <select autocomplete="off" id="multimedia_needs" name="multimedia_needs"
                                        class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                                    <option value="none">None (Standard Projector Only)</option>
                                    <option value="live_streaming" {{ old('multimedia_needs') === 'live_streaming' ? 'selected' : '' }}>Live Streaming</option>
                                    <option value="broadcast" {{ old('multimedia_needs') === 'broadcast' ? 'selected' : '' }}>Full Broadcast & Recording</option>
                                    <option value="camera_cables" {{ old('multimedia_needs') === 'camera_cables' ? 'selected' : '' }}>Camera Cabling Support</option>
                                </select>
                            </div>
                            <div class="space-y-2 pt-2">
                                @foreach(['catering_needed' => 'Catering / F&B in foyer', 'musical_instruments' => 'Musical instruments / Band', 'vip_guests' => 'VIP Guests / Executive attendance'] as $fKey => $fLbl)
                                    <label class="flex items-center gap-2 text-xs font-semibold text-[#1F0B3D] cursor-pointer">
                                        <input autocomplete="off" type="checkbox" name="{{ $fKey }}" value="1" {{ old($fKey) ? 'checked' : '' }} class="rounded border-gray-300 text-[#5B2BD6]">
                                        <span>{{ $fLbl }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </x-card>

            <div class="flex items-center justify-between mt-5">
                <button type="button" onclick="goToStep(0)"
                        class="h-11 px-5 rounded-xl border-2 border-[#5B2BD6] text-[#5B2BD6] hover:bg-[#F3EEFF] text-sm font-extrabold inline-flex items-center gap-2 cursor-pointer transition-colors">
                    <span aria-hidden="true">←</span>
                    <span>Back</span>
                </button>
                <button type="button" id="step2NextBtn" onclick="nextFromStep(1)"
                        class="h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center gap-2 shadow-xs cursor-pointer transition-colors">
                    <span>Next</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </section>

        {{-- ==============================================================
             STEP 3 OF 6 — Equipment
             ============================================================== --}}
        <section data-step-panel="2" class="hidden">
            <div class="mb-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#5B2BD6]">STEP 3 OF 6</div>
                <h2 class="text-2xl font-extrabold text-[#1F0B3D] mt-0.5">Equipment</h2>
                <p class="text-sm text-[#6B7280] mt-0.5">Only with a room booking.</p>
            </div>

            {{-- Card 1: Add equipment item --}}
            <x-card padding="p-5" class="mb-5">
                <h3 class="text-sm font-extrabold text-[#1F0B3D] mb-2.5">Add equipment item</h3>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input autocomplete="off" type="text" id="eqSearchInput"
                           placeholder="Search equipment items (e.g., Mic, Flip Chart, Kabel Extension)..."
                           oninput="filterEquipmentChips(this.value)"
                           class="flex-1 h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                    <button type="button" onclick="addFirstMatchingEquipment()"
                            class="h-11 px-5 rounded-xl bg-[#1F0B3D] hover:bg-[#2D1259] text-white text-sm font-bold shrink-0 cursor-pointer transition-colors">
                        + Add
                    </button>
                </div>

                {{-- Quick-add chips: first 3 items in DB (Mic, Flip Chart, Kabel Extension Hitam Kotak) --}}
                <div class="flex flex-wrap items-center gap-2 mt-3" id="eqQuickAddContainer">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280] mr-1">Quick add:</span>
                    @foreach($equipmentItems->take(3) as $idx => $item)
                        <button type="button"
                                data-eq-quick-chip="{{ $idx }}"
                                data-eq-name="{{ strtolower($item->standard_name . ' ' . ($item->detail ?? '')) }}"
                                onclick="addEquipmentRow({{ $idx }})"
                                class="px-3 py-1.5 rounded-full border border-[#E6E8F0] bg-[#F9FAFC] hover:border-[#5B2BD6] hover:text-[#5B2BD6] text-xs font-semibold text-[#1F0B3D] transition-colors cursor-pointer">
                            + {{ $item->standard_name }}
                        </button>
                    @endforeach
                </div>

                {{-- All active equipment items (101) with 48px square photo, standard_name, and detail --}}
                <div id="eqPickerCatalog" class="mt-4 max-h-72 overflow-y-auto divide-y divide-[#F1F2F6] border border-[#E6E8F0] rounded-xl bg-white">
                    @foreach($equipmentItems as $idx => $item)
                        @php $availStock = (int) ($item->available_stock ?? $item->total_stock); @endphp
                        <div data-eq-chip="{{ $idx }}"
                             data-eq-name="{{ strtolower($item->standard_name . ' ' . ($item->detail ?? '')) }}"
                             class="p-3 flex items-center justify-between gap-3 hover:bg-[#F9FAFC] transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-safe-image :src="$item->photo"
                                              :alt="$item->standard_name"
                                              class="w-12 h-12 rounded-lg object-cover shrink-0 border border-[#E6E8F0] bg-gray-50"
                                              fallbackClass="text-[9px] leading-tight p-0.5" />
                                <div class="min-w-0">
                                    <div class="font-bold text-xs sm:text-sm text-[#1F0B3D] truncate">{{ $item->standard_name }}</div>
                                    @if($item->detail)
                                        <div class="text-xs text-[#6B7280] truncate">{{ $item->detail }}</div>
                                    @endif
                                    <div class="text-[11px] text-[#6B7280]">{{ ucfirst($item->category) }} · {{ $availStock }} in stock</div>
                                </div>
                            </div>
                            <button type="button"
                                    onclick="addEquipmentRow({{ $idx }})"
                                    class="px-3 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] hover:text-[#5B2BD6] text-xs font-extrabold text-[#1F0B3D] shrink-0 cursor-pointer transition-colors">
                                + Add
                            </button>
                        </div>
                    @endforeach
                </div>
            </x-card>

            {{-- Card 2: Requested items (N) --}}
            <x-card padding="p-0" class="overflow-hidden">
                <div class="px-6 py-4 border-b border-[#E6E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <h3 class="text-sm font-extrabold text-[#1F0B3D]">
                        Requested items (<span id="requestedEqCount">0</span>)
                    </h3>
                    <span class="text-xs text-[#6B7280]">Checked out via GA Helpdesk at B Building.</span>
                </div>

                @error('equipment')
                    <div class="p-4">
                        <x-inline-error :message="$message" :box="true" />
                    </div>
                @enderror

                <div id="emptyEquipmentState" class="py-10 px-6 text-center text-sm text-[#6B7280]">
                    No equipment items selected yet. Use the quick-add chips above to borrow equipment.
                </div>

                <div id="equipmentTableWrapper" class="hidden overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                <th class="py-3 px-6">Name</th>
                                <th class="py-3 px-4">Quantity</th>
                                <th class="py-3 px-4">Location</th>
                                <th class="py-3 px-6 text-right">Remove</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F2F6] text-sm">
                            @foreach($equipmentItems as $idx => $item)
                                @php
                                    $availStock = (int) ($item->available_stock ?? $item->total_stock);
                                    $oldQty = (int) old("equipment.{$idx}.quantity", 0);
                                    $oldLoc = old("equipment.{$idx}.usage_location", $room->name);
                                    $isOtherLoc = $oldLoc !== $room->name && $oldLoc !== 'In room';
                                @endphp
                                <tr data-eq-row="{{ $idx }}"
                                    data-eq-title="{{ $item->standard_name }}"
                                    data-eq-stock="{{ $availStock }}"
                                    data-eq-active="{{ $oldQty > 0 ? '1' : '0' }}"
                                    class="{{ $oldQty > 0 ? '' : 'hidden' }}">
                                    <td class="py-3.5 px-6">
                                        <div class="flex items-center gap-3">
                                            <x-safe-image :src="$item->photo"
                                                          :alt="$item->standard_name"
                                                          class="w-12 h-12 rounded-lg object-cover shrink-0 border border-[#E6E8F0] bg-gray-50"
                                                          fallbackClass="text-[9px] leading-tight p-0.5" />
                                            <div>
                                                <div class="font-bold text-[#1F0B3D]">{{ $item->standard_name }}</div>
                                                @if($item->detail)
                                                    <div class="text-xs text-[#6B7280]">{{ $item->detail }}</div>
                                                @endif
                                                <div class="text-[11px] text-[#6B7280]">{{ ucfirst($item->category) }}</div>
                                            </div>
                                        </div>
                                        <input autocomplete="off" type="hidden" id="eq_id_{{ $idx }}" name="equipment[{{ $idx }}][id]" value="{{ $item->id }}" {{ $oldQty > 0 ? '' : 'disabled' }}>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="inline-flex items-center rounded-lg border border-[#E6E8F0] bg-white">
                                            <button type="button" onclick="stepEqQty({{ $idx }}, -1)"
                                                    class="w-8 h-8 flex items-center justify-center font-bold text-[#1F0B3D] hover:bg-gray-100 rounded-l-lg cursor-pointer"
                                                    aria-label="Decrease quantity">–</button>
                                            <input autocomplete="off" type="number"
                                                   id="eq_qty_{{ $idx }}"
                                                   name="equipment[{{ $idx }}][quantity]"
                                                   value="{{ $oldQty > 0 ? $oldQty : 1 }}"
                                                   min="1" max="{{ $availStock }}"
                                                   {{ $oldQty > 0 ? '' : 'disabled' }}
                                                   oninput="onEqQtyInput({{ $idx }})"
                                                   onchange="onEqQtyChange({{ $idx }})"
                                                   onblur="onEqQtyChange({{ $idx }})"
                                                   class="w-11 h-8 text-center text-xs font-extrabold text-[#1F0B3D] border-x border-[#E6E8F0] focus:outline-none">
                                            <button type="button" onclick="stepEqQty({{ $idx }}, 1)"
                                                    class="w-8 h-8 flex items-center justify-center font-bold text-[#1F0B3D] hover:bg-gray-100 rounded-r-lg cursor-pointer"
                                                    aria-label="Increase quantity">+</button>
                                        </div>
                                        <div id="eq_stock_note_{{ $idx }}"
                                             class="text-[11px] mt-1 font-semibold {{ $availStock <= 2 ? 'text-[#FF6B1A]' : 'text-[#6B7280]' }}">
                                            {{ $availStock <= 2 ? "Only {$availStock} left." : "{$availStock} free." }}
                                        </div>
                                        @error("equipment.{$idx}.quantity")
                                            <x-inline-error :message="$message" />
                                        @enderror
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <select autocomplete="off" id="eq_loc_mode_{{ $idx }}"
                                                name="equipment[{{ $idx }}][location_mode]"
                                                {{ $oldQty > 0 ? '' : 'disabled' }}
                                                onchange="onEqLocationModeChange({{ $idx }})"
                                                class="h-9 px-3 rounded-lg border border-[#E6E8F0] bg-white text-xs font-semibold text-[#1F0B3D]">
                                            <option value="in_room" {{ !$isOtherLoc ? 'selected' : '' }}>In room</option>
                                            <option value="other_campus" {{ $isOtherLoc ? 'selected' : '' }}>Other campus</option>
                                        </select>
                                        <input autocomplete="off" type="text"
                                               id="eq_loc_val_{{ $idx }}"
                                               name="equipment[{{ $idx }}][usage_location]"
                                               value="{{ $oldLoc ?: $room->name }}"
                                               {{ $oldQty > 0 ? '' : 'disabled' }}
                                               placeholder="Specify campus area..."
                                               class="{{ $isOtherLoc ? 'block' : 'hidden' }} mt-2 w-full h-9 px-3 rounded-lg border border-[#E6E8F0] bg-white text-xs font-medium text-[#1F0B3D]">
                                        <div id="err_eq_loc_{{ $idx }}" class="hidden">
                                            <x-inline-error message="" />
                                        </div>
                                        @error("equipment.{$idx}.usage_location")
                                            <x-inline-error :message="$message" />
                                        @enderror
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <button type="button" onclick="removeEquipmentRow({{ $idx }})"
                                                class="p-2 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
                                                aria-label="Remove item">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <div class="flex items-center justify-between mt-5">
                <button type="button" onclick="goToStep(1)"
                        class="h-11 px-5 rounded-xl border-2 border-[#5B2BD6] text-[#5B2BD6] hover:bg-[#F3EEFF] text-sm font-extrabold inline-flex items-center gap-2 cursor-pointer transition-colors">
                    <span aria-hidden="true">←</span>
                    <span>Back</span>
                </button>
                <button type="button" id="step3NextBtn" onclick="nextFromStep(2)"
                        class="h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center gap-2 shadow-xs cursor-pointer transition-colors">
                    <span>Next</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </section>

        {{-- ==============================================================
             STEP 4 OF 6 — Vendor
             ============================================================== --}}
        <section data-step-panel="3" class="hidden">
            <div class="mb-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#5B2BD6]">STEP 4 OF 6</div>
                <h2 class="text-2xl font-extrabold text-[#1F0B3D] mt-0.5">Vendor</h2>
            </div>

            @php
                $hasVendorInit = (bool) old('has_vendor', false);
                $hasGoodsInit  = (bool) old('has_goods_in_out', false);
            @endphp
            <input autocomplete="off" type="hidden" name="has_vendor" id="input_has_vendor" value="{{ $hasVendorInit ? '1' : '0' }}">
            <input autocomplete="off" type="hidden" name="has_goods_in_out" id="input_has_goods_in_out" value="{{ $hasGoodsInit ? '1' : '0' }}">

            <x-card padding="p-6" class="space-y-6">
                {{-- Vendor involved * toggle row --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-[#F1F2F6]">
                    <div>
                        <div class="text-sm font-extrabold text-[#1F0B3D]">
                            Vendor involved <span class="text-[#FF6B1A]">*</span>
                        </div>
                        <p class="text-xs text-[#6B7280] mt-0.5">
                            Are third-party production, catering, or stage contractors participating?
                        </p>
                    </div>
                    <div class="inline-flex p-1 rounded-xl bg-[#F6F7FB] border border-[#E6E8F0] shrink-0" role="group" aria-label="Vendor involved toggle">
                        <button type="button" id="btnVendorYes" onclick="setVendorInvolved(true)"
                                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer {{ $hasVendorInit ? 'bg-[#FF6B1A] text-white' : 'text-[#6B7280]' }}">
                            Yes
                        </button>
                        <button type="button" id="btnVendorNo" onclick="setVendorInvolved(false)"
                                class="px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer {{ !$hasVendorInit ? 'bg-[#1F0B3D] text-white' : 'text-[#6B7280]' }}">
                            No
                        </button>
                    </div>
                </div>

                {{-- When Vendor = No --}}
                <div id="noVendorMessage" class="{{ $hasVendorInit ? 'hidden' : 'block' }} py-4 text-center text-sm text-[#6B7280]">
                    No vendor involved.
                </div>

                {{-- When Vendor = Yes --}}
                <div id="vendorDetailsSection" class="{{ $hasVendorInit ? 'block' : 'hidden' }} space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="vendor_company" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                                Company <span class="text-[#FF6B1A]">*</span>
                            </label>
                            <input autocomplete="off" type="text" id="vendor_company" name="vendor_company"
                                   value="{{ old('vendor_company') }}"
                                   placeholder="PT Kreasi Panggung Nusantara"
                                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                            <div id="err_vendor_company" class="hidden">
                                <x-inline-error :message="__('errors_myspace.vendor.company_required')" />
                            </div>
                            @error('vendor_company')
                                <x-inline-error :message="$message" />
                            @enderror
                        </div>
                        <div>
                            <label for="pic_name" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                                PIC (Person in Charge) <span class="text-[#FF6B1A]">*</span>
                            </label>
                            <input autocomplete="off" type="text" id="pic_name" name="pic_name"
                                   value="{{ old('pic_name') }}"
                                   placeholder="Hendra Wijaya"
                                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                            <div id="err_pic_name" class="hidden">
                                <x-inline-error :message="__('errors_myspace.vendor.pic_name_required')" />
                            </div>
                            @error('pic_name')
                                <x-inline-error :message="$message" />
                            @enderror
                        </div>
                    </div>

                    {{-- Items brought in or out toggle --}}
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-4 rounded-xl bg-[#F9FAFC] border border-[#E6E8F0]">
                        <div>
                            <div class="text-sm font-bold text-[#1F0B3D]">Items brought in or out</div>
                            <p class="text-xs text-[#6B7280] mt-0.5">
                                Will bulky sound systems, backdrops, lighting trusses, or exhibits pass campus security gates?
                            </p>
                        </div>
                        <div class="inline-flex p-1 rounded-xl bg-white border border-[#E6E8F0] shrink-0" role="group" aria-label="Items brought in or out toggle">
                            <button type="button" id="btnGoodsYes" onclick="setGoodsInOut(true)"
                                    class="px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer {{ $hasGoodsInit ? 'bg-[#FF6B1A] text-white' : 'text-[#6B7280]' }}">
                                Yes
                            </button>
                            <button type="button" id="btnGoodsNo" onclick="setGoodsInOut(false)"
                                    class="px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer {{ !$hasGoodsInit ? 'bg-[#1F0B3D] text-white' : 'text-[#6B7280]' }}">
                                No
                            </button>
                        </div>
                    </div>

                    {{-- Checkbox "Vendor rules read." --}}
                    <label class="flex items-start gap-3 p-4 rounded-xl border border-[#E6E8F0] bg-white cursor-pointer">
                        <input autocomplete="off" type="checkbox" id="rules_confirmed" name="rules_confirmed" value="1"
                               {{ old('rules_confirmed') ? 'checked' : '' }}
                               class="mt-0.5 w-4 h-4 rounded border-gray-300 text-[#FF6B1A]">
                        <div>
                            <div class="text-xs font-extrabold text-[#1F0B3D]">Vendor rules read.</div>
                            <p class="text-xs text-[#6B7280] mt-0.5">
                                Vendors must comply with UPH health and safety policies, electrical load boundaries, and campus curfew regulations.
                            </p>
                        </div>
                    </label>
                    <div id="err_rules_confirmed" class="hidden">
                        <x-inline-error :message="__('errors_myspace.vendor.rules_not_confirmed')" />
                    </div>
                    @error('rules_confirmed')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>
            </x-card>

            <div id="step3ClientError" class="hidden mt-4">
                <x-inline-error message="Please complete Company, PIC, and confirm the vendor rules." :box="true" />
            </div>

            <div class="flex items-center justify-between mt-5">
                <button type="button" onclick="goToStep(2)"
                        class="h-11 px-5 rounded-xl border-2 border-[#5B2BD6] text-[#5B2BD6] hover:bg-[#F3EEFF] text-sm font-extrabold inline-flex items-center gap-2 cursor-pointer transition-colors">
                    <span aria-hidden="true">←</span>
                    <span>Back</span>
                </button>
                <button type="button" id="step4NextBtn" onclick="nextFromStep(3)"
                        class="h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center gap-2 shadow-xs cursor-pointer transition-colors">
                    <span>Next</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </section>

        {{-- ==============================================================
             STEP 5 OF 6 — Documents
             ============================================================== --}}
        <section data-step-panel="4" class="hidden">
            <div class="flex items-end justify-between gap-4 mb-4">
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#5B2BD6]">STEP 5 OF 6</div>
                    <h2 class="text-2xl font-extrabold text-[#1F0B3D] mt-0.5">Documents</h2>
                </div>
                <span id="docAttachedCounterChip" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-[#F3EEFF] text-[#5B2BD6] border border-[#DDD0FF]">
                    0 of 1 attached.
                </span>
            </div>

            {{-- Hidden actual file inputs (per-row only; no general drop zone) --}}
            @php
                $docAcceptList = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png';
                $ktpServerErr = $errors->first('ktp_doc');
                if (!$ktpServerErr) {
                    foreach ($errors->get('ktp_docs.*') as $ktpList) {
                        if (!empty($ktpList[0])) {
                            $ktpServerErr = $ktpList[0];
                            break;
                        }
                    }
                }
                $rowErrorsInit = [
                    'room_permission' => ($errors->has('room_permission_form') && !$hasServerRoomPermission) ? $errors->first('room_permission_form') : ($errors->has('room_permission_form') ? $errors->first('room_permission_form') : null),
                    'event_layout' => $errors->first('event_layout'),
                    'event_rundown' => $errors->first('event_rundown'),
                    'work_permit' => $errors->first('work_permit_doc'),
                    'jsa' => $errors->first('jsa_doc'),
                    'ktp' => $ktpServerErr,
                    'goods_in_out' => $errors->first('goods_in_out_doc'),
                ];
            @endphp
            <input autocomplete="off" type="file" id="file_room_permission" name="room_permission_form" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('room_permission', this)">
            <input autocomplete="off" type="file" id="file_event_layout" name="event_layout" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('event_layout', this)">
            <input autocomplete="off" type="file" id="file_event_rundown" name="event_rundown" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('event_rundown', this)">
            <input autocomplete="off" type="file" id="file_work_permit" name="work_permit_doc" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('work_permit', this)">
            <input autocomplete="off" type="file" id="file_jsa" name="jsa_doc" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('jsa', this)">
            <input autocomplete="off" type="file" id="file_ktp" name="ktp_doc" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('ktp', this)">
            <input autocomplete="off" type="file" id="file_goods_in_out" name="goods_in_out_doc" accept="{{ $docAcceptList }}" class="hidden" onchange="onDocFileSelected('goods_in_out', this)">

            {{-- Documents Table Card --}}
            <x-card padding="p-0" class="overflow-hidden mb-5">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                <th class="py-3.5 px-6">Document</th>
                                <th class="py-3.5 px-4">Required</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-6 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F2F6] text-sm">
                            {{-- 1. Signed Room Permission Form --}}
                            <tr data-doc-row="room_permission" data-document-type="ROOM_PERMISSION_FORM">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">Signed Room Permission Form</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">Official authorization signed by advisor or unit head</div>
                                    <a href="{{ route('templates.download', 'room_permission') }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-[#5B2BD6] hover:underline mt-1">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        <span>Download template</span>
                                    </a>
                                    <div id="doc_err_room_permission" class="{{ !empty($rowErrorsInit['room_permission']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['room_permission'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">Yes</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_room_permission">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_room_permission">
                                    <button type="button" onclick="triggerDocUpload('room_permission')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>

                            {{-- 2. Event Layout (Optional) --}}
                            <tr data-doc-row="event_layout" data-document-type="EVENT_LAYOUT">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">Event Layout</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">Blueprint / seating map</div>
                                    <div id="doc_err_event_layout" class="{{ !empty($rowErrorsInit['event_layout']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['event_layout'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Optional</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_event_layout">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_event_layout">
                                    <button type="button" onclick="triggerDocUpload('event_layout')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>

                            {{-- 3. Event Rundown (Optional) --}}
                            <tr data-doc-row="event_rundown" data-document-type="EVENT_RUNDOWN">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">Event Rundown</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">Timeline of activities</div>
                                    <div id="doc_err_event_rundown" class="{{ !empty($rowErrorsInit['event_rundown']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['event_rundown'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Optional</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_event_rundown">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_event_rundown">
                                    <button type="button" onclick="triggerDocUpload('event_rundown')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>

                            {{-- 4. Work Permit Form (Vendor) --}}
                            <tr data-doc-row="work_permit" data-document-type="WORK_PERMIT_FORM" class="vendor-doc-row {{ $hasVendorInit ? '' : 'hidden' }}">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">Work Permit Form</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">Contractor campus work authorization</div>
                                    <a href="{{ route('templates.download', 'work_permit') }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-[#5B2BD6] hover:underline mt-1">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        <span>Download template</span>
                                    </a>
                                    <div id="doc_err_work_permit" class="{{ !empty($rowErrorsInit['work_permit']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['work_permit'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">Vendor</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_work_permit">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_work_permit">
                                    <button type="button" onclick="triggerDocUpload('work_permit')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>

                            {{-- 5. JSA (Vendor) --}}
                            <tr data-doc-row="jsa" data-document-type="JSA" class="vendor-doc-row {{ $hasVendorInit ? '' : 'hidden' }}">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">JSA</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">Job Safety Analysis — occupational hazard & risk mitigation checklist</div>
                                    <a href="{{ route('templates.download', 'jsa') }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-[#5B2BD6] hover:underline mt-1">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        <span>Download template</span>
                                    </a>
                                    <div id="doc_err_jsa" class="{{ !empty($rowErrorsInit['jsa']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['jsa'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">Vendor</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_jsa">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_jsa">
                                    <button type="button" onclick="triggerDocUpload('jsa')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>

                            {{-- 6. KTP per worker (Vendor) --}}
                            <tr data-doc-row="ktp" data-document-type="WORKER_ID" class="vendor-doc-row {{ $hasVendorInit ? '' : 'hidden' }}">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">KTP per worker</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">All registered contractor technicians</div>
                                    <div id="doc_err_ktp" class="{{ !empty($rowErrorsInit['ktp']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['ktp'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">Vendor</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_ktp">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_ktp">
                                    <button type="button" onclick="triggerDocUpload('ktp')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>

                            {{-- 7. Goods In/Out Form (Items move) --}}
                            <tr data-doc-row="goods_in_out" data-document-type="GOODS_IN_OUT_FORM" id="goodsDocRow" class="{{ ($hasVendorInit && $hasGoodsInit) ? '' : 'hidden' }}">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-[#1F0B3D]">Goods In/Out Form</div>
                                    <div class="text-xs text-[#6B7280] mt-0.5">Security gate loading & equipment manifest</div>
                                    <a href="{{ route('templates.download', 'goods_in_out') }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-[#5B2BD6] hover:underline mt-1">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        <span>Download template</span>
                                    </a>
                                    <div id="doc_err_goods_in_out" class="{{ !empty($rowErrorsInit['goods_in_out']) ? 'block' : 'hidden' }} mt-1.5">
                                        <x-inline-error :message="$rowErrorsInit['goods_in_out'] ?: ''" />
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">Items move</span>
                                </td>
                                <td class="py-4 px-4" id="doc_status_goods_in_out">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                </td>
                                <td class="py-4 px-6 text-right" id="doc_action_goods_in_out">
                                    <button type="button" onclick="triggerDocUpload('goods_in_out')"
                                            class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                        Upload
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-card>

            <div class="flex items-center justify-between mt-5">
                <button type="button" onclick="goToStep(3)"
                        class="h-11 px-5 rounded-xl border-2 border-[#5B2BD6] text-[#5B2BD6] hover:bg-[#F3EEFF] text-sm font-extrabold inline-flex items-center gap-2 cursor-pointer transition-colors">
                    <span aria-hidden="true">←</span>
                    <span>Back</span>
                </button>
                <button type="button" id="step5NextBtn" onclick="nextFromStep(4)"
                        {{ $hasServerRoomPermission ? '' : 'disabled' }}
                        class="h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed text-white text-sm font-extrabold inline-flex items-center gap-2 shadow-xs cursor-pointer transition-colors">
                    <span>Next</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        </section>

        {{-- ==============================================================
             STEP 6 OF 6 — Review
             ============================================================== --}}
        <section data-step-panel="5" class="hidden">
            <div class="mb-4">
                <div class="text-xs font-extrabold uppercase tracking-wider text-[#5B2BD6]">STEP 6 OF 6</div>
                <h2 class="text-2xl font-extrabold text-[#1F0B3D] mt-0.5">Review</h2>
                <p class="text-sm text-[#6B7280] mt-0.5">Please verify all booking details before final submission.</p>
            </div>

            <div class="space-y-4">
                {{-- 1. Event details --}}
                <x-card padding="p-5">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#F1F2F6]">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">1. Event details</h3>
                        <button type="button" onclick="goToStep(0)" class="text-xs font-extrabold text-[#FF6B1A] hover:underline cursor-pointer">Edit</button>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <dt class="text-[#6B7280]">Requester</dt>
                            <dd class="font-bold text-[#1F0B3D] mt-0.5" id="rev_requester">{{ $user->name }} (Student)</dd>
                        </div>
                        <div>
                            <dt class="text-[#6B7280]">Activity & Type</dt>
                            <dd class="font-bold text-[#1F0B3D] mt-0.5" id="rev_activity_type">Seminar</dd>
                        </div>
                        <div>
                            <dt class="text-[#6B7280]">Event name</dt>
                            <dd class="font-bold text-[#1F0B3D] mt-0.5" id="rev_event_name">—</dd>
                        </div>
                        <div>
                            <dt class="text-[#6B7280]">Participants</dt>
                            <dd class="font-bold text-[#1F0B3D] mt-0.5" id="rev_participants">35 attendees</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-[#6B7280]">Date & Slot</dt>
                            <dd class="font-bold text-[#1F0B3D] mt-0.5">{{ $chosenDateObj->format('D d M Y') }} · {{ $chosenStart }}–{{ $chosenEnd }} WIB</dd>
                        </div>
                    </dl>
                </x-card>

                {{-- 2. Setup --}}
                <x-card padding="p-5">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#F1F2F6]">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">2. Setup</h3>
                        <button type="button" onclick="goToStep(1)" class="text-xs font-extrabold text-[#FF6B1A] hover:underline cursor-pointer">Edit</button>
                    </div>
                    <div class="text-xs space-y-1.5">
                        <div><span class="text-[#6B7280]">Setup note:</span> <span class="text-[#1F0B3D] font-medium" id="rev_setup_note">None</span></div>
                    </div>
                </x-card>

                {{-- 3. Equipment --}}
                <x-card padding="p-5">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#F1F2F6]">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">3. Equipment</h3>
                        <button type="button" onclick="goToStep(2)" class="text-xs font-extrabold text-[#FF6B1A] hover:underline cursor-pointer">Edit</button>
                    </div>
                    <div class="text-xs font-bold text-[#1F0B3D]" id="rev_equipment">No equipment requested.</div>
                </x-card>

                {{-- 4. Vendor details --}}
                <x-card padding="p-5">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#F1F2F6]">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">4. Vendor details</h3>
                        <button type="button" onclick="goToStep(3)" class="text-xs font-extrabold text-[#FF6B1A] hover:underline cursor-pointer">Edit</button>
                    </div>
                    <div class="text-xs font-bold text-[#1F0B3D]" id="rev_vendor">No vendor.</div>
                </x-card>

                {{-- 5. Document verification --}}
                <x-card padding="p-5">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#F1F2F6]">
                        <h3 class="text-sm font-extrabold text-[#1F0B3D]">5. Document verification</h3>
                        <button type="button" onclick="goToStep(4)" class="text-xs font-extrabold text-[#FF6B1A] hover:underline cursor-pointer">Edit</button>
                    </div>
                    <div class="space-y-2 text-xs" id="rev_documents">
                        {{-- Populated by JS --}}
                    </div>
                </x-card>
            </div>

            <div class="flex items-center justify-between mt-6">
                <button type="button" onclick="goToStep(4)"
                        class="h-11 px-5 rounded-xl border-2 border-[#5B2BD6] text-[#5B2BD6] hover:bg-[#F3EEFF] text-sm font-extrabold inline-flex items-center gap-2 cursor-pointer transition-colors">
                    <span aria-hidden="true">←</span>
                    <span>Back</span>
                </button>
                <button type="submit"
                        class="h-12 px-8 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center gap-2 shadow-sm cursor-pointer transition-colors">
                    <span>Submit request</span>
                    <span aria-hidden="true">✓</span>
                </button>
            </div>
        </section>
    </form>
</div>
@endsection

@section('scripts')
<script>
var currentWizardStep = 0;
var initialWizardStep = @json($initialWizardStep);
var roomId = @json($room->id);
var maxRoomCapacity = @json((int) $room->capacity);
var defaultRoomName = @json($room->name);
var allActivityList = @json($allActivityTags);
var quickActivityList = @json($quickActivityTags);
var dropdownActivityList = @json($dropdownActivityTags);
var draftUploadUrl = @json(route('bookings.draft-documents.store'));
var draftRowBaseUrl = @json(url('/bookings/draft-documents/' . $room->id));
var validateStepUrl = @json(route('bookings.validate-step'));
var csrfToken = @json(csrf_token());
var initialDraftDocs = @json($draftDocs ?? []);

var uploadedDocs = {
    room_permission: initialDraftDocs.room_permission || null,
    event_layout: initialDraftDocs.event_layout || null,
    event_rundown: initialDraftDocs.event_rundown || null,
    work_permit: initialDraftDocs.work_permit || null,
    jsa: initialDraftDocs.jsa || null,
    ktp: initialDraftDocs.ktp || null,
    goods_in_out: initialDraftDocs.goods_in_out || null
};

function getActivityCheckbox(tag) {
    var byId = document.getElementById('act_cb_' + tag);
    if (byId) return byId;
    var all = document.querySelectorAll('#activityHiddenInputs input[name="activities[]"]');
    for (var i = 0; i < all.length; i++) {
        if (all[i].value === tag) return all[i];
    }
    return null;
}

function getSelectedActivityCount() {
    var count = 0;
    allActivityList.forEach(function(t) {
        var cb = getActivityCheckbox(t);
        if (cb && cb.checked) count++;
    });
    return count;
}

var errMessages = {
    participantsRequired: @json(__('errors_myspace.event.participants_required')),
    participantsMin: @json(__('errors_myspace.event.participants_min')),
    participantsMax: @json(__('errors_myspace.event.participants_max', ['capacity' => (int) $room->capacity])),
    eqLocationRequired: @json(__('errors_myspace.equipment.location_required')),
    eqOtherCampusArea: @json(__('errors_myspace.equipment.other_campus_area_required')),
    docWrongType: @json(__('errors_myspace.documents.wrong_file_type')),
    docTooLarge: @json(__('errors_myspace.documents.file_too_large')),
    roomPermissionRequired: @json(__('errors_myspace.documents.room_permission_required')),
    vendorDocWorkPermit: @json(__('errors_myspace.documents.vendor_doc_required', ['document' => 'Work Permit Form'])),
    vendorDocJsa: @json(__('errors_myspace.documents.vendor_doc_required', ['document' => 'JSA'])),
    vendorDocKtp: @json(__('errors_myspace.documents.vendor_doc_required', ['document' => 'KTP per worker'])),
    vendorDocGoods: @json(__('errors_myspace.documents.vendor_doc_required', ['document' => 'Goods In/Out Form']))
};

function setInlineErrorText(wrapperId, text) {
    var wrap = document.getElementById(wrapperId);
    if (!wrap) return;
    if (!text) {
        wrap.classList.add('hidden');
        return;
    }
    var span = wrap.querySelector('span:last-child') || wrap;
    span.textContent = text;
    wrap.classList.remove('hidden');
}

function validateStepClient(stepIdx) {
    if (stepIdx === 0) {
        var evName = (document.getElementById('event_name').value || '').trim();
        var desc = (document.getElementById('description').value || '').trim();
        var rawPart = String(document.getElementById('participant_count').value || '').trim();
        var part = Number(rawPart);
        var actCount = getSelectedActivityCount();
        var actErr = document.getElementById('activityClientError');
        var step0Err = document.getElementById('step0ClientError');
        if (step0Err) step0Err.classList.add('hidden');

        var evOk = evName.length > 0;
        var descOk = desc.length > 0;
        var errEv = document.getElementById('err_event_name');
        var errDesc = document.getElementById('err_description');
        if (errEv) errEv.classList.toggle('hidden', evOk);
        if (errDesc) errDesc.classList.toggle('hidden', descOk);
        if (actErr) actErr.classList.toggle('hidden', actCount >= 1);

        var partErrText = '';
        if (rawPart === '') {
            partErrText = errMessages.participantsRequired;
        } else if (!Number.isInteger(part) || part < 1) {
            partErrText = errMessages.participantsMin;
        } else if (part > maxRoomCapacity) {
            partErrText = errMessages.participantsMax;
        }
        setInlineErrorText('err_participant_count', partErrText);

        return evOk && descOk && !partErrText && actCount >= 1;
    }

    if (stepIdx === 1) {
        var setupNoteEl = document.getElementById('setup_note');
        var noteLen = setupNoteEl ? (setupNoteEl.value || '').length : 0;
        var errNote = document.getElementById('err_setup_note');
        var noteOk = noteLen <= 500;
        if (errNote) errNote.classList.toggle('hidden', noteOk);
        return noteOk;
    }

    if (stepIdx === 2) {
        var eqOk = true;
        document.querySelectorAll('[data-eq-row]').forEach(function(row) {
            if (row.getAttribute('data-eq-active') === '1') {
                var idx = row.getAttribute('data-eq-row');
                var qtyInput = document.getElementById('eq_qty_' + idx);
                var max = Math.max(1, parseInt(row.getAttribute('data-eq-stock') || '1', 10));
                var qty = parseInt((qtyInput ? qtyInput.value : '0'), 10);
                var modeSel = document.getElementById('eq_loc_mode_' + idx);
                var locInput = document.getElementById('eq_loc_val_' + idx);
                var locVal = (locInput ? locInput.value : '').trim();
                var locErr = '';
                if (!locVal) {
                    locErr = (modeSel && modeSel.value === 'other_campus')
                        ? errMessages.eqOtherCampusArea
                        : errMessages.eqLocationRequired;
                }
                setInlineErrorText('err_eq_loc_' + idx, locErr);
                if (isNaN(qty) || qty < 1 || qty > max || !locVal) {
                    eqOk = false;
                }
            }
        });
        return eqOk;
    }

    if (stepIdx === 3) {
        var hasVendor = document.getElementById('input_has_vendor').value === '1';
        var step3Err = document.getElementById('step3ClientError');
        if (step3Err) step3Err.classList.add('hidden');
        var errComp = document.getElementById('err_vendor_company');
        var errPic = document.getElementById('err_pic_name');
        var errRules = document.getElementById('err_rules_confirmed');
        if (!hasVendor) {
            if (errComp) errComp.classList.add('hidden');
            if (errPic) errPic.classList.add('hidden');
            if (errRules) errRules.classList.add('hidden');
            return true;
        }
        var comp = (document.getElementById('vendor_company').value || '').trim();
        var pic = (document.getElementById('pic_name').value || '').trim();
        var rules = document.getElementById('rules_confirmed').checked;
        if (errComp) errComp.classList.toggle('hidden', comp.length > 0);
        if (errPic) errPic.classList.toggle('hidden', pic.length > 0);
        if (errRules) errRules.classList.toggle('hidden', rules);
        return comp.length > 0 && pic.length > 0 && rules;
    }

    if (stepIdx === 4) {
        var hasV = document.getElementById('input_has_vendor').value === '1';
        var hasG = document.getElementById('input_has_goods_in_out').value === '1';
        var step4Ok = true;

        if (!uploadedDocs.room_permission) {
            setInlineErrorText('doc_err_room_permission', errMessages.roomPermissionRequired);
            step4Ok = false;
        } else {
            setInlineErrorText('doc_err_room_permission', '');
        }

        if (hasV) {
            if (!uploadedDocs.work_permit) {
                setInlineErrorText('doc_err_work_permit', errMessages.vendorDocWorkPermit);
                step4Ok = false;
            }
            if (!uploadedDocs.jsa) {
                setInlineErrorText('doc_err_jsa', errMessages.vendorDocJsa);
                step4Ok = false;
            }
            if (!uploadedDocs.ktp) {
                setInlineErrorText('doc_err_ktp', errMessages.vendorDocKtp);
                step4Ok = false;
            }
            if (hasG && !uploadedDocs.goods_in_out) {
                setInlineErrorText('doc_err_goods_in_out', errMessages.vendorDocGoods);
                step4Ok = false;
            }
        }

        return step4Ok;
    }

    return true;
}

function nextFromStep(stepIdx) {
    if (!validateStepClient(stepIdx)) {
        return;
    }

    // Server-side step validation (A1)
    var form = document.getElementById('bookingWizardForm');
    if (form && typeof window.fetch === 'function' && validateStepUrl) {
        var fd = new FormData(form);
        fd.append('step', String(stepIdx));
        fetch(validateStepUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: fd
        }).then(function(res) {
            if (res.ok) {
                setWizardStep(stepIdx + 1);
            } else {
                return res.json().then(function(data) {
                    if (stepIdx === 4 && data && data.errors) {
                        var fieldToRow = {
                            room_permission_form: 'room_permission',
                            work_permit_doc: 'work_permit',
                            jsa_doc: 'jsa',
                            ktp_doc: 'ktp',
                            goods_in_out_doc: 'goods_in_out'
                        };
                        Object.keys(fieldToRow).forEach(function(fKey) {
                            if (data.errors[fKey] && data.errors[fKey][0]) {
                                setInlineErrorText('doc_err_' + fieldToRow[fKey], data.errors[fKey][0]);
                            }
                        });
                    }
                });
            }
        }).catch(function() {
            // If offline/fetch fails in headless check, fall back to client validation result
            setWizardStep(stepIdx + 1);
        });
    } else {
        setWizardStep(stepIdx + 1);
    }
}

function goToStep(stepIdx) {
    var target = Math.max(0, Math.min(5, stepIdx));
    // If jumping forward, validate all intermediate steps first
    if (target > currentWizardStep) {
        for (var s = currentWizardStep; s < target; s++) {
            if (!validateStepClient(s)) {
                setWizardStep(s);
                return;
            }
        }
    }
    setWizardStep(target);
}

function setWizardStep(stepIdx) {
    currentWizardStep = Math.max(0, Math.min(5, stepIdx));
    document.querySelectorAll('[data-step-panel]').forEach(function(panel) {
        var pIdx = parseInt(panel.getAttribute('data-step-panel'), 10);
        if (pIdx === currentWizardStep) {
            panel.classList.remove('hidden');
            panel.classList.add('block');
        } else {
            panel.classList.add('hidden');
            panel.classList.remove('block');
        }
    });

    // Update 7-step stepper visual state
    document.querySelectorAll('[data-stepper-circle]').forEach(function(circle) {
        var idx = parseInt(circle.getAttribute('data-stepper-circle'), 10);
        var label = document.querySelector('[data-stepper-label="' + idx + '"]');
        var line  = document.querySelector('[data-stepper-line="' + idx + '"]');

        if (idx < currentWizardStep) {
            circle.className = 'w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 transition-colors bg-[#1F0B3D] text-white';
            circle.innerHTML = '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
            if (label) label.className = 'text-xs font-semibold whitespace-nowrap text-[#1F0B3D]';
            if (line)  line.className  = 'flex-1 h-[1.5px] mx-3 bg-[#1F0B3D]';
        } else if (idx === currentWizardStep) {
            circle.className = 'w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 transition-colors bg-[#FF6B1A] text-white shadow-sm';
            circle.textContent = (idx + 1);
            if (label) label.className = 'text-xs font-bold whitespace-nowrap text-[#FF6B1A]';
            if (line)  line.className  = 'flex-1 h-[1.5px] mx-3 bg-gray-200';
        } else {
            circle.className = 'w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 transition-colors bg-white border border-gray-300 text-gray-500';
            circle.textContent = (idx + 1);
            if (label) label.className = 'text-xs font-semibold whitespace-nowrap text-[#6B7280]';
            if (line)  line.className  = 'flex-1 h-[1.5px] mx-3 bg-gray-200';
        }
    });

    if (currentWizardStep === 4) {
        updateDocCounter();
    }
    if (currentWizardStep === 5) {
        populateReviewCards();
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateRequesterTypeCards() {
    var radios = document.querySelectorAll('input[name="requester_type"]');
    radios.forEach(function(r) {
        var card = document.querySelector('[data-req-card="' + r.value + '"]');
        if (!card) return;
        var dotOuter = card.querySelector('[data-req-dot]');
        var dotInner = dotOuter ? dotOuter.querySelector('span') : null;
        if (r.checked) {
            card.className = 'flex items-center gap-2.5 px-3.5 py-3 rounded-xl border-2 border-[#FF6B1A] bg-[#FFF3EC]/50 text-[#1F0B3D] cursor-pointer transition-all text-xs font-bold';
            if (dotOuter) dotOuter.className = 'w-4 h-4 rounded-full border border-[#FF6B1A] flex items-center justify-center shrink-0';
            if (dotInner) dotInner.className = 'w-2 h-2 rounded-full bg-[#FF6B1A]';
        } else {
            card.className = 'flex items-center gap-2.5 px-3.5 py-3 rounded-xl border border-[#E6E8F0] bg-white text-[#1F0B3D] hover:border-gray-300 cursor-pointer transition-all text-xs font-bold';
            if (dotOuter) dotOuter.className = 'w-4 h-4 rounded-full border border-gray-300 flex items-center justify-center shrink-0';
            if (dotInner) dotInner.className = 'w-2 h-2 rounded-full bg-transparent';
        }
    });
}

function renderActivityTags() {
    var pillBox = document.getElementById('selectedActivityPills');
    var chipBox = document.getElementById('quickAddActivityChips');
    if (!pillBox || !chipBox) return;

    pillBox.innerHTML = '';
    chipBox.innerHTML = '';

    var selectedCount = 0;

    allActivityList.forEach(function(tag) {
        var cb = getActivityCheckbox(tag);
        if (cb && cb.checked) {
            selectedCount++;
            var pill = document.createElement('span');
            pill.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#1F0B3D] text-white';

            var textSpan = document.createElement('span');
            textSpan.textContent = tag;
            pill.appendChild(textSpan);

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'text-purple-200 hover:text-white font-bold cursor-pointer ml-0.5';
            removeBtn.setAttribute('aria-label', 'Remove ' + tag);
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', function() {
                toggleActivityTag(tag, false);
            });
            pill.appendChild(removeBtn);

            pillBox.appendChild(pill);
        }
    });

    quickActivityList.forEach(function(tag) {
        var cb = getActivityCheckbox(tag);
        if (!cb || !cb.checked) {
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'px-3 py-1 rounded-full border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-semibold text-[#6B7280] hover:text-[#1F0B3D] cursor-pointer transition-colors';
            chip.textContent = '+ ' + tag;
            chip.addEventListener('click', function() {
                toggleActivityTag(tag, true);
            });
            chipBox.appendChild(chip);
        }
    });

    var hint = document.createElement('span');
    hint.className = 'text-xs text-gray-400 ml-1';
    hint.textContent = selectedCount > 0 ? '+ Select from below' : 'Select at least one activity below';
    pillBox.appendChild(hint);

    var actErr = document.getElementById('activityClientError');
    if (actErr) {
        actErr.classList.toggle('hidden', selectedCount >= 1);
    }
}

function filterMoreActivities(query) {
    var q = (query || '').toLowerCase().trim();
    var sel = document.getElementById('moreActivitiesSelect');
    if (!sel) return;
    Array.from(sel.options).forEach(function(opt, i) {
        if (i === 0) return;
        var txt = (opt.getAttribute('data-act-opt') || opt.text || '').toLowerCase();
        opt.hidden = !!(q && txt.indexOf(q) === -1);
    });
}

function openMoreActivitiesDropdown() {
    var sel = document.getElementById('moreActivitiesSelect');
    if (sel) sel.focus();
}

function toggleActivityTag(tag, state) {
    var cb = getActivityCheckbox(tag);
    if (cb) {
        cb.checked = !!state;
        renderActivityTags();
    }
}

/* Equipment handlers */
function filterEquipmentChips(query) {
    var q = (query || '').toLowerCase().trim();
    document.querySelectorAll('[data-eq-chip]').forEach(function(chip) {
        var name = chip.getAttribute('data-eq-name') || '';
        chip.style.display = (!q || name.indexOf(q) !== -1) ? 'flex' : 'none';
    });
}

function addFirstMatchingEquipment() {
    var input = document.getElementById('eqSearchInput');
    var q = (input ? input.value : '').toLowerCase().trim();
    var chips = document.querySelectorAll('[data-eq-chip]');
    for (var i = 0; i < chips.length; i++) {
        var name = chips[i].getAttribute('data-eq-name') || '';
        if (!q || name.indexOf(q) !== -1) {
            addEquipmentRow(parseInt(chips[i].getAttribute('data-eq-chip'), 10));
            if (input) input.value = '';
            filterEquipmentChips('');
            break;
        }
    }
}

function setEquipmentRowEnabled(idx, enabled) {
    ['eq_id_', 'eq_qty_', 'eq_loc_mode_', 'eq_loc_val_'].forEach(function(prefix) {
        var el = document.getElementById(prefix + idx);
        if (el) el.disabled = !enabled;
    });
}

function addEquipmentRow(idx) {
    var row = document.querySelector('[data-eq-row="' + idx + '"]');
    var qtyInput = document.getElementById('eq_qty_' + idx);
    if (!row || !qtyInput) return;

    setEquipmentRowEnabled(idx, true);
    var max = Math.max(1, parseInt(row.getAttribute('data-eq-stock') || '1', 10));
    var isActive = row.getAttribute('data-eq-active') === '1' && !row.classList.contains('hidden');
    var parsed = parseInt(String(qtyInput.value || '0').trim(), 10);
    var cur = isNaN(parsed) ? 0 : parsed;

    if (!isActive || cur <= 0) {
        qtyInput.value = '1';
    } else if (cur < max) {
        qtyInput.value = String(cur + 1);
    }
    row.setAttribute('data-eq-active', '1');
    row.classList.remove('hidden');
    refreshEquipmentSummary();
}

function stepEqQty(idx, delta) {
    var row = document.querySelector('[data-eq-row="' + idx + '"]');
    var qtyInput = document.getElementById('eq_qty_' + idx);
    if (!row || !qtyInput) return;

    setEquipmentRowEnabled(idx, true);
    var max = Math.max(1, parseInt(row.getAttribute('data-eq-stock') || '1', 10));
    var parsed = parseInt(String(qtyInput.value).trim(), 10);
    var cur = (!isNaN(parsed) && parsed >= 1) ? parsed : 1;
    var next = Math.max(1, Math.min(max, cur + delta));

    qtyInput.value = String(next);
    row.setAttribute('data-eq-active', '1');
    row.classList.remove('hidden');
    refreshEquipmentSummary();
}

function onEqQtyInput(idx) {
    var row = document.querySelector('[data-eq-row="' + idx + '"]');
    var qtyInput = document.getElementById('eq_qty_' + idx);
    if (!row || !qtyInput) return;

    var rawStr = String(qtyInput.value).trim();
    if (rawStr === '') {
        // Allow user to clear input while typing a new digit without hiding the row
        return;
    }

    var max = Math.max(1, parseInt(row.getAttribute('data-eq-stock') || '1', 10));
    var val = parseInt(rawStr, 10);
    if (!isNaN(val)) {
        if (val > max) {
            qtyInput.value = String(max);
        } else if (val < 1) {
            qtyInput.value = '1';
        }
    }
    refreshEquipmentSummary();
}

function onEqQtyChange(idx) {
    var row = document.querySelector('[data-eq-row="' + idx + '"]');
    var qtyInput = document.getElementById('eq_qty_' + idx);
    if (!row || !qtyInput) return;
    if (row.getAttribute('data-eq-active') !== '1') return;

    var max = Math.max(1, parseInt(row.getAttribute('data-eq-stock') || '1', 10));
    var parsed = parseInt(String(qtyInput.value).trim(), 10);
    var clamped = (isNaN(parsed) || parsed < 1) ? 1 : Math.min(max, parsed);
    qtyInput.value = String(clamped);
    refreshEquipmentSummary();
}

function removeEquipmentRow(idx) {
    var row = document.querySelector('[data-eq-row="' + idx + '"]');
    var qtyInput = document.getElementById('eq_qty_' + idx);
    if (qtyInput) qtyInput.value = '1';
    setEquipmentRowEnabled(idx, false);
    setInlineErrorText('err_eq_loc_' + idx, '');
    if (row) {
        row.setAttribute('data-eq-active', '0');
        row.classList.add('hidden');
    }
    refreshEquipmentSummary();
}

function onEqLocationModeChange(idx) {
    var modeSel = document.getElementById('eq_loc_mode_' + idx);
    var locInput = document.getElementById('eq_loc_val_' + idx);
    if (!modeSel || !locInput) return;
    if (modeSel.value === 'other_campus') {
        locInput.classList.remove('hidden');
        locInput.classList.add('block');
        if (locInput.value === defaultRoomName) locInput.value = '';
        locInput.focus();
    } else {
        locInput.classList.add('hidden');
        locInput.classList.remove('block');
        locInput.value = defaultRoomName;
    }
}

function refreshEquipmentSummary() {
    var activeRows = 0;
    document.querySelectorAll('[data-eq-row]').forEach(function(row) {
        var idx = row.getAttribute('data-eq-row');
        var isActive = row.getAttribute('data-eq-active') === '1' && !row.classList.contains('hidden');
        var qtyInput = document.getElementById('eq_qty_' + idx);
        var parsed = parseInt((qtyInput ? qtyInput.value : '0'), 10);
        var qty = isActive ? (isNaN(parsed) || parsed < 1 ? 1 : parsed) : 0;
        var stock = parseInt(row.getAttribute('data-eq-stock') || '0', 10);
        var rem = Math.max(0, stock - qty);
        var noteEl = document.getElementById('eq_stock_note_' + idx);
        if (noteEl) {
            noteEl.textContent = rem <= 2 ? ('Only ' + rem + ' left.') : (rem + ' free.');
            noteEl.className = 'text-[11px] mt-1 font-semibold ' + (rem <= 2 ? 'text-[#FF6B1A]' : 'text-[#6B7280]');
        }
        if (isActive && qty > 0) activeRows++;
    });

    var countEl = document.getElementById('requestedEqCount');
    if (countEl) countEl.textContent = activeRows;

    var emptyEl = document.getElementById('emptyEquipmentState');
    var tableEl = document.getElementById('equipmentTableWrapper');
    if (emptyEl && tableEl) {
        if (activeRows > 0) {
            emptyEl.classList.add('hidden');
            tableEl.classList.remove('hidden');
        } else {
            emptyEl.classList.remove('hidden');
            tableEl.classList.add('hidden');
        }
    }
}

/* Vendor handlers */
function setVendorInvolved(isYes) {
    document.getElementById('input_has_vendor').value = isYes ? '1' : '0';
    var btnYes = document.getElementById('btnVendorYes');
    var btnNo  = document.getElementById('btnVendorNo');
    var msg    = document.getElementById('noVendorMessage');
    var sec    = document.getElementById('vendorDetailsSection');

    if (isYes) {
        btnYes.className = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer bg-[#FF6B1A] text-white';
        btnNo.className  = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer text-[#6B7280]';
        msg.classList.add('hidden');
        sec.classList.remove('hidden');
    } else {
        btnYes.className = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer text-[#6B7280]';
        btnNo.className  = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer bg-[#1F0B3D] text-white';
        msg.classList.remove('hidden');
        sec.classList.add('hidden');
        setGoodsInOut(false);
    }

    document.querySelectorAll('.vendor-doc-row').forEach(function(r) {
        r.classList.toggle('hidden', !isYes);
    });
    updateDocCounter();
}

function setGoodsInOut(isYes) {
    document.getElementById('input_has_goods_in_out').value = isYes ? '1' : '0';
    var btnYes = document.getElementById('btnGoodsYes');
    var btnNo  = document.getElementById('btnGoodsNo');
    var row    = document.getElementById('goodsDocRow');

    if (isYes) {
        btnYes.className = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer bg-[#FF6B1A] text-white';
        btnNo.className  = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer text-[#6B7280]';
        if (row) row.classList.remove('hidden');
    } else {
        btnYes.className = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer text-[#6B7280]';
        btnNo.className  = 'px-4 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer bg-[#1F0B3D] text-white';
        if (row) row.classList.add('hidden');
    }
    updateDocCounter();
}

/* Document row handlers (Upload, View file (size), Replace, Remove) */
function escapeDocAttr(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function getRequiredMessageForDocKey(key) {
    if (key === 'room_permission') return errMessages.roomPermissionRequired;
    var hasVendor = document.getElementById('input_has_vendor').value === '1';
    var hasGoods  = document.getElementById('input_has_goods_in_out').value === '1';
    if (!hasVendor) return '';
    if (key === 'work_permit') return errMessages.vendorDocWorkPermit;
    if (key === 'jsa') return errMessages.vendorDocJsa;
    if (key === 'ktp') return errMessages.vendorDocKtp;
    if (key === 'goods_in_out' && hasGoods) return errMessages.vendorDocGoods;
    return '';
}

function triggerDocUpload(key) {
    var input = document.getElementById('file_' + key);
    if (input) {
        input.value = '';
        input.click();
    }
}

function markDocRowAttached(key, docInfo) {
    uploadedDocs[key] = docInfo;
    var sizeKb = docInfo.size_kb || docInfo.size || 'Attached';
    var fileName = docInfo.name || key;
    var viewUrl = docInfo.view_url || (draftRowBaseUrl + '/' + encodeURIComponent(key));

    var statusCell = document.getElementById('doc_status_' + key);
    var actionCell = document.getElementById('doc_action_' + key);
    if (statusCell) {
        statusCell.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Attached</span>';
    }
    if (actionCell) {
        actionCell.innerHTML =
            '<div class="inline-flex flex-wrap items-center justify-end gap-2">' +
                '<a href="' + escapeDocAttr(viewUrl) + '" target="_blank" class="text-xs font-bold text-[#5B2BD6] hover:underline whitespace-nowrap" title="' + escapeDocAttr(fileName) + '">View file (' + escapeDocAttr(sizeKb) + ')</a>' +
                '<button type="button" onclick="triggerDocUpload(\'' + key + '\')" class="px-2.5 py-1 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">Replace</button>' +
                '<button type="button" onclick="removeDocRow(\'' + key + '\')" class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700 cursor-pointer">Remove</button>' +
            '</div>';
    }

    setInlineErrorText('doc_err_' + key, '');
}

function markDocRowMissing(key) {
    uploadedDocs[key] = null;
    var input = document.getElementById('file_' + key);
    if (input) input.value = '';

    var statusCell = document.getElementById('doc_status_' + key);
    var actionCell = document.getElementById('doc_action_' + key);
    if (statusCell) {
        statusCell.innerHTML = '<span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>';
    }
    if (actionCell) {
        actionCell.innerHTML =
            '<button type="button" onclick="triggerDocUpload(\'' + key + '\')" class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">Upload</button>';
    }
}

function removeDocRow(key) {
    var deleteUrl = draftRowBaseUrl + '/' + encodeURIComponent(key);
    if (typeof window.fetch === 'function') {
        fetch(deleteUrl, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        }).then(function(res) {
            if (!res.ok) {
                return res.json().then(function(errData) {
                    var msg = (errData && errData.message) ? errData.message : 'Unable to remove document.';
                    setInlineErrorText('doc_err_' + key, msg);
                });
            }
            markDocRowMissing(key);
            updateDocCounter();
            var reqMsg = getRequiredMessageForDocKey(key);
            setInlineErrorText('doc_err_' + key, reqMsg);
        }).catch(function() {});
    } else {
        markDocRowMissing(key);
        updateDocCounter();
    }
}

function onDocFileSelected(key, inputEl) {
    if (!inputEl.files || inputEl.files.length === 0) return;
    var allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    var maxBytes = 5242880; // 5 MB

    for (var fi = 0; fi < inputEl.files.length; fi++) {
        var checkF = inputEl.files[fi];
        var parts = checkF.name.split('.');
        var ext = parts.length > 1 ? (parts.pop() || '').toLowerCase() : '';
        if (allowedExts.indexOf(ext) === -1) {
            setInlineErrorText('doc_err_' + key, errMessages.docWrongType);
            inputEl.value = '';
            return;
        }
        if (checkF.size > maxBytes) {
            setInlineErrorText('doc_err_' + key, errMessages.docTooLarge);
            inputEl.value = '';
            return;
        }
    }
    setInlineErrorText('doc_err_' + key, '');

    var f = inputEl.files[0];

    if (typeof window.fetch === 'function' && draftUploadUrl) {
        var fd = new FormData();
        fd.append('room_id', String(roomId));
        fd.append('doc_key', key);
        fd.append('file', f);

        fetch(draftUploadUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: fd
        }).then(function(res) {
            inputEl.value = '';
            if (!res.ok) {
                return res.json().then(function(errData) {
                    var firstMsg = errData && errData.message ? errData.message : errMessages.docWrongType;
                    setInlineErrorText('doc_err_' + key, firstMsg);
                    return null;
                });
            }
            return res.json();
        }).then(function(data) {
            if (data && data.ok && data.doc) {
                markDocRowAttached(key, data.doc);
                updateDocCounter();
            }
        }).catch(function() {
            inputEl.value = '';
        });
    }
}

function updateDocCounter() {
    var hasVendor = document.getElementById('input_has_vendor').value === '1';
    var hasGoods  = document.getElementById('input_has_goods_in_out').value === '1';
    var reqKeys = ['room_permission'];
    if (hasVendor) {
        reqKeys.push('work_permit', 'jsa', 'ktp');
        if (hasGoods) reqKeys.push('goods_in_out');
    }
    var attachedCount = 0;
    reqKeys.forEach(function(k) {
        if (uploadedDocs[k]) attachedCount++;
    });
    var chip = document.getElementById('docAttachedCounterChip');
    if (chip) {
        chip.textContent = attachedCount + ' of ' + reqKeys.length + ' attached.';
    }

    var allRequiredAttached = (attachedCount === reqKeys.length) && !!uploadedDocs.room_permission;
    var step5Btn = document.getElementById('step5NextBtn');
    if (step5Btn) {
        step5Btn.disabled = !allRequiredAttached;
    }
}

function populateReviewCards() {
    // 1. Event details
    var reqRadio = document.querySelector('input[name="requester_type"]:checked');
    var reqRole = reqRadio ? reqRadio.value : 'student';
    document.getElementById('rev_requester').textContent = @json($user->name) + ' (' + reqRole.charAt(0).toUpperCase() + reqRole.slice(1) + ')';

    var acts = [];
    allActivityList.forEach(function(t) {
        var cb = getActivityCheckbox(t);
        if (cb && cb.checked) acts.push(t);
    });
    var evTypeSel = document.getElementById('event_type');
    var evTypeText = evTypeSel && evTypeSel.options[evTypeSel.selectedIndex] ? evTypeSel.options[evTypeSel.selectedIndex].text : 'Seminar';
    document.getElementById('rev_activity_type').textContent = (acts.length ? acts.join(', ') + ' · ' : '') + evTypeText;

    var evName = document.getElementById('event_name').value;
    document.getElementById('rev_event_name').textContent = evName || 'Untitled Event';
    document.getElementById('rev_participants').textContent = (document.getElementById('participant_count').value || '0') + ' attendees';

    // 2. Setup
    var setupNoteEl = document.getElementById('setup_note');
    document.getElementById('rev_setup_note').textContent = (setupNoteEl && setupNoteEl.value) ? setupNoteEl.value : 'None';

    // 3. Equipment
    var eqList = [];
    document.querySelectorAll('[data-eq-row]').forEach(function(row) {
        if (row.getAttribute('data-eq-active') !== '1' || row.classList.contains('hidden')) return;
        var idx = row.getAttribute('data-eq-row');
        var qty = parseInt((document.getElementById('eq_qty_' + idx) || {}).value || '0', 10);
        if (qty > 0) {
            var title = row.getAttribute('data-eq-title');
            var locMode = document.getElementById('eq_loc_mode_' + idx).value;
            var locText = locMode === 'other_campus' ? ' (Other campus)' : '';
            eqList.push(qty + '× ' + title + locText);
        }
    });
    document.getElementById('rev_equipment').textContent = eqList.length ? eqList.join(', ') : 'No equipment requested.';

    // 4. Vendor
    var hasVendor = document.getElementById('input_has_vendor').value === '1';
    if (!hasVendor) {
        document.getElementById('rev_vendor').textContent = 'No vendor.';
    } else {
        var comp = document.getElementById('vendor_company').value || 'Unnamed Company';
        var pic  = document.getElementById('pic_name').value || 'N/A';
        var goods = document.getElementById('input_has_goods_in_out').value === '1' ? 'Goods In/Out: Yes' : 'Goods In/Out: No';
        var rules = document.getElementById('rules_confirmed').checked ? 'Rules acknowledged' : 'Rules pending';
        document.getElementById('rev_vendor').textContent = comp + ' (PIC: ' + pic + ') · ' + goods + ' · ' + rules;
    }

    // 5. Document verification
    var docContainer = document.getElementById('rev_documents');
    docContainer.innerHTML = '';
    var docLabels = [
        { key: 'room_permission', label: 'Signed Room Permission Form', show: true },
        { key: 'event_layout', label: 'Event Layout', show: !!uploadedDocs.event_layout },
        { key: 'event_rundown', label: 'Event Rundown', show: !!uploadedDocs.event_rundown },
        { key: 'work_permit', label: 'Work Permit Form', show: hasVendor },
        { key: 'jsa', label: 'JSA', show: hasVendor },
        { key: 'ktp', label: 'KTP per worker', show: hasVendor },
        { key: 'goods_in_out', label: 'Goods In/Out Form', show: hasVendor && document.getElementById('input_has_goods_in_out').value === '1' }
    ];

    docLabels.forEach(function(d) {
        if (!d.show) return;
        var isAttached = !!uploadedDocs[d.key];
        var row = document.createElement('div');
        row.className = 'flex items-center justify-between py-1';
        row.innerHTML = '<span class="font-medium text-[#1F0B3D]">' + d.label + '</span>' +
            (isAttached
                ? '<span class="inline-flex items-center gap-1.5 font-bold text-emerald-700"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Verified</span>'
                : '<span class="inline-flex items-center gap-1.5 font-bold text-amber-700"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Missing</span>');
        docContainer.appendChild(row);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Hydrate any server-saved draft documents into the Step 5 table UI
    Object.keys(uploadedDocs).forEach(function(key) {
        if (uploadedDocs[key]) {
            markDocRowAttached(key, uploadedDocs[key]);
        }
    });

    renderActivityTags();
    refreshEquipmentSummary();
    updateDocCounter();

    if (typeof initialWizardStep === 'number' && initialWizardStep > 0) {
        setWizardStep(initialWizardStep);
    }
});
</script>
@endsection
