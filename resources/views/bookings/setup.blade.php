@extends('layouts.app')

@section('title', 'Room setup — ' . $booking->reference_no)
@section('topbar-title', 'Room setup')

@section('content')
    @include('bookings.setup-partial', ['booking' => $booking])
@endsection
