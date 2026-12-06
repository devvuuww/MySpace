@extends('layouts.app')

@section('title', 'My Profile')
@section('topbar-title', 'Profile')

@section('content')
<div class="max-w-[640px] mx-auto">
    <x-page-header
        title="My Profile"
        subtitle="Manage your UPH identification details used to pre-fill space booking forms." />

    <x-card padding="p-6">
        <form autocomplete="off" action="{{ route('profile.update') }}" method="POST" class="space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                    Full Name <span class="text-[#FF6B1A]">*</span>
                </label>
                <input autocomplete="off" type="text" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required
                       class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                @error('name') <x-inline-error :message="$message" /> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Email Address</label>
                <input autocomplete="off" type="email" value="{{ $user->email ?? '' }}" disabled
                       class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-gray-100 text-sm font-medium text-[#6B7280] cursor-not-allowed">
                <p class="text-[11px] text-[#6B7280] mt-1">Email is verified via UPH Google Single Sign-On.</p>
            </div>

            <div>
                <label for="npm_nik" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                    NPM / NIK <span class="text-[#FF6B1A]">*</span>
                </label>
                <input autocomplete="off" type="text" id="npm_nik" name="npm_nik" value="{{ old('npm_nik', $user->npm_nik ?? '') }}" required
                       class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                @error('npm_nik') <x-inline-error :message="$message" /> @enderror
            </div>

            <div>
                <label for="faculty_unit_id" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                    Faculty / Unit <span class="text-[#FF6B1A]">*</span>
                </label>
                <select autocomplete="off" id="faculty_unit_id" name="faculty_unit_id" required
                        class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                    <option value="">Select Faculty / Unit</option>
                    @foreach($facultyUnits ?? \App\Models\FacultyUnit::orderBy('id')->get() as $unit)
                        <option value="{{ $unit->id }}" {{ (int) old('faculty_unit_id', $user->faculty_unit_id ?? 0) === (int) $unit->id ? 'selected' : '' }}>
                            {{ $unit->name }}
                        </option>
                    @endforeach
                </select>
                @error('faculty_unit_id') <x-inline-error :message="$message" /> @enderror
                @error('faculty_unit') <x-inline-error :message="$message" /> @enderror
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                    Phone / WhatsApp Number <span class="text-[#FF6B1A]">*</span>
                </label>
                <input autocomplete="off" type="text" id="phone" name="phone" value="{{ old('phone', $user->phone ?? '') }}" required
                       class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
                @error('phone') <x-inline-error :message="$message" /> @enderror
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit"
                        class="h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold transition-colors cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
