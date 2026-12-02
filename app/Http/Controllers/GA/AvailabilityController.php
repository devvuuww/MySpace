<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Services\AvailabilityService;
use App\Services\RoomSearch;
use App\Support\BookingWindow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    /**
     * GET /ga/availability (ga.availability.index)
     * Read-only list of rooms with the same search and filters as the Requester Rooms list via shared RoomSearch.
     */
    public function index(Request $request, RoomSearch $roomSearch): View
    {
        $data = $roomSearch->search($request, true);

        return view('rooms.index', $data);
    }

    /**
     * GET /ga/availability/{room} (ga.availability.show)
     * Read-only room detail with calendar and daily timeline for GA Staff (not limited by lead time or 1-month window).
     */
    public function show(Request $request, Room $room, AvailabilityService $availabilityService): View
    {
        $room->load('category');
        $leadDays = (int) $room->lead_time_days;
        $today = BookingWindow::today();
        $earliestDate = BookingWindow::earliestBookableDate($room);
        $latestDate = BookingWindow::latestBookableDate();

        $rawDate = trim((string) $request->query('date', ''));
        $rawMonth = trim((string) $request->query('month', ''));

        $selectedDate = $today;
        $selectedDateStr = $selectedDate->toDateString();

        if ($rawDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            try {
                $parsed = Carbon::createFromFormat('!Y-m-d', $rawDate, 'Asia/Jakarta');
                if ($parsed && $parsed->format('Y-m-d') === $rawDate) {
                    $selectedDate = $parsed->startOfDay();
                    $selectedDateStr = $selectedDate->toDateString();
                }
            } catch (\Throwable $e) {
                $selectedDate = $today;
                $selectedDateStr = $selectedDate->toDateString();
            }
        } elseif ($rawMonth !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth)) {
            $monthStart = Carbon::createFromFormat('!Y-m-d', $rawMonth . '-01', 'Asia/Jakarta')->startOfMonth();
            $selectedDate = $monthStart;
            $selectedDateStr = $selectedDate->toDateString();
        }

        $isDateAllowed = $selectedDateStr !== '' && $room->status === Room::AVAILABLE;

        $bookings = $room->roomBookings()
            ->with('request')
            ->whereDate('event_date', $selectedDate->toDateString())
            ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
            ->orderBy('start_time')
            ->get();

        $readOnly = true;
        $calendarData = $availabilityService->monthGrid($room, $selectedDate->format('Y-m'), true);
        $dayData = $availabilityService->dayGrid($room, $selectedDate, $bookings, true);

        return view('rooms.show', compact(
            'room',
            'bookings',
            'leadDays',
            'earliestDate',
            'latestDate',
            'selectedDate',
            'selectedDateStr',
            'isDateAllowed',
            'calendarData',
            'dayData',
            'readOnly'
        ));
    }
}
