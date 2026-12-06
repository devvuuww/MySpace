@extends('layouts.app')

@section('title', isset($room) ? 'Edit Room: ' . $room->name : 'Create Room')

@section('content')
<div style="max-width: 750px; margin: 0 auto;">
    <div style="margin-bottom: 20px;">
        <x-back-link :href="route('ga.rooms.index')" label="Back to Rooms Master Data" />
        <h1 style="font-size: 24px; font-weight: 800; color: #1e293b;">
            {{ isset($room) ? 'Edit Room: ' . $room->name : 'Add New Room' }}
        </h1>
    </div>

    <div class="card" style="padding: 24px;">
        <form autocomplete="off" action="{{ isset($room) ? route('ga.rooms.update', $room) : route('ga.rooms.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @if(isset($room))
                @method('PUT')
            @endif
            @if(request()->filled('q'))
                <input autocomplete="off" type="hidden" name="_q" value="{{ request('q') }}">
            @endif

            <div class="form-group">
                <label for="name">Room Name <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="text" id="name" name="name" value="{{ old('name', $room->name ?? '') }}" placeholder="e.g. Building B Room 201" required>
                @error('name') <x-inline-error :message="$message" /> @enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="building">Building <span style="color: #ef4444;">*</span></label>
                    <input autocomplete="off" type="text" id="building" name="building" value="{{ old('building', $room->building ?? '') }}" placeholder="e.g. Building B" required>
                    @error('building') <x-inline-error :message="$message" /> @enderror
                </div>
                <div class="form-group">
                    <label for="category_id">Category <span style="color: #ef4444;">*</span></label>
                    <select autocomplete="off" id="category_id" name="category_id" required>
                        @foreach($roomCategories ?? \App\Models\RoomCategory::orderBy('id')->get() as $cat)
                            <option value="{{ $cat->id }}" {{ (int) old('category_id', $room->category_id ?? 0) === (int) $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <x-inline-error :message="$message" /> @enderror
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="capacity">Capacity (Persons) <span style="color: #ef4444;">*</span></label>
                    <input autocomplete="off" type="number" id="capacity" name="capacity" value="{{ old('capacity', $room->capacity ?? 40) }}" min="1" required>
                    @error('capacity') <x-inline-error :message="$message" /> @enderror
                </div>
                <div class="form-group">
                    <label for="dimensions">Dimensions <span style="color: #ef4444;">*</span></label>
                    <input autocomplete="off" type="text" id="dimensions" name="dimensions" value="{{ old('dimensions', $room->dimensions ?? '8m x 10m') }}" required>
                    @error('dimensions') <x-inline-error :message="$message" /> @enderror
                </div>
                <div class="form-group">
                    <label for="lead_time_days">Lead Time (Days) <span style="color: #ef4444;">*</span></label>
                    <input autocomplete="off" type="number" id="lead_time_days" name="lead_time_days" value="{{ old('lead_time_days', $room->lead_time_days ?? 3) }}" min="1" required>
                    @error('lead_time_days') <x-inline-error :message="$message" /> @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="operating_hours">Operating Hours <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="text" id="operating_hours" name="operating_hours" value="{{ old('operating_hours', $room->operating_hours ?? '08:00 - 17:00 WIB') }}" placeholder="e.g. 08:00 - 17:00 WIB" required>
                @error('operating_hours') <x-inline-error :message="$message" /> @enderror
            </div>

            <div class="form-group">
                <label for="fixed_assets">Fixed Assets / Facilities</label>
                <input autocomplete="off" type="text" id="fixed_assets" name="fixed_assets" value="{{ old('fixed_assets', $room->fixed_assets ?? '') }}" placeholder="e.g. Projector, Sound System, Whiteboard, 40 Chairs">
            </div>

            <div class="form-group">
                <label for="room_rules">Room Rules & Guidelines</label>
                <textarea autocomplete="off" id="room_rules" name="room_rules" rows="3" placeholder="No food or sugary drinks inside, turn off AC after use...">{{ old('room_rules', $room->room_rules ?? '') }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label for="photo">Room Photo</label>
                    <input autocomplete="off" type="file" id="photo" name="photo" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" onchange="validateGaRoomFile(this, 'room_photo_err')">
                    <div id="room_photo_err" class="hidden mt-1.5"><x-inline-error message="" /></div>
                    @error('photo') <x-inline-error :message="$message" /> @enderror
                </div>
                <div class="form-group">
                    <label for="layout_image">Layout Diagram Image</label>
                    <input autocomplete="off" type="file" id="layout_image" name="layout_image" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" onchange="validateGaRoomFile(this, 'room_layout_err')">
                    <div id="room_layout_err" class="hidden mt-1.5"><x-inline-error message="" /></div>
                    @error('layout_image') <x-inline-error :message="$message" /> @enderror
                </div>
            </div>

            <div class="form-group" style="margin-top: 10px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600;">
                    <input autocomplete="off" type="checkbox" name="is_active" value="1" {{ old('is_active', $room->is_active ?? true) ? 'checked' : '' }} style="width: auto;">
                    Room is Active and available for booking
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                <a href="{{ route('ga.rooms.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    {{ isset($room) ? 'Update Room' : 'Save Room' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function validateGaRoomFile(inputEl, errContainerId) {
    var wrap = document.getElementById(errContainerId);
    var span = wrap ? wrap.querySelector('[data-inline-error-text]') : null;
    function showErr(msg) {
        if (!wrap) return;
        if (span) span.textContent = msg;
        wrap.classList.remove('hidden');
        wrap.classList.add('block');
    }
    if (!inputEl.files || inputEl.files.length === 0) {
        if (wrap) { wrap.classList.add('hidden'); wrap.classList.remove('block'); }
        return;
    }
    var allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    var f = inputEl.files[0];
    var parts = f.name.split('.');
    var ext = parts.length > 1 ? (parts.pop() || '').toLowerCase() : '';
    if (allowedExts.indexOf(ext) === -1) {
        showErr(@json(__('errors_myspace.documents.wrong_file_type')));
        inputEl.value = '';
        return;
    }
    if (f.size > 5242880) {
        showErr(@json(__('errors_myspace.documents.file_too_large')));
        inputEl.value = '';
        return;
    }
    if (wrap) { wrap.classList.add('hidden'); wrap.classList.remove('block'); }
}
</script>
@endsection
