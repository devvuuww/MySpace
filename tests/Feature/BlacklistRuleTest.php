<?php

namespace Tests\Feature;

use App\Exceptions\SemesterNotConfiguredException;
use App\Models\BannerRequest;
use App\Models\Blacklist;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SemesterConfig;
use App\Models\User;
use App\Models\Violation;
use App\Services\PenaltyService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlacklistRuleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $gaStaff;
    protected User $itdAdmin;
    protected Room $room;
    protected SemesterConfig $semesterA;
    protected SemesterConfig $semesterB;
    protected PenaltyService $penaltyService;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Blacklist::query()->delete();
        Violation::query()->delete();
        SemesterConfig::query()->delete();

        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $this->semesterA = SemesterConfig::create([
            'semester_name' => 'Semester A (Current)',
            'start_date' => $today->copy()->subDays(30)->toDateString(),
            'end_date' => $today->copy()->addDays(60)->toDateString(),
        ]);

        $this->semesterB = SemesterConfig::create([
            'semester_name' => 'Semester B (Next)',
            'start_date' => $today->copy()->addDays(90)->toDateString(),
            'end_date' => $today->copy()->addDays(270)->toDateString(),
        ]);

        $this->requester = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->firstOrFail();
        $this->gaStaff = User::where('role', User::GA_STAFF)->firstOrFail();
        $this->itdAdmin = User::where('role', User::ITD_ADMIN)->firstOrFail();
        $this->room = Room::where('code', 'B210A')->firstOrFail();
        $this->penaltyService = app(PenaltyService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function makeBookingForDate(string $dateStr, string $status = RequestModel::APPROVED): RoomBooking
    {
        $req = RequestModel::create([
            'reference_no' => 'MS-2611-' . random_int(1000, 9999),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => strtoupper($status),
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $this->room->id,
            'event_name' => 'Test Booking Event',
            'event_type_id' => 1,
            'description' => 'Test booking description',
            'participant_count' => 20,
            'event_date' => $dateStr,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
        ]);
    }

    public function test_first_confirmed_violation_produces_warning_and_no_blacklist(): void
    {
        $booking = $this->makeBookingForDate(Carbon::now('Asia/Jakarta')->toDateString());

        $violation = $this->penaltyService->recordViolation($this->requester, $booking, Violation::D_DAY_CANCELLATION);

        $this->assertSame(Violation::WARNING, $violation->outcome);
        $this->assertSame(1, Violation::where('user_id', $this->requester->id)->count());
        $this->assertSame(0, Blacklist::where('user_id', $this->requester->id)->count());
        $this->assertNull($this->penaltyService->activeBlacklist($this->requester));
    }

    public function test_second_confirmed_violation_creates_blacklist_with_semester_a_period_length(): void
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $booking1 = $this->makeBookingForDate($today->toDateString());
        $booking2 = $this->makeBookingForDate($today->toDateString());

        $v1 = $this->penaltyService->recordViolation($this->requester, $booking1, Violation::NO_SHOW);
        $this->assertSame(Violation::WARNING, $v1->outcome);

        $v2 = $this->penaltyService->recordViolation($this->requester, $booking2, Violation::D_DAY_CANCELLATION);
        $this->assertSame(Violation::BLACKLIST, $v2->outcome);

        $expectedEndDate = $today->copy()->addDays(90)->toDateString();

        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $blacklist = $this->penaltyService->activeBlacklist($this->requester);
        $this->assertNotNull($blacklist);
        $this->assertSame($today->toDateString(), $blacklist->start_date->toDateString());
        $this->assertSame($expectedEndDate, $blacklist->end_date->toDateString());
    }

    public function test_no_semester_at_all_throws_exception_and_creates_nothing(): void
    {
        SemesterConfig::query()->delete();

        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $booking = $this->makeBookingForDate($todayStr, RequestModel::APPROVED);

        $this->expectException(SemesterNotConfiguredException::class);
        $this->penaltyService->recordViolation($this->requester, $booking, Violation::D_DAY_CANCELLATION);
    }

    public function test_blacklisted_user_cannot_book_room_but_can_submit_banner_request(): void
    {
        $this->penaltyService->recordViolation($this->requester, null, Violation::NO_SHOW);
        $this->penaltyService->recordViolation($this->requester, null, Violation::D_DAY_CANCELLATION);
        $this->assertTrue($this->penaltyService->isUserBlacklisted($this->requester));

        $eventDate = Carbon::now('Asia/Jakarta')->addDays(5)->toDateString();

        $bookingResponse = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Blocked Room Booking',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Should be refused because user is blacklisted.',
            'participant_count' => 20,
            'event_date' => $eventDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('perm.pdf', 200, 'application/pdf'),
        ]);

        $bookingResponse->assertSessionHasErrors('event_date');

        $initialBannerCount = BannerRequest::count();
        $bannerResponse = $this->actingAs($this->requester)->post(route('banners.store'), [
            'title' => 'Allowed Campus Banner While Blacklisted',
            'placement_location' => 'Lobby B',
            'start_date' => Carbon::now('Asia/Jakarta')->addDays(3)->toDateString(),
            'end_date' => Carbon::now('Asia/Jakarta')->addDays(10)->toDateString(),
            'banner_size' => 'X Banner',
            'artwork_doc' => UploadedFile::fake()->create('artwork.jpg', 300, 'image/jpeg'),
            'approval_letter_doc' => UploadedFile::fake()->create('approval.pdf', 250, 'application/pdf'),
        ]);

        $bannerResponse->assertSessionHasNoErrors();
        $this->assertSame($initialBannerCount + 1, BannerRequest::count());
    }
}
