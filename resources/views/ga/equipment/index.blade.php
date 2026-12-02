@extends('layouts.app')

@section('title', 'Manage Equipment')

@section('content')
<div style="max-width: 1000px; margin: 0 auto;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Equipment Master Data</h1>
            <p style="color: #64748b; font-size: 14px;">Manage borrowable audiovisual, electrical, and furniture equipment inventory.</p>
        </div>
        <a href="{{ route('ga.equipment.create') }}" class="btn btn-primary">
            + Add Equipment Item
        </a>
    </div>

    {{-- Server-side search bar --}}
    <div class="card" style="padding: 16px 20px; margin-bottom: 14px;">
        <form autocomplete="off" method="GET" action="{{ route('ga.equipment.index') }}" id="gaEquipmentSearchForm" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 min-w-0 w-full">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400 w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input autocomplete="off"
                       type="text"
                       id="gaEquipmentSearchInput"
                       name="q"
                       value="{{ $q ?? '' }}"
                       maxlength="100"
                       placeholder="Search equipment by name, detail, or category..."
                       class="w-full h-11 pl-10 pr-10 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D] focus:border-[#5B2BD6] focus:ring-2 focus:ring-[#5B2BD6]/20 focus:outline-none">
                @if(!empty($q))
                    <a href="{{ route('ga.equipment.index') }}"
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
            Showing {{ $equipment->total() }} of {{ $totalCount ?? $equipment->total() }} equipment items for "{{ $q }}"
        @else
            {{ $totalCount ?? $equipment->total() }} equipment items
        @endif
    </p>

    <div class="card" style="overflow-x: auto; max-width: 100%;">
        <table class="table" style="min-width: 720px;">
            <thead>
                <tr>
                    <th>Item Standard Name</th>
                    <th>Category</th>
                    <th>Total Inventory Stock</th>
                    <th>Active Status</th>
                    <th class="whitespace-nowrap" style="text-align: right; min-width: 175px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($equipment as $item)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <x-safe-image :src="$item->photo"
                                              :alt="$item->standard_name"
                                              class="w-10 h-10 rounded-lg object-cover shrink-0 border border-[#E6E8F0] bg-gray-50"
                                              fallbackClass="text-[9px] leading-tight p-0.5" />
                                <div>
                                    <strong>{{ $item->standard_name }}</strong>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge" style="background: #f1f5f9; color: #334155;">{{ ucfirst($item->category) }}</span>
                        </td>
                        <td>
                            <span style="font-size: 14px; font-weight: 700; color: #1e293b;">{{ $item->total_stock }} units</span>
                        </td>
                        <td>
                            @if($item->is_active)
                                <span class="badge badge-approved">Active</span>
                            @else
                                <span class="badge badge-cancelled">Inactive</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 175px;">
                            <div class="whitespace-nowrap" style="display: inline-flex; gap: 6px; white-space: nowrap; flex-wrap: nowrap;">
                                <a href="{{ route('ga.equipment.edit', array_filter(['item' => $item->id, 'q' => !empty($q) ? $q : null])) }}" class="btn btn-sm btn-secondary whitespace-nowrap" style="white-space: nowrap; min-width: 64px; justify-content: center;">Edit</a>
                                <form autocomplete="off" action="{{ route('ga.equipment.deactivate', $item) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-sm {{ $item->is_active ? 'btn-danger' : 'btn-secondary' }} whitespace-nowrap"
                                            style="padding: 6px 10px; white-space: nowrap; min-width: 92px; justify-content: center;"
                                            data-confirm
                                            data-confirm-title="{{ $item->is_active ? 'Deactivate equipment?' : 'Activate equipment?' }}"
                                            data-confirm-message="{{ $item->is_active ? $item->standard_name . ' will no longer be available for new requests. Existing bookings are kept.' : $item->standard_name . ' will become available for new equipment requests.' }}"
                                            data-confirm-label="{{ $item->is_active ? 'Deactivate' : 'Activate' }}"
                                            data-confirm-variant="{{ $item->is_active ? 'danger' : 'default' }}">
                                        {{ $item->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding: 36px 20px; text-align: center; color: #64748b; font-size: 14px;">
                            @if(!empty($q))
                                No equipment matches "{{ $q }}".
                                <a href="{{ route('ga.equipment.index') }}" style="color: #5B2BD6; font-weight: 700; margin-left: 6px; text-decoration: underline;">Clear search</a>
                            @else
                                No equipment items yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($equipment->hasPages())
            <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                {{ $equipment->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
