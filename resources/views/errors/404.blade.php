@extends('layouts.guest')

@section('title', '404 Not Found')

@section('content')
    <h1 class="text-2xl font-extrabold text-[#1F0B3D] mb-2">404 Not Found</h1>
    <p class="text-sm text-[#6B7280] mb-5">The page or resource you requested could not be found.</p>
    <div>
        <x-back-link :href="url('/')" label="Back to Home" />
    </div>
@endsection
