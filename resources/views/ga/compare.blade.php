@extends('layouts.app')

@section('title', 'Compare Room Setups: ' . $booking->room->name)

@section('content')
<div style="max-width: 1050px; margin: 0 auto;">
    <div>
        <x-back-link :href="route('ga.bookings.review', $booking)" :label="'Back to Booking Review (' . $booking->reference_no . ')'" />
    </div>

    <div class="card" style="padding: 24px; margin-bottom: 24px;">
        <h1 style="font-size: 22px; font-weight: 800; color: #1e293b; margin-bottom: 6px;">
            Schedule & Setup Comparison: {{ $booking->room->name }}
        </h1>
        <p style="color: #64748b; font-size: 14px;">
            Date: <strong>{{ $booking->event_date->format('l, d F Y') }}</strong> &bull; Comparing all bookings on this date for room arrangement coordination (BRULE-12).
        </p>
    </div>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>Target</th>
                    <th>Ref Number</th>
                    <th>Time Window</th>
                    <th>Room Setup</th>
                    <th>Setup Note</th>
                    <th>Requester</th>
                    <th>Status</th>
                    <th>Submitted At</th>
                </tr>
            </thead>
            <tbody>
                @foreach($allBookingsOnDate as $b)
                    <tr style="{{ $b->id === $booking->id ? 'background: #faf5ff; font-weight: 600;' : '' }}">
                        <td>
                            @if($b->id === $booking->id)
                                <span class="badge" style="background: #6f1be2; color: #fff;">Under Review</span>
                            @else
                                <span class="badge" style="background: #f1f5f9; color: #475569;">Other Booking</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-family: monospace;">{{ $b->reference_no }}</span>
                        </td>
                        <td>
                            {{ substr($b->start_time, 0, 5) }} - {{ substr($b->end_time, 0, 5) }} WIB
                        </td>
                        <td>
                            <strong style="{{ $b->room_setup !== $booking->room_setup ? 'color: #ea580c;' : 'color: #166534;' }}">
                                {{ ucfirst($b->room_setup) }}
                            </strong>
                        </td>
                        <td>
                            {{ $b->setup_note ?: '-' }}
                        </td>
                        <td>
                            {{ $b->user->name }}
                        </td>
                        <td>
                            <span class="badge badge-{{ $b->status }}">{{ ucfirst($b->status) }}</span>
                        </td>
                        <td>
                            {{ $b->submitted_at?->format('d M Y, H:i') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
