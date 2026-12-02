<?php

namespace App\Http\Controllers\Requester;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Services\AvailabilityService;
use App\Services\BookingTimeRules;
use App\Services\RoomSearch;
use App\Support\BookingWindow;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request, ?RoomSearch $roomSearch = null): View
    {
        $roomSearch ??= app(RoomSearch::class);
        $data = $roomSearch->search($request, false);

        return view('rooms.index', $data);
    }

    public function show(Request $request, Room $room, AvailabilityService $availabilityService): View
    {
        $room->load('category');
        // R2: Use rooms.lead_time_days, not the category default.
        $leadDays = (int) $room->lead_time_days;
        $earliestDate = BookingWindow::earliestBookableDate($room);
        $latestDate = BookingWindow::latestBookableDate();

        $rawDate = trim((string) $request->query('date', ''));
        $rawMonth = trim((string) $request->query('month', ''));

        $selectedDate = $earliestDate;
        $selectedDateStr = $selectedDate->toDateString();

        if ($rawDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            try {
                $parsed = Carbon::createFromFormat('!Y-m-d', $rawDate, 'Asia/Jakarta');
                if ($parsed && $parsed->format('Y-m-d') === $rawDate) {
                    $selectedDate = $parsed->startOfDay();
                    $selectedDateStr = $selectedDate->toDateString();
                }
            } catch (\Throwable $e) {
                $selectedDate = $earliestDate;
                $selectedDateStr = $selectedDate->toDateString();
            }
        } elseif ($rawMonth !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth)) {
            $monthStart = Carbon::createFromFormat('!Y-m-d', $rawMonth . '-01', 'Asia/Jakarta')->startOfMonth();
            $firstBookableInMonth = null;
            for ($d = 1; $d <= $monthStart->daysInMonth; $d++) {
                $candidate = $monthStart->copy()->day($d)->startOfDay();
                if (BookingWindow::isBookable($room, $candidate)) {
                    $firstBookableInMonth = $candidate;
                    break;
                }
            }

            if ($firstBookableInMonth) {
                $selectedDate = $firstBookableInMonth;
                $selectedDateStr = $selectedDate->toDateString();
            } else {
                $selectedDate = $monthStart;
                $selectedDateStr = '';
            }
        }

        $isDateAllowed = $selectedDateStr !== '' && BookingWindow::isBookable($room, $selectedDate);

        $bookings = $room->roomBookings()
            ->with('request')
            ->whereDate('event_date', $selectedDate->toDateString())
            ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
            ->orderBy('start_time')
            ->get();

        $readOnly = false;
        $calendarData = $availabilityService->monthGrid($room, $selectedDate->format('Y-m'), false);
        $dayData = $availabilityService->dayGrid($room, $selectedDate, $bookings, false);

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

    /**
     * GET /rooms/{room}/calendar?month=YYYY-MM
     */
    public function calendar(Request $request, Room $room, AvailabilityService $availabilityService): JsonResponse
    {
        $rawMonth = trim((string) $request->query('month', ''));

        if ($rawMonth === '' || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth)) {
            return response()->json([
                'message' => 'Invalid month format. Expected YYYY-MM.',
                'errors' => [
                    'month' => ['Invalid month format. Expected YYYY-MM.'],
                ],
            ], 422);
        }

        $ignoreWindow = $request->boolean('ga') && ($request->user()?->isGaStaff() ?? false);
        $grid = $availabilityService->monthGrid($room, $rawMonth, $ignoreWindow);

        return response()->json($grid);
    }

    /**
     * GET /rooms/{room}/day?date=YYYY-MM-DD
     */
    public function day(Request $request, Room $room, AvailabilityService $availabilityService): JsonResponse
    {
        $rawDate = trim((string) $request->query('date', ''));

        if ($rawDate === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            return response()->json([
                'message' => 'Invalid date format. Expected YYYY-MM-DD.',
                'errors' => [
                    'date' => ['Invalid date format. Expected YYYY-MM-DD.'],
                ],
            ], 422);
        }

        try {
            $parsedDate = Carbon::createFromFormat('!Y-m-d', $rawDate, 'Asia/Jakarta');
            if (! $parsedDate || $parsedDate->format('Y-m-d') !== $rawDate) {
                throw new \InvalidArgumentException('Invalid calendar date.');
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Invalid date format. Expected YYYY-MM-DD.',
                'errors' => [
                    'date' => ['Invalid date format. Expected YYYY-MM-DD.'],
                ],
            ], 422);
        }

        $ignoreWindow = $request->boolean('ga') && ($request->user()?->isGaStaff() ?? false);
        $grid = $availabilityService->dayGrid($room, $parsedDate->startOfDay(), null, $ignoreWindow);

        if ($request->hasAny(['start', 'end', 'start_time', 'end_time'])) {
            $reqStart = (string) ($request->query('start') ?? $request->query('start_time', ''));
            $reqEnd = (string) ($request->query('end') ?? $request->query('end_time', ''));
            $grid['validation_error'] = app(BookingTimeRules::class)->validate(
                $room,
                $reqStart,
                $reqEnd,
                $grid['cells'] ?? []
            );
        }

        return response()->json($grid);
    }
}
