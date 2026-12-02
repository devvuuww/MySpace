<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use Illuminate\View\View;

class ConflictCompareController extends Controller
{
    public function compare(RoomBooking $booking): View
    {
        $booking->load(['room.category', 'request.requester']);

        $allBookingsOnDate = RoomBooking::with('request.requester')
            ->where('room_id', $booking->room_id)
            ->whereDate('event_date', $booking->event_date)
            ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
            ->orderBy('start_time', 'asc')
            ->get();

        return view('ga.compare', compact('booking', 'allBookingsOnDate'));
    }
}
