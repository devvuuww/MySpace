<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\ClassroomVerification;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StatusHistory;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaAdminFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $otherRequester;
    protected User $gaStaff;
    protected User $itdAdmin;
    protected Room $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Blacklist::query()->delete();
        Violation::query()->delete();

        $requesters = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->take(2)->get();
        $this->requester = $requesters[0];
        $this->otherRequester = $requesters[1];
        $this->gaStaff = User::where('role', User::GA_STAFF)->firstOrFail();
        $this->itdAdmin = User::where('role', User::ITD_ADMIN)->firstOrFail();
        $this->classroom = Room::where('code', 'B210A')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function createBooking(array $attributes = []): RoomBooking
    {
        $eventDate = $attributes['event_date'] ?? Carbon::now('Asia/Jakarta')->addDays(15)->toDateString();
        $status = strtoupper($attributes['status'] ?? RequestModel::PENDING);
        $userId = $attributes['user_id'] ?? $this->requester->id;

        $req = RequestModel::create([
            'reference_no' => 'MS-2611-' . random_int(1000, 9999),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $userId,
            'status' => $status,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $attributes['room_id'] ?? $this->classroom->id,
            'event_name' => $attributes['event_name'] ?? 'Sample Workshop',
            'event_type_id' => 1,
            'description' => 'A workshop event for testing.',
            'participant_count' => 25,
            'event_date' => $eventDate,
            'start_time' => $attributes['start_time'] ?? '09:00:00',
            'end_time' => $attributes['end_time'] ?? '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => $attributes['room_setup'] ?? 'Classroom',
        ]);
    }

    public function test_reject_without_reason_refused(): void
    {
        $booking = $this->createBooking(['status' => RequestModel::PENDING]);

        $response = $this->actingAs($this->gaStaff)
            ->post(route('ga.bookings.status', $booking), [
                'status' => RequestModel::REJECTED,
                'rejection_reason' => '',
            ]);

        $response->assertSessionHasErrors(['rejection_reason']);
        $this->assertSame(RequestModel::PENDING, $booking->fresh()->status);
    }

    public function test_checkin_success(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:10:00', 'Asia/Jakarta'));

        $booking = $this->createBooking([
            'user_id' => $this->requester->id,
            'event_date' => '2026-11-25',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'status' => RequestModel::APPROVED,
        ]);

        $response = $this->actingAs($this->requester)
            ->post(route('checkin.store'), [
                'token' => $this->classroom->qr_token,
            ]);

        $response->assertOk();
        $response->assertViewHas('success', true);
        $this->assertNotNull($booking->fresh(['checkIn'])->check_in_at);
    }

    public function test_empty_verification_releases_and_creates_violation(): void
    {
        $date = Carbon::now('Asia/Jakarta')->toDateString();

        $booking = $this->createBooking([
            'event_date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => RequestModel::APPROVED,
        ]);

        ClassroomVerification::create([
            'request_id' => $booking->request_id,
            'flagged_at' => Carbon::now('Asia/Jakarta')->subMinutes(10),
        ]);

        $response = $this->actingAs($this->gaStaff)
            ->post(route('ga.verification.verify', $booking), [
                'result' => ClassroomVerification::EMPTY,
            ]);

        $response->assertRedirect(route('ga.verification.index'));
        $response->assertSessionHas('success');

        $freshBooking = $booking->fresh(['request', 'classroomVerification']);
        $this->assertSame(RequestModel::RELEASED, $freshBooking->status);
        $this->assertSame(ClassroomVerification::EMPTY, $freshBooking->verification_result);

        $this->assertDatabaseHas('violations', [
            'request_id' => $booking->request_id,
            'user_id' => $this->requester->id,
            'violation_type' => Violation::NO_SHOW,
        ]);

        $history = StatusHistory::where('request_id', $booking->request_id)
            ->where('to_status', RequestModel::RELEASED)
            ->first();
        $this->assertNotNull($history);
    }

    public function test_itd_admin_cannot_approve_booking(): void
    {
        $booking = $this->createBooking(['status' => RequestModel::PENDING]);

        $response = $this->actingAs($this->itdAdmin)
            ->post(route('ga.bookings.status', $booking), [
                'status' => RequestModel::APPROVED,
            ]);

        $response->assertStatus(403);
        $this->assertSame(RequestModel::PENDING, $booking->fresh()->status);
    }
}
