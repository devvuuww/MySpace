<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GaAvailabilitySearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createActors(): array
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_GASEARCH',
            'name' => 'Faculty of Information Technology',
        ]);

        $gaStaff = User::create([
            'name' => 'GA Availability Search Staff',
            'email' => 'ga.avail.search.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081258111',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081288881111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $requester = User::create([
            'name' => 'Requester Availability Search User',
            'email' => 'req.avail.search.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081258222',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081288882222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $itdAdmin = User::create([
            'name' => 'ITD Availability Search Admin',
            'email' => 'itd.avail.search.' . uniqid() . '@uph.edu',
            'role' => User::ITD_ADMIN,
            'npm_nik' => '01081258333',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081288883333',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        return [$gaStaff, $requester, $itdAdmin];
    }

    /**
     * a) GA search with a date and a time range returns only rooms free for that range.
     *    Compare the result with the Requester search for the same input: the lists must match.
     */
    public function test_a_ga_search_with_date_and_time_range_returns_only_free_rooms_and_matches_requester_search(): void
    {
        [$gaStaff, $requester] = $this->createActors();

        $b210a = Room::where('code', 'B210A')->firstOrFail();
        $b210b = Room::where('code', 'B210B')->firstOrFail();
        $b210a->update(['status' => Room::AVAILABLE, 'operating_hours' => '07:00 - 21:00']);
        $b210b->update(['status' => Room::AVAILABLE, 'operating_hours' => '07:00 - 21:00']);

        $searchDate = '2026-12-05';
        RoomBooking::whereDate('event_date', $searchDate)->delete();

        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_GAS',
            'name' => 'Seminar',
        ]);

        // Block B210A on 2026-12-05 from 09:00 to 11:00 with an APPROVED booking
        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9601',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $b210a->id,
            'event_name' => 'Blocking Session on B210A',
            'event_type_id' => $eventType->id,
            'description' => 'Blocks 10:00-12:00 search',
            'participant_count' => 25,
            'event_date' => $searchDate,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $params = [
            'date' => $searchDate,
            'from' => '10:00',
            'to' => '12:00',
        ];

        $gaRes = $this->actingAs($gaStaff)->get(route('ga.availability.index', $params));
        $gaRes->assertStatus(200);
        $gaRooms = $gaRes->viewData('rooms');

        $reqRes = $this->actingAs($requester)->get(route('rooms.index', $params));
        $reqRes->assertStatus(200);
        $reqRooms = $reqRes->viewData('rooms');

        // B210A is blocked, B210B is free
        $this->assertFalse($gaRooms->contains('id', $b210a->id));
        $this->assertTrue($gaRooms->contains('id', $b210b->id));

        // Compare GA search result with Requester search result for the same input: the lists must match
        $this->assertSame(
            $reqRooms->pluck('id')->values()->all(),
            $gaRooms->pluck('id')->values()->all()
        );
    }

    /**
     * b) GA search with category Auditorium returns only auditorium rooms.
     */
    public function test_b_ga_search_with_category_auditorium_returns_only_auditorium_rooms(): void
    {
        [$gaStaff, $requester] = $this->createActors();

        $gaRes = $this->actingAs($gaStaff)->get(route('ga.availability.index', [
            'category' => 'AUDITORIUM',
        ]));
        $gaRes->assertStatus(200);

        $gaRooms = $gaRes->viewData('rooms');
        $this->assertNotEmpty($gaRooms);

        foreach ($gaRooms as $room) {
            $this->assertSame('AUDITORIUM', $room->category->code);
        }

        $reqRes = $this->actingAs($requester)->get(route('rooms.index', [
            'category' => 'AUDITORIUM',
        ]));
        $this->assertSame(
            $reqRes->viewData('rooms')->pluck('id')->values()->all(),
            $gaRooms->pluck('id')->values()->all()
        );
    }

    /**
     * c) GA search with capacity 50 returns only rooms with capacity 50 or more.
     */
    public function test_c_ga_search_with_capacity_50_returns_only_rooms_with_capacity_50_or_more(): void
    {
        [$gaStaff, $requester] = $this->createActors();

        $gaRes = $this->actingAs($gaStaff)->get(route('ga.availability.index', [
            'capacity' => 50,
        ]));
        $gaRes->assertStatus(200);

        $gaRooms = $gaRes->viewData('rooms');
        $this->assertNotEmpty($gaRooms);

        foreach ($gaRooms as $room) {
            $this->assertGreaterThanOrEqual(50, (int) $room->capacity);
        }

        $reqRes = $this->actingAs($requester)->get(route('rooms.index', [
            'capacity' => 50,
        ]));
        $this->assertSame(
            $reqRes->viewData('rooms')->pluck('id')->values()->all(),
            $gaRooms->pluck('id')->values()->all()
        );
    }

    /**
     * d) Search requires the Search button or Enter. Submitting with an empty form shows all rooms.
     */
    public function test_d_search_requires_search_button_or_enter_and_empty_form_shows_all_rooms(): void
    {
        [$gaStaff] = $this->createActors();
        $totalRoomsCount = Room::count();

        $gaRes = $this->actingAs($gaStaff)->get(route('ga.availability.index', [
            'q' => '',
            'date' => '',
            'from' => '',
            'to' => '',
            'category' => '',
            'capacity' => '',
        ]));

        $gaRes->assertStatus(200);
        $gaRooms = $gaRes->viewData('rooms');
        $this->assertCount($totalRoomsCount, $gaRooms);

        // Form has a submit Search button and no auto-submit onchange/oninput handlers on filter fields
        $html = $gaRes->getContent();
        $gaRes->assertSee('id="roomsSearchBtn"', false);
        $this->assertDoesNotMatchRegularExpression('/id="filter_(?:q|date|from|to|category|capacity|sort)"[^>]*on(?:input|change)=/i', $html);
    }

    /**
     * e) On GA, a past date shows its real pending and approved blocks, and clicking it does not create or change anything.
     */
    public function test_e_on_ga_past_date_shows_real_pending_and_approved_blocks_and_is_view_only(): void
    {
        [$gaStaff, $requester] = $this->createActors();

        $room = Room::where('code', 'B210A')->firstOrFail();
        $room->update(['status' => Room::AVAILABLE, 'operating_hours' => '07:00 - 21:00']);
        $pastDate = '2026-11-20'; // Past date relative to 2026-11-28
        $room->roomBookings()->whereDate('event_date', $pastDate)->delete();

        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_PAST',
            'name' => 'Seminar',
        ]);

        // Create an APPROVED booking (09:00–11:00) and a PENDING booking (13:00–15:00) on the past date
        $approvedReq = RequestModel::create([
            'reference_no' => 'MS-2611-9602',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::parse('2026-11-15 09:00:00', 'Asia/Jakarta'),
        ]);
        $approvedBooking = RoomBooking::create([
            'request_id' => $approvedReq->id,
            'room_id' => $room->id,
            'event_name' => 'Past Approved Lecture',
            'event_type_id' => $eventType->id,
            'description' => 'Past approved session',
            'participant_count' => 30,
            'event_date' => $pastDate,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::LECTURER,
            'room_setup' => 'Classroom',
        ]);

        $pendingReq = RequestModel::create([
            'reference_no' => 'MS-2611-9603',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::parse('2026-11-15 10:00:00', 'Asia/Jakarta'),
        ]);
        $pendingBooking = RoomBooking::create([
            'request_id' => $pendingReq->id,
            'room_id' => $room->id,
            'event_name' => 'Past Pending Study Group',
            'event_type_id' => $eventType->id,
            'description' => 'Past pending session',
            'participant_count' => 20,
            'event_date' => $pastDate,
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $beforeRequestsCount = RequestModel::count();
        $beforeBookingsCount = RoomBooking::count();

        // View the past date on GA availability detail page
        $gaShowRes = $this->actingAs($gaStaff)->get(route('ga.availability.show', [
            'room' => $room->id,
            'date' => $pastDate,
        ]));
        $gaShowRes->assertStatus(200);

        // Calendar marks 2026-11-20 with real status ('pending') and muted past attribute (data-cal-past="1")
        $calendarData = $gaShowRes->viewData('calendarData');
        $daysByDate = collect($calendarData['days'])->keyBy('date');
        $this->assertSame('pending', $daysByDate->get($pastDate)['status']);
        $this->assertTrue($daysByDate->get($pastDate)['is_past']);
        $this->assertSame('available', $daysByDate->get('2026-11-21')['status']);

        // Timeline shows the real pending and approved blocks with review links in muted past timeline style
        $gaShowRes->assertSee('data-cal-past="1"', false);
        $gaShowRes->assertSee('data-past-timeline="1"', false);
        $gaShowRes->assertSee('Past Approved Lecture');
        $gaShowRes->assertSee('Past Pending Study Group');
        $gaShowRes->assertSee(route('ga.bookings.review', $approvedBooking), false);
        $gaShowRes->assertSee(route('ga.bookings.review', $pendingBooking), false);

        // Also test clicking the past date via the AJAX rooms.day endpoint (?date=2026-11-20&ga=1)
        $dayJsonRes = $this->actingAs($gaStaff)->getJson(route('rooms.day', [
            'room' => $room->id,
            'date' => $pastDate,
            'ga' => 1,
        ]));
        $dayJsonRes->assertStatus(200);
        $dayJsonRes->assertJsonPath('bookable', true);
        $dayJsonRes->assertJsonPath('is_past', true);
        $this->assertCount(2, $dayJsonRes->json('blocks'));

        // Nothing was created or changed in the database
        $this->assertSame($beforeRequestsCount, RequestModel::count());
        $this->assertSame($beforeBookingsCount, RoomBooking::count());
    }

    /**
     * f) On the Requester calendar, a past date is still closed and not selectable.
     */
    public function test_f_on_requester_calendar_past_date_is_still_closed_and_not_selectable(): void
    {
        [, $requester] = $this->createActors();
        $room = Room::where('code', 'B210A')->firstOrFail();
        $room->update(['status' => Room::AVAILABLE, 'lead_time_days' => 3]);

        $reqShowRes = $this->actingAs($requester)->get(route('rooms.show', [
            'room' => $room->id,
            'month' => '2026-11',
        ]));
        $reqShowRes->assertStatus(200);

        $calendarData = $reqShowRes->viewData('calendarData');
        $daysByDate = collect($calendarData['days'])->keyBy('date');

        $this->assertSame('closed_past', $daysByDate->get('2026-11-20')['status']);
        $this->assertFalse($daysByDate->get('2026-11-20')['bookable']);
        $this->assertSame('closed_past', $daysByDate->get('2026-11-27')['status']);
        $this->assertFalse($daysByDate->get('2026-11-27')['bookable']);

        // Past dates are rendered as disabled spans with data-cal-closed="1", not selectable links
        $reqShowRes->assertSee('data-cal-day="2026-11-20"', false);
        $reqShowRes->assertSee('data-day-status="closed_past"', false);
        $reqShowRes->assertDontSee('date=2026-11-20', false);
    }

    /**
     * g) REQUESTER and ITD_ADMIN still get 403 on the GA routes.
     */
    public function test_g_requester_and_itd_admin_still_get_403_on_ga_routes(): void
    {
        [, $requester, $itdAdmin] = $this->createActors();
        $room = Room::where('code', 'B210A')->firstOrFail();

        $this->actingAs($requester)->get(route('ga.availability.index'))->assertStatus(403);
        $this->actingAs($requester)->get(route('ga.availability.show', $room))->assertStatus(403);

        $this->actingAs($itdAdmin)->get(route('ga.availability.index'))->assertStatus(403);
        $this->actingAs($itdAdmin)->get(route('ga.availability.show', $room))->assertStatus(403);
    }
}
