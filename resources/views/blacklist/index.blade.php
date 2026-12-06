@extends('layouts.app')

@php
    $violationCount = $violations->count();
    $latestViolation = $violations->first();
    $latestReasonText = 'Repeated policy violations.';
    if ($latestViolation) {
        $vLabel = \App\Support\ViolationLabel::for($latestViolation->violation_type);
        $refNo = $latestViolation->booking?->reference_no;
        $latestReasonText = $vLabel . ($refNo ? " ({$refNo})." : '.');
    }
@endphp

@section('title', 'Blacklist')
@section('topbar-title', 'Blacklist')

@section('content')
    {{-- Page Header --}}
    <x-page-header
        title="Blacklist"
        subtitle="Booking eligibility, violation history, and penalty policy." />

    {{-- Top Standing Status Card --}}
    <x-card padding="p-6" class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                @if($status === 'blacklisted' && $activeBlacklist)
                    @php
                        $blPeriodDays = ((int) $activeBlacklist->start_date->copy()->startOfDay()->diffInDays($activeBlacklist->end_date->copy()->startOfDay())) + 1;
                    @endphp
                    <div class="w-12 h-12 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold text-red-800">
                            Blacklisted until {{ $activeBlacklist->end_date->format('d M Y') }}.
                        </h2>
                        <p class="text-xs font-bold text-red-700 mt-0.5">
                            {{ $blPeriodDays }} {{ \Illuminate\Support\Str::plural('day', $blPeriodDays) }}, from {{ $activeBlacklist->start_date->format('d M Y') }} to {{ $activeBlacklist->end_date->format('d M Y') }}
                        </p>
                        <p class="text-sm text-[#6B7280] mt-0.5">{{ $latestReasonText }}</p>
                    </div>
                @elseif($status === 'WARNING')
                    <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold text-amber-900">You have a warning.</h2>
                        <p class="text-sm text-[#6B7280] mt-0.5">{{ $latestReasonText }} Next violation triggers a blacklist for one semester period.</p>
                    </div>
                @else
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold text-[#1F0B3D]">You can book.</h2>
                        <p class="text-sm text-[#6B7280] mt-0.5">Your account is in good standing with zero disciplinary penalties.</p>
                    </div>
                @endif
            </div>

            <div class="sm:text-right pl-16 sm:pl-0 shrink-0">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#6B7280]">VIOLATIONS</div>
                <div class="text-2xl font-extrabold {{ $status === 'blacklisted' ? 'text-red-600' : ($status === 'WARNING' ? 'text-amber-600' : 'text-[#1F0B3D]') }}">
                    {{ $violationCount }}
                </div>
            </div>
        </div>
    </x-card>

    {{-- Two Cards Below: Incident Records + Campus Booking Penalty Rules --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Incident Records Card (7 cols) --}}
        <div class="lg:col-span-7">
            <x-card padding="p-0" class="overflow-hidden">
                <div class="px-6 py-4 border-b border-[#E6E8F0] flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-[#1F0B3D]">Incident Records</h2>
                        <p class="text-xs text-[#6B7280]">Current Semester</p>
                    </div>
                </div>

                @if($violations->isEmpty())
                    <x-empty-state
                        title="No violations."
                        description="Your record has zero logged infractions."
                        icon="check" />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                                    <th class="py-3 px-6">Type</th>
                                    <th class="py-3 px-4">Date</th>
                                    <th class="py-3 px-4">Booking reference</th>
                                    <th class="py-3 px-6 text-right">Outcome</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F1F2F6]">
                                @foreach($violations as $v)
                                    <tr>
                                        <td class="py-3.5 px-6 font-bold text-[#1F0B3D]">
                                            {{ \App\Support\ViolationLabel::for($v->violation_type) }}
                                        </td>
                                        <td class="py-3.5 px-4 text-[#6B7280]">
                                            {{ $v->occurred_at?->format('d M Y') }}
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($v->booking)
                                                <a href="{{ route('bookings.show', $v->booking) }}" class="font-mono font-bold text-[#5B2BD6] hover:underline">
                                                    {{ $v->booking->reference_no }}
                                                </a>
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-6 text-right">
                                            @if($v->outcome === 'BLACKLIST')
                                                <x-tag variant="red">Blacklist</x-tag>
                                            @else
                                                <x-tag variant="amber">Warning</x-tag>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Campus Booking Penalty Rules Card (5 cols) --}}
        <div class="lg:col-span-5">
            <x-card padding="p-0" class="overflow-hidden">
                <div class="px-6 py-4 border-b border-[#E6E8F0]">
                    <h2 class="text-base font-extrabold text-[#1F0B3D]">Campus Booking Penalty Rules</h2>
                </div>
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                            <th class="py-3 px-6">Condition / Action</th>
                            <th class="py-3 px-6 text-right">Policy Outcome</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F2F6]">
                        <tr>
                            <td class="py-3.5 px-6 font-medium text-[#1F0B3D]">Cancel on H-1 or earlier</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="inline-flex items-center gap-1.5 font-bold text-emerald-700 text-xs">
                                    <svg class="w-4 h-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                    <span>No penalty</span>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3.5 px-6 font-medium text-[#1F0B3D]">Cancel on D-Day</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="inline-flex items-center gap-1.5 font-bold text-amber-700 text-xs">
                                    <svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                    <span>Violation</span>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3.5 px-6 font-medium text-[#1F0B3D]">Confirmed no-show</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="inline-flex items-center gap-1.5 font-bold text-amber-700 text-xs">
                                    <svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                    <span>Violation</span>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3.5 px-6 font-medium text-[#1F0B3D]">First violation</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="font-bold text-amber-700 text-xs">Warning</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3.5 px-6 font-medium text-[#1F0B3D]">Later violations</td>
                            <td class="py-3.5 px-6 text-right">
                                <span class="inline-flex items-center gap-1.5 font-bold text-red-700 text-xs">
                                    <svg class="w-4 h-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                    <span>Blacklist for one semester period</span>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </x-card>
        </div>
    </div>
@endsection
