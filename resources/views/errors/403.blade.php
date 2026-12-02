@extends('layouts.guest')

@section('title', '403 Forbidden')

@section('content')
    <h1 class="text-2xl font-extrabold text-[#1F0B3D] mb-2">403 Forbidden</h1>
    <p class="text-sm text-[#6B7280] mb-5">Unauthorized role access. You do not have permission to view this resource.</p>
    <div>
        <x-back-link :href="url('/')" label="Back to Home" />
    </div>
@endsection
