<?php

namespace App\Services;

use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Support\BookingWindow;
use App\Support\RoomBookability;
use App\Support\RoomHours;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RoomSearch
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Shared search query builder for both Requester (/rooms, /) and GA (/ga/availability).
     * Filters by keyword (q), category, capacity, and date + time range (from/start_time to/end_time).
     *
     * @return array{
     *     rooms: \Illuminate\Support\Collection<int, Room>,
     *     categories: array<string, string>,
     *     roomCategories: \Illuminate\Support\Collection<int, RoomCategory>,
     *     isSearchingTime: bool,
     *     conflictingRoomIds: array<int, int>,
     *     searchDate: string,
     *     chosenDate: Carbon,
     *     startTime: ?string,
     *     endTime: ?string,
     *     q: string,
     *     sortBy: string,
     *     readOnly: bool,
     *     roomSummaries: array<int, array<string, mixed>>
     * }
     */
    public function search(Request $request, bool $readOnly = false): array
    {
        $query = Room::with('category');

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $query->where(function ($sub) use ($escaped) {
                $sub->where('code', 'like', "%{$escaped}%")
                    ->orWhere('name', 'like', "%{$escaped}%")
                    ->orWhere('building', 'like', "%{$escaped}%");
            });
        }

        if ($request->filled('category')) {
            $catFilter = trim((string) $request->query('category', ''));
            if ($catFilter !== '') {
                $query->whereHas('category', function ($sub) use ($catFilter) {
                    if (is_numeric($catFilter)) {
                        $sub->where('id', (int) $catFilter);
                    } else {
                        $code = strtoupper(str_replace(' ', '_', $catFilter));
                        $sub->where('code', $code)
                            ->orWhere('name', $catFilter);
                    }
                });
            }
        }

        if ($request->filled('capacity')) {
            $cap = (int) $request->query('capacity');
            if ($cap > 0) {
                $query->where('capacity', '>=', $cap);
            }
        }

        $defaultDate = BookingWindow::earliestBookableDateAny();
        $rawDate = trim((string) $request->query('date', ''));
        $chosenDate = $defaultDate;
        if ($rawDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            try {
                $parsed = Carbon::createFromFormat('!Y-m-d', $rawDate, 'Asia/Jakarta');
                if ($parsed && $parsed->format('Y-m-d') === $rawDate) {
                    $chosenDate = $parsed->startOfDay();
                }
            } catch (\Throwable $e) {
                $chosenDate = $defaultDate;
            }
        }
        $searchDate = $chosenDate->toDateString();

        $rawStart = trim((string) ($request->query('from') ?? $request->query('start_time') ?? $request->query('start') ?? ''));
        $rawEnd = trim((string) ($request->query('to') ?? $request->query('end_time') ?? $request->query('end') ?? ''));

        $startTime = $rawStart !== '' ? substr($rawStart, 0, 5) : null;
        $endTime = $rawEnd !== '' ? substr($rawEnd, 0, 5) : null;

        $isSearchingTime = ($startTime !== null && $endTime !== null);
        $conflictingRoomIds = [];

        if ($isSearchingTime) {
            $query->where('status', Room::AVAILABLE);

            $fmtStart = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
            $fmtEnd = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

            $conflictingRoomIds = RoomBooking::whereDate('event_date', $searchDate)
                ->whereHas('request', fn ($rq) => $rq->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
                ->where('start_time', '<', $fmtEnd)
                ->where('end_time', '>', $fmtStart)
                ->pluck('room_id')
                ->unique()
                ->toArray();

            if (! empty($conflictingRoomIds)) {
                $query->whereNotIn('id', $conflictingRoomIds);
            }
        }

        $rooms = $query->orderBy('building')->orderBy('name')->get();

        if ($isSearchingTime) {
            $reqStartMin = RoomHours::toMinutes($startTime);
            $reqEndMin = RoomHours::toMinutes($endTime);

            $rooms = $rooms->filter(function (Room $room) use ($reqStartMin, $reqEndMin) {
                if ($reqStartMin === null || $reqEndMin === null || $reqEndMin <= $reqStartMin) {
                    return false;
                }
                $hours = RoomHours::forRoom($room);
                if ($reqStartMin < $hours['open'] || $reqEndMin > $hours['close']) {
                    return false;
                }
                $maxHours = $room->max_booking_hours;
                if ($maxHours !== null && $maxHours > 0 && ($reqEndMin - $reqStartMin) > ($maxHours * 60)) {
                    return false;
                }

                return true;
            })->values();
        }

        $sortBy = trim((string) $request->query('sort', 'name'));
        if ($sortBy === 'capacity') {
            $rooms = $rooms->sortByDesc('capacity')->values();
        } elseif ($sortBy === 'building') {
            $rooms = $rooms->sortBy([['building', 'asc'], ['name', 'asc']])->values();
        } else {
            $rooms = $rooms->sortBy('name')->values();
        }

        $roomCategories = RoomCategory::orderBy('id')->get();
        $categories = $roomCategories->pluck('name', 'code')->toArray();
        $roomSummaries = $this->availabilityService->summaryForDate($rooms, $chosenDate, $readOnly);

        $bookableRooms = $rooms->filter(function (Room $room) use ($chosenDate, $roomSummaries) {
            return RoomBookability::forDate($room, $chosenDate, $roomSummaries[$room->id] ?? null);
        })->values();

        $bookableCount = $bookableRooms->count();
        $onlyBookable = ! $readOnly && (string) $request->query('bookable', '') === '1';

        if ($onlyBookable) {
            $rooms = $bookableRooms;
        }

        return compact(
            'rooms',
            'categories',
            'roomCategories',
            'isSearchingTime',
            'conflictingRoomIds',
            'searchDate',
            'chosenDate',
            'startTime',
            'endTime',
            'q',
            'sortBy',
            'readOnly',
            'roomSummaries',
            'onlyBookable',
            'bookableCount'
        );
    }
}
