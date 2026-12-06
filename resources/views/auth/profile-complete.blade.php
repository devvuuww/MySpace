@extends('layouts.guest')

@section('title', 'Complete Profile')

@section('content')
    <div class="mb-6">
        <h2 class="text-2xl font-extrabold text-[#1F0B3D]">Complete Your Profile</h2>
        <p class="text-sm text-[#6B7280] mt-1">First-time sign in. Please fill in your campus identification details to proceed.</p>
    </div>

    <form autocomplete="off" action="{{ route('profile.update') }}" method="POST" class="space-y-4" novalidate>
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Full Name <span class="text-[#FF6B1A]">*</span></label>
            <input autocomplete="off" type="text" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required
                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
            @error('name') <x-inline-error :message="$message" /> @enderror
        </div>

        <div>
            <label for="npm_nik" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Student / Employee ID (NPM / NIK) <span class="text-[#FF6B1A]">*</span></label>
            <input autocomplete="off" type="text" id="npm_nik" name="npm_nik" value="{{ old('npm_nik', $user->npm_nik ?? '') }}" placeholder="e.g. 03081200045" required
                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
            @error('npm_nik') <x-inline-error :message="$message" /> @enderror
        </div>

        <div>
            <label for="faculty_unit_id" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Faculty / Unit <span class="text-[#FF6B1A]">*</span></label>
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
            <label for="phone" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">Phone / WhatsApp Number <span class="text-[#FF6B1A]">*</span></label>
            <input autocomplete="off" type="text" id="phone" name="phone" value="{{ old('phone', $user->phone ?? '') }}" placeholder="e.g. +62 812-9876-5432" required
                   class="w-full h-11 px-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">
            @error('phone') <x-inline-error :message="$message" /> @enderror
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="w-full h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] text-white text-sm font-extrabold transition-colors cursor-pointer">
                Save Profile & Continue
            </button>
        </div>
    </form>
@endsection
