<?php

namespace Tests\Feature;

use App\Mail\BannerRequestReceived;
use App\Mail\BookingCancelled;
use App\Mail\CheckInReminder;
use App\Mail\DailyRecap;
use App\Mail\RequestApproved;
use App\Mail\RequestRejected;
use App\Mail\RoomBookingReceived;
use App\Models\BannerRequest;
use App\Models\BannerTypeLocation;
use App\Models\Blacklist;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\Holiday;
use App\Models\Notification;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SemesterConfig;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmailNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $gaStaff;
    protected User $itdAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));

        Notification::query()->delete();
        Blacklist::query()->delete();
        Violation::query()->delete();

        $this->requester = User::where('role', User::REQUESTER)
            ->where('is_profile_complete', true)
            ->where('is_active', true)
            ->firstOrFail();

        $this->gaStaff = User::where('role', User::GA_STAFF)
            ->where('is_active', true)
            ->firstOrFail();

        $this->itdAdmin = User::where('role', User::ITD_ADMIN)
            ->where('is_active', true)
            ->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function validBookingPayload(Room $room, string $dateStr = '2026-12-03', string $start = '09:00', string $end = '11:00'): array
    {
        $activityId = EventActivity::orderBy('id')->value('id') ?? 1;

        return [
            'room_id' => $room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik ?: '01081250001',
            'faculty_unit_id' => $this->requester->faculty_unit_id ?: 1,
            'phone' => $this->requester->phone ?: '081234567890',
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Academic Research Symposium',
            'event_type' => 'Seminar',
            'activities' => [$activityId],
            'description' => 'Research symposium presentation',
            'participant_count' => 25,
            'event_date' => $dateStr,
            'start_time' => $start,
            'end_time' => $end,
            'room_setup' => 'Classroom',
            'has_vendor' => '0',
            'room_permission_form' => UploadedFile::fake()->create('permission.pdf', 120, 'application/pdf'),
        ];
    }

    protected function createBookingRecord(array $overrides = []): RoomBooking
    {
        $room = $overrides['room'] ?? Room::where('code', 'B210A')->firstOrFail();
        $eventType = EventType::orderBy('id')->firstOrFail();
        $status = $overrides['status'] ?? RequestModel::PENDING;

        $req = RequestModel::create([
            'reference_no' => $overrides['reference_no'] ?? ('MS-2611-' . random_int(1000, 9999)),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $overrides['requester_id'] ?? $this->requester->id,
            'status' => $status,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => $overrides['event_name'] ?? 'Test Classroom Session',
            'event_type_id' => $eventType->id,
            'description' => 'Test booking description',
            'participant_count' => 20,
            'event_date' => $overrides['event_date'] ?? '2026-12-03',
            'start_time' => $overrides['start_time'] ?? '09:00:00',
            'end_time' => $overrides['end_time'] ?? '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ])->load(['request.requester', 'room.category']);
    }

    /**
     * a) A valid room booking submit sends RoomBookingReceived once and creates a notifications row with the dedupe key.
     */
    public function test_a_valid_room_booking_submit_sends_room_booking_received_once_and_creates_notification_with_dedupe_key(): void
    {
        $room = Room::where('code', 'B210A')->firstOrFail();
        RoomBooking::where('room_id', $room->id)->whereDate('event_date', '2026-12-03')->delete();

        $response = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->validBookingPayload($room, '2026-12-03', '09:00', '11:00')
        );

        $response->assertRedirect();
        Mail::assertSent(RoomBookingReceived::class, 1);

        $booking = RoomBooking::latest('request_id')->firstOrFail();
        $expectedDedupe = "RECEIVED:{$booking->request_id}:{$this->requester->id}";

        $notif = Notification::where('dedupe_key', $expectedDedupe)->first();
        $this->assertNotNull($notif);
        $this->assertSame(Notification::RECEIVED, $notif->notification_type);
        $this->assertSame(Notification::SENT, $notif->send_status);
        $this->assertSame("Your room booking request {$booking->reference_no} is received", $notif->subject);
    }

    /**
     * b) A booking that fails overlap sends no email and creates no notification.
     */
    public function test_b_booking_that_fails_overlap_sends_no_email_and_creates_no_notification(): void
    {
        $room = Room::where('code', 'B210A')->firstOrFail();
        RoomBooking::where('room_id', $room->id)->whereDate('event_date', '2026-12-03')->delete();

        $this->createBookingRecord([
            'room' => $room,
            'status' => RequestModel::APPROVED,
            'event_date' => '2026-12-03',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        Notification::query()->delete();
        Mail::fake();

        $response = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->validBookingPayload($room, '2026-12-03', '09:30', '10:30')
        );

        $response->assertSessionHasErrors('start_time');
        Mail::assertNothingSent();
        $this->assertSame(0, Notification::count());
    }

    /**
     * c) A banner submit sends BannerRequestReceived once.
     */
    public function test_c_banner_submit_sends_banner_request_received_once(): void
    {
        $btl = BannerTypeLocation::firstOrFail();

        $response = $this->actingAs($this->requester)->post(route('banners.store'), [
            'title' => 'UPH Annual Tech Expo Banner',
            'banner_type_id' => $btl->banner_type_id,
            'banner_location_id' => $btl->banner_location_id,
            'banner_size' => '60cm x 160cm',
            'start_date' => '2026-12-03',
            'end_date' => '2026-12-10',
            'artwork_doc' => UploadedFile::fake()->create('artwork.pdf', 200, 'application/pdf'),
            'approval_letter_doc' => UploadedFile::fake()->create('approval.pdf', 150, 'application/pdf'),
        ]);

        $response->assertRedirect();
        Mail::assertSent(BannerRequestReceived::class, 1);

        $banner = BannerRequest::latest('request_id')->firstOrFail();
        $expectedDedupe = "RECEIVED:{$banner->request_id}:{$this->requester->id}";

        $notif = Notification::where('dedupe_key', $expectedDedupe)->first();
        $this->assertNotNull($notif);
        $this->assertSame(Notification::SENT, $notif->send_status);
        $this->assertSame("Your banner request {$banner->reference_no} is received", $notif->subject);
    }

    /**
     * d) GA approve sends RequestApproved; GA reject without a reason is refused and sends nothing;
     *    GA reject with a reason sends RequestRejected with the reason in the body.
     */
    public function test_d_ga_approve_and_reject_email_behavior(): void
    {
        $booking1 = $this->createBookingRecord(['event_date' => '2026-12-04', 'start_time' => '09:00:00', 'end_time' => '11:00:00']);
        $booking2 = $this->createBookingRecord(['event_date' => '2026-12-04', 'start_time' => '13:00:00', 'end_time' => '15:00:00']);

        // 1. GA Approve
        $approveRes = $this->actingAs($this->gaStaff)->post(route('ga.bookings.status', $booking1), [
            'status' => RequestModel::APPROVED,
        ]);
        $approveRes->assertRedirect();
        Mail::assertSent(RequestApproved::class, 1);

        // 2. GA Reject without reason -> refused and sends nothing
        Mail::fake();
        $rejectNoReasonRes = $this->actingAs($this->gaStaff)->post(route('ga.bookings.status', $booking2), [
            'status' => RequestModel::REJECTED,
            'rejection_reason' => '',
        ]);
        $rejectNoReasonRes->assertSessionHasErrors('rejection_reason');
        Mail::assertNothingSent();

        // 3. GA Reject with reason -> sends RequestRejected with reason in body
        $reason = 'Room reserved for university accreditation inspection.';
        $rejectRes = $this->actingAs($this->gaStaff)->post(route('ga.bookings.status', $booking2), [
            'status' => RequestModel::REJECTED,
            'rejection_reason' => $reason,
        ]);
        $rejectRes->assertRedirect();

        Mail::assertSent(RequestRejected::class, function (RequestRejected $mail) use ($booking2, $reason) {
            $rendered = $mail->render();

            return $mail->referenceNo === $booking2->reference_no
                && str_contains($rendered, $reason)
                && str_contains($rendered, 'Rejected');
        });
    }

    /**
     * e) Cancel at H-1 sends BookingCancelled with no penalty block.
     */
    public function test_e_cancel_at_h1_sends_booking_cancelled_with_no_penalty_block(): void
    {
        $booking = $this->createBookingRecord([
            'status' => RequestModel::APPROVED,
            'event_date' => '2026-11-29', // H-1 relative to 2026-11-28
        ]);

        $response = $this->actingAs($this->requester)->post(route('bookings.cancel', $booking));
        $response->assertRedirect();

        Mail::assertSent(BookingCancelled::class, function (BookingCancelled $mail) {
            $rendered = $mail->render();

            return $mail->penaltyBlock === null
                && ! str_contains($rendered, 'Warning: this cancellation is recorded as a violation')
                && ! str_contains($rendered, 'Blacklisted until');
        });
    }

    /**
     * f) Cancel on D-Day of a Pending booking, with confirmation, sends BookingCancelled with the warning block
     *    (first violation). A second one shows the blacklist block with the end date.
     */
    public function test_f_cancel_on_dday_of_pending_booking_sends_warning_block_then_blacklist_block(): void
    {
        $booking1 = $this->createBookingRecord([
            'status' => RequestModel::PENDING,
            'event_date' => '2026-11-28', // D-Day
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);

        $booking2 = $this->createBookingRecord([
            'status' => RequestModel::PENDING,
            'event_date' => '2026-11-28', // D-Day
            'start_time' => '15:30:00',
            'end_time' => '17:30:00',
        ]);

        // 1st D-Day cancellation of PENDING booking -> Warning block
        $res1 = $this->actingAs($this->requester)->post(route('bookings.cancel', $booking1), [
            'confirm_dday' => '1',
        ]);
        $res1->assertRedirect();

        Mail::assertSent(BookingCancelled::class, function (BookingCancelled $mail) use ($booking1) {
            $rendered = $mail->render();

            return $mail->booking->request_id === $booking1->request_id
                && str_contains($rendered, 'Warning: this cancellation is recorded as a violation. Your next violation will result in a blacklist until');
        });

        // 2nd D-Day cancellation of PENDING booking -> Blacklist block with end date
        Mail::fake();
        $res2 = $this->actingAs($this->requester)->post(route('bookings.cancel', $booking2), [
            'confirm_dday' => '1',
        ]);
        $res2->assertRedirect();

        $blacklist = Blacklist::where('user_id', $this->requester->id)->latest('id')->firstOrFail();
        $endDateFormatted = Carbon::parse($blacklist->end_date, 'Asia/Jakarta')->format('d M Y');

        Mail::assertSent(BookingCancelled::class, function (BookingCancelled $mail) use ($booking2, $endDateFormatted) {
            $rendered = $mail->render();

            return $mail->booking->request_id === $booking2->request_id
                && str_contains($rendered, "Blacklisted until {$endDateFormatted}. Room booking is blocked until then.");
        });
    }

    /**
     * g) The check-in reminder is sent once for an APPROVED classroom booking starting in 30 minutes,
     *    and not again on the next run.
     */
    public function test_g_checkin_reminder_sent_once_for_approved_classroom_booking_starting_in_30_minutes_and_not_again(): void
    {
        RoomBooking::whereDate('event_date', '2026-11-28')->delete();

        $classroom = Room::where('code', 'B210A')->firstOrFail();
        $booking = $this->createBookingRecord([
            'room' => $classroom,
            'status' => RequestModel::APPROVED,
            'event_date' => '2026-11-28',
            'start_time' => '10:30:00', // 30 minutes from 10:00:00
            'end_time' => '12:00:00',
        ]);

        Artisan::call('emails:check-in-reminders');
        Mail::assertSent(CheckInReminder::class, 1);

        $expectedDedupe = "CHECK_IN_REMINDER:{$booking->request_id}:{$this->requester->id}";
        $this->assertTrue(Notification::where('dedupe_key', $expectedDedupe)->exists());

        // Second run must not send again
        Artisan::call('emails:check-in-reminders');
        Mail::assertSent(CheckInReminder::class, 1);
    }

    /**
     * h) A cancelled or rejected booking gets no check-in reminder.
     */
    public function test_h_cancelled_or_rejected_booking_gets_no_checkin_reminder(): void
    {
        RoomBooking::whereDate('event_date', '2026-11-28')->delete();

        $classroom = Room::where('code', 'B210A')->firstOrFail();
        $this->createBookingRecord([
            'room' => $classroom,
            'status' => RequestModel::CANCELLED,
            'event_date' => '2026-11-28',
            'start_time' => '10:30:00',
            'end_time' => '12:00:00',
        ]);
        $this->createBookingRecord([
            'room' => $classroom,
            'status' => RequestModel::REJECTED,
            'event_date' => '2026-11-28',
            'start_time' => '10:30:00',
            'end_time' => '12:00:00',
        ]);

        Artisan::call('emails:check-in-reminders');
        Mail::assertNotSent(CheckInReminder::class);
    }

    /**
     * i) The daily recap is not sent on Saturday, not sent on a holiday, and not sent when there are no pending requests.
     */
    public function test_i_daily_recap_not_sent_on_saturday_holiday_or_when_no_pending_requests(): void
    {
        RequestModel::where('status', RequestModel::PENDING)->update(['status' => RequestModel::APPROVED]);
        $pendingBooking = $this->createBookingRecord(['status' => RequestModel::PENDING]);

        // 1. Saturday (2026-11-28 is Saturday)
        Carbon::setTestNow(Carbon::parse('2026-11-28 08:00:00', 'Asia/Jakarta'));
        Artisan::call('emails:daily-recap');
        Mail::assertNotSent(DailyRecap::class);

        // 2. Holiday on Monday 2026-11-30
        Holiday::updateOrCreate(
            ['holiday_date' => '2026-11-30'],
            ['name' => 'Campus Test Holiday', 'holiday_type' => Holiday::NATIONAL_HOLIDAY]
        );
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        Artisan::call('emails:daily-recap');
        Mail::assertNotSent(DailyRecap::class);

        // 3. Working day Tuesday 2026-12-01 with NO pending requests
        Holiday::whereDate('holiday_date', '2026-12-01')->delete();
        $pendingBooking->request->update(['status' => RequestModel::APPROVED]);
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));
        Artisan::call('emails:daily-recap');
        Mail::assertNotSent(DailyRecap::class);
    }

    /**
     * j) The daily recap is sent once per GA user per day (dedupe).
     */
    public function test_j_daily_recap_sent_once_per_ga_user_per_day_dedupe(): void
    {
        RequestModel::where('status', RequestModel::PENDING)->update(['status' => RequestModel::APPROVED]);
        $this->createBookingRecord(['status' => RequestModel::PENDING]);

        Holiday::whereDate('holiday_date', '2026-12-01')->delete();
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));

        $activeGaUsers = User::where('role', User::GA_STAFF)->where('is_active', true)->get();
        $this->assertNotEmpty($activeGaUsers);

        Artisan::call('emails:daily-recap');
        Mail::assertSent(DailyRecap::class, $activeGaUsers->count());

        foreach ($activeGaUsers as $ga) {
            $this->assertTrue(
                Notification::where('dedupe_key', "DAILY_RECAP:2026-12-01:{$ga->id}")
                    ->where('send_status', Notification::SENT)
                    ->exists()
            );
        }

        // Second run on the same day sends nothing new
        Artisan::call('emails:daily-recap');
        Mail::assertSent(DailyRecap::class, $activeGaUsers->count());
    }

    /**
     * k) If the mail driver throws an exception, the booking is still saved, and a notifications row with send_status FAILED exists.
     */
    public function test_k_if_mail_driver_throws_exception_booking_is_still_saved_and_notification_is_failed(): void
    {
        $room = Room::where('code', 'B210A')->firstOrFail();
        RoomBooking::where('room_id', $room->id)->whereDate('event_date', '2026-12-05')->delete();

        Mail::shouldReceive('to')
            ->once()
            ->andThrow(new \RuntimeException('Simulated SMTP transport failure'));

        $response = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->validBookingPayload($room, '2026-12-05', '09:00', '11:00')
        );

        $response->assertRedirect();

        $booking = RoomBooking::where('room_id', $room->id)
            ->whereDate('event_date', '2026-12-05')
            ->first();
        $this->assertNotNull($booking);

        $notif = Notification::where('request_id', $booking->request_id)->first();
        $this->assertNotNull($notif);
        $this->assertSame(Notification::FAILED, $notif->send_status);
        $this->assertStringContainsString('Simulated SMTP transport failure', (string) $notif->error_message);
    }
}
