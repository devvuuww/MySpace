@extends('layouts.app')

@section('title', isset($item) ? 'Edit Equipment: ' . $item->standard_name : 'Add Equipment Item')

@section('content')
<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 20px;">
        <x-back-link :href="route('ga.equipment.index')" label="Back to Equipment Master Data" />
        <h1 style="font-size: 24px; font-weight: 800; color: #1e293b;">
            {{ isset($item) ? 'Edit Equipment: ' . $item->standard_name : 'Add Equipment Item' }}
        </h1>
    </div>

    <div class="card" style="padding: 24px;">
        <form autocomplete="off" action="{{ isset($item) ? route('ga.equipment.update', $item) : route('ga.equipment.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @if(isset($item))
                @method('PUT')
            @endif
            @if(request()->filled('q'))
                <input autocomplete="off" type="hidden" name="_q" value="{{ request('q') }}">
            @endif

            <div class="form-group">
                <label for="standard_name">Standard Name <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="text" id="standard_name" name="standard_name" value="{{ old('standard_name', $item->standard_name ?? '') }}" placeholder="e.g. Wireless Handheld Microphone" required>
                @error('standard_name') <x-inline-error :message="$message" /> @enderror
            </div>

            <div class="form-group">
                <label for="category">Category <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="text" id="category" name="category" value="{{ old('category', $item->category ?? '') }}" placeholder="e.g. audio, electronics, furniture" required>
                @error('category') <x-inline-error :message="$message" /> @enderror
            </div>

            <div class="form-group">
                <label for="total_stock">Total Available Inventory Stock <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="number" id="total_stock" name="total_stock" value="{{ old('total_stock', $item->total_stock ?? 1) }}" min="0" required>
                @error('total_stock') <x-inline-error :message="$message" /> @enderror
            </div>

            <div class="form-group">
                <label for="photo">Equipment Photo (Optional)</label>
                <input autocomplete="off" type="file" id="photo" name="photo" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" onchange="validateGaEquipmentFile(this, 'eq_photo_err')">
                <div id="eq_photo_err" class="hidden mt-1.5"><x-inline-error message="" /></div>
                @error('photo') <x-inline-error :message="$message" /> @enderror
            </div>

            <div class="form-group" style="margin-top: 10px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600;">
                    <input autocomplete="off" type="checkbox" name="is_active" value="1" {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }} style="width: auto;">
                    Equipment is Active and borrowable in room bookings
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                <a href="{{ route('ga.equipment.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    {{ isset($item) ? 'Update Item' : 'Save Item' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function validateGaEquipmentFile(inputEl, errContainerId) {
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
