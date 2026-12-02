<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HistoryAndFiltersTest extends TestCase
{
    use DatabaseTransactions;

    protected function createRequester(string $suffix = '1'): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_TEST',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        return User::create([
            'name' => "Requester Tester {$suffix}",
            'email' => "requester.hist.{$suffix}." . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081259' . str_pad($suffix, 3, '0', STR_PAD_LEFT),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081234567890',
            'is_profile_complete' => true,
        ]);
    }

    protected function createGaStaff(): User
    {
        return User::where('role', User::GA_STAFF)->first() ?? User::create([
            'name' => 'GA Staff Tester',
            'email' => 'ga.hist.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'is_profile_complete' => true,
        ]);
    }

    protected function createItdAdmin(): User
    {
        return User::where('role', User::ITD_ADMIN)->first() ?? User::create([
            'name' => 'ITD Admin Tester',
            'email' => 'itd.hist.' . uniqid() . '@uph.edu',
            'role' => User::ITD_ADMIN,
            'is_profile_complete' => true,
        ]);
    }

    protected function getOrCreateRoom(): Room
    {
        $room = Room::where('status', Room::AVAILABLE)->first();
        if ($room) {
            return $room;
        }

        $cat = RoomCategory::firstOrCreate(
            ['code' => 'CLASSROOM'],
            ['name' => 'Classroom', 'is_auditorium' => false, 'requires_checkin' => true]
        );

        return Room::create([
            'code' => 'B210A',
            'name' => 'B210A',
            'building' => 'Building B',
            'category_id' => $cat->id,
            'capacity' => 50,
            'dimensions' => '8m x 10m',
            'operating_hours' => '07:00 - 17:00 WIB',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
    }

    protected function createBookingForUser(User $user, Room $room, string $eventDate, string $eventName, string $status = RequestModel::PENDING): RoomBooking
    {
        $eventTypeId = EventType::orderBy('id')->value('id') ?? EventType::create([
            'code' => 'SEMINAR_TEST',
            'name' => 'Academic Seminar',
        ])->id;

        $req = RequestModel::create([
            'reference_no' => 'MS-2611-' . random_int(1000, 9999) . substr(uniqid(), -3),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $user->id,
            'status' => $status,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => $eventName,
            'event_type_id' => $eventTypeId,
            'description' => 'Test description',
            'participant_count' => 20,
            'event_date' => $eventDate,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
        ]);
    }

    /**
     * a) /bookings with no parameter shows only upcoming bookings; with when=past shows only past bookings.
     */
    public function test_a_bookings_default_shows_only_upcoming_and_when_past_shows_only_past(): void
    {
        $requester = $this->createRequester('a');
        $room = $this->getOrCreateRoom();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $upcomingNear = $this->createBookingForUser(
            $requester,
            $room,
            $today->copy()->addDays(2)->toDateString(),
            'Upcoming Near Workshop'
        );
        $upcomingFar = $this->createBookingForUser(
            $requester,
            $room,
            $today->copy()->addDays(7)->toDateString(),
            'Upcoming Far Symposium'
        );
        $pastRecent = $this->createBookingForUser(
            $requester,
            $room,
            $today->copy()->subDays(2)->toDateString(),
            'Past Recent Bootcamp'
        );
        $pastOlder = $this->createBookingForUser(
            $requester,
            $room,
            $today->copy()->subDays(10)->toDateString(),
            'Past Older Lecture'
        );

        $resUpcoming = $this->actingAs($requester)->get(route('bookings.index'));
        $resUpcoming->assertStatus(200);
        $resUpcoming->assertSee('Upcoming (2)', false);
        $resUpcoming->assertSee('Past (2)', false);
        $resUpcoming->assertSee('All (4)', false);
        $resUpcoming->assertSee('Upcoming Near Workshop');
        $resUpcoming->assertSee('Upcoming Far Symposium');
        $resUpcoming->assertDontSee('Past Recent Bootcamp');
        $resUpcoming->assertDontSee('Past Older Lecture');

        $upcomingItems = $resUpcoming->viewData('bookings')->items();
        $this->assertCount(2, $upcomingItems);
        $this->assertSame($upcomingNear->request_id, $upcomingItems[0]->request_id);
        $this->assertSame($upcomingFar->request_id, $upcomingItems[1]->request_id);

        $resPast = $this->actingAs($requester)->get(route('bookings.index', ['when' => 'past']));
        $resPast->assertStatus(200);
        $resPast->assertSee('Past Recent Bootcamp');
        $resPast->assertSee('Past Older Lecture');
        $resPast->assertDontSee('Upcoming Near Workshop');
        $resPast->assertDontSee('Upcoming Far Symposium');

        $pastItems = $resPast->viewData('bookings')->items();
        $this->assertCount(2, $pastItems);
        $this->assertSame($pastRecent->request_id, $pastItems[0]->request_id);
        $this->assertSame($pastOlder->request_id, $pastItems[1]->request_id);
    }

    /**
     * b) Pagination on /bookings: 11 bookings give 2 pages, and page 2 keeps when and status in its links.
     */
    public function test_b_bookings_pagination_with_11_items_gives_2_pages_and_keeps_when_and_status(): void
    {
        $requester = $this->createRequester('b');
        $room = $this->getOrCreateRoom();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        for ($i = 1; $i <= 11; $i++) {
            $this->createBookingForUser(
                $requester,
                $room,
                $today->copy()->addDays($i)->toDateString(),
                sprintf('Paginated Upcoming Event %02d', $i),
                RequestModel::APPROVED
            );
        }

        $page1 = $this->actingAs($requester)->get(route('bookings.index', [
            'when' => 'upcoming',
            'status' => 'APPROVED',
        ]));
        $page1->assertStatus(200);
        $paginator1 = $page1->viewData('bookings');
        $this->assertSame(11, $paginator1->total());
        $this->assertSame(2, $paginator1->lastPage());
        $this->assertCount(10, $paginator1->items());
        $page1->assertSee('when=upcoming', false);
        $page1->assertSee('status=APPROVED', false);

        $page2 = $this->actingAs($requester)->get(route('bookings.index', [
            'when' => 'upcoming',
            'status' => 'APPROVED',
            'page' => 2,
        ]));
        $page2->assertStatus(200);
        $paginator2 = $page2->viewData('bookings');
        $this->assertCount(1, $paginator2->items());
        $page2->assertSee('when=upcoming', false);
        $page2->assertSee('status=APPROVED', false);
    }

    /**
     * c) GET /ga/decision-history returns 200 for GA_STAFF, 403 for REQUESTER and ITD_ADMIN,
     *    and contains "Decision History" and the column header "Change".
     */
    public function test_c_ga_decision_history_role_access_control_and_english_headers(): void
    {
        $requester = $this->createRequester('c');
        $itdAdmin = $this->createItdAdmin();
        $gaStaff = $this->createGaStaff();
        $room = $this->getOrCreateRoom();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $booking = $this->createBookingForUser($requester, $room, $today, 'Header Check Event', RequestModel::APPROVED);
        StatusHistory::create([
            'request_id' => $booking->request_id,
            'from_status' => RequestModel::PENDING,
            'to_status' => RequestModel::APPROVED,
            'changed_by' => $gaStaff->id,
            'changed_at' => Carbon::now('Asia/Jakarta'),
            'reason' => 'Approved for header check',
        ]);

        $this->actingAs($requester)->get('/ga/decision-history')->assertStatus(403);
        $this->actingAs($itdAdmin)->get('/ga/decision-history')->assertStatus(403);

        $response = $this->actingAs($gaStaff)->get(route('ga.decision-history.index'));
        $response->assertStatus(200);
        $response->assertSee('Decision History');
        $response->assertSee('Audit trail of every status change made by GA Staff and the system.');
        $response->assertSee('Time (WIB)');
        $response->assertSee('Reference');
        $response->assertSee('Type');
        $response->assertSee('Event / Title');
        $response->assertSee('Room / Location');
        $response->assertSee('Change');
        $response->assertSee('By');
        $response->assertSee('Reason');
    }

    /**
     * d) /ga/decision-history filtered by status APPROVED shows only rows whose to_status is APPROVED.
     */
    public function test_d_ga_decision_history_filtered_by_status_approved_shows_only_approved_to_status(): void
    {
        $gaStaff = $this->createGaStaff();
        $requester = $this->createRequester('d');
        $room = $this->getOrCreateRoom();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $bookingApproved = $this->createBookingForUser($requester, $room, $today, 'Approved Decision Event', RequestModel::APPROVED);
        $bookingRejected = $this->createBookingForUser($requester, $room, $today, 'Rejected Decision Event', RequestModel::REJECTED);

        StatusHistory::create([
            'request_id' => $bookingApproved->request_id,
            'from_status' => RequestModel::PENDING,
            'to_status' => RequestModel::APPROVED,
            'changed_by' => $gaStaff->id,
            'changed_at' => Carbon::now('Asia/Jakarta'),
            'reason' => 'Approved by GA for testing filter',
        ]);

        StatusHistory::create([
            'request_id' => $bookingRejected->request_id,
            'from_status' => RequestModel::PENDING,
            'to_status' => RequestModel::REJECTED,
            'changed_by' => $gaStaff->id,
            'changed_at' => Carbon::now('Asia/Jakarta'),
            'reason' => 'Rejected by GA for testing filter',
        ]);

        $response = $this->actingAs($gaStaff)->get(route('ga.decision-history.index', ['status' => 'APPROVED']));
        $response->assertStatus(200);

        $histories = $response->viewData('histories');
        $this->assertGreaterThan(0, $histories->total());
        foreach ($histories as $row) {
            $this->assertSame('APPROVED', strtoupper((string) $row->to_status));
        }

        $response->assertSee('Approved Decision Event');
        $response->assertDontSee('Rejected Decision Event');
    }

    /**
     * e) The By column shows "System" when changed_by is null.
     */
    public function test_e_ga_decision_history_by_column_shows_system_when_changed_by_is_null(): void
    {
        $gaStaff = $this->createGaStaff();
        $requester = $this->createRequester('e');
        $room = $this->getOrCreateRoom();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $booking = $this->createBookingForUser($requester, $room, $today, 'System Auto Released Event', RequestModel::RELEASED);

        StatusHistory::create([
            'request_id' => $booking->request_id,
            'from_status' => RequestModel::APPROVED,
            'to_status' => RequestModel::RELEASED,
            'changed_by' => null,
            'changed_at' => Carbon::now('Asia/Jakarta')->addMinute(),
            'reason' => 'Auto-released by system after check-in window expired',
        ]);

        $response = $this->actingAs($gaStaff)->get(route('ga.decision-history.index', ['status' => 'RELEASED']));
        $response->assertStatus(200);
        $response->assertSee('System Auto Released Event');
        $response->assertSee('System');
    }

    /**
     * f) The GA dashboard does not contain the text "Bld ".
     */
    public function test_f_ga_dashboard_does_not_contain_bld_prefix_and_shows_view_for_approved(): void
    {
        $gaStaff = $this->createGaStaff();
        $requester = $this->createRequester('f');
        $room = $this->getOrCreateRoom();
        $today = Carbon::now('Asia/Jakarta')->addDays(5)->toDateString();

        $this->createBookingForUser($requester, $room, $today, 'Pending Dashboard Event', RequestModel::PENDING);
        $this->createBookingForUser($requester, $room, $today, 'Approved Dashboard Event', RequestModel::APPROVED);

        $resPending = $this->actingAs($gaStaff)->get(route('ga.dashboard', ['status' => 'PENDING']));
        $resPending->assertStatus(200);
        $resPending->assertDontSee('Bld ');
        $resPending->assertSee($room->building);
        $resPending->assertSee('Review');

        $resApproved = $this->actingAs($gaStaff)->get(route('ga.dashboard', ['status' => 'APPROVED']));
        $resApproved->assertStatus(200);
        $resApproved->assertDontSee('Bld ');
        $resApproved->assertSee($room->building);
        $resApproved->assertSee('View');
    }
}
