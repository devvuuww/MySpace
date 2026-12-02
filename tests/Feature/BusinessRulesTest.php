<?php

namespace Tests\Feature;

use App\Exceptions\SemesterNotConfiguredException;
use App\Models\BannerRequest;
use App\Models\Blacklist;
use App\Models\BookingEquipment;
use App\Models\CheckIn;
use App\Models\ClassroomVerification;
use App\Models\Document;
use App\Models\EquipmentItem;
use App\Models\Holiday;
use App\Models\Notification;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SemesterConfig;
use App\Models\SetupResponse;
use App\Models\User;
use App\Models\Violation;
use App\Services\ConflictService;
use App\Services\EquipmentStockService;
use App\Services\PenaltyService;
use App\Services\RecapService;
use App\Services\SetupResponseService;
use App\Services\UrgencyService;
use App\Services\VerificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $otherRequester;
    protected User $gaStaff;
    protected User $itdAdmin;
    protected Room $classroom;
    protected Room $d502;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'Asia/Jakarta'));

        Blacklist::query()->delete();
        Violation::query()->delete();

        $requesters = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->take(2)->get();
        $this->requester = $requesters[0];
        $this->otherRequester = $requesters[1];
        $this->gaStaff = User::where('role', User::GA_STAFF)->firstOrFail();
        $this->itdAdmin = User::where('role', User::ITD_ADMIN)->firstOrFail();

        $this->classroom = Room::with('category')->where('code', 'B210A')->firstOrFail();
        $this->d502 = Room::with('category')->where('code', 'D502')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function clearAllRequests(): void
    {
        Notification::query()->delete();
        Blacklist::query()->delete();
        Violation::query()->delete();
        ClassroomVerification::query()->delete();
        CheckIn::query()->delete();
        SetupResponse::query()->delete();
        BookingEquipment::query()->delete();
        Document::query()->delete();
        BannerRequest::query()->delete();
        RoomBooking::query()->delete();
        RequestModel::query()->delete();
    }

    protected function createRoomBooking(array $overrides = []): RoomBooking
    {
        $now = Carbon::now('Asia/Jakarta');
        $req = RequestModel::create([
            'reference_no' => $overrides['reference_no'] ?? ('MS-' . $now->format('ym') . '-' . random_int(1000, 9999)),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $overrides['requester_id'] ?? $this->requester->id,
            'status' => $overrides['status'] ?? RequestModel::APPROVED,
            'submitted_at' => $overrides['submitted_at'] ?? $now,
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $overrides['room_id'] ?? $this->classroom->id,
            'event_name' => $overrides['event_name'] ?? 'Business Rule Event',
            'event_type_id' => $overrides['event_type_id'] ?? 1,
            'description' => $overrides['description'] ?? 'Event description',
            'participant_count' => $overrides['participant_count'] ?? 25,
            'event_date' => $overrides['event_date'] ?? $now->copy()->addDays(10)->toDateString(),
            'start_time' => $overrides['start_time'] ?? '09:00:00',
            'end_time' => $overrides['end_time'] ?? '11:00:00',
            'requester_type' => $overrides['requester_type'] ?? RoomBooking::STUDENT,
            'room_setup' => $overrides['room_setup'] ?? 'Classroom',
            'setup_note' => $overrides['setup_note'] ?? null,
        ]);
    }

    /**
     * a) Two bookings in the same month get MS-YYMM-0001 and MS-YYMM-0002.
     */
    public function test_a_two_bookings_in_same_month_get_ms_yymm_0001_and_0002(): void
    {
        $this->clearAllRequests();

        $eventDate = Carbon::now('Asia/Jakarta')->addDays(10)->toDateString();
        $expectedPrefix = 'MS-' . Carbon::now('Asia/Jakarta')->format('ym') . '-';

        $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->classroom->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'First Monthly Booking',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'First booking',
            'participant_count' => 20,
            'event_date' => $eventDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('p1.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->classroom->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Second Monthly Booking',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Second booking',
            'participant_count' => 20,
            'event_date' => $eventDate,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('p2.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $b1 = RoomBooking::where('event_name', 'First Monthly Booking')->firstOrFail();
        $b2 = RoomBooking::where('event_name', 'Second Monthly Booking')->firstOrFail();

        $this->assertSame($expectedPrefix . '0001', $b1->reference_no);
        $this->assertSame($expectedPrefix . '0002', $b2->reference_no);
    }

    /**
     * b) D502 (lead time 7): an event 6 days ahead is refused; 7 days ahead is accepted.
     */
    public function test_b_d502_lead_time_7_refuses_6_days_and_accepts_7_days(): void
    {
        $this->clearAllRequests();
        $this->assertSame(7, (int) $this->d502->lead_time_days);

        $sixDaysAhead = Carbon::now('Asia/Jakarta')->startOfDay()->addDays(6)->toDateString();
        $sevenDaysAhead = Carbon::now('Asia/Jakarta')->startOfDay()->addDays(7)->toDateString();

        $res6 = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->d502->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'D502 Six Days Ahead',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Too soon for D502',
            'participant_count' => 40,
            'event_date' => $sixDaysAhead,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Theater',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('p6.pdf', 100, 'application/pdf'),
        ]);
        $res6->assertSessionHasErrors('event_date');

        $res7 = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->d502->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'D502 Seven Days Ahead',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Meets D502 lead time 7',
            'participant_count' => 40,
            'event_date' => $sevenDaysAhead,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Theater',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('p7.pdf', 100, 'application/pdf'),
        ]);
        $res7->assertSessionHasNoErrors();
        $this->assertNotNull(RoomBooking::where('event_name', 'D502 Seven Days Ahead')->first());
    }

    /**
     * c) Overlap blocks PENDING and APPROVED. It ignores REJECTED, CANCELLED, and RELEASED.
     */
    public function test_c_overlap_blocks_pending_and_approved_and_ignores_rejected_cancelled_released(): void
    {
        $this->clearAllRequests();
        $conflictService = app(ConflictService::class);
        $date = Carbon::now('Asia/Jakarta')->addDays(12)->toDateString();

        foreach ([RequestModel::REJECTED, RequestModel::CANCELLED, RequestModel::RELEASED] as $inactiveStatus) {
            $b = $this->createRoomBooking([
                'event_date' => $date,
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'status' => $inactiveStatus,
            ]);
            $this->assertFalse(
                $conflictService->hasRoomConflict($this->classroom->id, $date, '09:30', '10:30'),
                "Status {$inactiveStatus} should NOT block overlapping slot."
            );
            $b->request->delete();
        }

        foreach ([RequestModel::PENDING, RequestModel::APPROVED] as $activeStatus) {
            $b = $this->createRoomBooking([
                'event_date' => $date,
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'status' => $activeStatus,
            ]);
            $this->assertTrue(
                $conflictService->hasRoomConflict($this->classroom->id, $date, '10:00', '12:00'),
                "Status {$activeStatus} MUST block overlapping slot."
            );
            $b->request->delete();
        }
    }

    /**
     * d) Equipment: total 12, 8 reserved in an overlapping window. A request for 5 is refused.
     *    A request for 4 is accepted. A non-overlapping window is independent.
     */
    public function test_d_equipment_stock_overlapping_and_non_overlapping_windows(): void
    {
        $this->clearAllRequests();
        $stockService = app(EquipmentStockService::class);
        $date = Carbon::now('Asia/Jakarta')->addDays(14)->toDateString();

        $eq = EquipmentItem::firstOrFail();
        $eq->update(['total_stock' => 12, 'is_active' => true]);

        $otherRoom = Room::where('code', 'B210B')->firstOrFail();
        $booking1 = $this->createRoomBooking([
            'room_id' => $otherRoom->id,
            'event_date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => RequestModel::APPROVED,
        ]);
        BookingEquipment::create([
            'request_id' => $booking1->request_id,
            'equipment_item_id' => $eq->id,
            'quantity' => 8,
            'usage_location' => $otherRoom->name,
        ]);

        // Overlapping window (10:00 - 12:00): available = 12 - 8 = 4
        $this->assertSame(4, $stockService->getAvailableStock($eq, $date, '10:00', '12:00'));
        $this->assertFalse($stockService->checkStockSufficiency([['id' => $eq->id, 'quantity' => 5]], $date, '10:00', '12:00'));
        $this->assertTrue($stockService->checkStockSufficiency([['id' => $eq->id, 'quantity' => 4]], $date, '10:00', '12:00'));

        // Non-overlapping window (13:00 - 15:00): available = 12
        $this->assertSame(12, $stockService->getAvailableStock($eq, $date, '13:00', '15:00'));
        $this->assertTrue($stockService->checkStockSufficiency([['id' => $eq->id, 'quantity' => 12]], $date, '13:00', '15:00'));
    }

    /**
     * e) Setup conflict: approve is refused until AGREED or until the setups match.
     */
    public function test_e_setup_conflict_blocks_approval_until_agreed_or_setups_match(): void
    {
        $this->clearAllRequests();
        $date = Carbon::now('Asia/Jakarta')->addDays(15)->toDateString();
        $setupService = app(SetupResponseService::class);

        $approvedBooking = $this->createRoomBooking([
            'event_date' => $date,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'room_setup' => 'Theater',
            'status' => RequestModel::APPROVED,
        ]);

        $pendingBooking = $this->createRoomBooking([
            'requester_id' => $this->otherRequester->id,
            'event_date' => $date,
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'room_setup' => 'U-Shape',
            'status' => RequestModel::PENDING,
        ]);

        // 1. GA proposes Theater setup -> response is PENDING -> approve is refused
        $setupService->proposeSetup($pendingBooking, $this->gaStaff, 'Theater', 'Match morning setup');
        $resBlocked = $this->actingAs($this->gaStaff)->post(route('ga.bookings.status', $pendingBooking), [
            'status' => RequestModel::APPROVED,
        ]);
        $resBlocked->assertSessionHas('error');
        $this->assertSame(RequestModel::PENDING, $pendingBooking->fresh()->status);

        // 2. Requester responds AGREED -> GA approval now succeeds
        $setupService->respondToSetup($pendingBooking, $this->otherRequester, SetupResponse::AGREED, 'We agree');
        $resApproved = $this->actingAs($this->gaStaff)->post(route('ga.bookings.status', $pendingBooking), [
            'status' => RequestModel::APPROVED,
        ]);
        $resApproved->assertSessionHas('success');
        $this->assertSame(RequestModel::APPROVED, $pendingBooking->fresh()->status);
    }

    /**
     * f) Penalty: first confirmed violation = WARNING with no blacklist row.
     *    Second = BLACKLIST, end_date = today + reference semester length.
     *    Third while active = one row, end_date = max.
     */
    public function test_f_penalty_cumulative_warning_then_blacklist_then_single_row_extension(): void
    {
        $this->clearAllRequests();
        SemesterConfig::query()->delete();

        $day0 = Carbon::parse('2026-11-24 10:00:00', 'Asia/Jakarta');
        Carbon::setTestNow($day0);

        // Reference semester length = 90 days (-30d to +60d)
        SemesterConfig::create([
            'semester_name' => 'Ref Semester 90d',
            'start_date' => $day0->copy()->startOfDay()->subDays(30)->toDateString(),
            'end_date' => $day0->copy()->startOfDay()->addDays(60)->toDateString(),
        ]);

        $penaltyService = app(PenaltyService::class);

        // 1st violation -> WARNING, 0 blacklists
        $v1 = $penaltyService->recordViolation($this->requester, $this->createRoomBooking(), Violation::NO_SHOW);
        $this->assertSame(1, $v1->sequence_no);
        $this->assertSame(Violation::WARNING, $v1->outcome);
        $this->assertSame(0, Blacklist::where('user_id', $this->requester->id)->count());

        // 2nd violation on day0 -> BLACKLIST, end_date = day0 + 90 days
        $v2 = $penaltyService->recordViolation($this->requester, $this->createRoomBooking(), Violation::D_DAY_CANCELLATION);
        $this->assertSame(2, $v2->sequence_no);
        $this->assertSame(Violation::BLACKLIST, $v2->outcome);
        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $bl2 = $penaltyService->activeBlacklist($this->requester);
        $this->assertNotNull($bl2);
        $this->assertSame($day0->copy()->startOfDay()->addDays(90)->toDateString(), $bl2->end_date->toDateString());

        // 3rd violation on day0 + 10 days while active -> still 1 row, end_date = day10 + 90 days
        $day10 = $day0->copy()->addDays(10);
        Carbon::setTestNow($day10);
        $v3 = $penaltyService->recordViolation($this->requester, $this->createRoomBooking(), Violation::NO_SHOW);
        $this->assertSame(3, $v3->sequence_no);
        $this->assertSame(Violation::BLACKLIST, $v3->outcome);
        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $bl3 = $penaltyService->activeBlacklist($this->requester);
        $this->assertNotNull($bl3);
        $this->assertSame($day10->copy()->startOfDay()->addDays(90)->toDateString(), $bl3->end_date->toDateString());
    }

    /**
     * g) No semester covers any date: SemesterNotConfiguredException, no violation row, no blacklist row, booking unchanged.
     */
    public function test_g_no_semester_throws_exception_and_leaves_booking_unchanged(): void
    {
        $this->clearAllRequests();
        SemesterConfig::query()->delete();

        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $booking = $this->createRoomBooking([
            'event_date' => $todayStr,
            'status' => RequestModel::APPROVED,
        ]);

        $penaltyService = app(PenaltyService::class);
        $thrown = false;
        try {
            $penaltyService->recordViolation($this->requester, $booking, Violation::D_DAY_CANCELLATION);
        } catch (SemesterNotConfiguredException $e) {
            $thrown = true;
            $this->assertSame('Semester dates are not configured. Please ask ITD to add the semester first.', $e->getMessage());
        }

        $this->assertTrue($thrown);
        $this->assertSame(0, Violation::count());
        $this->assertSame(0, Blacklist::count());

        // Via HTTP D-Day cancel: booking remains APPROVED
        $this->actingAs($this->requester)->post(route('bookings.cancel', $booking), [
            'confirm_dday' => 1,
        ])->assertSessionHas('error', 'Semester dates are not configured. Please ask ITD to add the semester first.');

        $this->assertSame(RequestModel::APPROVED, $booking->fresh()->status);
        $this->assertSame(0, Violation::count());
        $this->assertSame(0, Blacklist::count());
    }

    /**
     * h) A blacklisted user cannot submit a room booking, but can submit a banner request.
     */
    public function test_h_blacklisted_user_cannot_book_room_but_can_submit_banner(): void
    {
        $this->clearAllRequests();
        $penaltyService = app(PenaltyService::class);

        $penaltyService->recordViolation($this->requester, $this->createRoomBooking(), Violation::NO_SHOW);
        $penaltyService->recordViolation($this->requester, $this->createRoomBooking(), Violation::D_DAY_CANCELLATION);
        $this->assertTrue($penaltyService->isUserBlacklisted($this->requester));

        $eventDate = Carbon::now('Asia/Jakarta')->addDays(10)->toDateString();

        $resRoom = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->classroom->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Blocked Booking',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Should be blocked',
            'participant_count' => 20,
            'event_date' => $eventDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('p.pdf', 100, 'application/pdf'),
        ]);
        $resRoom->assertSessionHasErrors('event_date');

        $resBanner = $this->actingAs($this->requester)->post(route('banners.store'), [
            'title' => 'Allowed Banner Request',
            'placement_location' => 'Lobby B',
            'start_date' => Carbon::now('Asia/Jakarta')->addDays(3)->toDateString(),
            'end_date' => Carbon::now('Asia/Jakarta')->addDays(8)->toDateString(),
            'banner_size' => 'X Banner',
            'artwork_doc' => UploadedFile::fake()->create('art.jpg', 100, 'image/jpeg'),
            'approval_letter_doc' => UploadedFile::fake()->create('app.pdf', 100, 'application/pdf'),
        ]);
        $resBanner->assertSessionHasNoErrors();
        $this->assertSame(1, BannerRequest::count());
    }

    /**
     * i) Event-day cancel without confirmation changes nothing. H-1 cancel creates no violation.
     */
    public function test_i_event_day_cancel_without_confirm_changes_nothing_and_h1_cancel_creates_no_violation(): void
    {
        $this->clearAllRequests();
        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $tomorrowStr = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        $dDayBooking = $this->createRoomBooking(['event_date' => $todayStr, 'status' => RequestModel::APPROVED]);
        $this->actingAs($this->requester)->post(route('bookings.cancel', $dDayBooking), [
            'reason' => 'No checkbox',
        ])->assertSessionHas('error');

        $this->assertSame(RequestModel::APPROVED, $dDayBooking->fresh()->status);
        $this->assertSame(0, Violation::count());

        $h1Booking = $this->createRoomBooking(['event_date' => $tomorrowStr, 'status' => RequestModel::APPROVED]);
        $this->actingAs($this->requester)->post(route('bookings.cancel', $h1Booking), [
            'reason' => 'H-1 cancel',
        ])->assertSessionHas('success');

        $this->assertSame(RequestModel::CANCELLED, $h1Booking->fresh()->status);
        $this->assertSame(0, Violation::count());
    }

    /**
     * j) Check-in: 16 minutes early is refused. Wrong user is refused.
     *    Correct user in the window succeeds, check_in_time is set, and there is one row.
     */
    public function test_j_checkin_window_and_owner_rules(): void
    {
        $this->clearAllRequests();
        $booking = $this->createRoomBooking([
            'event_date' => '2026-11-25',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'status' => RequestModel::APPROVED,
        ]);

        // 1. 16 minutes early (09:44:00) -> refused
        Carbon::setTestNow(Carbon::parse('2026-11-25 09:44:00', 'Asia/Jakarta'));
        $resEarly = $this->actingAs($this->requester)->post(route('checkin.store'), [
            'token' => $this->classroom->qr_token,
        ]);
        $resEarly->assertViewHas('success', false);
        $this->assertSame(0, CheckIn::count());

        // 2. Wrong user inside window (09:50:00) -> refused
        Carbon::setTestNow(Carbon::parse('2026-11-25 09:50:00', 'Asia/Jakarta'));
        $resWrongUser = $this->actingAs($this->otherRequester)->post(route('checkin.store'), [
            'token' => $this->classroom->qr_token,
        ]);
        $resWrongUser->assertViewHas('success', false);
        $this->assertSame(0, CheckIn::count());

        // 3. Correct user inside window (09:50:00) -> succeeds, check_in_time set, 1 row
        $resOk = $this->actingAs($this->requester)->post(route('checkin.store'), [
            'token' => $this->classroom->qr_token,
        ]);
        $resOk->assertViewHas('success', true);
        $this->assertSame(1, CheckIn::where('request_id', $booking->request_id)->count());
        $checkIn = CheckIn::where('request_id', $booking->request_id)->first();
        $this->assertNotNull($checkIn->check_in_time);
    }

    /**
     * k) No-show: flag at start + 30 creates classroom_verifications with result NULL.
     *    EMPTY releases and records NO_SHOW. IN_USE keeps APPROVED.
     */
    public function test_k_no_show_flag_and_ga_verification_empty_vs_in_use(): void
    {
        $this->clearAllRequests();
        $verificationService = app(VerificationService::class);

        $b1 = $this->createRoomBooking([
            'event_date' => '2026-11-25',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => RequestModel::APPROVED,
        ]);
        $b2 = $this->createRoomBooking([
            'room_id' => Room::where('code', 'B210B')->value('id'),
            'event_date' => '2026-11-25',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => RequestModel::APPROVED,
        ]);

        // At start + 30 min (09:30:00)
        Carbon::setTestNow(Carbon::parse('2026-11-25 09:30:00', 'Asia/Jakarta'));
        $flaggedCount = $verificationService->flagDueNoShows();
        $this->assertSame(2, $flaggedCount);

        $cv1 = ClassroomVerification::where('request_id', $b1->request_id)->first();
        $this->assertNotNull($cv1);
        $this->assertNull($cv1->result);
        $this->assertSame(RequestModel::APPROVED, $b1->fresh()->status);

        // Verify b1 as EMPTY -> RELEASED + NO_SHOW violation
        $this->actingAs($this->gaStaff)->post(route('ga.verification.verify', $b1), [
            'result' => ClassroomVerification::EMPTY,
        ])->assertRedirect(route('ga.verification.index'));

        $this->assertSame(RequestModel::RELEASED, $b1->fresh()->status);
        $this->assertSame(ClassroomVerification::EMPTY, $cv1->fresh()->result);
        $this->assertDatabaseHas('violations', [
            'request_id' => $b1->request_id,
            'violation_type' => Violation::NO_SHOW,
        ]);

        // Verify b2 as IN_USE -> stays APPROVED, no violation
        $this->actingAs($this->gaStaff)->post(route('ga.verification.verify', $b2), [
            'result' => ClassroomVerification::IN_USE,
        ])->assertRedirect(route('ga.verification.index'));

        $this->assertSame(RequestModel::APPROVED, $b2->fresh()->status);
        $this->assertSame(ClassroomVerification::IN_USE, ClassroomVerification::where('request_id', $b2->request_id)->value('result'));
        $this->assertDatabaseMissing('violations', [
            'request_id' => $b2->request_id,
        ]);
    }

    /**
     * l) Daily recap: skipped on Saturday, skipped on a holiday date, skipped when nothing is PENDING.
     */
    public function test_l_daily_recap_skipped_on_saturday_holiday_and_when_nothing_pending(): void
    {
        $this->clearAllRequests();
        $recapService = app(RecapService::class);

        // Create a PENDING booking
        $booking = $this->createRoomBooking(['status' => RequestModel::PENDING]);

        // 1. Saturday (2026-11-28 is a Saturday) -> skipped
        $sat = Carbon::parse('2026-11-28 08:00:00', 'Asia/Jakarta');
        $resSat = $recapService->sendDailyRecapIfDue($sat);
        $this->assertFalse($resSat['sent']);

        // 2. Holiday on a weekday (2026-12-25 is Friday, Christmas Day) -> skipped
        Holiday::updateOrCreate(
            ['holiday_date' => '2026-12-25'],
            ['name' => 'Christmas Day', 'holiday_type' => Holiday::NATIONAL_HOLIDAY]
        );
        $hol = Carbon::parse('2026-12-25 08:00:00', 'Asia/Jakarta');
        $resHol = $recapService->sendDailyRecapIfDue($hol);
        $this->assertFalse($resHol['sent']);

        // 3. Working day (Tuesday 2026-11-24) with PENDING booking -> sent
        $tue = Carbon::parse('2026-11-24 08:00:00', 'Asia/Jakarta');
        $resSent = $recapService->sendDailyRecapIfDue($tue);
        $this->assertTrue($resSent['sent']);

        // 4. Working day when nothing is PENDING -> skipped
        $booking->request->update(['status' => RequestModel::APPROVED]);
        $resEmpty = $recapService->sendDailyRecapIfDue($tue);
        $this->assertFalse($resEmpty['sent']);
    }

    /**
     * m) Urgency boundaries: classroom 3, 4, 7, 8; auditorium 5, 6, 7, 8.
     */
    public function test_m_urgency_boundaries_for_classroom_and_auditorium(): void
    {
        $today = Carbon::parse('2026-11-24 09:00:00', 'Asia/Jakarta');
        Carbon::setTestNow($today);

        $urgencyService = app(UrgencyService::class);
        $classroomCat = RoomCategory::where('code', 'CLASSROOM')->firstOrFail();
        $auditoriumCat = RoomCategory::where('code', 'AUDITORIUM')->firstOrFail();

        // Classroom: 3 -> HIGH, 4 -> MEDIUM, 7 -> MEDIUM, 8 -> LOW
        $this->assertSame(UrgencyService::HIGH, $urgencyService->calculateUrgency($classroomCat, $today->copy()->addDays(3)));
        $this->assertSame(UrgencyService::MEDIUM, $urgencyService->calculateUrgency($classroomCat, $today->copy()->addDays(4)));
        $this->assertSame(UrgencyService::MEDIUM, $urgencyService->calculateUrgency($classroomCat, $today->copy()->addDays(7)));
        $this->assertSame(UrgencyService::LOW, $urgencyService->calculateUrgency($classroomCat, $today->copy()->addDays(8)));

        // Auditorium: 5 -> HIGH, 6 -> MEDIUM, 7 -> MEDIUM, 8 -> LOW
        $this->assertSame(UrgencyService::HIGH, $urgencyService->calculateUrgency($auditoriumCat, $today->copy()->addDays(5)));
        $this->assertSame(UrgencyService::MEDIUM, $urgencyService->calculateUrgency($auditoriumCat, $today->copy()->addDays(6)));
        $this->assertSame(UrgencyService::MEDIUM, $urgencyService->calculateUrgency($auditoriumCat, $today->copy()->addDays(7)));
        $this->assertSame(UrgencyService::LOW, $urgencyService->calculateUrgency($auditoriumCat, $today->copy()->addDays(8)));
    }

    /**
     * n) A requester cannot open another requester's booking, document, or banner (403).
     */
    public function test_n_requester_cannot_open_another_requesters_booking_document_or_banner(): void
    {
        $this->clearAllRequests();

        $booking = $this->createRoomBooking(['requester_id' => $this->requester->id]);

        Storage::disk('local')->put('documents/2026/11/private.pdf', 'pdf-bytes');
        $doc = Document::create([
            'request_id' => $booking->request_id,
            'document_type' => Document::ROOM_PERMISSION_FORM,
            'file_name' => 'documents/2026/11/private.pdf',
            'file_format' => 'pdf',
            'file_size' => 9,
            'uploaded_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $bannerReq = RequestModel::create([
            'reference_no' => 'MS-2611-7777',
            'request_type' => RequestModel::BANNER_REQUEST,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        $banner = BannerRequest::create([
            'request_id' => $bannerReq->id,
            'title' => 'Private Banner',
            'banner_type_id' => 1,
            'banner_location_id' => 1,
            'banner_size' => 'Giant Banner',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-05',
        ]);

        $this->actingAs($this->otherRequester)->get(route('bookings.show', $booking))->assertStatus(403);
        $this->actingAs($this->otherRequester)->get(route('documents.download', $doc))->assertStatus(403);
        $this->actingAs($this->otherRequester)->get(route('banners.show', $banner))->assertStatus(403);
    }
}