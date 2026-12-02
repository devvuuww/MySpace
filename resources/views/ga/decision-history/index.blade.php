@extends('layouts.app')

@section('title', 'Decision History')
@section('topbar-title', 'Decision History')

@php
    $q = $q ?? '';
    $clearSearchParams = array_filter([
        'type' => ($typeFilter ?? 'all') !== 'all' ? $typeFilter : null,
        'status' => ($statusFilter ?? 'all') !== 'all' ? $statusFilter : null,
        'from' => ($fromFilter ?? '') !== '' ? $fromFilter : null,
        'to' => ($toFilter ?? '') !== '' ? $toFilter : null,
        'by' => ($byFilter ?? '') !== '' ? $byFilter : null,
    ], fn ($v) => $v !== null && $v !== '');
    $clearSearchUrl = route('ga.decision-history.index', $clearSearchParams);
@endphp

@section('content')
<div style="max-width: 1200px; margin: 0 auto; min-width: 0; width: 100%;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Decision History</h1>
        <p style="color: #64748b; font-size: 14px;">Audit trail of every status change made by GA Staff and the system.</p>
    </div>

    <!-- Filter & Search Card -->
    <div class="card" style="padding: 16px 20px; margin-bottom: 14px;">
        <form autocomplete="off" method="GET" action="{{ route('ga.decision-history.index') }}" id="gaDecisionHistoryFilterForm">
            <!-- Top Search Row -->
            <div class="flex flex-col sm:flex-row items-center gap-3" style="margin-bottom: 14px;">
                <div class="relative flex-1 min-w-0 w-full">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400 w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input autocomplete="off"
                           type="text"
                           id="gaDecisionHistorySearchInput"
                           name="q"
                           value="{{ $q }}"
                           maxlength="100"
                           placeholder="Search reference, event, room, banner, user, or reason…"
                           class="w-full h-11 pl-10 pr-10 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D] focus:border-[#5B2BD6] focus:ring-2 focus:ring-[#5B2BD6]/20 focus:outline-none">
                    @if($q !== '')
                        <a href="{{ $clearSearchUrl }}"
                           title="Clear search"
                           aria-label="Clear search"
                           class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-gray-100 font-bold text-base leading-none no-underline">
                            ×
                        </a>
                    @endif
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="padding: 8px 16px; height: 44px; flex-shrink: 0;">Search</button>
            </div>

            <!-- Filter Fields Row -->
            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
                <div style="flex: 1; min-width: 130px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Type</label>
                    <select autocomplete="off" name="type" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                        <option value="all" {{ $typeFilter === 'all' ? 'selected' : '' }}>All</option>
                        <option value="ROOM" {{ $typeFilter === 'ROOM' ? 'selected' : '' }}>Room</option>
                        <option value="BANNER" {{ $typeFilter === 'BANNER' ? 'selected' : '' }}>Banner</option>
                    </select>
                </div>

                <div style="flex: 1; min-width: 140px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Status</label>
                    <select autocomplete="off" name="status" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All</option>
                        <option value="PENDING" {{ $statusFilter === 'PENDING' ? 'selected' : '' }}>Pending</option>
                        <option value="APPROVED" {{ $statusFilter === 'APPROVED' ? 'selected' : '' }}>Approved</option>
                        <option value="REJECTED" {{ $statusFilter === 'REJECTED' ? 'selected' : '' }}>Rejected</option>
                        <option value="CANCELLED" {{ $statusFilter === 'CANCELLED' ? 'selected' : '' }}>Cancelled</option>
                        <option value="RELEASED" {{ $statusFilter === 'RELEASED' ? 'selected' : '' }}>Released</option>
                    </select>
                </div>

                <div style="flex: 1; min-width: 140px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">From</label>
                    <input autocomplete="off" type="date" name="from" value="{{ $fromFilter }}" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>

                <div style="flex: 1; min-width: 140px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">To</label>
                    <input autocomplete="off" type="date" name="to" value="{{ $toFilter }}" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                </div>

                <div style="flex: 1; min-width: 160px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">By</label>
                    <select autocomplete="off" name="by" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                        <option value="">All</option>
                        @foreach($gaUsers as $gaUser)
                            <option value="{{ $gaUser->id }}" {{ (string) $byFilter === (string) $gaUser->id ? 'selected' : '' }}>{{ $gaUser->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-primary btn-sm" style="padding: 8px 16px;">Filter</button>
                    <a href="{{ route('ga.decision-history.index') }}" class="btn btn-secondary btn-sm" style="padding: 8px 12px;">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Result count subtitle -->
    <p style="color: #64748b; font-size: 14px; margin-bottom: 12px;">
        @if(!empty($hasActiveSearchOrFilter))
            Showing {{ $filteredCount ?? $histories->total() }} of {{ $totalCount ?? $histories->total() }} decisions
        @else
            {{ $totalCount ?? $histories->total() }} decisions
        @endif
    </p>

    <!-- Decision History Table -->
    <div class="card" style="overflow-x: auto; max-width: 100%;">
        @if($histories->isEmpty())
            <div style="padding: 40px; text-align: center; color: #94a3b8;">
                @if($q !== '')
                    <div style="color: #475569; font-weight: 600; margin-bottom: 8px;">No decisions match "{{ $q }}".</div>
                    <a href="{{ $clearSearchUrl }}" style="color: #5B2BD6; font-size: 13px; font-weight: 700; text-decoration: underline;">Clear search</a>
                @else
                    No decisions recorded for this filter.
                @endif
            </div>
        @else
            <table class="table" style="min-width: 960px;">
                <thead>
                    <tr>
                        <th>Time (WIB)</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Event / Title</th>
                        <th>Room / Location</th>
                        <th>Change</th>
                        <th>By</th>
                        <th>Reason</th>
                        <th class="whitespace-nowrap" style="text-align: right; min-width: 120px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($histories as $h)
                        @php
                            $isRoom = strtoupper((string) $h->request_type) === 'ROOM_BOOKING';
                            $typeLabel = $isRoom ? 'Room' : 'Banner';
                            $eventOrTitle = $isRoom ? ($h->booking_event_name ?? '—') : ($h->banner_title ?? '—');
                            $roomOrLocation = $isRoom ? ($h->room_name ?? '—') : ($h->banner_location_name ?? '—');
                            $changedAtWib = $h->changed_at
                                ? \Carbon\Carbon::parse($h->changed_at)->timezone('Asia/Jakarta')->format('d M Y, H:i')
                                : '—';
                            $fromRaw = trim((string) ($h->from_status ?? ''));
                            $toRaw = strtoupper(trim((string) ($h->to_status ?? 'PENDING')));
                            $actorLabel = $h->changed_by ? ($h->actor_name ?: 'System') : 'System';
                            $reasonText = trim((string) ($h->reason ?? ''));
                            $detailUrl = route('ga.decision-history.show', $h->request_id);

                            $badgeStyle = function (string $st): string {
                                return match (strtoupper($st)) {
                                    'APPROVED' => 'background: #E0F2FE; color: #0369A1;',
                                    'PENDING' => 'background: #FEF3C7; color: #B45309;',
                                    'REJECTED' => 'background: #FEE2E2; color: #B91C1C;',
                                    'CANCELLED' => 'background: #F3F4F6; color: #4B5563;',
                                    'RELEASED' => 'background: #F3E8FF; color: #6D28D9;',
                                    default => 'background: #E2E8F0; color: #334155;',
                                };
                            };
                            $badgeLabel = function (string $st): string {
                                if ($st === '') {
                                    return 'Submitted';
                                }
                                return ucfirst(strtolower($st));
                            };
                        @endphp
                        <tr>
                            <td style="white-space: nowrap; font-size: 12.5px; color: #334155;">
                                {{ $changedAtWib }}
                            </td>
                            <td style="white-space: nowrap;">
                                <a href="{{ $detailUrl }}" style="font-family: monospace; font-size: 12.5px; font-weight: 700; color: #5B2BD6; text-decoration: none;" class="hover:underline">{{ $h->reference_no }}</a>
                            </td>
                            <td style="white-space: nowrap;">
                                <span class="badge" style="{{ $isRoom ? 'background: #EDE9FE; color: #5B21B6;' : 'background: #FFF3EC; color: #C2410C;' }}">
                                    {{ $typeLabel }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ $detailUrl }}" style="color: #1e293b; text-decoration: none;" class="hover:underline">
                                    <strong style="color: #1e293b;">{{ $eventOrTitle }}</strong>
                                </a>
                            </td>
                            <td style="color: #475569;">
                                {{ $roomOrLocation }}
                            </td>
                            <td style="white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <span class="badge" style="{{ $badgeStyle($fromRaw) }}">{{ $badgeLabel($fromRaw) }}</span>
                                    <span style="color: #64748b; font-weight: 700;" aria-hidden="true">→</span>
                                    <span class="badge" style="{{ $badgeStyle($toRaw) }}">{{ $badgeLabel($toRaw) }}</span>
                                </div>
                            </td>
                            <td style="white-space: nowrap; font-weight: 600; color: #1e293b;">
                                {{ $actorLabel }}
                            </td>
                            <td style="max-width: 260px; color: #475569; font-size: 13px;">
                                @if($reasonText === '')
                                    <span style="color: #94a3b8;">—</span>
                                @elseif(mb_strlen($reasonText) > 80)
                                    <span id="reason-short-{{ $h->id }}">{{ mb_substr($reasonText, 0, 80) }}…</span>
                                    <span id="reason-full-{{ $h->id }}" style="display: none;">{{ $reasonText }}</span>
                                    <button type="button"
                                            onclick="var s=document.getElementById('reason-short-{{ $h->id }}'),f=document.getElementById('reason-full-{{ $h->id }}');if(f.style.display==='none'){f.style.display='inline';s.style.display='none';this.textContent='less';}else{f.style.display='none';s.style.display='inline';this.textContent='more';}"
                                            style="background: none; border: none; padding: 0; margin-left: 4px; color: #5B2BD6; font-size: 12px; font-weight: 700; cursor: pointer;">more</button>
                                @else
                                    {{ $reasonText }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 120px;">
                                <a href="{{ $detailUrl }}" class="btn btn-secondary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 96px; justify-content: center;">
                                    View details
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($histories->hasPages())
                <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                    {{ $histories->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
