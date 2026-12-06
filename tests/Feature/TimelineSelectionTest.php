<?php

namespace Tests\Feature;

use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\User;
use App\Services\BookingTimeRules;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TimelineSelectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createRequester(string $name = 'Timeline Test Requester'): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_TL',
            'name' => 'Faculty of Information Technology',
        ]);

        return User::create([
            'name' => $name,
            'email' => 'req.timeline.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081257001',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081277770001',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);
    }

    protected function getOrCreateClassroom(string $code = 'B210A', string $operatingHours = '07:00 - 21:00'): Room
    {
        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::firstOrCreate(
                ['code' => 'CLASSROOM'],
                ['name' => 'Classroom', 'default_lead_days' => 3, 'is_auditorium' => false, 'requires_checkin' => true]
            );

        $room = Room::where('code', $code)->first() ?? Room::create([
            'code' => $code,
            'name' => $code . ' - THEORY CLASSROOM',
            'building' => 'Building B',
            'category_id' => $category->id,
            'capacity' => 50,
            'dimensions' => '9.0 m x 9.9 m',
            'operating_hours' => $operatingHours,
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        $room->update([
            'operating_hours' => $operatingHours,
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
        $room->roomBookings()->delete();

        return $room;
    }

    protected function buildBookingPayload(User $requester, Room $room, array $overrides = []): array
    {
        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_TL',
            'name' => 'Seminar',
        ]);
        $activity = EventActivity::orderBy('id')->first() ?? EventActivity::create([
            'code' => 'PRESENTATION_TL',
            'name' => 'Presentation',
        ]);

        return array_merge([
            'room_id' => $room->id,
            'name' => $requester->name,
            'npm_nik' => $requester->npm_nik,
            'faculty_unit_id' => $requester->faculty_unit_id,
            'phone' => $requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Timeline Selection Event ' . uniqid(),
            'event_type_id' => $eventType->id,
            'activities' => [$activity->name],
            'description' => 'Timeline selection test booking',
            'participant_count' => 10,
            'event_date' => '2026-12-05',
            'start_time' => '10:00',
            'end_time' => '10:30',
            'room_setup' => 'Classroom',
            'has_vendor' => false,
            'room_permission_form' => UploadedFile::fake()->create('permission.pdf', 120, 'application/pdf'),
        ], $overrides);
    }

    /**
     * a) On first load with no query string, no start or end is selected, and Book slot is disabled.
     */
    public function test_a_on_first_load_with_no_query_string_no_start_or_end_is_selected_and_book_slot_is_disabled(): void
    {
        $requester = $this->createRequester();
        $room = $this->getOrCreateClassroom('B210A');

        $response = $this->actingAs($requester)->get(route('rooms.show', $room));
        $response->assertStatus(200);

        $response->assertSee('Pilih jam mulai dan selesai untuk melanjutkan.');
        $response->assertDontSee('data-selected="1"', false);
        $response->assertSee('id="selected_start_time" value=""', false);
        $response->assertSee('id="selected_end_time" value=""', false);

        // Book slot button has disabled attribute
        $this->assertMatchesRegularExpression('/<button[^>]*id="bookSlotBtn"[^>]*disabled/s', $response->getContent());
    }

    /**
     * b) The start select has no option inside an approved 09:00–11:00 block on the same date.
     */
    public function test_b_start_select_has_no_enabled_option_inside_approved_09_00_to_11_00_block(): void
    {
        $owner = $this->createRequester('ApprovedOwner');
        $requester = $this->createRequester('ViewerRequester');
        $room = $this->getOrCreateClassroom('B210A');
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_TLB', 'name' => 'Seminar']);

        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9701',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => 'Morning Approved Block',
            'event_type_id' => $eventType->id,
            'description' => 'Approved 09:00-11:00',
            'participant_count' => 25,
            'event_date' => '2026-12-05',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $response = $this->actingAs($requester)->get(route('rooms.show', [
            'room' => $room->id,
            'date' => '2026-12-05',
        ]));
        $response->assertStatus(200);

        $dayData = $response->viewData('dayData');
        $startOptions = collect($dayData['time_rules_matrix']['start_options'])->keyBy('time');

        // 09:00, 09:30, 10:00, 10:30 are inside the 09:00–11:00 block and must be disabled with no valid ends
        foreach (['09:00', '09:30', '10:00', '10:30'] as $blockedStart) {
            $this->assertTrue($startOptions->get($blockedStart)['disabled'], "Expected start {$blockedStart} to be disabled.");
            $this->assertEmpty($startOptions->get($blockedStart)['valid_ends']);
            $this->assertMatchesRegularExpression(
                '/<option\s+value="' . preg_quote($blockedStart, '/') . '"\s+disabled>/s',
                $response->getContent()
            );
        }

        // 08:30 and 11:00 are outside the block and enabled
        $this->assertFalse($startOptions->get('08:30')['disabled']);
        $this->assertFalse($startOptions->get('11:00')['disabled']);
    }

    /**
     * c) For start 11:00, the end select has no option after the next pending block's start.
     */
    public function test_c_for_start_11_00_end_select_has_no_option_after_next_pending_block_start(): void
    {
        $owner = $this->createRequester('PendingOwner');
        $requester = $this->createRequester('ViewerRequesterC');
        $room = $this->getOrCreateClassroom('B210A');
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_TLC', 'name' => 'Seminar']);

        // Pending block at 13:00–15:00 on 2026-12-05
        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9702',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => 'Afternoon Pending Block',
            'event_type_id' => $eventType->id,
            'description' => 'Pending 13:00-15:00',
            'participant_count' => 25,
            'event_date' => '2026-12-05',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $response = $this->actingAs($requester)->get(route('rooms.show', [
            'room' => $room->id,
            'date' => '2026-12-05',
            'start' => '11:00',
        ]));
        $response->assertStatus(200);

        $dayData = $response->viewData('dayData');
        $startOptions = collect($dayData['time_rules_matrix']['start_options'])->keyBy('time');
        $validEndsFor11 = collect($startOptions->get('11:00')['valid_ends'])->pluck('time')->values()->all();

        // Only 11:30, 12:00, 12:30, 13:00 are valid ends for start 11:00 (none after 13:00)
        $this->assertSame(['11:30', '12:00', '12:30', '13:00'], $validEndsFor11);
        $this->assertNotContains('13:30', $validEndsFor11);
        $this->assertNotContains('14:00', $validEndsFor11);
    }

    /**
     * d) A selection of 30 minutes is accepted. A selection of 15 minutes is rejected as not on a 30-minute mark.
     */
    public function test_d_30_minutes_is_accepted_and_15_minutes_is_rejected_as_not_on_30_minute_mark(): void
    {
        $requester = $this->createRequester();
        $room = $this->getOrCreateClassroom('B210A');
        $rules = app(BookingTimeRules::class);

        $this->assertNull($rules->validate($room, '10:00', '10:30', null, '2026-12-05'));
        $this->assertSame(
            'Start and end must be on a 30-minute mark.',
            $rules->validate($room, '10:00', '10:15', null, '2026-12-05')
        );

        // Submit 30-minute booking -> accepted
        $okPayload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Accepted 30 Min Timeline Booking',
            'start_time' => '10:00',
            'end_time' => '10:30',
        ]);
        $okRes = $this->actingAs($requester)->post(route('bookings.store'), $okPayload);
        $okRes->assertSessionHasNoErrors();
        $this->assertNotNull(RoomBooking::where('event_name', 'Accepted 30 Min Timeline Booking')->first());

        // Submit 15-minute booking -> rejected
        $failPayload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Rejected 15 Min Timeline Booking',
            'start_time' => '11:00',
            'end_time' => '11:15',
        ]);
        $failRes = $this->actingAs($requester)->post(route('bookings.store'), $failPayload);
        $failRes->assertSessionHasErrors('start_time');
        $this->assertSame('Start and end must be on a 30-minute mark.', session('errors')->first('start_time'));
    }

    /**
     * e) D503: 09:00–12:00 is rejected, 09:00–11:00 is accepted.
     */
    public function test_e_d503_rejects_09_00_to_12_00_and_accepts_09_00_to_11_00(): void
    {
        $requester = $this->createRequester();
        $d503 = Room::where('code', 'D503')->first() ?? $this->getOrCreateClassroom('D503', '08:00 - 20:00');
        $d503->update([
            'capacity' => 15,
            'operating_hours' => '08:00 - 20:00',
            'facility_rules' => 'Usage is limited to a maximum of 2 hours per booking session.',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
        $d503->roomBookings()->delete();

        $rules = app(BookingTimeRules::class);
        $this->assertSame(
            'This room allows at most 2 hours per booking.',
            $rules->validate($d503, '09:00', '12:00', null, '2026-12-05')
        );
        $this->assertNull($rules->validate($d503, '09:00', '11:00', null, '2026-12-05'));

        // 09:00–12:00 rejected on server
        $failRes = $this->actingAs($requester)->post(route('bookings.store'), $this->buildBookingPayload($requester, $d503, [
            'event_name' => 'D503 Three Hours Rejected',
            'participant_count' => 10,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]));
        $failRes->assertSessionHasErrors('start_time');
        $this->assertSame('This room allows at most 2 hours per booking.', session('errors')->first('start_time'));

        // 09:00–11:00 accepted on server
        $okRes = $this->actingAs($requester)->post(route('bookings.store'), $this->buildBookingPayload($requester, $d503, [
            'event_name' => 'D503 Two Hours Accepted',
            'participant_count' => 10,
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]));
        $okRes->assertSessionHasNoErrors();
        $this->assertNotNull(RoomBooking::where('event_name', 'D503 Two Hours Accepted')->first());
    }

    /**
     * f) The timeline shows Closed outside operating hours.
     */
    public function test_f_timeline_shows_closed_outside_operating_hours(): void
    {
        $requester = $this->createRequester();
        $room = $this->getOrCreateClassroom('B210A', '07:00 - 21:00');

        $response = $this->actingAs($requester)->get(route('rooms.show', [
            'room' => $room->id,
            'date' => '2026-12-05',
        ]));
        $response->assertStatus(200);

        $response->assertSee('data-timeline-closed="before"', false);
        $response->assertSee('data-timeline-closed="after"', false);
        $response->assertSee('Closed');
        $response->assertSee('data-hour-tick="07:00"', false);
        $response->assertSee('data-hour-tick="09:00"', false);
    }

    /**
     * g) The server still rejects an overlapping submission, even when the UI is bypassed.
     */
    public function test_g_server_still_rejects_overlapping_submission_when_ui_is_bypassed(): void
    {
        $owner = $this->createRequester('FirstBooker');
        $attacker = $this->createRequester('BypassRequester');
        $room = $this->getOrCreateClassroom('B210A');
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_TLG', 'name' => 'Seminar']);

        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9703',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => 'Existing Approved 10 to 12',
            'event_type_id' => $eventType->id,
            'description' => 'Existing booking',
            'participant_count' => 25,
            'event_date' => '2026-12-05',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        // Directly POST an overlapping booking (11:00–13:00) bypassing the UI dropdowns
        $bypassPayload = $this->buildBookingPayload($attacker, $room, [
            'event_name' => 'Direct Post Overlapping Booking',
            'event_date' => '2026-12-05',
            'start_time' => '11:00',
            'end_time' => '13:00',
        ]);

        $response = $this->actingAs($attacker)->post(route('bookings.store'), $bypassPayload);
        $response->assertSessionHasErrors('start_time');
        $this->assertSame('This time overlaps another booking. Choose another time.', session('errors')->first('start_time'));
        $this->assertNull(RoomBooking::where('event_name', 'Direct Post Overlapping Booking')->first());
    }
}
