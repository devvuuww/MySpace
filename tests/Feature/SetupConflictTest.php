<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SetupResponse;
use App\Models\User;
use App\Services\SetupResponseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SetupConflictTest extends TestCase
{
    use DatabaseTransactions;

    protected User $gaStaff;
    protected User $itdAdmin;
    protected User $requesterA;
    protected User $requesterB;
    protected Room $roomA;
    protected Room $roomB;
    protected SetupResponseService $setupService;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Jakarta'));
        Storage::fake('local');
        Mail::fake();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_SC',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        $this->gaStaff = User::create([
            'name' => 'GA Setup Reviewer',
            'email' => 'ga.setupconf.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081262' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081262001111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->itdAdmin = User::create([
            'name' => 'ITD Setup Scope User',
            'email' => 'itd.setupconf.' . uniqid() . '@uph.edu',
            'role' => User::ITD_ADMIN,
            'npm_nik' => '01081262' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081262002222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->requesterA = User::create([
            'name' => 'Alice Requester Alpha',
            'email' => 'alice.setupconf.' . uniqid() . '@uph.edu',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081262' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081262003333',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->requesterB = User::create([
            'name' => 'Bob Requester Bravo',
            'email' => 'bob.setupconf.' . uniqid() . '@uph.edu',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081262' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081262004444',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::AUDITORIUM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $this->roomA = Room::create([
            'code' => 'SC501',
            'name' => 'SC501 - SETUP COMPARE HALL A',
            'building' => 'Building D',
            'category_id' => $category->id,
            'capacity' => 120,
            'dimensions' => '15m x 20m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 5,
            'status' => Room::AVAILABLE,
        ]);

        $this->roomB = Room::create([
            'code' => 'SC502',
            'name' => 'SC502 - SETUP COMPARE HALL B',
            'building' => 'Building D',
            'category_id' => $category->id,
            'capacity' => 120,
            'dimensions' => '15m x 20m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 5,
            'status' => Room::AVAILABLE,
        ]);

        $this->setupService = app(SetupResponseService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createBooking(array $overrides = []): RoomBooking
    {
        $evTypeId = EventType::orderBy('id')->value('id') ?? 1;
        $status = $overrides['status'] ?? RequestModel::PENDING;
        $requesterId = $overrides['requester_id'] ?? $this->requesterA->id;
        $refNo = $overrides['reference_no'] ?? ('MS-2612-' . random_int(1000, 9999) . substr(uniqid(), -2));

        $req = RequestModel::create([
            'reference_no' => $refNo,
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requesterId,
            'status' => $status,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $overrides['room_id'] ?? $this->roomA->id,
            'event_name' => $overrides['event_name'] ?? 'Campus Academic Forum',
            'event_type_id' => $evTypeId,
            'description' => $overrides['description'] ?? 'Testing GA setup conflict comparison.',
            'participant_count' => $overrides['participant_count'] ?? 40,
            'event_date' => $overrides['event_date'] ?? '2026-12-15',
            'start_time' => $overrides['start_time'] ?? '09:00:00',
            'end_time' => $overrides['end_time'] ?? '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
            'setup_note' => $overrides['setup_note'] ?? 'Need podium microphone.',
        ]);
    }

    /**
     * a) Two bookings, same room and date, GA proposes "classroom" for one and "stage" for the other:
     *    the review page of each shows the warning chip.
     */
    public function test_a_different_proposals_on_same_room_and_date_show_warning_chip_on_both_review_pages(): void
    {
        $booking1 = $this->createBooking([
            'reference_no' => 'MS-2612-8101',
            'requester_id' => $this->requesterA->id,
            'event_name' => 'Morning Lecture Session',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $booking2 = $this->createBooking([
            'reference_no' => 'MS-2612-8102',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Afternoon Drama Rehearsal',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);

        $this->actingAs($this->gaStaff)
            ->post(route('ga.bookings.propose-setup', $booking1), [
                'proposed_room_setup' => 'classroom',
                'proposed_note' => 'Classroom rows for morning lecture',
            ])
            ->assertRedirect(route('ga.bookings.review', $booking1));

        $this->actingAs($this->gaStaff)
            ->post(route('ga.bookings.propose-setup', $booking2), [
                'proposed_room_setup' => 'stage',
                'proposed_note' => 'Stage riser setup for rehearsal',
            ])
            ->assertRedirect(route('ga.bookings.review', $booking2));

        // Review page of booking 1 shows warning chip and booking 2's row
        $review1 = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking1));
        $review1->assertStatus(200);
        $review1->assertSee('Setup on this room and date');
        $review1->assertSee('Setup differs from another booking');
        $review1->assertSee('MS-2612-8102');
        $review1->assertSee('Bob Requester Bravo');
        $review1->assertSee('Afternoon Drama Rehearsal');
        $review1->assertSee('13:00–15:00 WIB');
        $review1->assertSee('stage');
        $review1->assertSee('PENDING');

        // Review page of booking 2 shows warning chip and booking 1's row
        $review2 = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking2));
        $review2->assertStatus(200);
        $review2->assertSee('Setup on this room and date');
        $review2->assertSee('Setup differs from another booking');
        $review2->assertSee('MS-2612-8101');
        $review2->assertSee('Alice Requester Alpha');
        $review2->assertSee('Morning Lecture Session');
        $review2->assertSee('08:00–10:00 WIB');
        $review2->assertSee('classroom');
        $review2->assertSee('PENDING');
    }

    /**
     * b) Same setup on both: no warning chip (and if current booking has no proposal yet, also no warning chip).
     */
    public function test_b_same_setup_on_both_shows_no_warning_chip(): void
    {
        $booking1 = $this->createBooking([
            'reference_no' => 'MS-2612-8201',
            'requester_id' => $this->requesterA->id,
            'event_name' => 'Morning Seminar',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $booking2 = $this->createBooking([
            'reference_no' => 'MS-2612-8202',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Afternoon Seminar',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);

        // First: only booking 1 has a proposal -> booking 2 shows candidate table as "Proposed setups on this room and date", not a conflict
        $this->setupService->proposeSetup($booking1, $this->gaStaff, 'classroom');
        $reviewBeforeCurrentProposal = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking2));
        $reviewBeforeCurrentProposal->assertStatus(200);
        $reviewBeforeCurrentProposal->assertSee('Proposed setups on this room and date');
        $reviewBeforeCurrentProposal->assertDontSee('Setup differs from another booking');
        $reviewBeforeCurrentProposal->assertSee('MS-2612-8201');

        // Second: booking 2 gets the same setup ("classroom") -> neither review page shows the warning chip
        $this->setupService->proposeSetup($booking2, $this->gaStaff, 'classroom');

        $review1 = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking1));
        $review1->assertStatus(200);
        $review1->assertSee('Setup on this room and date');
        $review1->assertSee('MS-2612-8202');
        $review1->assertDontSee('Setup differs from another booking');

        $review2 = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking2));
        $review2->assertStatus(200);
        $review2->assertSee('Setup on this room and date');
        $review2->assertSee('MS-2612-8201');
        $review2->assertDontSee('Setup differs from another booking');
    }

    /**
     * c) Other booking has no proposal: the review page shows "No other setup proposals on this room and date."
     */
    public function test_c_other_booking_without_proposal_shows_empty_message(): void
    {
        $booking1 = $this->createBooking([
            'reference_no' => 'MS-2612-8301',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $booking2NoProposal = $this->createBooking([
            'reference_no' => 'MS-2612-8302',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Unproposed Afternoon Event',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);

        $this->setupService->proposeSetup($booking1, $this->gaStaff, 'classroom');

        $review1 = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking1));
        $review1->assertStatus(200);
        $review1->assertSee('Setup on this room and date');
        $review1->assertSee('No other setup proposals on this room and date.');
        $review1->assertDontSee('Setup differs from another booking');
        $review1->assertDontSee($booking2NoProposal->reference_no);
    }

    /**
     * d) A rejected or cancelled (or released) other booking is not shown.
     */
    public function test_d_rejected_or_cancelled_other_booking_is_not_shown(): void
    {
        $currentBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8401',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);
        $this->setupService->proposeSetup($currentBooking, $this->gaStaff, 'classroom');

        $rejectedBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8402',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Rejected Stage Event',
            'start_time' => '11:00:00',
            'end_time' => '13:00:00',
            'status' => RequestModel::REJECTED,
        ]);
        SetupResponse::create([
            'request_id' => $rejectedBooking->request_id,
            'proposed_room_setup' => 'stage',
            'proposed_by' => $this->gaStaff->id,
            'proposed_at' => Carbon::now('Asia/Jakarta'),
            'response' => SetupResponse::DISAGREED,
        ]);

        $cancelledBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8403',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Cancelled Stage Event',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'status' => RequestModel::CANCELLED,
        ]);
        SetupResponse::create([
            'request_id' => $cancelledBooking->request_id,
            'proposed_room_setup' => 'stage',
            'proposed_by' => $this->gaStaff->id,
            'proposed_at' => Carbon::now('Asia/Jakarta'),
            'response' => SetupResponse::PENDING,
        ]);

        $releasedBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8404',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Released Stage Event',
            'start_time' => '17:00:00',
            'end_time' => '19:00:00',
            'status' => RequestModel::RELEASED,
        ]);
        SetupResponse::create([
            'request_id' => $releasedBooking->request_id,
            'proposed_room_setup' => 'stage',
            'proposed_by' => $this->gaStaff->id,
            'proposed_at' => Carbon::now('Asia/Jakarta'),
            'response' => SetupResponse::AGREED,
        ]);

        $review = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $currentBooking));
        $review->assertStatus(200);
        $review->assertSee('No other setup proposals on this room and date.');
        $review->assertDontSee('Setup differs from another booking');
        $review->assertDontSee('MS-2612-8402');
        $review->assertDontSee('MS-2612-8403');
        $review->assertDontSee('MS-2612-8404');
    }

    /**
     * e) A different room or a different date is not shown.
     */
    public function test_e_different_room_or_different_date_is_not_shown(): void
    {
        $currentBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8501',
            'room_id' => $this->roomA->id,
            'event_date' => '2026-12-15',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);
        $this->setupService->proposeSetup($currentBooking, $this->gaStaff, 'classroom');

        $differentRoomBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8502',
            'requester_id' => $this->requesterB->id,
            'room_id' => $this->roomB->id,
            'event_date' => '2026-12-15',
            'event_name' => 'Other Room Stage Event',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);
        $this->setupService->proposeSetup($differentRoomBooking, $this->gaStaff, 'stage');

        $differentDateBooking = $this->createBooking([
            'reference_no' => 'MS-2612-8503',
            'requester_id' => $this->requesterB->id,
            'room_id' => $this->roomA->id,
            'event_date' => '2026-12-16',
            'event_name' => 'Next Day Stage Event',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);
        $this->setupService->proposeSetup($differentDateBooking, $this->gaStaff, 'stage');

        $review = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $currentBooking));
        $review->assertStatus(200);
        $review->assertSee('No other setup proposals on this room and date.');
        $review->assertDontSee('Setup differs from another booking');
        $review->assertDontSee('MS-2612-8502');
        $review->assertDontSee('MS-2612-8503');
        $review->assertDontSee('Other Room Stage Event');
        $review->assertDontSee('Next Day Stage Event');
    }

    /**
     * f) A REQUESTER or ITD_ADMIN gets 403 on the GA review page (and requester pages do not expose other bookings' proposals).
     */
    public function test_f_requester_and_itd_admin_get_403_on_ga_review_page(): void
    {
        $booking1 = $this->createBooking([
            'reference_no' => 'MS-2612-8601',
            'requester_id' => $this->requesterA->id,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);
        $booking2 = $this->createBooking([
            'reference_no' => 'MS-2612-8602',
            'requester_id' => $this->requesterB->id,
            'event_name' => 'Confidential Other Event',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);

        $this->setupService->proposeSetup($booking1, $this->gaStaff, 'classroom');
        $this->setupService->proposeSetup($booking2, $this->gaStaff, 'stage');

        // REQUESTER and ITD_ADMIN get 403 on GA review & propose-setup routes
        foreach ([$this->requesterA, $this->requesterB, $this->itdAdmin] as $forbiddenUser) {
            $this->actingAs($forbiddenUser)->get(route('ga.bookings.review', $booking1))->assertStatus(403);
            $this->actingAs($forbiddenUser)->post(route('ga.bookings.propose-setup', $booking1), [
                'proposed_room_setup' => 'Theater',
            ])->assertStatus(403);
        }

        // Requester A's own booking detail page does not expose Bob's name or Bob's setup proposal
        $reqShow = $this->actingAs($this->requesterA)->get(route('bookings.show', $booking1));
        $reqShow->assertStatus(200);
        $reqShow->assertDontSee('Bob Requester Bravo');
        $reqShow->assertDontSee('MS-2612-8602');
        $reqShow->assertDontSee('Setup on this room and date');
    }

    /**
     * g) Approve still requires the requester's AGREED answer when a proposal is PENDING (unchanged behaviour).
     */
    public function test_g_approve_still_requires_requester_agreed_answer_when_proposal_is_pending(): void
    {
        $booking = $this->createBooking([
            'reference_no' => 'MS-2612-8701',
            'requester_id' => $this->requesterA->id,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        $this->setupService->proposeSetup($booking, $this->gaStaff, 'classroom', 'Please confirm classroom layout');
        $this->assertSame(SetupResponse::PENDING, $booking->fresh('setupResponse')->setupResponse->response);

        // Approve while PENDING -> blocked
        $blocked = $this->actingAs($this->gaStaff)
            ->from(route('ga.bookings.review', $booking))
            ->post(route('ga.bookings.status', $booking), [
                'status' => RequestModel::APPROVED,
            ]);
        $blocked->assertRedirect(route('ga.bookings.review', $booking));
        $blocked->assertSessionHas('error', 'Approval blocked: a setup proposal is still PENDING response from the requester.');
        $this->assertSame(RequestModel::PENDING, $booking->fresh()->status);

        // Requester answers AGREED -> Approve now succeeds
        $this->setupService->respondToSetup($booking, $this->requesterA, SetupResponse::AGREED, 'Confirmed');
        $this->assertSame(SetupResponse::AGREED, $booking->fresh('setupResponse')->setupResponse->response);

        $approved = $this->actingAs($this->gaStaff)
            ->from(route('ga.bookings.review', $booking))
            ->post(route('ga.bookings.status', $booking), [
                'status' => RequestModel::APPROVED,
            ]);
        $approved->assertRedirect(route('ga.bookings.review', $booking));
        $approved->assertSessionHas('success');
        $this->assertSame(RequestModel::APPROVED, $booking->fresh()->status);
    }
}
