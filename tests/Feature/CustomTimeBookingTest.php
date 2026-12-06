<?php

namespace Tests\Feature;

use App\Models\BookingEquipment;
use App\Models\EquipmentItem;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SetupResponse;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingTimeRules;
use App\Services\SetupResponseService;
use App\Support\RoomHours;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomTimeBookingTest extends TestCase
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

    protected function createRequester(string $name = 'Requester Custom Time'): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_CUSTOM',
            'name' => 'Faculty of Information Technology',
        ]);

        return User::create([
            'name' => $name,
            'email' => 'req.custom.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081259001',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081299990001',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);
    }

    protected function createRoom(array $overrides = []): Room
    {
        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::firstOrCreate(
                ['code' => 'CLASSROOM'],
                ['name' => 'Classroom', 'default_lead_days' => 3, 'is_auditorium' => false, 'requires_checkin' => true]
            );

        $code = $overrides['code'] ?? ('CT-' . strtoupper(substr(uniqid(), -5)));

        $room = Room::where('code', $code)->first();
        if (! $room) {
            $room = Room::create(array_merge([
                'code' => $code,
                'name' => $overrides['name'] ?? ("Room {$code}"),
                'building' => 'Building B',
                'category_id' => $category->id,
                'capacity' => 50,
                'dimensions' => '9.0 m x 9.0 m',
                'operating_hours' => '07:00 - 21:00',
                'facility_rules' => 'Keep the room clean.',
                'lead_time_days' => 3,
                'status' => Room::AVAILABLE,
            ], $overrides));
        } else {
            $room->update($overrides);
        }

        $room->roomBookings()->delete();

        return $room;
    }

    protected function buildBookingPayload(User $requester, Room $room, array $overrides = []): array
    {
        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_CT',
            'name' => 'Seminar',
        ]);
        $activity = EventActivity::orderBy('id')->first() ?? EventActivity::create([
            'code' => 'PRESENTATION_CT',
            'name' => 'Presentation',
        ]);

        return array_merge([
            'room_id' => $room->id,
            'name' => $requester->name,
            'npm_nik' => $requester->npm_nik,
            'faculty_unit_id' => $requester->faculty_unit_id,
            'phone' => $requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Custom Time Event ' . uniqid(),
            'event_type_id' => $eventType->id,
            'activities' => [$activity->name],
            'description' => 'Testing custom start and end booking times',
            'participant_count' => 10,
            'event_date' => '2026-12-05',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'room_setup' => 'Classroom',
            'has_vendor' => false,
            'room_permission_form' => UploadedFile::fake()->create('permission.pdf', 120, 'application/pdf'),
        ], $overrides);
    }

    /**
     * a) 10:00–12:00 is accepted for a room open 07:00–21:00 with no bookings.
     */
    public function test_a_10_00_to_12_00_is_accepted_for_room_open_07_00_to_21_00_with_no_bookings(): void
    {
        $requester = $this->createRequester();
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);

        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Accepted Two Hour Custom Booking',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = RoomBooking::where('event_name', 'Accepted Two Hour Custom Booking')->first();
        $this->assertNotNull($booking);
        $this->assertSame('10:00', substr((string) $booking->start_time, 0, 5));
        $this->assertSame('12:00', substr((string) $booking->end_time, 0, 5));
    }

    /**
     * b) 10:00–10:30 is accepted.
     */
    public function test_b_10_00_to_10_30_is_accepted(): void
    {
        $requester = $this->createRequester();
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);

        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Accepted Thirty Minute Booking',
            'start_time' => '10:00',
            'end_time' => '10:30',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = RoomBooking::where('event_name', 'Accepted Thirty Minute Booking')->first();
        $this->assertNotNull($booking);
        $this->assertSame('10:00', substr((string) $booking->start_time, 0, 5));
        $this->assertSame('10:30', substr((string) $booking->end_time, 0, 5));
    }

    /**
     * c) 10:00–10:15 is rejected as not on a 30-minute mark.
     */
    public function test_c_10_00_to_10_15_is_rejected_as_not_on_a_30_minute_mark(): void
    {
        $requester = $this->createRequester();
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);

        $rules = app(BookingTimeRules::class);
        $this->assertSame(
            'Start and end must be on a 30-minute mark.',
            $rules->validate($room, '10:00', '10:15', null, '2026-12-05')
        );

        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Invalid Fifteen Minute Mark',
            'start_time' => '10:00',
            'end_time' => '10:15',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasErrors('start_time');
        $this->assertSame('Start and end must be on a 30-minute mark.', session('errors')->first('start_time'));
        $this->assertNull(RoomBooking::where('event_name', 'Invalid Fifteen Minute Mark')->first());
    }

    /**
     * d) End before start is rejected.
     */
    public function test_d_end_before_start_is_rejected(): void
    {
        $requester = $this->createRequester();
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);

        $rules = app(BookingTimeRules::class);
        $this->assertSame(
            'End time must be after start time.',
            $rules->validate($room, '14:00', '12:00', null, '2026-12-05')
        );

        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'End Before Start Event',
            'start_time' => '14:00',
            'end_time' => '12:00',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasErrors('end_time');
        $this->assertSame('End time must be after start time.', session('errors')->first('end_time'));
        $this->assertNull(RoomBooking::where('event_name', 'End Before Start Event')->first());
    }

    /**
     * e) 20:30–22:30 is rejected for a room that closes at 22:00.
     */
    public function test_e_20_30_to_22_30_is_rejected_for_room_closing_at_22_00(): void
    {
        $requester = $this->createRequester();
        $room = $this->createRoom([
            'code' => 'B112',
            'operating_hours' => '07:00 - 22:00',
        ]);

        $rules = app(BookingTimeRules::class);
        $this->assertSame(
            'Outside operating hours (07:00 - 22:00).',
            $rules->validate($room, '20:30', '22:30', null, '2026-12-05')
        );

        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Past Closing Time Event',
            'start_time' => '20:30',
            'end_time' => '22:30',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasErrors('start_time');
        $this->assertSame('Outside operating hours (07:00 - 22:00).', session('errors')->first('start_time'));
        $this->assertNull(RoomBooking::where('event_name', 'Past Closing Time Event')->first());
    }

    /**
     * f) D503 (max 2 hours): 09:00–12:00 is rejected.
     */
    public function test_f_d503_max_2_hours_rejects_09_00_to_12_00(): void
    {
        $requester = $this->createRequester();
        $d503 = $this->createRoom([
            'code' => 'D503',
            'name' => 'D503 - BREAKOUT ROOM',
            'capacity' => 15,
            'operating_hours' => '08:00 - 20:00',
            'facility_rules' => 'Usage is limited to a maximum of 2 hours per booking session.',
        ]);

        $this->assertSame(2, $d503->max_booking_hours);

        $rules = app(BookingTimeRules::class);
        $this->assertSame(
            'This room allows at most 2 hours per booking.',
            $rules->validate($d503, '09:00', '12:00', null, '2026-12-05')
        );

        $payload = $this->buildBookingPayload($requester, $d503, [
            'event_name' => 'Three Hour D503 Booking',
            'participant_count' => 10,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasErrors('start_time');
        $this->assertSame('This room allows at most 2 hours per booking.', session('errors')->first('start_time'));
        $this->assertNull(RoomBooking::where('event_name', 'Three Hour D503 Booking')->first());
    }

    /**
     * g) An existing approved 09:00–11:00 blocks 10:00–12:00 and does not name the requester.
     */
    public function test_g_existing_approved_09_00_to_11_00_blocks_10_00_to_12_00_and_does_not_name_requester(): void
    {
        $owner = $this->createRequester('SecretExistingOwnerName');
        $requester = $this->createRequester('SecondRequester');
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_G', 'name' => 'Seminar']);

        $existingReq = RequestModel::create([
            'reference_no' => 'MS-2611-9501',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $existingReq->id,
            'room_id' => $room->id,
            'event_name' => 'SecretPrivateEventTitle',
            'event_type_id' => $eventType->id,
            'description' => 'Approved morning booking',
            'participant_count' => 20,
            'event_date' => '2026-12-05',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $rules = app(BookingTimeRules::class);
        $error = $rules->validate($room, '10:00', '12:00', null, '2026-12-05');
        $this->assertSame('This time overlaps another booking. Choose another time.', $error);
        $this->assertStringNotContainsString('SecretExistingOwnerName', $error);

        // Room detail page for Requester also does not show the other requester's name
        $showRes = $this->actingAs($requester)->get(route('rooms.show', [
            'room' => $room->id,
            'date' => '2026-12-05',
            'start' => '10:00',
            'end' => '12:00',
        ]));
        $showRes->assertStatus(200);
        $showRes->assertSee('This time overlaps another booking. Choose another time.');
        $showRes->assertDontSee('SecretExistingOwnerName');
        $showRes->assertDontSee('SecretPrivateEventTitle');

        // Submitting overlapping booking on server is rejected without naming requester
        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Overlapping 10 to 12 Attempt',
            'event_date' => '2026-12-05',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        $submitRes = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $submitRes->assertSessionHasErrors('start_time');
        $msg = session('errors')->first('start_time');
        $this->assertSame('This time overlaps another booking. Choose another time.', $msg);
        $this->assertStringNotContainsString('SecretExistingOwnerName', $msg);
    }

    /**
     * h) The same existing booking (09:00–11:00) does not block 11:00–12:00.
     */
    public function test_h_same_existing_booking_09_00_to_11_00_does_not_block_11_00_to_12_00(): void
    {
        $owner = $this->createRequester('FirstOwner');
        $requester = $this->createRequester('AdjacentRequester');
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_H', 'name' => 'Seminar']);

        $existingReq = RequestModel::create([
            'reference_no' => 'MS-2611-9502',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $existingReq->id,
            'room_id' => $room->id,
            'event_name' => 'Morning 9 to 11 Session',
            'event_type_id' => $eventType->id,
            'description' => 'Morning session',
            'participant_count' => 20,
            'event_date' => '2026-12-05',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $rules = app(BookingTimeRules::class);
        $this->assertNull($rules->validate($room, '11:00', '12:00', null, '2026-12-05'));

        $payload = $this->buildBookingPayload($requester, $room, [
            'event_name' => 'Adjacent 11 to 12 Session',
            'event_date' => '2026-12-05',
            'start_time' => '11:00',
            'end_time' => '12:00',
        ]);

        $response = $this->actingAs($requester)->post(route('bookings.store'), $payload);
        $response->assertSessionHasNoErrors();
        $this->assertNotNull(RoomBooking::where('event_name', 'Adjacent 11 to 12 Session')->first());
    }

    /**
     * i) A pending booking blocks its cells. A rejected booking does not block.
     */
    public function test_i_pending_booking_blocks_its_cells_and_rejected_booking_does_not_block(): void
    {
        $owner = $this->createRequester();
        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_I', 'name' => 'Seminar']);

        // Pending booking 09:00–10:30
        $pendingReq = RequestModel::create([
            'reference_no' => 'MS-2611-9503',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $pendingReq->id,
            'room_id' => $room->id,
            'event_name' => 'Pending 9 to 10:30',
            'event_type_id' => $eventType->id,
            'description' => 'Pending booking',
            'participant_count' => 20,
            'event_date' => '2026-12-05',
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        // Rejected booking 13:00–15:00
        $rejectedReq = RequestModel::create([
            'reference_no' => 'MS-2611-9504',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $owner->id,
            'status' => RequestModel::REJECTED,
            'rejection_reason' => 'Incomplete paperwork',
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $rejectedReq->id,
            'room_id' => $room->id,
            'event_name' => 'Rejected 13 to 15',
            'event_type_id' => $eventType->id,
            'description' => 'Rejected booking',
            'participant_count' => 20,
            'event_date' => '2026-12-05',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $availabilityService = app(AvailabilityService::class);
        $rules = app(BookingTimeRules::class);
        $cells = $availabilityService->cellsForRoomDate($room, '2026-12-05');
        $cellsByStart = collect($cells)->keyBy('start');

        // 09:00, 09:30, 10:00 cells are 'pending'
        $this->assertSame('pending', $cellsByStart->get('09:00')['status']);
        $this->assertSame('pending', $cellsByStart->get('09:30')['status']);
        $this->assertSame('pending', $cellsByStart->get('10:00')['status']);
        $this->assertSame('available', $cellsByStart->get('10:30')['status']);

        // 13:00..14:30 cells are 'available' (rejected booking does not block)
        $this->assertSame('available', $cellsByStart->get('13:00')['status']);
        $this->assertSame('available', $cellsByStart->get('13:30')['status']);
        $this->assertSame('available', $cellsByStart->get('14:00')['status']);
        $this->assertSame('available', $cellsByStart->get('14:30')['status']);

        // BookingTimeRules rejects 10:00–11:00 (overlaps pending) and accepts 13:00–15:00 (overlaps rejected)
        $this->assertSame('This time overlaps another booking. Choose another time.', $rules->validate($room, '10:00', '11:00', $cells));
        $this->assertNull($rules->validate($room, '13:00', '15:00', $cells));
    }

    /**
     * j) Equipment: 12 mic total, 8 mic booked 09:00–11:00.
     *    A request for 8 mic at 10:00–12:00 is rejected.
     *    A request for 8 mic at 11:00–13:00 is accepted.
     */
    public function test_j_equipment_12_mic_total_8_booked_09_to_11_rejects_8_at_10_to_12_and_accepts_8_at_11_to_13(): void
    {
        $requester1 = $this->createRequester('EqUser1');
        $requester2 = $this->createRequester('EqUser2');
        $room1 = $this->createRoom(['code' => 'CT-EQ1', 'operating_hours' => '07:00 - 21:00']);
        $room2 = $this->createRoom(['code' => 'CT-EQ2', 'operating_hours' => '07:00 - 21:00']);
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_J', 'name' => 'Seminar']);

        $mic = EquipmentItem::where('standard_name', 'Mic')->first() ?? EquipmentItem::create([
            'standard_name' => 'Mic',
            'detail' => 'Wireless Microphone',
            'category' => 'Electronics & Multimedia',
            'total_stock' => 12,
            'is_active' => true,
        ]);
        $mic->update(['total_stock' => 12, 'is_active' => true]);
        BookingEquipment::where('equipment_item_id', $mic->id)->delete();

        // Book 8 mic on room1 from 09:00 to 11:00 on 2026-12-05
        $req1 = RequestModel::create([
            'reference_no' => 'MS-2611-9505',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester1->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $req1->id,
            'room_id' => $room1->id,
            'event_name' => 'Room 1 Morning With 8 Mic',
            'event_type_id' => $eventType->id,
            'description' => 'Holds 8 mic',
            'participant_count' => 20,
            'event_date' => '2026-12-05',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);
        BookingEquipment::create([
            'request_id' => $req1->id,
            'equipment_item_id' => $mic->id,
            'quantity' => 8,
            'usage_location' => $room1->name,
        ]);

        // 1. Request 8 mic on room2 at 10:00–12:00 -> rejected (only 4 available)
        $failPayload = $this->buildBookingPayload($requester2, $room2, [
            'event_name' => 'Overlapping Equipment Request',
            'event_date' => '2026-12-05',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'equipment' => [
                ['id' => $mic->id, 'quantity' => 8, 'usage_location' => $room2->name],
            ],
        ]);
        $failRes = $this->actingAs($requester2)->post(route('bookings.store'), $failPayload);
        $failRes->assertSessionHasErrors('equipment');
        $this->assertNull(RoomBooking::where('event_name', 'Overlapping Equipment Request')->first());

        // 2. Request 8 mic on room2 at 11:00–13:00 -> accepted (12 available)
        $okPayload = $this->buildBookingPayload($requester2, $room2, [
            'event_name' => 'Non Overlapping Equipment Request',
            'event_date' => '2026-12-05',
            'start_time' => '11:00',
            'end_time' => '13:00',
            'equipment' => [
                ['id' => $mic->id, 'quantity' => 8, 'usage_location' => $room2->name],
            ],
        ]);
        $okRes = $this->actingAs($requester2)->post(route('bookings.store'), $okPayload);
        $okRes->assertSessionHasNoErrors();
        $this->assertNotNull(RoomBooking::where('event_name', 'Non Overlapping Equipment Request')->first());
    }

    /**
     * k) A room with operating_hours empty falls back to 07:00–17:00 and logs a warning.
     */
    public function test_k_room_with_empty_operating_hours_falls_back_to_07_00_to_17_00_and_logs_warning(): void
    {
        Log::spy();

        $room = $this->createRoom([
            'code' => 'CT-EMPTY-HRS',
            'operating_hours' => '',
        ]);

        $hours = RoomHours::forRoom($room);

        $this->assertSame(420, $hours['open']);
        $this->assertSame(1020, $hours['close']);
        $this->assertSame('07:00', $hours['open_time']);
        $this->assertSame('17:00', $hours['close_time']);

        Log::shouldHaveReceived('warning')
            ->withArgs(function (string $message) {
                return str_contains($message, 'CT-EMPTY-HRS') && str_contains($message, '07:00');
            })
            ->atLeast()
            ->once();
    }

    /**
     * l) Home with ?from=10:00&to=12:00 shows the bar and the Free hours value.
     */
    public function test_l_home_with_from_10_00_and_to_12_00_shows_bar_and_free_hours_value(): void
    {
        $requester = $this->createRequester();
        $room = $this->createRoom([
            'code' => 'B210A',
            'operating_hours' => '07:00 - 21:00',
        ]);

        $response = $this->actingAs($requester)->get('/?from=10:00&to=12:00');
        $response->assertStatus(200);
        $response->assertSee('Free hours');
        $response->assertSee('14 hrs');
        $response->assertSee('data-schedule-bar="1"', false);
        $response->assertSee('value="10:00" selected', false);
        $response->assertSee('value="12:00" selected', false);
    }

    /**
     * m) Setup conflict rules still work for two non-overlapping bookings on the same day.
     */
    public function test_m_setup_conflict_rules_still_work_for_two_non_overlapping_bookings_on_same_day(): void
    {
        $requester1 = $this->createRequester('SetupUser1');
        $requester2 = $this->createRequester('SetupUser2');
        $facultyId = $requester1->faculty_unit_id;
        $gaStaff = User::create([
            'name' => 'GA Setup Staff',
            'email' => 'ga.setup.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081259999',
            'faculty_unit_id' => $facultyId,
            'phone' => '081299999999',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $room = $this->createRoom(['operating_hours' => '07:00 - 21:00']);
        $eventType = EventType::orderBy('id')->first() ?? EventType::create(['code' => 'SEM_M', 'name' => 'Seminar']);

        // Approved booking 08:30–10:00 with Theater setup
        $req1 = RequestModel::create([
            'reference_no' => 'MS-2611-9506',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester1->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $req1->id,
            'room_id' => $room->id,
            'event_name' => 'Morning Custom Time Theater',
            'event_type_id' => $eventType->id,
            'description' => 'Morning session',
            'participant_count' => 25,
            'event_date' => '2026-12-06',
            'start_time' => '08:30:00',
            'end_time' => '10:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Theater',
        ]);

        // Pending non-overlapping booking 13:30–15:00 with U-Shape setup
        $req2 = RequestModel::create([
            'reference_no' => 'MS-2611-9507',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester2->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        $pendingBooking = RoomBooking::create([
            'request_id' => $req2->id,
            'room_id' => $room->id,
            'event_name' => 'Afternoon Custom Time U-Shape',
            'event_type_id' => $eventType->id,
            'description' => 'Afternoon session',
            'participant_count' => 25,
            'event_date' => '2026-12-06',
            'start_time' => '13:30:00',
            'end_time' => '15:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'U-Shape',
        ]);

        $setupService = app(SetupResponseService::class);
        $setupService->proposeSetup($pendingBooking, $gaStaff, 'Theater', 'Keep Theater setup from morning session');

        // Approval blocked while setup response is PENDING
        $blockedRes = $this->actingAs($gaStaff)->post(route('ga.bookings.status', $pendingBooking), [
            'status' => RequestModel::APPROVED,
        ]);
        $blockedRes->assertSessionHas('error');
        $this->assertSame(RequestModel::PENDING, $pendingBooking->fresh()->status);

        // Requester agrees -> GA approval succeeds
        $setupService->respondToSetup($pendingBooking, $requester2, SetupResponse::AGREED, 'Agreed to Theater setup');
        $approvedRes = $this->actingAs($gaStaff)->post(route('ga.bookings.status', $pendingBooking), [
            'status' => RequestModel::APPROVED,
        ]);
        $approvedRes->assertSessionHas('success');
        $this->assertSame(RequestModel::APPROVED, $pendingBooking->fresh()->status);
    }

    /**
     * Step 6 & Step 11 hand-off check:
     * - /rooms/{id}/book?date=YYYY-MM-DD&start=10:00&end=12:00 fills Start time and End time.
     * - Missing or invalid values (e.g. 10:00–10:15 or overlapping) redirect back to room detail with the error and Book slot disabled.
     */
    public function test_n_step6_and_step11_handoff_to_booking_form_and_redirect_on_invalid_times(): void
    {
        $requester = $this->createRequester();
        $b210a = $this->createRoom([
            'code' => 'B210A',
            'name' => 'B210A - THEORY CLASSROOM',
            'operating_hours' => '07:00 - 21:00',
        ]);

        // 1. Valid hand-off 10:00–12:00 opens the form with 10:00 and 12:00 filled in
        $formRes = $this->actingAs($requester)->get(route('bookings.create', [
            'room' => $b210a->id,
            'date' => '2026-12-05',
            'start' => '10:00',
            'end' => '12:00',
        ]));
        $formRes->assertStatus(200);
        $formRes->assertSee('10:00–12:00 WIB');
        $formRes->assertSee('value="10:00"', false);
        $formRes->assertSee('value="12:00"', false);

        // 2. Invalid 10:00–10:15 redirects back to room detail with error and Book slot disabled
        $invalidRes = $this->actingAs($requester)
            ->followingRedirects()
            ->get(route('bookings.create', [
                'room' => $b210a->id,
                'date' => '2026-12-05',
                'start' => '10:00',
                'end' => '10:15',
            ]));
        $invalidRes->assertStatus(200);
        $invalidRes->assertSee('Start and end must be on a 30-minute mark.');
        $invalidRes->assertSee('id="bookSlotBtn"', false);
        $invalidRes->assertSee('disabled', false);
    }
}
