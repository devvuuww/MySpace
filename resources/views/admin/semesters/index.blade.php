@extends('layouts.app')

@section('title', 'Manage Semester Dates')

@section('content')
<div style="max-width: 950px; margin: 0 auto;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Semester Configurations</h1>
            <p style="color: #64748b; font-size: 14px;">Define academic semester date boundaries used for policy blacklists and scheduling.</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="document.getElementById('add-semester-card').style.display = 'block';">
            + Add Semester
        </button>
    </div>

    <!-- Add Semester Card (Toggleable) -->
    <div id="add-semester-card" class="card" style="padding: 24px; margin-bottom: 24px; display: {{ $errors->any() ? 'block' : 'none' }}; border-left: 4px solid #6f1be2;">
        <h3 style="font-size: 16px; font-weight: 800; color: #1e293b; margin-bottom: 16px;">Configure New Semester</h3>
        @if($errors->has('overlap'))
            <x-inline-error :message="$errors->first('overlap')" :box="true" class="mb-4" />
        @endif
        <form autocomplete="off" action="{{ route('admin.semesters.store') }}" method="POST" novalidate>
            @csrf

            <div class="form-group">
                <label for="name">Semester Name <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="text" id="name" name="name" value="{{ old('name') }}" placeholder="e.g. Even Semester 2026/2027" required>
                @error('name')
                    <x-inline-error :message="$message" />
                @enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="start_date">Start Date <span style="color: #ef4444;">*</span></label>
                    <input autocomplete="off" type="date" id="start_date" name="start_date" value="{{ old('start_date') }}" required>
                    @if($errors->has('start_date') && !$errors->has('overlap'))
                        <x-inline-error :message="$errors->first('start_date')" />
                    @endif
                </div>
                <div class="form-group">
                    <label for="end_date">End Date <span style="color: #ef4444;">*</span></label>
                    <input autocomplete="off" type="date" id="end_date" name="end_date" value="{{ old('end_date') }}" required>
                    @error('end_date')
                        <x-inline-error :message="$message" />
                    @enderror
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('add-semester-card').style.display = 'none';">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Semester</button>
            </div>
        </form>
    </div>

    <div class="card">
        @if($semesters->isEmpty())
            <div style="padding: 40px; text-align: center; color: #94a3b8;">
                No semesters configured yet.
            </div>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Semester Name</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php $today = date('Y-m-d'); @endphp
                    @foreach($semesters as $sem)
                        @php
                            $isCurrent = $today >= $sem->start_date->format('Y-m-d') && $today <= $sem->end_date->format('Y-m-d');
                        @endphp
                        <tr style="{{ $isCurrent ? 'background: #faf5ff;' : '' }}">
                            <td>
                                <strong>{{ $sem->name }}</strong>
                            </td>
                            <td>{{ $sem->start_date->format('d M Y') }}</td>
                            <td>{{ $sem->end_date->format('d M Y') }}</td>
                            <td>
                                @if($isCurrent)
                                    <span class="badge" style="background: #ede9fe; color: #6f1be2;">Current Active</span>
                                @elseif($today > $sem->end_date->format('Y-m-d'))
                                    <span class="badge" style="background: #f1f5f9; color: #94a3b8;">Passed</span>
                                @else
                                    <span class="badge" style="background: #e0f2fe; color: #0369a1;">Upcoming</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 100px;">
                                <form autocomplete="off" action="{{ route('admin.semesters.destroy', $sem) }}" method="POST" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-danger whitespace-nowrap"
                                            style="padding: 4px 10px; white-space: nowrap; min-width: 72px; justify-content: center;"
                                            data-confirm
                                            data-confirm-title="Delete semester?"
                                            data-confirm-message="{{ $sem->name }} will be removed from the schedule. This cannot be undone."
                                            data-confirm-label="Delete"
                                            data-confirm-variant="danger">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
