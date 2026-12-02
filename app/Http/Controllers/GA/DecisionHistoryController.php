<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Models\StatusHistory;
use App\Models\User;
use App\Support\LikeQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DecisionHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $q = LikeQuery::normalize($request->query('q'));

        $rawType = trim((string) $request->query('type', 'all'));
        $typeUpper = strtoupper($rawType);
        if (in_array($typeUpper, ['ROOM', RequestModel::ROOM_BOOKING], true)) {
            $typeFilter = 'ROOM';
        } elseif (in_array($typeUpper, ['BANNER', RequestModel::BANNER_REQUEST], true)) {
            $typeFilter = 'BANNER';
        } else {
            $typeFilter = 'all';
        }

        $rawStatus = trim((string) $request->query('status', 'all'));
        $statusFilter = (strtolower($rawStatus) === 'all' || $rawStatus === '')
            ? 'all'
            : strtoupper($rawStatus);

        $validStatuses = [
            RequestModel::PENDING,
            RequestModel::APPROVED,
            RequestModel::REJECTED,
            RequestModel::CANCELLED,
            RequestModel::RELEASED,
        ];

        $fromFilter = trim((string) $request->query('from', ''));
        $toFilter = trim((string) $request->query('to', ''));
        $byFilter = trim((string) $request->query('by', $request->query('changed_by', '')));

        $totalCount = StatusHistory::join('requests', 'status_histories.request_id', '=', 'requests.id')->count();

        $query = StatusHistory::query()
            ->select([
                'status_histories.*',
                'requests.reference_no',
                'requests.request_type',
                'room_bookings.event_name as booking_event_name',
                'rooms.name as room_name',
                'banner_requests.title as banner_title',
                'banner_locations.name as banner_location_name',
                'actor.name as actor_name',
            ])
            ->join('requests', 'status_histories.request_id', '=', 'requests.id')
            ->leftJoin('room_bookings', 'requests.id', '=', 'room_bookings.request_id')
            ->leftJoin('rooms', 'room_bookings.room_id', '=', 'rooms.id')
            ->leftJoin('banner_requests', 'requests.id', '=', 'banner_requests.request_id')
            ->leftJoin('banner_locations', 'banner_requests.banner_location_id', '=', 'banner_locations.id')
            ->leftJoin('users as actor', 'status_histories.changed_by', '=', 'actor.id');

        if ($typeFilter === 'ROOM') {
            $query->where('requests.request_type', RequestModel::ROOM_BOOKING);
        } elseif ($typeFilter === 'BANNER') {
            $query->where('requests.request_type', RequestModel::BANNER_REQUEST);
        }

        if (in_array($statusFilter, $validStatuses, true)) {
            $query->where('status_histories.to_status', $statusFilter);
        }

        if ($fromFilter !== '') {
            $query->whereDate('status_histories.changed_at', '>=', $fromFilter);
        }

        if ($toFilter !== '') {
            $query->whereDate('status_histories.changed_at', '<=', $toFilter);
        }

        if ($byFilter !== '' && strtolower($byFilter) !== 'all') {
            $query->where('status_histories.changed_by', (int) $byFilter);
        }

        if ($q !== '') {
            $pattern = LikeQuery::containsPattern($q);
            $query->where(function ($sub) use ($pattern) {
                $sub->whereRaw("requests.reference_no LIKE ? ESCAPE '\\\\'", [$pattern])
                    ->orWhereRaw("room_bookings.event_name LIKE ? ESCAPE '\\\\'", [$pattern])
                    ->orWhereRaw("banner_requests.title LIKE ? ESCAPE '\\\\'", [$pattern])
                    ->orWhereRaw("rooms.name LIKE ? ESCAPE '\\\\'", [$pattern])
                    ->orWhereRaw("banner_locations.name LIKE ? ESCAPE '\\\\'", [$pattern])
                    ->orWhereRaw("actor.name LIKE ? ESCAPE '\\\\'", [$pattern])
                    ->orWhereRaw("status_histories.reason LIKE ? ESCAPE '\\\\'", [$pattern]);
            });
        }

        $histories = $query
            ->orderByDesc('status_histories.changed_at')
            ->orderByDesc('status_histories.id')
            ->paginate(20)
            ->withQueryString();

        $filteredCount = $histories->total();
        $hasActiveSearchOrFilter = ($q !== '')
            || ($typeFilter !== 'all')
            || in_array($statusFilter, $validStatuses, true)
            || ($fromFilter !== '')
            || ($toFilter !== '')
            || ($byFilter !== '' && strtolower($byFilter) !== 'all');

        $gaUsers = User::where('role', User::GA_STAFF)->orderBy('name')->get();

        return view('ga.decision-history.index', compact(
            'histories',
            'gaUsers',
            'q',
            'typeFilter',
            'statusFilter',
            'fromFilter',
            'toFilter',
            'byFilter',
            'totalCount',
            'filteredCount',
            'hasActiveSearchOrFilter'
        ));
    }

    public function show(int|string $request): View
    {
        $requestModel = RequestModel::with([
            'requester.facultyUnit',
            'reviewer',
            'documents',
            'statusHistories.changedByUser',
            'roomBooking.room.category',
            'roomBooking.eventType',
            'roomBooking.activities',
            'roomBooking.bookingEquipments.equipmentItem',
            'roomBooking.auditoriumRequirement',
            'roomBooking.vendorInfo',
            'roomBooking.setupResponse.proposer',
            'bannerRequest.bannerType',
            'bannerRequest.bannerLocation',
        ])->findOrFail($request);

        $isRoomBooking = $requestModel->request_type === RequestModel::ROOM_BOOKING && $requestModel->roomBooking !== null;
        $booking = $requestModel->roomBooking;
        $banner = $requestModel->bannerRequest;
        $statusHistories = $requestModel->statusHistories
            ->sortByDesc(fn ($h) => ($h->changed_at?->timestamp ?? 0) . '-' . str_pad((string) $h->id, 10, '0', STR_PAD_LEFT))
            ->values();

        return view('ga.decision-history.show', compact(
            'requestModel',
            'isRoomBooking',
            'booking',
            'banner',
            'statusHistories'
        ));
    }
}
