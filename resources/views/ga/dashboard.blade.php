@extends('layouts.app')

@section('title', 'GA Review Dashboard')

@section('content')
<div style="max-width: 1200px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">General Affairs Review Dashboard</h1>
        <p style="color: #64748b; font-size: 14px;">Process pending room reservations, review banner applications, and verify classroom occupancy.</p>
    </div>

    <!-- Top Metric Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div class="card" style="padding: 20px; border-left: 4px solid #6f1be2;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #64748b;">Total Pending Items</div>
            <div style="font-size: 32px; font-weight: 800; color: #1e293b; margin-top: 4px;">{{ $metrics['total_pending'] }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">Bookings & Banner Requests</div>
        </div>

        <div class="card" style="padding: 20px; border-left: 4px solid #ef4444;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #ef4444;">High Urgency Items</div>
            <div style="font-size: 32px; font-weight: 800; color: #991b1b; margin-top: 4px;">{{ $metrics['high'] }}</div>
            <div style="font-size: 12px; color: #b91c1c; margin-top: 4px;">Lead time <= 3 days (Auditorium <= 5 days)</div>
        </div>

        <div class="card" style="padding: 20px; border-left: 4px solid #f59e0b;">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #b45309;">Flagged Items</div>
            <div style="font-size: 32px; font-weight: 800; color: #92400e; margin-top: 4px;">{{ $metrics['flagged'] }}</div>
            <div style="font-size: 12px; color: #b45309; margin-top: 4px;">Classroom No-Shows awaiting verification</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card" style="padding: 16px 20px; margin-bottom: 24px;">
        <form autocomplete="off" method="GET" action="{{ route('ga.dashboard') }}" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
            <input autocomplete="off" type="hidden" name="tab" value="{{ $activeTab }}">

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Status</label>
                <select autocomplete="off" name="status" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="PENDING" {{ $statusFilter === 'PENDING' ? 'selected' : '' }}>Pending</option>
                    <option value="APPROVED" {{ $statusFilter === 'APPROVED' ? 'selected' : '' }}>Approved</option>
                    <option value="REJECTED" {{ $statusFilter === 'REJECTED' ? 'selected' : '' }}>Rejected</option>
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Statuses</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Date</label>
                <input autocomplete="off" type="date" name="date" value="{{ $dateFilter }}" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
            </div>

            <div style="flex: 1; min-width: 160px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Room Space</label>
                <select autocomplete="off" name="room_id" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="">All Rooms</option>
                    @foreach($rooms as $r)
                        <option value="{{ $r->id }}" {{ (string)$roomFilter === (string)$r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 1; min-width: 140px;">
                <label style="display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Category Type</label>
                <select autocomplete="off" name="type" style="width: 100%; padding: 7px 10px; font-size: 13px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    <option value="">All Categories</option>
                    @foreach($roomCategories ?? \App\Models\RoomCategory::orderBy('id')->get() as $cat)
                        <option value="{{ $cat->code }}" {{ strtoupper((string) $typeFilter) === $cat->code ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary btn-sm" style="padding: 8px 16px;">Filter</button>
                <a href="{{ route('ga.dashboard', ['tab' => $activeTab]) }}" class="btn btn-secondary btn-sm" style="padding: 8px 12px;">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabs Navigation -->
    <div class="tabs">
        <a href="{{ route('ga.dashboard', array_merge(request()->query(), ['tab' => 'bookings'])) }}" class="tab {{ $activeTab === 'bookings' ? 'active' : '' }}">
            Room Bookings ({{ $bookings->total() }})
        </a>
        <a href="{{ route('ga.dashboard', array_merge(request()->query(), ['tab' => 'banners'])) }}" class="tab {{ $activeTab === 'banners' ? 'active' : '' }}">
            Banner Requests ({{ $banners->total() }})
        </a>
    </div>

    @if($activeTab === 'bookings')
        <!-- Room Bookings Table -->
        <div class="card" style="overflow-x: auto;">
            @if($bookings->isEmpty())
                <div style="padding: 40px; text-align: center; color: #94a3b8;">
                    No room booking requests found matching current filters.
                </div>
            @else
                <table class="table" style="min-width: 800px;">
                    <thead>
                        <tr>
                            <th>Urgency</th>
                            <th>Event Name</th>
                            <th>Reference</th>
                            <th>Room Space</th>
                            <th>Event Date</th>
                            <th>Age</th>
                            <th>Flag</th>
                            <th class="whitespace-nowrap" style="text-align: right; min-width: 110px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $b)
                            <tr>
                                <td>
                                    @if(strtoupper($b->urgency) === 'HIGH')
                                        <span class="badge" style="background: #fee2e2; color: #991b1b;">High</span>
                                    @elseif(strtoupper($b->urgency) === 'MEDIUM')
                                        <span class="badge" style="background: #fef3c7; color: #92400e;">Medium</span>
                                    @else
                                        <span class="badge" style="background: #e2e8f0; color: #475569;">Low</span>
                                    @endif
                                </td>
                                <td>
                                    <strong style="color: #1e293b;">{{ $b->event_name }}</strong><br>
                                    <span style="font-size: 11px; color: #64748b;">By {{ $b->user->name }} ({{ ucfirst($b->requester_type) }})</span>
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-size: 12px; font-weight: 700;">{{ $b->reference_no }}</span>
                                </td>
                                <td>
                                    <strong>{{ $b->room->name }}</strong><br>
                                    <span style="font-size: 11px; color: #64748b;">{{ $b->room->building }} &bull; {{ $b->room->category?->name ?? 'Room' }}</span>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">{{ $b->event_date->format('d M Y') }}</div>
                                    <div style="font-size: 11px; color: #64748b;">{{ substr($b->start_time, 0, 5) }} - {{ substr($b->end_time, 0, 5) }} WIB</div>
                                </td>
                                <td>
                                    <span style="font-size: 12px; color: #475569;">{{ $b->age_days }}d ago</span>
                                </td>
                                <td>
                                    @if($b->is_flagged)
                                        <span title="{{ $b->flag_reason }}" style="cursor: help; color: #ef4444; font-size: 16px;">🚩</span>
                                    @else
                                        <span style="color: #cbd5e1;">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 110px;">
                                    @if(strtoupper((string) $b->status) === 'APPROVED')
                                        <a href="{{ route('ga.bookings.review', $b) }}" class="btn btn-secondary btn-sm whitespace-nowrap" style="background: transparent; color: #5B2BD6; border: 1px solid #5B2BD6; white-space: nowrap; min-width: 84px; justify-content: center;">
                                            View
                                        </a>
                                    @else
                                        <a href="{{ route('ga.bookings.review', $b) }}" class="btn btn-primary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 84px; justify-content: center;">
                                            Review
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>
    @else
        <!-- Banner Requests Table -->
        <div class="card" style="overflow-x: auto;">
            @if($banners->isEmpty())
                <div style="padding: 40px; text-align: center; color: #94a3b8;">
                    No banner placement requests found matching current filters.
                </div>
            @else
                <table class="table" style="min-width: 800px;">
                    <thead>
                        <tr>
                            <th>Urgency</th>
                            <th>Banner Title</th>
                            <th>Reference</th>
                            <th>Placement Location</th>
                            <th>Display Period</th>
                            <th>Format</th>
                            <th>Age</th>
                            <th class="whitespace-nowrap" style="text-align: right; min-width: 110px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($banners as $bnr)
                            <tr>
                                <td>
                                    @if(strtoupper($bnr->urgency) === 'HIGH')
                                        <span class="badge" style="background: #fee2e2; color: #991b1b;">High</span>
                                    @elseif(strtoupper($bnr->urgency) === 'MEDIUM')
                                        <span class="badge" style="background: #fef3c7; color: #92400e;">Medium</span>
                                    @else
                                        <span class="badge" style="background: #e2e8f0; color: #475569;">Low</span>
                                    @endif
                                </td>
                                <td>
                                    <strong style="color: #1e293b;">{{ $bnr->title }}</strong><br>
                                    <span style="font-size: 11px; color: #64748b;">By {{ $bnr->user->name }}</span>
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-size: 12px; font-weight: 700;">{{ $bnr->reference_no }}</span>
                                </td>
                                <td>
                                    <span style="color: #334155; font-size: 13px;">{{ $bnr->placement_location }}</span>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">{{ $bnr->start_date->format('d M Y') }}</div>
                                    <div style="font-size: 11px; color: #64748b;">Until {{ $bnr->end_date->format('d M Y') }}</div>
                                </td>
                                <td>
                                    <span class="badge" style="background: #f1f5f9; color: #334155;">{{ $bnr->banner_size }}</span>
                                </td>
                                <td>
                                    <span style="font-size: 12px; color: #475569;">{{ $bnr->age_days }}d ago</span>
                                </td>
                                <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 110px;">
                                    <a href="{{ route('ga.banners.review', $bnr) }}" class="btn btn-primary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 84px; justify-content: center;">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                    {{ $banners->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection

