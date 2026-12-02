@extends('layouts.app')

@section('title', 'Manage Rooms')

@section('content')
<div style="max-width: 1100px; margin: 0 auto;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Room Master Data</h1>
            <p style="color: #64748b; font-size: 14px;">Manage campus room configurations, operating hours, capacity, and QR codes.</p>
        </div>
        <a href="{{ route('ga.rooms.create') }}" class="btn btn-primary">
            + Add New Room
        </a>
    </div>

    {{-- Server-side search bar --}}
    <div class="card" style="padding: 16px 20px; margin-bottom: 14px;">
        <form autocomplete="off" method="GET" action="{{ route('ga.rooms.index') }}" id="gaRoomsSearchForm" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 min-w-0 w-full">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400 w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input autocomplete="off"
                       type="text"
                       id="gaRoomsSearchInput"
                       name="q"
                       value="{{ $q ?? '' }}"
                       maxlength="100"
                       placeholder="Search rooms by name, code, building, or category..."
                       class="w-full h-11 pl-10 pr-10 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D] focus:border-[#5B2BD6] focus:ring-2 focus:ring-[#5B2BD6]/20 focus:outline-none">
                @if(!empty($q))
                    <a href="{{ route('ga.rooms.index') }}"
                       title="Clear search"
                       aria-label="Clear search"
                       class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-gray-100 font-bold text-base leading-none no-underline">
                        ×
                    </a>
                @endif
            </div>
            <button type="submit" class="btn btn-primary h-11 px-5 flex-shrink-0 shrink-0 whitespace-nowrap justify-center w-full sm:w-auto">Search</button>
        </form>
    </div>

    {{-- Result count subtitle --}}
    <p style="color: #64748b; font-size: 14px; margin-bottom: 12px;">
        @if(!empty($q))
            Showing {{ $rooms->total() }} of {{ $totalCount ?? $rooms->total() }} rooms for "{{ $q }}"
        @else
            {{ $totalCount ?? $rooms->total() }} rooms
        @endif
    </p>

    <div class="card" style="overflow-x: auto; max-width: 100%;">
        <table class="table" style="min-width: 860px;">
            <thead>
                <tr>
                    <th>Room Name</th>
                    <th>Building</th>
                    <th>Category</th>
                    <th>Capacity</th>
                    <th>Lead Time</th>
                    <th class="whitespace-nowrap">QR Poster</th>
                    <th>Status</th>
                    <th class="whitespace-nowrap" style="text-align: right; min-width: 175px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rooms as $room)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <x-safe-image :src="$room->photo"
                                              :alt="$room->name"
                                              class="w-10 h-10 rounded-lg object-cover shrink-0 border border-[#E6E8F0] bg-gray-50"
                                              fallbackClass="text-[9px] leading-tight p-0.5" />
                                <div>
                                    <strong>{{ $room->name }}</strong><br>
                                    <span style="font-size: 11px; color: #64748b;">{{ $room->operating_hours }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $room->building }}</td>
                        <td>
                            <span class="badge" style="background: #f1f5f9; color: #334155;">
                                {{ $room->category?->name ?? 'Uncategorized' }}
                            </span>
                        </td>
                        <td>{{ $room->capacity }} persons</td>
                        <td>{{ $room->lead_time_days }} days</td>
                        <td class="whitespace-nowrap" style="white-space: nowrap;">
                            @if($room->requiresCheckin())
                                <a href="{{ route('ga.rooms.qr', $room) }}" target="_blank" class="btn btn-sm btn-secondary whitespace-nowrap" style="padding: 4px 8px; font-size: 11px; white-space: nowrap;">
                                    Print QR 🖨️
                                </a>
                            @else
                                <span style="color: #cbd5e1; font-size: 12px;">N/A</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap" style="white-space: nowrap;">
                            @if($room->is_active)
                                <span class="badge badge-approved">Active</span>
                            @else
                                <span class="badge badge-cancelled">Inactive</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 175px;">
                            <div class="whitespace-nowrap" style="display: inline-flex; gap: 6px; white-space: nowrap; flex-wrap: nowrap;">
                                <a href="{{ route('ga.rooms.edit', array_filter(['room' => $room->id, 'q' => !empty($q) ? $q : null])) }}" class="btn btn-sm btn-secondary whitespace-nowrap" style="white-space: nowrap; min-width: 64px; justify-content: center;">Edit</a>
                                <form autocomplete="off" action="{{ route('ga.rooms.deactivate', $room) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-sm {{ $room->is_active ? 'btn-danger' : 'btn-secondary' }} whitespace-nowrap"
                                            style="padding: 6px 10px; white-space: nowrap; min-width: 92px; justify-content: center;"
                                            data-confirm
                                            data-confirm-title="{{ $room->is_active ? 'Deactivate room?' : 'Activate room?' }}"
                                            data-confirm-message="{{ $room->is_active ? $room->name . ' will no longer appear for new bookings. Existing bookings are kept.' : $room->name . ' will become available for new bookings across campus.' }}"
                                            data-confirm-label="{{ $room->is_active ? 'Deactivate' : 'Activate' }}"
                                            data-confirm-variant="{{ $room->is_active ? 'danger' : 'default' }}">
                                        {{ $room->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 36px 20px; text-align: center; color: #64748b; font-size: 14px;">
                            @if(!empty($q))
                                No rooms match "{{ $q }}".
                                <span class="sr-only">No rooms matches "{{ $q }}".</span>
                                <a href="{{ route('ga.rooms.index') }}" style="color: #5B2BD6; font-weight: 700; margin-left: 6px; text-decoration: underline;">Clear search</a>
                            @else
                                No rooms yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($rooms->hasPages())
            <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                {{ $rooms->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
