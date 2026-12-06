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

    @if($errors->has('general'))
        <x-inline-error :message="$errors->first('general')" :box="true" class="mb-5" />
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

                    {{-- Required Documents (per-row Upload / View file (size) / Replace / Remove) --}}
                    @php
                        $bannerAcceptList = '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png';
                        $bannerRowErrors = [
                            'artwork' => $errors->first('artwork_doc'),
                            'approval_letter' => $errors->first('approval_letter_doc'),
                        ];
                    @endphp
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div>
                                <label class="block text-xs font-bold text-[#1F0B3D]">
                                    Required Documents <span class="text-[#FF6B1A]">*</span>
                                </label>
                                <p class="text-[11px] text-[#6B7280] mt-0.5">PDF, Word, Excel, JPG, or PNG · Max 5 MB per file.</p>
                            </div>
                            <span id="bannerDocCounterChip" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-[#F3EEFF] text-[#5B2BD6]">
                                0 of 2 attached.
                            </span>
                        </div>

                        <input autocomplete="off" type="file" id="artwork_doc" name="artwork_doc" accept="{{ $bannerAcceptList }}" class="hidden" onchange="onBannerDocSelected('artwork', this)">
                        <input autocomplete="off" type="file" id="approval_letter_doc" name="approval_letter_doc" accept="{{ $bannerAcceptList }}" class="hidden" onchange="onBannerDocSelected('approval_letter', this)">

                        <div class="rounded-xl border border-[#E6E8F0] bg-white overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                            <th class="py-3 px-4">Document</th>
                                            <th class="py-3 px-3">Required</th>
                                            <th class="py-3 px-3">Status</th>
                                            <th class="py-3 px-4 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#F1F2F6] text-sm">
                                        {{-- 1. Artwork File --}}
                                        <tr data-banner-doc-row="artwork" data-document-type="BANNER_ARTWORK">
                                            <td class="py-3.5 px-4">
                                                <div class="font-bold text-[#1F0B3D]">Artwork File</div>
                                                <div class="text-xs text-[#6B7280] mt-0.5">High-resolution banner graphic</div>
                                                <div id="banner_doc_err_artwork" class="{{ !empty($bannerRowErrors['artwork']) ? 'block' : 'hidden' }} mt-1.5">
                                                    <x-inline-error :message="$bannerRowErrors['artwork'] ?: ''" />
                                                </div>
                                            </td>
                                            <td class="py-3.5 px-3">
                                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">Yes</span>
                                            </td>
                                            <td class="py-3.5 px-3" id="banner_doc_status_artwork">
                                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                            </td>
                                            <td class="py-3.5 px-4 text-right" id="banner_doc_action_artwork">
                                                <button type="button" onclick="triggerBannerDocUpload('artwork')"
                                                        class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                                    Upload
                                                </button>
                                            </td>
                                        </tr>

                                        {{-- 2. Faculty Approval Letter --}}
                                        <tr data-banner-doc-row="approval_letter" data-document-type="BANNER_APPROVAL_LETTER">
                                            <td class="py-3.5 px-4">
                                                <div class="font-bold text-[#1F0B3D]">Faculty Approval Letter</div>
                                                <div class="text-xs text-[#6B7280] mt-0.5">Official approval letter signed by Dean/Head</div>
                                                <div id="banner_doc_err_approval_letter" class="{{ !empty($bannerRowErrors['approval_letter']) ? 'block' : 'hidden' }} mt-1.5">
                                                    <x-inline-error :message="$bannerRowErrors['approval_letter'] ?: ''" />
                                                </div>
                                            </td>
                                            <td class="py-3.5 px-3">
                                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">Yes</span>
                                            </td>
                                            <td class="py-3.5 px-3" id="banner_doc_status_approval_letter">
                                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>
                                            </td>
                                            <td class="py-3.5 px-4 text-right" id="banner_doc_action_approval_letter">
                                                <button type="button" onclick="triggerBannerDocUpload('approval_letter')"
                                                        class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">
                                                    Upload
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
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
var initialBannerDraftDocs = @json($draftDocs ?? []);
var bannerDraftUploadUrl = @json(route('banners.draft-documents.store'));
var bannerDraftRowBaseUrl = @json(url('/banners/draft-documents'));
var bannerCsrfToken = @json(csrf_token());

var bannerErrMessages = {
    wrongType: @json(__('errors_myspace.documents.wrong_file_type')),
    tooLarge: @json(__('errors_myspace.documents.file_too_large')),
    artworkRequired: @json(__('errors_myspace.documents.artwork_required')),
    approvalRequired: @json(__('errors_myspace.documents.approval_letter_required')),
};

var uploadedBannerDocs = {
    artwork: null,
    approval_letter: null
};

function escapeBannerAttr(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function setBannerRowError(key, text) {
    var wrap = document.getElementById('banner_doc_err_' + key);
    if (!wrap) return;
    var span = wrap.querySelector('[data-inline-error-text]');
    if (text && String(text).trim() !== '') {
        if (span) span.textContent = text;
        wrap.classList.remove('hidden');
        wrap.classList.add('block');
    } else {
        if (span) span.textContent = '';
        wrap.classList.add('hidden');
        wrap.classList.remove('block');
    }
}

function getBannerInputId(key) {
    return key === 'artwork' ? 'artwork_doc' : 'approval_letter_doc';
}

function triggerBannerDocUpload(key) {
    var input = document.getElementById(getBannerInputId(key));
    if (input) {
        input.value = '';
        input.click();
    }
}

function formatBannerBytes(bytes) {
    if (bytes >= 1048576) {
        return (bytes / 1048576).toFixed(1) + ' MB';
    }
    return Math.max(1, Math.round(bytes / 1024)) + ' KB';
}

function markBannerDocAttached(key, docInfo) {
    uploadedBannerDocs[key] = docInfo;
    var sizeKb = docInfo.size_kb || docInfo.size || 'Attached';
    var fileName = docInfo.name || key;
    var viewUrl = docInfo.view_url || (bannerDraftRowBaseUrl + '/' + encodeURIComponent(key));

    var statusCell = document.getElementById('banner_doc_status_' + key);
    var actionCell = document.getElementById('banner_doc_action_' + key);
    if (statusCell) {
        statusCell.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Attached</span>';
    }
    if (actionCell) {
        actionCell.innerHTML =
            '<div class="inline-flex flex-wrap items-center justify-end gap-2">' +
                '<a href="' + escapeBannerAttr(viewUrl) + '" target="_blank" class="text-xs font-bold text-[#5B2BD6] hover:underline whitespace-nowrap" title="' + escapeBannerAttr(fileName) + '">View file (' + escapeBannerAttr(sizeKb) + ')</a>' +
                '<button type="button" onclick="triggerBannerDocUpload(\'' + key + '\')" class="px-2.5 py-1 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">Replace</button>' +
                '<button type="button" onclick="removeBannerDocRow(\'' + key + '\')" class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700 cursor-pointer">Remove</button>' +
            '</div>';
    }

    setBannerRowError(key, '');
    updateBannerChecklist();
}

function markBannerDocMissing(key) {
    uploadedBannerDocs[key] = null;
    var input = document.getElementById(getBannerInputId(key));
    if (input) input.value = '';

    var statusCell = document.getElementById('banner_doc_status_' + key);
    var actionCell = document.getElementById('banner_doc_action_' + key);
    if (statusCell) {
        statusCell.innerHTML = '<span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Missing</span>';
    }
    if (actionCell) {
        actionCell.innerHTML =
            '<button type="button" onclick="triggerBannerDocUpload(\'' + key + '\')" class="px-3.5 py-1.5 rounded-lg border border-[#E6E8F0] bg-white hover:border-[#5B2BD6] text-xs font-bold text-[#1F0B3D] cursor-pointer">Upload</button>';
    }
    updateBannerChecklist();
}

function removeBannerDocRow(key) {
    var deleteUrl = bannerDraftRowBaseUrl + '/' + encodeURIComponent(key);
    var reqMsg = key === 'artwork' ? bannerErrMessages.artworkRequired : bannerErrMessages.approvalRequired;

    if (typeof window.fetch === 'function') {
        fetch(deleteUrl, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': bannerCsrfToken,
                'Accept': 'application/json'
            }
        }).then(function(res) {
            if (!res.ok) {
                return res.json().then(function(errData) {
                    var msg = (errData && errData.message) ? errData.message : 'Unable to remove document.';
                    setBannerRowError(key, msg);
                });
            }
            markBannerDocMissing(key);
            setBannerRowError(key, reqMsg);
        }).catch(function() {});
    } else {
        markBannerDocMissing(key);
        setBannerRowError(key, reqMsg);
    }
}

function onBannerDocSelected(key, inputEl) {
    if (!inputEl.files || inputEl.files.length === 0) return;
    var allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    var maxBytes = 5242880; // 5 MB

    var f = inputEl.files[0];
    var parts = f.name.split('.');
    var ext = parts.length > 1 ? (parts.pop() || '').toLowerCase() : '';

    if (allowedExts.indexOf(ext) === -1) {
        setBannerRowError(key, bannerErrMessages.wrongType);
        inputEl.value = '';
        return;
    }
    if (f.size > maxBytes) {
        setBannerRowError(key, bannerErrMessages.tooLarge);
        inputEl.value = '';
        return;
    }

    setBannerRowError(key, '');

    if (typeof window.fetch === 'function' && bannerDraftUploadUrl) {
        var fd = new FormData();
        fd.append('doc_key', key);
        fd.append('file', f);

        var actionCell = document.getElementById('banner_doc_action_' + key);
        var prevHtml = actionCell ? actionCell.innerHTML : '';
        if (actionCell) {
            actionCell.innerHTML = '<span class="text-xs font-bold text-[#6B7280]">Uploading…</span>';
        }

        fetch(bannerDraftUploadUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': bannerCsrfToken,
                'Accept': 'application/json'
            },
            body: fd
        }).then(function(res) {
            return res.json().then(function(payload) {
                return { ok: res.ok, payload: payload };
            });
        }).then(function(result) {
            if (!result.ok) {
                if (actionCell) actionCell.innerHTML = prevHtml;
                inputEl.value = '';
                var msg = bannerErrMessages.wrongType;
                if (result.payload && result.payload.errors && result.payload.errors.file && result.payload.errors.file[0]) {
                    msg = result.payload.errors.file[0];
                } else if (result.payload && result.payload.message) {
                    msg = result.payload.message;
                }
                setBannerRowError(key, msg);
                return;
            }
            inputEl.value = '';
            markBannerDocAttached(key, result.payload.doc);
        }).catch(function() {
            if (actionCell) actionCell.innerHTML = prevHtml;
        });
    } else {
        markBannerDocAttached(key, {
            name: f.name,
            size_kb: formatBannerBytes(f.size),
            view_url: bannerDraftRowBaseUrl + '/' + encodeURIComponent(key)
        });
    }
}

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

    var hasArtwork = !!uploadedBannerDocs.artwork;
    var hasApproval = !!uploadedBannerDocs.approval_letter;
    var attachedCount = (hasArtwork ? 1 : 0) + (hasApproval ? 1 : 0);
    var docChip = document.getElementById('bannerDocCounterChip');
    if (docChip) {
        docChip.textContent = attachedCount + ' of 2 attached.';
    }

    var chk1 = titleLen > 0 && titleLen <= 80;
    var chk2 = locEl && locEl.value.trim().length > 0;
    var chk3 = startEl && endEl && startEl.value && endEl.value && (endEl.value >= startEl.value);

    setChecklistState(1, chk1);
    setChecklistState(2, chk2);
    setChecklistState(3, chk3);
    setChecklistState(4, hasArtwork);
    setChecklistState(5, hasApproval);
}

document.addEventListener('DOMContentLoaded', function() {
    if (initialBannerDraftDocs && typeof initialBannerDraftDocs === 'object') {
        ['artwork', 'approval_letter'].forEach(function(k) {
            if (initialBannerDraftDocs[k]) {
                markBannerDocAttached(k, initialBannerDraftDocs[k]);
            }
        });
    }

    var typeSel = document.getElementById('banner_type');
    if (typeSel) {
        onBannerTypeChange(typeSel.value);
    }

    var formEl = document.getElementById('newBannerForm');
    if (formEl) {
        formEl.addEventListener('submit', function(e) {
            var artInput = document.getElementById('artwork_doc');
            var appInput = document.getElementById('approval_letter_doc');
            var hasArt = !!uploadedBannerDocs.artwork || (artInput && artInput.files && artInput.files.length > 0);
            var hasApp = !!uploadedBannerDocs.approval_letter || (appInput && appInput.files && appInput.files.length > 0);

            if (!hasArt || !hasApp) {
                e.preventDefault();
                if (!hasArt) {
                    setBannerRowError('artwork', bannerErrMessages.artworkRequired);
                }
                if (!hasApp) {
                    setBannerRowError('approval_letter', bannerErrMessages.approvalRequired);
                }
                var firstErr = document.getElementById(!hasArt ? 'banner_doc_err_artwork' : 'banner_doc_err_approval_letter');
                if (firstErr && firstErr.scrollIntoView) {
                    firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    }
});
</script>
@endsection
