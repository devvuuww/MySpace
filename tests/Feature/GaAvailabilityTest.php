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
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GaAvailabilityTest extends TestCase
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

    protected function createUsersAndClassroom(): array
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_AVAIL',
            'name' => 'Faculty of Information Technology',
        ]);

        $gaStaff = User::create([
            'name' => 'GA Availability Staff',
            'email' => 'ga.avail.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081251111',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081200001111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $requester = User::create([
            'name' => 'Requester Availability User',
            'email' => 'req.avail.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081252222',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081200002222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $itdAdmin = User::create([
            'name' => 'ITD Availability Admin',
            'email' => 'itd.avail.' . uniqid() . '@uph.edu',
            'role' => User::ITD_ADMIN,
            'npm_nik' => '01081253333',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081200003333',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::firstOrCreate(
                ['code' => 'CLASSROOM'],
                ['name' => 'Classroom', 'default_lead_days' => 3, 'is_auditorium' => false, 'requires_checkin' => true]
            );

        $room = Room::where('code', 'B210A')->first() ?? Room::create([
            'code' => 'B210A',
            'name' => 'B210A',
            'building' => 'Building B',
            'category_id' => $category->id,
            'capacity' => 50,
            'dimensions' => '8m x 10m',
            'operating_hours' => '07:00 - 17:00 WIB',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        $room->update([
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
        $room->roomBookings()->delete();

        return [$gaStaff, $requester, $itdAdmin, $room];
    }

    /**
     * a) GA_STAFF gets 200 on /ga/availability and /ga/availability/{room}.
     */
    public function test_a_ga_staff_gets_200_on_ga_availability_index_and_show(): void
    {
        [$gaStaff, , , $room] = $this->createUsersAndClassroom();

        $indexRes = $this->actingAs($gaStaff)->get(route('ga.availability.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee($room->name);

        $showRes = $this->actingAs($gaStaff)->get(route('ga.availability.show', $room));
        $showRes->assertStatus(200);
        $showRes->assertSee($room->name);
        $showRes->assertSee('Read-only view for GA Staff.');
    }

    /**
     * b) REQUESTER and ITD_ADMIN get 403 on both GA routes.
     */
    public function test_b_requester_and_itd_admin_get_403_on_both_ga_availability_routes(): void
    {
        [, $requester, $itdAdmin, $room] = $this->createUsersAndClassroom();

        $this->actingAs($requester)->get(route('ga.availability.index'))->assertStatus(403);
        $this->actingAs($requester)->get(route('ga.availability.show', $room))->assertStatus(403);

        $this->actingAs($itdAdmin)->get(route('ga.availability.index'))->assertStatus(403);
        $this->actingAs($itdAdmin)->get(route('ga.availability.show', $room))->assertStatus(403);
    }

    /**
     * c) GA page for a classroom in December 2026 shows December 1 as available, not closed_window (GA is not limited).
     */
    public function test_c_ga_page_in_december_2026_shows_december_1_as_available_and_is_not_limited_by_window(): void
    {
        [$gaStaff, , , $room] = $this->createUsersAndClassroom();

        // Even with lead_time_days = 10 (where Dec 1 would be closed_lead_time for Requester) and Dec 31 (> 1 month window):
        $room->update(['lead_time_days' => 10]);

        $response = $this->actingAs($gaStaff)->get(route('ga.availability.show', [
            'room' => $room->id,
            'month' => '2026-12',
        ]));

        $response->assertStatus(200);
        $response->assertSee('December 2026');
        $response->assertSee('data-cal-day="2026-12-01"', false);
        $response->assertSee('data-day-status="available"', false);

        $calendarData = $response->viewData('calendarData');
        $daysByDate = collect($calendarData['days'])->keyBy('date');

        $this->assertSame('available', $daysByDate->get('2026-12-01')['status']);
        $this->assertSame('available', $daysByDate->get('2026-12-29')['status']);
        $this->assertSame('available', $daysByDate->get('2026-12-31')['status']);
    }

    /**
     * d) GA page shows past dates with their real slot statuses and muted past-date styling.
     */
    public function test_d_ga_page_shows_past_dates_as_closed_past(): void
    {
        [$gaStaff, , , $room] = $this->createUsersAndClassroom();

        $response = $this->actingAs($gaStaff)->get(route('ga.availability.show', [
            'room' => $room->id,
            'month' => '2026-11',
        ]));

        $response->assertStatus(200);
        $response->assertSee('November 2026');
        $response->assertSee('data-cal-day="2026-11-27"', false);
        $response->assertSee('data-cal-past="1"', false);

        $calendarData = $response->viewData('calendarData');
        $daysByDate = collect($calendarData['days'])->keyBy('date');

        $this->assertSame('available', $daysByDate->get('2026-11-01')['status']);
        $this->assertTrue($daysByDate->get('2026-11-01')['is_past']);
        $this->assertSame('available', $daysByDate->get('2026-11-27')['status']);
        $this->assertTrue($daysByDate->get('2026-11-27')['is_past']);
        $this->assertSame('available', $daysByDate->get('2026-11-28')['status']);
        $this->assertFalse($daysByDate->get('2026-11-28')['is_past']);
    }

    /**
     * e) The GA room detail page does not contain "Book slot", "Click to select", or a link to /rooms/{id}/book.
     */
    public function test_e_ga_room_detail_page_is_read_only_without_book_slot_or_click_to_select(): void
    {
        [$gaStaff, , , $room] = $this->createUsersAndClassroom();

        $response = $this->actingAs($gaStaff)->get(route('ga.availability.show', [
            'room' => $room->id,
            'date' => '2026-12-01',
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('Book slot');
        $response->assertDontSee('Click to select');
        $response->assertDontSee('/rooms/' . $room->id . '/book', false);
        $response->assertDontSee(route('bookings.create', $room), false);
    }

    /**
     * f) The Requester room detail page still contains "Book slot" and time selection controls for the same room and date.
     */
    public function test_f_requester_room_detail_page_still_contains_book_slot_and_click_to_select(): void
    {
        [, $requester, , $room] = $this->createUsersAndClassroom();

        $response = $this->actingAs($requester)->get(route('rooms.show', [
            'room' => $room->id,
            'date' => '2026-12-01',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Book slot');
        $response->assertSee('id="startTimeSelect"', false);
        $response->assertSee('id="endTimeSelect"', false);
        $response->assertSee(route('bookings.create', $room), false);
    }

    /**
     * g) A Pending slot on the GA page links to the GA review page for that booking.
     */
    public function test_g_pending_slot_on_ga_page_links_to_ga_review_page(): void
    {
        [$gaStaff, $requester, , $room] = $this->createUsersAndClassroom();

        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_AVAIL',
            'name' => 'Academic Seminar',
        ]);

        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9401',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $booking = RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => 'GA Timeline Pending Review Event',
            'event_type_id' => $eventType->id,
            'description' => 'Pending booking on timeline',
            'participant_count' => 25,
            'event_date' => '2026-12-02',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $response = $this->actingAs($gaStaff)->get(route('ga.availability.show', [
            'room' => $room->id,
            'date' => '2026-12-02',
        ]));

        $response->assertStatus(200);
        $response->assertSee(route('ga.bookings.review', $booking), false);
        $response->assertSee('GA Timeline Pending Review Event');
    }

    /**
     * h) A GA user cannot submit a booking: POST /bookings returns 403 for GA_STAFF.
     */
    public function test_h_ga_user_cannot_submit_booking_and_gets_403(): void
    {
        [$gaStaff, , , $room] = $this->createUsersAndClassroom();

        $response = $this->actingAs($gaStaff)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'name' => $gaStaff->name,
            'npm_nik' => $gaStaff->npm_nik,
            'faculty_unit_id' => $gaStaff->faculty_unit_id,
            'phone' => $gaStaff->phone,
            'requester_type' => 'STAFF',
            'event_name' => 'Unauthorized GA Booking Attempt',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'GA should not be able to submit bookings',
            'participant_count' => 20,
            'event_date' => '2026-12-05',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => false,
            'room_permission_form' => UploadedFile::fake()->create('perm.pdf', 100, 'application/pdf'),
        ]);

        $response->assertStatus(403);
    }

    /**
     * i) The GA sidebar contains "Availability" directly after "Dashboard". The Requester sidebar does not contain it.
     */
    public function test_i_ga_sidebar_contains_availability_directly_after_dashboard_and_requester_sidebar_does_not(): void
    {
        [$gaStaff, $requester, , $room] = $this->createUsersAndClassroom();

        $gaRes = $this->actingAs($gaStaff)->get(route('ga.dashboard'));
        $gaRes->assertStatus(200);
        $gaHtml = $gaRes->getContent();

        $this->assertMatchesRegularExpression(
            '/<span>Dashboard<\/span>.*?<a[^>]*href="' . preg_quote(route('ga.availability.index'), '/') . '"[^>]*>\s*Availability\s*<\/a>.*?<span>Verify Classrooms<\/span>/s',
            $gaHtml
        );

        $reqRes = $this->actingAs($requester)->get(route('rooms.index', ['view' => 'grid']));
        $reqRes->assertStatus(200);
        $reqRes->assertDontSee(route('ga.availability.index'), false);
    }
}
