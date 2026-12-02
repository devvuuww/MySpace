@extends('layouts.app')

@php
    $tabs = [
        'all'      => ['label' => 'All',      'count' => $counts['all'] ?? 0,      'url' => route('banners.index', ['status' => 'all'])],
        'PENDING'  => ['label' => 'Pending',  'count' => $counts['PENDING'] ?? 0,  'url' => route('banners.index', ['status' => 'PENDING'])],
        'APPROVED' => ['label' => 'Approved', 'count' => $counts['APPROVED'] ?? 0, 'url' => route('banners.index', ['status' => 'APPROVED'])],
        'REJECTED' => ['label' => 'Rejected', 'count' => $counts['REJECTED'] ?? 0, 'url' => route('banners.index', ['status' => 'REJECTED'])],
    ];
@endphp

@section('title', 'Banners')
@section('topbar-title', 'Banners')

@section('content')
    {{-- Page Header with Orange "+ New request" button --}}
    <x-page-header
        title="Banners"
        subtitle="Manage and track your campus promotional banner permits across UPH campus.">
        <a href="{{ route('banners.create') }}"
           class="h-11 px-5 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold inline-flex items-center gap-2 transition-colors shadow-xs">
            <span class="text-base leading-none">+</span>
            <span>New request</span>
        </a>
    </x-page-header>

    {{-- Tabs with right note "Dates listed in WIB (UTC+7)" --}}
    <x-tab-bar :tabs="$tabs" :active="$currentStatus" rightText="Dates listed in WIB (UTC+7)" />

    {{-- Banner Cards List --}}
    @if($banners->isEmpty())
        <x-card>
            <x-empty-state
                title="No banner requests found"
                :description="$currentStatus === 'all' ? 'You have not submitted any campus promotional banner applications yet.' : 'No ' . $currentStatus . ' banner permits found.'"
                actionLabel="+ New request"
                :actionUrl="route('banners.create')"
                icon="flag" />
        </x-card>
    @else
        <div class="space-y-4">
            @foreach($banners as $banner)
                @php
                    $typeName = $banner->bannerType?->name ?? $banner->banner_size;
                    $rawSize = $banner->getRawOriginal('banner_size');
                    $typePrefix = match($typeName) {
                        'Giant Banner' => 'GIANT',
                        'X Banner'     => 'X BANNER',
                        'Lamp Banner'  => 'LAMP',
                        default        => 'GATE 2',
                    };
                    $shortTitle = \Illuminate\Support\Str::limit($banner->title, 14, '');
                    $daysDuration = max(1, $banner->start_date->diffInDays($banner->end_date));
                @endphp
                <x-card :topBorder="true" padding="p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start sm:items-center gap-4 min-w-0">
                            {{-- Dark Purple Thumbnail Box --}}
                            <div class="w-24 h-16 rounded-xl bg-[#1F0B3D] text-white p-2 flex flex-col items-center justify-center text-center shrink-0 shadow-xs">
                                <span class="text-[9px] font-extrabold uppercase tracking-wider text-[#FF6B1A] leading-tight">
                                    {{ $typePrefix }}
                                </span>
                                <span class="text-[11px] font-bold text-white truncate max-w-full mt-0.5">
                                    / {{ $shortTitle }}
                                </span>
                            </div>

                            {{-- Title, Chips, Dates & Reference --}}
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-extrabold text-[#1F0B3D] truncate">{{ $banner->title }}</h2>
                                    <x-tag variant="purple">{{ $typeName }}</x-tag>
                                    @if($rawSize && $rawSize !== $typeName)
                                        <x-tag variant="gray">{{ $rawSize }}</x-tag>
                                    @endif
                                    <x-tag variant="gray" icon="pin">{{ $banner->bannerLocation?->name ?? $banner->placement_location }}</x-tag>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-[#6B7280] mt-1.5">
                                    <span class="font-medium text-[#1F0B3D]">
                                        {{ $banner->start_date->format('d M Y') }} – {{ $banner->end_date->format('d M Y') }} ({{ $daysDuration }} {{ Str::plural('day', $daysDuration) }})
                                    </span>
                                    <span>·</span>
                                    <span class="font-mono font-bold text-[#6B7280]">{{ $banner->reference_no }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Right: Status Pill & View Details Link --}}
                        <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#F1F2F6] whitespace-nowrap">
                            <x-status-pill :status="$banner->status" />
                            <a href="{{ route('banners.show', $banner) }}"
                               class="inline-flex items-center justify-end gap-1 text-xs font-extrabold text-[#5B2BD6] hover:text-[#4A20B8] whitespace-nowrap"
                               style="white-space: nowrap; min-width: 96px;">
                                <span>View details</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>

        @if($banners->hasPages())
            <div class="mt-5">
                {{ $banners->links() }}
            </div>
        @endif
    @endif
@endsection
