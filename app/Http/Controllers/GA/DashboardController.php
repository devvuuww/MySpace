<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\BannerRequest;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Services\UrgencyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, UrgencyService $urgencyService): View
    {
        $rawStatus = $request->query('status', RequestModel::PENDING);
        $statusFilter = strtolower($rawStatus) === 'all' ? 'all' : strtoupper($rawStatus);
        $dateFilter = $request->query('date');
        $roomFilter = $request->query('room_id');
        $typeFilter = $request->query('type');
        $activeTab = $request->query('tab', 'bookings');

        $metrics = $urgencyService->getDashboardUrgencySummary();

        // 1. Query Room Bookings
        $bookingsQuery = RoomBooking::with(['room.category', 'request.requester', 'classroomVerification'])
            ->orderBy('event_date', 'asc');

        if ($statusFilter !== 'all') {
            $bookingsQuery->whereHas('request', fn ($q) => $q->where('status', $statusFilter));
        }

        if ($dateFilter) {
            $bookingsQuery->whereDate('event_date', $dateFilter);
        }

        if ($roomFilter) {
            $bookingsQuery->where('room_id', $roomFilter);
        }

        if ($typeFilter) {
            $bookingsQuery->whereHas('room.category', function ($q) use ($typeFilter) {
                $q->where('code', strtoupper($typeFilter))
                    ->orWhere('name', 'like', "%{$typeFilter}%");
            });
        }

        $bookings = $bookingsQuery->paginate(15, ['*'], 'bookings_page')->withQueryString();

        $now = Carbon::now('Asia/Jakarta');
        foreach ($bookings as $b) {
            $b->urgency = $urgencyService->calculateUrgency($b->room?->category, $b->event_date);
            $b->age_days = $b->submitted_at ? (int) $b->submitted_at->diffInDays($now) : 0;

            $hasNoShowFlag = $b->flagged_at && ! $b->verification_result;
            $hasSetupConflict = RoomBooking::where('room_id', $b->room_id)
                ->whereDate('event_date', $b->event_date)
                ->where('request_id', '!=', $b->request_id)
                ->whereHas('request', fn ($q) => $q->where('status', RequestModel::APPROVED))
                ->where('room_setup', '!=', $b->room_setup)
                ->exists();

            $b->is_flagged = $hasNoShowFlag || $hasSetupConflict;
            $b->flag_reason = $hasNoShowFlag ? 'No-Show Check-In Flag' : ($hasSetupConflict ? 'Room Setup Conflict' : null);
        }

        // 2. Query Banner Requests
        $bannersQuery = BannerRequest::with(['request.requester', 'bannerType', 'bannerLocation'])
            ->orderBy('start_date', 'asc');

        if ($statusFilter !== 'all') {
            $bannersQuery->whereHas('request', fn ($q) => $q->where('status', $statusFilter));
        }

        if ($dateFilter) {
            $bannersQuery->whereDate('start_date', '<=', $dateFilter)
                ->whereDate('end_date', '>=', $dateFilter);
        }

        $banners = $bannersQuery->paginate(15, ['*'], 'banners_page')->withQueryString();

        foreach ($banners as $bnr) {
            $bnr->urgency = $urgencyService->calculateUrgency('BANNER', $bnr->start_date);
            $bnr->age_days = $bnr->submitted_at ? (int) $bnr->submitted_at->diffInDays($now) : 0;
            $bnr->is_flagged = false;
        }

        $rooms = Room::where('status', Room::AVAILABLE)->orderBy('building')->orderBy('name')->get();
        $roomCategories = \App\Models\RoomCategory::orderBy('id')->get();

        return view('ga.dashboard', compact(
            'metrics',
            'bookings',
            'banners',
            'rooms',
            'roomCategories',
            'statusFilter',
            'dateFilter',
            'roomFilter',
            'typeFilter',
            'activeTab'
        ));
    }
}
