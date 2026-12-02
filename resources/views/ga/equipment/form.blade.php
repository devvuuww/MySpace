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
        <form autocomplete="off" action="{{ isset($item) ? route('ga.equipment.update', $item) : route('ga.equipment.store') }}" method="POST" enctype="multipart/form-data">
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
            </div>

            <div class="form-group">
                <label for="category">Category <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="text" id="category" name="category" value="{{ old('category', $item->category ?? '') }}" placeholder="e.g. audio, electronics, furniture" required>
            </div>

            <div class="form-group">
                <label for="total_stock">Total Available Inventory Stock <span style="color: #ef4444;">*</span></label>
                <input autocomplete="off" type="number" id="total_stock" name="total_stock" value="{{ old('total_stock', $item->total_stock ?? 1) }}" min="0" required>
            </div>

            <div class="form-group">
                <label for="photo">Equipment Photo (Optional)</label>
                <input autocomplete="off" type="file" id="photo" name="photo" accept="image/*">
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
@endsection
