@extends('layouts.app')

@section('title', 'Classroom Verification Queue')

@section('content')
<div style="max-width: 1100px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Classroom On-Site Verification Queue</h1>
        <p style="color: #64748b; font-size: 14px;">
            These classroom bookings passed their 30-minute grace period without digital QR check-in and are flagged for physical inspection (BRULE-04).
        </p>
    </div>

    <div class="card">
        @if($flaggedBookings->isEmpty())
            <div style="padding: 60px 20px; text-align: center;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: #dcfce7; color: #166534; font-size: 28px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
                    ✓
                </div>
                <h3 style="font-size: 18px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">Verification Queue is Clear</h3>
                <p style="color: #64748b; font-size: 14px;">All scheduled classroom events have completed check-in or have already been physically inspected.</p>
            </div>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Classroom</th>
                        <th>Event & Requester</th>
                        <th>Date & Time</th>
                        <th>Flagged Time</th>
                        <th style="text-align: right;">Record Physical Inspection</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($flaggedBookings as $b)
                        <tr>
                            <td>
                                <strong>{{ $b->room->name }}</strong><br>
                                <span style="font-size: 12px; color: #64748b;">Building {{ $b->room->building }}</span>
                            </td>
                            <td>
                                <strong>{{ $b->event_name }}</strong><br>
                                <span style="font-size: 12px; color: #64748b;">By {{ $b->user->name }} ({{ $b->user->email }}) &bull; Ref: <span style="font-family: monospace;">{{ $b->reference_no }}</span></span>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $b->event_date->format('d M Y') }}</div>
                                <div style="font-size: 12px; color: #64748b;">{{ substr($b->start_time, 0, 5) }} - {{ substr($b->end_time, 0, 5) }} WIB</div>
                            </td>
                            <td>
                                <span class="badge" style="background: #fee2e2; color: #991b1b;">
                                    Flagged {{ $b->flagged_at?->format('H:i') }} WIB
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 8px;">
                                    <!-- In-Use Button (Stays approved, no penalty) -->
                                    <form autocomplete="off" action="{{ route('ga.verification.verify', $b) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <input autocomplete="off" type="hidden" name="result" value="IN_USE">
                                        <button type="submit" class="btn btn-sm" style="background: #16a34a; color: #fff;">
                                            ✓ In Use
                                        </button>
                                    </form>

                                    <!-- Empty Button (Releases slot, creates violation, sends penalty notice) -->
                                    <form autocomplete="off" action="{{ route('ga.verification.verify', $b) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <input autocomplete="off" type="hidden" name="result" value="EMPTY">
                                        <button type="submit"
                                                class="btn btn-sm btn-danger"
                                                data-confirm
                                                data-confirm-title="Release classroom booking?"
                                                data-confirm-message="Booking {{ $b->reference_no }} will be marked as empty and released. A confirmed no-show violation will be recorded for {{ $b->user->name }}."
                                                data-confirm-label="Release booking"
                                                data-confirm-variant="danger">
                                            ✕ Empty (Release)
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($flaggedBookings->hasPages())
                <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                    {{ $flaggedBookings->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
