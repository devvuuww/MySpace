<?php

namespace Tests\Feature;

use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\Blacklist;
use App\Models\ClassroomVerification;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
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

class BlacklistPeriodTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $gaStaff;
    protected Room $room;
    protected PenaltyService $penaltyService;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_BLP',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        $this->requester = User::create([
            'name' => 'Blacklist Period Requester',
            'email' => 'bl.period.' . uniqid() . '@uph.edu',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081261' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081261001111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->gaStaff = User::create([
            'name' => 'Blacklist Period GA',
            'email' => 'bl.ga.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081261' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081261002222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $this->room = Room::create([
            'code' => 'BP101',
            'name' => 'BP101 - BLACKLIST PERIOD ROOM',
            'building' => 'Building B',
            'category_id' => $category->id,
            'capacity' => 40,
            'dimensions' => '8m x 10m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        $this->penaltyService = app(PenaltyService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function configureSingleSemester(string $startDate, string $endDate, string $name = 'Odd Semester 2026/2027'): SemesterConfig
    {
        Blacklist::query()->delete();
        Violation::query()->delete();
        SemesterConfig::query()->delete();

        return SemesterConfig::create([
            'semester_name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    protected function makeBookingOnDate(string $dateStr, string $status = RequestModel::APPROVED): RoomBooking
    {
        $evTypeId = EventType::orderBy('id')->value('id') ?? 1;

        $req = RequestModel::create([
            'reference_no' => 'MS-2612-' . random_int(1000, 9999) . substr(uniqid(), -2),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => $status,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $this->room->id,
            'event_name' => 'Blacklist Period Test Booking',
            'event_type_id' => $evTypeId,
            'description' => 'Testing semester period blacklist calculation.',
            'participant_count' => 15,
            'event_date' => $dateStr,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
        ]);
    }

    protected function makeRealPdfUpload(string $name = 'doc.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF"
        );
    }

    /**
     * a) Semester 17 Aug 2026 to 9 Jan 2027 (146 days). A second violation on 3 Dec 2026 gives end date 27 Apr 2027.
     */
    public function test_a_semester_17_aug_2026_to_9_jan_2027_second_violation_on_3_dec_2026_gives_27_apr_2027(): void
    {
        $semester = $this->configureSingleSemester('2026-08-17', '2027-01-09');
        $this->assertSame(146, $this->penaltyService->calculateSemesterPeriodDays($semester));

        // 1st violation on 20 Nov 2026 -> Warning
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));
        $v1 = $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-11-20'), Violation::NO_SHOW);
        $this->assertSame(Violation::WARNING, $v1->outcome);

        // 2nd violation on 3 Dec 2026 -> Blacklist ending 27 Apr 2027 (146 days inclusive: 03 Dec 2026 .. 27 Apr 2027)
        Carbon::setTestNow(Carbon::parse('2026-12-03 14:30:00', 'Asia/Jakarta'));
        $v2 = $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-12-03'), Violation::D_DAY_CANCELLATION);
        $this->assertSame(Violation::BLACKLIST, $v2->outcome);

        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $blacklist = Blacklist::where('user_id', $this->requester->id)->firstOrFail();

        $this->assertSame('2026-12-03', $blacklist->start_date->toDateString());
        $this->assertSame('2027-04-27', $blacklist->end_date->toDateString());

        // Blacklist page shows stored end date and 146 days period from stored values
        $page = $this->actingAs($this->requester)->get(route('blacklist.index'));
        $page->assertStatus(200);
        $page->assertSee('Blacklisted until 27 Apr 2027');
        $page->assertSee('146 days, from 03 Dec 2026 to 27 Apr 2027');
    }

    /**
     * b) A first violation gives a warning only, and no blacklist row.
     */
    public function test_b_first_violation_gives_warning_only_and_no_blacklist_row(): void
    {
        $this->configureSingleSemester('2026-08-17', '2027-01-09');
        Carbon::setTestNow(Carbon::parse('2026-12-03 09:30:00', 'Asia/Jakarta'));

        $violation = $this->penaltyService->recordViolation(
            $this->requester,
            $this->makeBookingOnDate('2026-12-03'),
            Violation::D_DAY_CANCELLATION
        );

        $this->assertSame(1, $violation->sequence_no);
        $this->assertSame(Violation::WARNING, $violation->outcome);
        $this->assertSame(0, Blacklist::where('user_id', $this->requester->id)->count());
        $this->assertFalse($this->penaltyService->isUserBlacklisted($this->requester));
    }

    /**
     * c) A later violation while a blacklist is active keeps one row, and the end date is the later of the two.
     */
    public function test_c_later_violation_while_blacklist_is_active_keeps_one_row_and_later_end_date(): void
    {
        $this->configureSingleSemester('2026-08-17', '2027-01-09'); // 146 days

        // 1st violation -> Warning
        Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));
        $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-11-10'), Violation::NO_SHOW);

        // 2nd violation on 3 Dec 2026 -> end_date = 27 Apr 2027
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));
        $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-12-03'), Violation::D_DAY_CANCELLATION);
        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $blRow = Blacklist::where('user_id', $this->requester->id)->firstOrFail();
        $originalRowId = $blRow->id;
        $this->assertSame('2027-04-27', $blRow->end_date->toDateString());

        // 3rd violation 10 days later (13 Dec 2026): newEnd = 13 Dec 2026 + 145 days = 07 May 2027 > 27 Apr 2027
        Carbon::setTestNow(Carbon::parse('2026-12-13 10:00:00', 'Asia/Jakarta'));
        $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-12-13'), Violation::NO_SHOW);

        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $blAfter3rd = Blacklist::where('user_id', $this->requester->id)->firstOrFail();
        $this->assertSame($originalRowId, $blAfter3rd->id);
        $this->assertSame('2027-05-07', $blAfter3rd->end_date->toDateString());

        // 4th violation when existing end_date is ALREADY later (e.g. 2027-08-30 > 2026-12-20 + 145 days = 2027-05-14)
        $blAfter3rd->update(['end_date' => '2027-08-30']);
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00', 'Asia/Jakarta'));
        $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-12-20'), Violation::D_DAY_CANCELLATION);

        $this->assertSame(1, Blacklist::where('user_id', $this->requester->id)->count());
        $blAfter4th = Blacklist::where('user_id', $this->requester->id)->firstOrFail();
        $this->assertSame($originalRowId, $blAfter4th->id);
        $this->assertSame('2027-08-30', $blAfter4th->end_date->toDateString());
    }

    /**
     * d) A violation with no configured semester does not record a penalty and shows "Semester dates are not configured".
     */
    public function test_d_violation_with_no_configured_semester_records_no_penalty_and_shows_message(): void
    {
        Blacklist::query()->delete();
        Violation::query()->delete();
        SemesterConfig::query()->delete();

        Carbon::setTestNow(Carbon::parse('2026-12-03 08:30:00', 'Asia/Jakarta'));

        // 1. D-Day cancellation via HTTP
        $booking = $this->makeBookingOnDate('2026-12-03', RequestModel::APPROVED);
        $cancelRes = $this->actingAs($this->requester)
            ->followingRedirects()
            ->post(route('bookings.cancel', $booking), ['confirm_dday' => 1]);

        $cancelRes->assertStatus(200);
        $cancelRes->assertSee('Semester dates are not configured');
        $this->assertSame(0, Violation::where('user_id', $this->requester->id)->count());
        $this->assertSame(0, Blacklist::where('user_id', $this->requester->id)->count());
        $this->assertSame(RequestModel::APPROVED, $booking->fresh()->status);

        // 2. GA EMPTY verification via HTTP
        ClassroomVerification::create([
            'request_id' => $booking->request_id,
            'flagged_at' => Carbon::now('Asia/Jakarta')->subMinutes(10),
        ]);

        $verifyRes = $this->actingAs($this->gaStaff)
            ->followingRedirects()
            ->post(route('ga.verification.verify', $booking), ['result' => ClassroomVerification::EMPTY]);

        $verifyRes->assertStatus(200);
        $verifyRes->assertSee('Semester dates are not configured');
        $this->assertSame(0, Violation::where('user_id', $this->requester->id)->count());
        $this->assertSame(0, Blacklist::where('user_id', $this->requester->id)->count());
        $this->assertSame(RequestModel::APPROVED, $booking->fresh()->status);
    }

    /**
     * e) The blacklist blocks room booking, not banner requests.
     */
    public function test_e_blacklist_blocks_room_booking_and_not_banner_requests(): void
    {
        $this->configureSingleSemester('2026-08-17', '2027-01-09');
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));

        $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-12-03'), Violation::NO_SHOW);
        $this->penaltyService->recordViolation($this->requester, $this->makeBookingOnDate('2026-12-03'), Violation::D_DAY_CANCELLATION);
        $this->assertTrue($this->penaltyService->isUserBlacklisted($this->requester));

        $actName = EventActivity::orderBy('id')->value('name') ?: 'Seminar';
        $evTypeId = EventType::orderBy('id')->value('id') ?: 1;

        // Room booking is blocked (both GET wizard via EnsureNotBlacklisted and POST bookings.store)
        $wizardGet = $this->actingAs($this->requester)->get(route('bookings.create', [
            'room' => $this->room->id,
            'date' => '2026-12-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]));
        $wizardGet->assertRedirect();
        $this->assertStringContainsString('27 Apr 2027', (string) session('error'));

        $bookPost = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => 'student',
            'event_name' => 'Blocked Room Booking While Blacklisted',
            'event_type_id' => $evTypeId,
            'activities' => [$actName],
            'description' => 'Should be blocked by active blacklist.',
            'participant_count' => 15,
            'event_date' => '2026-12-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'has_vendor' => false,
            'room_permission_form' => $this->makeRealPdfUpload('perm.pdf'),
        ]);
        $bookPost->assertSessionHasErrors('event_date');
        $this->assertStringContainsString('27 Apr 2027', session('errors')->first('event_date'));

        // Banner request is NOT blocked (GET /banners/create -> 200 and POST /banners -> creates banner)
        $bannerCreateGet = $this->actingAs($this->requester)->get(route('banners.create'));
        $bannerCreateGet->assertStatus(200);

        $bannerType = BannerType::with('bannerLocations')->orderBy('id')->first()
            ?? BannerType::create(['name' => 'Giant Banner', 'default_dimensions' => '400cm x 600cm']);
        $bannerLoc = $bannerType->bannerLocations->first()
            ?? BannerLocation::orderBy('id')->first()
            ?? BannerLocation::create(['name' => 'Building B']);
        if (! $bannerType->bannerLocations()->where('banner_locations.id', $bannerLoc->id)->exists()) {
            $bannerType->bannerLocations()->attach($bannerLoc->id);
        }

        $beforeBannerCount = BannerRequest::count();
        $bannerPost = $this->actingAs($this->requester)->post(route('banners.store'), [
            'title' => 'Allowed Banner While Blacklisted',
            'banner_type' => $bannerType->name,
            'placement_location' => $bannerLoc->name,
            'banner_size' => '400cm x 600cm',
            'start_date' => '2026-12-08',
            'end_date' => '2026-12-15',
            'artwork_doc' => $this->makeRealPdfUpload('artwork.pdf'),
            'approval_letter_doc' => $this->makeRealPdfUpload('approval.pdf'),
        ]);
        $bannerPost->assertSessionHasNoErrors();
        $this->assertSame($beforeBannerCount + 1, BannerRequest::count());
    }

    /**
     * f) The Penalties page text contains "Blacklist for one semester period" and does not contain "semester end".
     */
    public function test_f_penalties_page_contains_blacklist_for_one_semester_period_and_not_semester_end(): void
    {
        // Check GA Penalties page (/ga/penalties)
        $gaPenalties = $this->actingAs($this->gaStaff)->get(route('ga.penalties.index'));
        $gaPenalties->assertStatus(200);
        $gaPenalties->assertSee('Cancel on H-1 or earlier');
        $gaPenalties->assertSee('No penalty');
        $gaPenalties->assertSee('Cancel on D-Day');
        $gaPenalties->assertSee('Confirmed no-show');
        $gaPenalties->assertSee('Violation');
        $gaPenalties->assertSee('First violation');
        $gaPenalties->assertSee('Warning');
        $gaPenalties->assertSee('Later violations');
        $gaPenalties->assertSee('Blacklist for one semester period');
        $this->assertStringNotContainsStringIgnoringCase('semester end', $gaPenalties->getContent());

        // Check Requester Blacklist & Penalty Rules page (/blacklist)
        $reqBlacklist = $this->actingAs($this->requester)->get(route('blacklist.index'));
        $reqBlacklist->assertStatus(200);
        $reqBlacklist->assertSee('Cancel on H-1 or earlier');
        $reqBlacklist->assertSee('No penalty');
        $reqBlacklist->assertSee('Cancel on D-Day');
        $reqBlacklist->assertSee('Confirmed no-show');
        $reqBlacklist->assertSee('Violation');
        $reqBlacklist->assertSee('First violation');
        $reqBlacklist->assertSee('Warning');
        $reqBlacklist->assertSee('Later violations');
        $reqBlacklist->assertSee('Blacklist for one semester period');
        $this->assertStringNotContainsStringIgnoringCase('semester end', $reqBlacklist->getContent());

        // Verify the dummy user req1myspace@gmail.com sees stored end date 27 Apr 2027 & 146 days on /blacklist
        $dummyUser = User::where('email', 'req1myspace@gmail.com')->first();
        if ($dummyUser) {
            Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00', 'Asia/Jakarta'));
            $dummyPage = $this->actingAs($dummyUser)->get(route('blacklist.index'));
            $dummyPage->assertStatus(200);
            $dummyPage->assertSee('Blacklisted until 27 Apr 2027');
            $dummyPage->assertSee('146 days, from 03 Dec 2026 to 27 Apr 2027');
            $dummyPage->assertSee('Blacklist for one semester period');
            $this->assertStringNotContainsStringIgnoringCase('semester end', $dummyPage->getContent());
        }
    }
}
