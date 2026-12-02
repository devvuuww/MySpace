@extends('layouts.app')

@php
    $bannerTypesList = $bannerTypes ?? \App\Models\BannerType::with(['bannerLocations' => fn ($q) => $q->orderBy('banner_locations.id')])->orderBy('id')->get();

    $locationsByType = [];
    foreach ($bannerTypesList as $bt) {
        $locationsByType[$bt->name] = $bt->bannerLocations->pluck('name')->values()->all();
    }

    $dimensionsByType = [
        'Giant Banner'  => '400cm x 600cm',
        'X Banner'      => '60cm x 160cm',
        'Lamp Banner'   => '80cm x 200cm',
        'Banner Gate 2' => '300cm x 100cm',
    ];

    $selectedBannerType = old('banner_type', request('banner_type', request('type', $bannerTypesList->first()?->name ?? 'Giant Banner')));
    $initialLocations = $locationsByType[$selectedBannerType] ?? (reset($locationsByType) ?: []);
@endphp

@section('title', 'New banner')
@section('topbar-title', 'New banner')

@section('content')
    {{-- Page Header --}}
    <div class="mb-4">
        <x-back-link :href="route('banners.index')" label="Back to Banners" />
    </div>
    <x-page-header
        title="New banner"
        subtitle="Submit outdoor or indoor banner placement request across UPH campus." />

    @if($errors->has('approval_letter_doc'))
        <x-inline-error message="Attach the signed approval letter." :box="true" class="mb-5" />
    @elseif($errors->has('artwork_doc'))
        <x-inline-error message="Attach the banner artwork file." :box="true" class="mb-5" />
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Form Card (2/3 width = 8 cols) --}}
        <div class="lg:col-span-8">
            <x-card padding="p-6">
                <form autocomplete="off" action="{{ route('banners.store') }}" method="POST" enctype="multipart/form-data" id="newBannerForm" class="space-y-5" novalidate>
                    @csrf

                    {{-- Banner Title * with Max 80 chars counter on right --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="title" class="text-xs font-bold text-[#1F0B3D]">
                                Banner Title <span class="text-[#FF6B1A]">*</span>
                            </label>
                            <span id="titleCharCounter" class="text-[11px] font-semibold text-[#6B7280]">Max 80 chars</span>
                        </div>
                        <input autocomplete="off" type="text" id="title" name="title"
                               value="{{ old('title') }}"
                               maxlength="80"
                               placeholder="Dies Natalis XXXII Festival & Academic Exhibition"
                               oninput="updateBannerChecklist()"
                               required
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        @error('title')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    {{-- Banner Type * select (4 items from banner_types) --}}
                    <div>
                        <label for="banner_type" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                            Banner Type <span class="text-[#FF6B1A]">*</span>
                        </label>
                        <select autocomplete="off" id="banner_type" name="banner_type"
                                onchange="onBannerTypeChange(this.value)"
                                required
                                class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                            @foreach($bannerTypesList as $bt)
                                <option value="{{ $bt->name }}" data-type-id="{{ $bt->id }}" {{ $selectedBannerType === $bt->name ? 'selected' : '' }}>
                                    {{ $bt->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('banner_type')
                            <x-inline-error :message="$message" />
                        @enderror
                        @error('banner_type_id')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    {{-- Campus Location * select, filtered by banner_type_locations --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="placement_location" class="text-xs font-bold text-[#1F0B3D]">
                                Campus Location <span class="text-[#FF6B1A]">*</span>
                            </label>
                            <span class="text-[11px] font-semibold text-[#5B2BD6]">Filtered by banner type</span>
                        </div>
                        <select autocomplete="off" id="placement_location" name="placement_location"
                                onchange="updateBannerChecklist()"
                                required
                                class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                            @foreach($initialLocations as $locName)
                                <option value="{{ $locName }}" {{ old('placement_location') === $locName ? 'selected' : '' }}>{{ $locName }}</option>
                            @endforeach
                        </select>
                        @error('placement_location')
                            <x-inline-error :message="$message" />
                        @enderror
                        @error('banner_location_id')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    {{-- Start Date (WIB) * and End Date (WIB) * side by side --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="start_date" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                                Start Date (WIB) <span class="text-[#FF6B1A]">*</span>
                            </label>
                            <input autocomplete="off" type="date" id="start_date" name="start_date"
                                   value="{{ old('start_date', now('Asia/Jakarta')->addDays(3)->toDateString()) }}"
                                   min="{{ now('Asia/Jakarta')->toDateString() }}"
                                   onchange="updateBannerChecklist()"
                                   required
                                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                            @error('start_date')
                                <x-inline-error :message="$message" />
                            @enderror
                        </div>
                        <div>
                            <label for="end_date" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                                End Date (WIB) <span class="text-[#FF6B1A]">*</span>
                            </label>
                            <input autocomplete="off" type="date" id="end_date" name="end_date"
                                   value="{{ old('end_date', now('Asia/Jakarta')->addDays(10)->toDateString()) }}"
                                   min="{{ now('Asia/Jakarta')->toDateString() }}"
                                   onchange="updateBannerChecklist()"
                                   required
                                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                            @error('end_date')
                                <x-inline-error :message="$message" />
                            @enderror
                        </div>
                    </div>

                    {{-- Banner size * text input (required, max 50 characters, saved to banner_requests.banner_size) --}}
                    <div>
                        <label for="banner_size" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                            Banner size, e.g. 60cm x 160cm <span class="text-[#FF6B1A]">*</span>
                        </label>
                        <input autocomplete="off" type="text" id="banner_size" name="banner_size"
                               value="{{ old('banner_size', $dimensionsByType[$selectedBannerType] ?? '60cm x 160cm') }}"
                               maxlength="50"
                               placeholder="60cm x 160cm"
                               required
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                        @error('banner_size')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    {{-- Artwork File * Dropzone --}}
                    <div>
                        <label class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                            Artwork File <span class="text-[#FF6B1A]">*</span>
                        </label>
                        <input autocomplete="off" type="file" id="artwork_doc" name="artwork_doc" accept=".pdf,.jpg,.jpeg,.png" class="hidden" onchange="onBannerFileChange('artwork', this)">
                        <div onclick="document.getElementById('artwork_doc').click()"
                             class="border-2 border-dashed border-[#CBD5E1] hover:border-[#5B2BD6] rounded-xl bg-[#F9FAFC] p-5 text-center cursor-pointer transition-colors">
                            <div class="w-9 h-9 rounded-full bg-[#F3EEFF] text-[#5B2BD6] mx-auto mb-2 flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            </div>
                            <div class="text-xs font-extrabold text-[#1F0B3D]">Drop file or browse</div>
                            <p class="text-[11px] text-[#6B7280] mt-0.5">PDF, JPG, PNG · Max 5 MB</p>
                            <div id="artworkFileDisplay" class="hidden mt-2.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800"></div>
                        </div>
                        @error('artwork_doc')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    {{-- Faculty Approval Letter * Dropzone --}}
                    <div>
                        <label class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                            Faculty Approval Letter <span class="text-[#FF6B1A]">*</span>
                        </label>
                        <input autocomplete="off" type="file" id="approval_letter_doc" name="approval_letter_doc" accept=".pdf,.jpg,.jpeg,.png" class="hidden" onchange="onBannerFileChange('approval', this)">
                        <div onclick="document.getElementById('approval_letter_doc').click()"
                             class="border-2 border-dashed border-[#CBD5E1] hover:border-[#5B2BD6] rounded-xl bg-[#F9FAFC] p-5 text-center cursor-pointer transition-colors">
                            <div class="w-9 h-9 rounded-full bg-[#F3EEFF] text-[#5B2BD6] mx-auto mb-2 flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            </div>
                            <div class="text-xs font-extrabold text-[#1F0B3D]">Drop file or browse</div>
                            <p class="text-[11px] text-[#6B7280] mt-0.5">Drop approval letter signed by Dean/Head · PDF, JPG, PNG · Max 5 MB</p>
                            <div id="approvalFileDisplay" class="hidden mt-2.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800"></div>
                        </div>
                        @error('approval_letter_doc')
                            <x-inline-error message="Attach the signed approval letter." />
                        @enderror
                    </div>

                    {{-- Orange Submit request button --}}
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full h-12 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer">
                            <span>Submit request</span>
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Right "Submission Checklist" Card (Sticky on desktop) --}}
        <div class="lg:col-span-4 lg:sticky lg:top-24">
            <x-card padding="p-6">
                <h2 class="text-base font-extrabold text-[#1F0B3D]">Submission Checklist</h2>
                <p class="text-xs text-[#6B7280] mt-1 mb-5">
                    Verification required by General Affairs before permit review.
                </p>

                <ul class="space-y-3 text-xs">
                    @php
                        $checkItems = [
                            1 => 'Valid banner title provided',
                            2 => 'Approved campus location selected',
                            3 => 'Valid date range (end after start)',
                            4 => 'High-resolution artwork attached (max 5 MB)',
                            5 => 'Signed faculty approval letter attached',
                        ];
                    @endphp
                    @foreach($checkItems as $num => $text)
                        <li class="flex items-start gap-2.5" id="chk_item_{{ $num }}">
                            <span data-chk-icon="{{ $num }}"
                                  class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 bg-gray-100 text-gray-400">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <span data-chk-text="{{ $num }}" class="font-semibold text-[#6B7280]">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6 pt-4 border-t border-[#F1F2F6] space-y-2 text-center">
                    <p class="text-[11px] text-[#6B7280]">All 5 requirements must be satisfied to submit.</p>
                    <div>
                        <x-back-link :href="route('banners.index')" label="Back to Banners" />
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@section('scripts')
<script>
var locationsMap = @json($locationsByType);
var dimensionsMap = @json($dimensionsByType);
var initialOldLocation = @json(old('placement_location', ''));
var hasArtworkFile = false;
var hasApprovalFile = false;

function onBannerTypeChange(typeVal) {
    var locSelect = document.getElementById('placement_location');
    var dimInput  = document.getElementById('banner_size');
    var locs = locationsMap[typeVal] || [];

    locSelect.innerHTML = '';
    locs.forEach(function(loc) {
        var opt = document.createElement('option');
        opt.value = loc;
        opt.textContent = loc;
        if (initialOldLocation && initialOldLocation === loc) {
            opt.selected = true;
        }
        locSelect.appendChild(opt);
    });

    if (dimInput && dimensionsMap[typeVal]) {
        dimInput.value = dimensionsMap[typeVal];
    }
    updateBannerChecklist();
}

function onBannerFileChange(kind, inputEl) {
    var hasFile = inputEl.files && inputEl.files.length > 0;
    var dispId = kind === 'artwork' ? 'artworkFileDisplay' : 'approvalFileDisplay';
    var dispEl = document.getElementById(dispId);

    if (hasFile) {
        var f = inputEl.files[0];
        var sizeStr = f.size >= 1048576
            ? (f.size / 1048576).toFixed(1) + ' MB'
            : Math.max(1, Math.round(f.size / 1024)) + ' KB';
        if (dispEl) {
            dispEl.classList.remove('hidden');
            dispEl.textContent = '✓ ' + f.name + ' (' + sizeStr + ')';
        }
        if (kind === 'artwork') hasArtworkFile = (f.size <= 5 * 1024 * 1024);
        if (kind === 'approval') hasApprovalFile = (f.size <= 5 * 1024 * 1024);
    } else {
        if (dispEl) dispEl.classList.add('hidden');
        if (kind === 'artwork') hasArtworkFile = false;
        if (kind === 'approval') hasApprovalFile = false;
    }
    updateBannerChecklist();
}

function setChecklistState(num, passed) {
    var icon = document.querySelector('[data-chk-icon="' + num + '"]');
    var text = document.querySelector('[data-chk-text="' + num + '"]');
    if (!icon || !text) return;
    if (passed) {
        icon.className = 'w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 bg-emerald-100 text-emerald-700';
        text.className = 'font-bold text-[#1F0B3D]';
    } else {
        icon.className = 'w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 bg-gray-100 text-gray-400';
        text.className = 'font-semibold text-[#6B7280]';
    }
}

function updateBannerChecklist() {
    var titleEl = document.getElementById('title');
    var locEl   = document.getElementById('placement_location');
    var startEl = document.getElementById('start_date');
    var endEl   = document.getElementById('end_date');
    var counter = document.getElementById('titleCharCounter');

    var titleLen = titleEl ? titleEl.value.trim().length : 0;
    if (counter) {
        counter.textContent = titleLen > 0 ? (titleLen + '/80 · Max 80 chars') : 'Max 80 chars';
    }

    var chk1 = titleLen > 0 && titleLen <= 80;
    var chk2 = locEl && locEl.value.trim().length > 0;
    var chk3 = startEl && endEl && startEl.value && endEl.value && (endEl.value >= startEl.value);

    setChecklistState(1, chk1);
    setChecklistState(2, chk2);
    setChecklistState(3, chk3);
    setChecklistState(4, hasArtworkFile);
    setChecklistState(5, hasApprovalFile);
}

document.addEventListener('DOMContentLoaded', function() {
    var typeSel = document.getElementById('banner_type');
    if (typeSel) {
        onBannerTypeChange(typeSel.value);
    }
});
</script>
@endsection
