@extends('layouts.app')

@section('title') Penalties & Policy Violations @endsection
@section('topbar-title') Penalties & Policy Violations @endsection

@section('content')
<div class="max-w-[1100px] mx-auto">
    @if($selectedUser)
        <div>
            <x-back-link :href="route('ga.penalties.index')" label="Back to Penalties" />
        </div>
    @endif

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl sm:text-[26px] font-extrabold text-[#1F0B3D] tracking-tight">Penalties & Policy Violations</h1>
        <p class="text-sm text-[#6B7280] mt-1">Review classroom no-shows, D-Day cancellation violations, and active blacklists across campus.</p>
    </div>

    {{-- Search & Filter Bar (GET only — Read-Only page) --}}
    <div class="card p-4 sm:p-5 mb-6">
        <form autocomplete="off" method="GET" action="{{ route('ga.penalties.index') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <input autocomplete="off" type="text"
                   name="search"
                   value="{{ $search }}"
                   placeholder="Search requester by name, email, or NPM/NIK..."
                   class="flex-1 h-10 px-3.5 rounded-lg border border-[#CBD5E1] text-sm text-[#1F0B3D]">
            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-primary btn-sm h-10 px-5">Search</button>
                @if($search || $selectedUserId)
                    <a href="{{ route('ga.penalties.index') }}" class="btn btn-secondary btn-sm h-10 px-4">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Requester Audit Card --}}
    @if($selectedUser)
        <div class="card p-6 mb-6 border-l-4 border-l-[#5B2BD6]">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-extrabold text-[#1F0B3D]">
                        Requester Audit: {{ $selectedUser->name }} ({{ $selectedUser->email }})
                    </h2>
                    <p class="text-xs sm:text-sm text-[#6B7280] mt-1">
                        NPM/NIK: {{ $selectedUser->npm_nik ?? '—' }} &bull; Unit: {{ $selectedUser->faculty_unit ?? '—' }} &bull; Phone: {{ $selectedUser->phone ?? '—' }}
                    </p>
                </div>

                <div class="sm:text-right">
                    @if($userStanding === 'Blacklisted' && $userBlacklist)
                        @php
                            $gaUserBlDays = ((int) $userBlacklist->start_date->copy()->startOfDay()->diffInDays($userBlacklist->end_date->copy()->startOfDay())) + 1;
                        @endphp
                        <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-200">
                            Blacklisted until {{ $userBlacklist->end_date->format('d M Y') }}
                        </div>
                        <div class="text-xs font-semibold text-red-800 mt-1">
                            {{ $gaUserBlDays }} {{ \Illuminate\Support\Str::plural('day', $gaUserBlDays) }}, from {{ $userBlacklist->start_date->format('d M Y') }} to {{ $userBlacklist->end_date->format('d M Y') }}
                        </div>
                        @if($userBlacklistReason)
                            <div class="text-xs text-red-700 font-medium mt-1">
                                {{ $userBlacklistReason }}
                            </div>
                        @endif
                    @elseif($userStanding === 'Warning')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            Warning
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Good standing
                        </span>
                    @endif
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-[#F1F5F9]">
                <strong class="text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Violation History ({{ $userViolations->count() }})
                </strong>
                @if($userViolations->isEmpty())
                    <p class="text-xs text-[#6B7280] mt-2">No violations have been recorded yet.</p>
                @else
                    <ul class="mt-2 space-y-1.5 text-sm text-[#334155] list-disc pl-5">
                        @foreach($userViolations as $uv)
                            <li>
                                <strong>{{ \App\Support\ViolationLabel::for($uv->violation_type) }}</strong>
                                on {{ $uv->occurred_at?->format('d M Y, H:i') }} WIB
                                &bull; Outcome:
                                <span class="badge" style="{{ $uv->outcome === 'BLACKLIST' ? 'background: #FEE2E2; color: #991B1B;' : 'background: #FEF3C7; color: #92400E;' }}">
                                    {{ ucfirst($uv->outcome) }}
                                </span>
                                @if($uv->booking)
                                    (Booking:
                                    <a href="{{ route('ga.bookings.review', $uv->booking) }}" class="font-mono font-bold text-[#5B2BD6] hover:underline">
                                        {{ $uv->booking->reference_no }}
                                    </a>)
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    {{-- Violations Table Card --}}
    <div class="card overflow-hidden">
        @if($noMatchingRequester)
            <div class="py-12 px-6 text-center text-sm font-medium text-[#6B7280]">
                No requester matches this search.
            </div>
        @elseif($violations->isEmpty())
            <div class="py-12 px-6 text-center text-sm font-medium text-[#6B7280]">
                No violations have been recorded yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Requester</th>
                            <th>Violation Type</th>
                            <th>Date & Time</th>
                            <th>Related Booking</th>
                            <th>Outcome</th>
                            <th>BLACKLIST</th>
                            <th class="whitespace-nowrap" style="text-align: right; min-width: 140px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($violations as $v)
                            @php
                                $reqStanding = $requesterStandings[$v->user_id] ?? null;
                                $activeBl = $reqStanding['active_blacklist'] ?? $v->user?->blacklists?->first();
                            @endphp
                            <tr>
                                <td>
                                    <strong class="text-[#1F0B3D]">{{ $v->user->name }}</strong><br>
                                    <span class="text-xs text-[#6B7280]">{{ $v->user->email }}</span>
                                </td>
                                <td>
                                    <strong class="text-[#1F0B3D]">{{ \App\Support\ViolationLabel::for($v->violation_type) }}</strong>
                                </td>
                                <td>
                                    <div class="font-semibold text-[#1F0B3D]">{{ $v->occurred_at?->format('d M Y') }}</div>
                                    <div class="text-xs text-[#6B7280]">{{ $v->occurred_at?->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    @if($v->booking)
                                        <a href="{{ route('ga.bookings.review', $v->booking) }}" class="font-mono text-[#5B2BD6] font-bold hover:underline">
                                            {{ $v->booking->reference_no }}
                                        </a><br>
                                        <span class="text-xs text-[#6B7280]">{{ $v->booking->room->name ?? '—' }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($v->outcome === 'BLACKLIST')
                                        <span class="badge" style="background: #FEE2E2; color: #991B1B;">Blacklist</span>
                                    @else
                                        <span class="badge" style="background: #FEF3C7; color: #92400E;">Warning</span>
                                    @endif
                                </td>
                                <td>
                                    @if($activeBl)
                                        @php
                                            $rowBlDays = ((int) $activeBl->start_date->copy()->startOfDay()->diffInDays($activeBl->end_date->copy()->startOfDay())) + 1;
                                        @endphp
                                        <div class="text-xs font-bold text-red-700">
                                            Active until {{ $activeBl->end_date->format('d M Y') }}
                                        </div>
                                        <div class="text-[11px] text-[#6B7280] mt-0.5">
                                            {{ $rowBlDays }} {{ \Illuminate\Support\Str::plural('day', $rowBlDays) }}, from {{ $activeBl->start_date->format('d M Y') }} to {{ $activeBl->end_date->format('d M Y') }}
                                        </div>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 140px;">
                                    <a href="{{ route('ga.penalties.index', ['user_id' => $v->user_id]) }}" class="btn btn-secondary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 120px; justify-content: center;">
                                        View Requester
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($violations->hasPages())
                <div class="px-5 py-4 border-t border-[#E6E8F0]">
                    {{ $violations->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- Read-only Campus Booking Penalty Rules Card --}}
    <div class="card overflow-hidden mt-6">
        <div class="px-6 py-4 border-b border-[#E6E8F0]">
            <h2 class="text-base font-extrabold text-[#1F0B3D]">Campus Booking Penalty Rules</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#E6E8F0] bg-[#F9FAFC] text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">
                        <th class="py-3 px-6">Condition / Action</th>
                        <th class="py-3 px-6 text-right">Policy Outcome</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F1F2F6]">
                    <tr>
                        <td class="py-3 px-6 font-medium text-[#1F0B3D]">Cancel on H-1 or earlier</td>
                        <td class="py-3 px-6 text-right font-bold text-emerald-700 text-xs">No penalty</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-6 font-medium text-[#1F0B3D]">Cancel on D-Day</td>
                        <td class="py-3 px-6 text-right font-bold text-amber-700 text-xs">Violation</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-6 font-medium text-[#1F0B3D]">Confirmed no-show</td>
                        <td class="py-3 px-6 text-right font-bold text-amber-700 text-xs">Violation</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-6 font-medium text-[#1F0B3D]">First violation</td>
                        <td class="py-3 px-6 text-right font-bold text-amber-700 text-xs">Warning</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-6 font-medium text-[#1F0B3D]">Later violations</td>
                        <td class="py-3 px-6 text-right font-bold text-red-700 text-xs">Blacklist for one semester period</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
