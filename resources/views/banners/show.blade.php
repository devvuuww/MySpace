@extends('layouts.app')

@php
    $isSentState = str_contains(session('success', ''), 'submitted successfully') || request()->boolean('sent');

    $typeName = $banner->bannerType?->name ?? $banner->banner_size;
    $locationName = $banner->bannerLocation?->name ?? $banner->placement_location;
    $physicalSizeLabel = $banner->getRawOriginal('banner_size') ?: $banner->banner_size;

    $artworkDoc = $banner->documents->first(fn ($d) => in_array($d->document_type, ['BANNER_ARTWORK', 'artwork'], true));
    $hasArtworkImage = $artworkDoc && str_starts_with(strtolower($artworkDoc->mime_type ?? ''), 'image/');

    // Build Permit Status History timeline items
    // Allowed statuses & actor labels: Approved (green dot), Rejected (red dot, red title), Under Review by GA Staff (purple dot), Request Submitted (light gray dot)
    $timelineItems = [];
    if ($banner->status === 'APPROVED') {
        $latestApproved = $banner->statusHistories->where('to_status', 'APPROVED')->sortByDesc('changed_at')->first();
        $timelineItems[] = [
            'color' => 'green',
            'time'  => (($latestApproved?->changed_at ?? $banner->decided_at ?? $banner->updated_at)->format('d M Y, H:i')) . ' WIB',
            'title' => 'Approved by GA Staff',
            'actor' => 'General Affairs (GA Staff)',
            'quote' => ($latestApproved?->reason && $latestApproved->reason !== 'Initial banner placement submission') ? $latestApproved->reason : null,
        ];
    } elseif ($banner->status === 'REJECTED') {
        $latestRejected = $banner->statusHistories->where('to_status', 'REJECTED')->sortByDesc('changed_at')->first();
        $timelineItems[] = [
            'color' => 'red',
            'time'  => (($latestRejected?->changed_at ?? $banner->decided_at ?? $banner->updated_at)->format('d M Y, H:i')) . ' WIB',
            'title' => 'Rejected by GA Staff',
            'actor' => 'General Affairs (GA Staff)',
        ];
    }

    // Under Review by GA Staff entry
    $timelineItems[] = [
        'color' => 'purple',
        'time'  => (($banner->submitted_at ?? $banner->created_at)->copy()->addMinutes(5)->format('d M Y, H:i')) . ' WIB',
        'title' => 'Under Review by GA Staff',
        'actor' => 'General Affairs (GA Staff)',
    ];

    // Submitted entry
    $timelineItems[] = [
        'color' => 'gray',
        'time'  => '',
        'title' => 'Request Submitted',
        'actor' => 'Submitted by ' . $banner->user->name . ' · ' . (($banner->submitted_at ?? $banner->created_at)->format('d M Y, H:i')) . ' WIB',
    ];
@endphp

@section('title', $isSentState ? 'Request sent' : $banner->title)
@section('topbar-title', $isSentState ? 'New banner' : 'Banner Detail')

@section('content')
@if($isSentState)
    {{-- ==============================================================
         14. SUCCESS STATE — Banner Sent
         ============================================================== --}}
    <div class="max-w-[540px] mx-auto py-4">
        <x-card padding="p-8 sm:p-10" class="text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto mb-4 flex items-center justify-center">
                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>

            <h1 class="text-2xl font-extrabold text-[#1F0B3D]">Request sent.</h1>
            <p class="text-sm text-[#6B7280] mt-2 leading-relaxed">
                Your campus banner placement permit request has been submitted to General Affairs (GA) for verification.
            </p>

            {{-- Summary Box: Reference, Status, Next Step, Location, Dates (WIB) --}}
            <div class="mt-6 mb-6 p-4 rounded-xl bg-[#F9FAFC] border border-[#E6E8F0] divide-y divide-[#E6E8F0] text-sm text-left">
                <div class="py-2.5 first:pt-0 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Reference</span>
                    <span class="font-mono font-extrabold text-[#1F0B3D]">{{ $banner->reference_no }}</span>
                </div>
                <div class="py-2.5 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Status</span>
                    <x-status-pill :status="$banner->status" size="sm" />
                </div>
                <div class="py-2.5 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Next Step</span>
                    <span class="font-bold text-[#1F0B3D]">Decision by email</span>
                </div>
                <div class="py-2.5 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Location</span>
                    <span class="font-bold text-[#1F0B3D] text-right">{{ $banner->placement_location }}</span>
                </div>
                <div class="py-2.5 last:pb-0 flex items-center justify-between gap-4">
                    <span class="text-[#6B7280] font-medium">Dates (WIB)</span>
                    <span class="font-bold text-[#1F0B3D] text-right">
                        {{ $banner->start_date->format('d M Y') }} – {{ $banner->end_date->format('d M Y') }}
                    </span>
                </div>
            </div>

            <a href="{{ route('banners.index') }}"
               class="w-full h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center justify-center transition-colors">
                My Banners
            </a>
        </x-card>
    </div>

@else
    {{-- ==============================================================
         13. BANNER DETAIL (/banners/{banner})
         ============================================================== --}}

    {{-- Header --}}
    <div class="mb-6">
        <x-back-link :href="route('banners.index')" label="Back to Banners" />

        <div class="font-mono text-xs font-bold text-[#6B7280] mb-1">{{ $banner->reference_no }}</div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight">{{ $banner->title }}</h1>
            <x-status-pill :status="$banner->status" />
        </div>
    </div>

    {{-- Rejected Variant: Red-tinted alert card with red left border --}}
    @if($banner->status === 'REJECTED')
        <div class="mb-6 p-5 rounded-[14px] bg-red-50 border border-red-200 border-l-4 border-l-red-600" role="alert">
            <h2 class="text-sm font-extrabold text-red-900">Reason for Rejection</h2>
            <p class="text-sm text-red-800 mt-1 leading-relaxed">
                {{ $banner->rejection_reason ?: 'Banner artwork or placement period did not meet campus display guidelines.' }}
            </p>
            <div class="text-xs text-red-600 font-medium mt-2">
                Emailed to you on {{ ($banner->decided_at ?? $banner->updated_at)->format('d M Y, H:i') }} WIB.
            </div>
        </div>
    @endif

    {{-- Wide Dark Purple Gradient Graphic Card --}}
    <div class="rounded-[14px] bg-gradient-to-r from-[#1F0B3D] via-[#2D1259] to-[#431B82] p-7 sm:p-9 text-white mb-6 shadow-sm relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <div class="text-[11px] font-extrabold uppercase tracking-widest text-[#FF6B1A] mb-2">
                    PHYSICAL BANNER GRAPHIC RENDERING
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">
                    {{ $banner->title }}
                </h2>
                <p class="text-xs sm:text-sm text-purple-200 font-medium mt-1.5">
                    {{ $locationName }} · {{ $typeName }} · {{ $physicalSizeLabel }}
                </p>
            </div>

            @if($hasArtworkImage)
                <div class="shrink-0 bg-white/10 p-2 rounded-xl border border-white/15">
                    <img src="{{ route('documents.download', $artworkDoc) }}"
                         alt="{{ $banner->title }} Artwork"
                         class="max-h-28 rounded-lg object-contain">
                </div>
            @endif
        </div>
    </div>

    {{-- Info Card (3 columns, 2 rows) with purple top border --}}
    <x-card :topBorder="true" padding="p-6" class="mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-sm">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Type</div>
                <div class="font-extrabold text-[#1F0B3D] mt-1">{{ $typeName }}</div>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Location</div>
                <div class="font-extrabold text-[#1F0B3D] mt-1">{{ $locationName }}</div>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Display Dates (WIB)</div>
                <div class="font-extrabold text-[#1F0B3D] mt-1">
                    {{ $banner->start_date->format('d M Y') }} – {{ $banner->end_date->format('d M Y') }}
                </div>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Size</div>
                <div class="font-extrabold text-[#1F0B3D] mt-1">{{ $physicalSizeLabel }}</div>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Reference Code</div>
                <div class="font-mono font-extrabold text-[#5B2BD6] mt-1">{{ $banner->reference_no }}</div>
            </div>
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Submission Timestamp</div>
                <div class="font-extrabold text-[#1F0B3D] mt-1">
                    {{ ($banner->submitted_at ?? $banner->created_at)->format('d M Y, H:i') }} WIB
                </div>
            </div>
        </div>
    </x-card>

    {{-- Bottom Row (Two Cards Side by Side): Attached Documents + Permit Status History --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        {{-- Attached Documents Card --}}
        <x-card padding="p-6">
            <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">Attached Documents</h2>
            @if($banner->documents->isEmpty())
                <p class="text-sm text-[#6B7280]">No documents attached.</p>
            @else
                <div class="space-y-3">
                    @foreach($banner->documents as $doc)
                        @php
                            $realTypeLabel = match($doc->document_type) {
                                'BANNER_ARTWORK', 'artwork'                 => 'Artwork file',
                                'BANNER_APPROVAL_LETTER', 'approval_letter' => 'Official Letter',
                                default                                     => ucwords(strtolower(str_replace('_', ' ', $doc->document_type))),
                            };
                            $sizeFormatted = $doc->size_bytes >= 1048576
                                ? round($doc->size_bytes / 1048576, 1) . ' MB'
                                : max(1, round($doc->size_bytes / 1024, 0)) . ' KB';
                        @endphp
                        <x-file-row
                            :name="$doc->original_name"
                            :meta="$realTypeLabel . ' · ' . $sizeFormatted"
                            :url="route('documents.download', $doc)" />
                    @endforeach
                </div>
            @endif
        </x-card>

        {{-- Permit Status History Card --}}
        <x-card padding="p-6">
            <h2 class="text-base font-extrabold text-[#1F0B3D] mb-4">Permit Status History</h2>
            <x-timeline :items="$timelineItems" />
        </x-card>
    </div>
@endif
@endsection
