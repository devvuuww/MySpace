<?php

namespace Tests\Feature;

use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DecisionHistorySearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function createRequester(string $suffix = '1'): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_SEARCH',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        return User::create([
            'name' => "Requester Search {$suffix}",
            'email' => "requester.dh.{$suffix}." . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081258' . str_pad($suffix, 3, '0', STR_PAD_LEFT),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081234567890',
            'is_profile_complete' => true,
        ]);
    }

    protected function createGaStaff(string $name = 'GA Search Staff'): User
    {
        $faculty = FacultyUnit::orderBy('id')->first();

        return User::create([
            'name' => $name,
            'email' => 'ga.dh.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081257' . random_int(100, 999),
            'faculty_unit_id' => $faculty?->id,
            'phone' => '081234567891',
            'is_profile_complete' => true,
        ]);
    }

    protected function createItdAdmin(): User
    {
        $faculty = FacultyUnit::orderBy('id')->first();

        return User::create([
            'name' => 'ITD Admin Search',
            'email' => 'itd.dh.' . uniqid() . '@uph.edu',
            'role' => User::ITD_ADMIN,
            'npm_nik' => '01081256' . random_int(100, 999),
            'faculty_unit_id' => $faculty?->id,
            'phone' => '081234567892',
            'is_profile_complete' => true,
        ]);
    }

    protected function getOrCreateRoom(string $code = 'B210A', string $name = 'B210A'): Room
    {
        $cat = RoomCategory::firstOrCreate(
            ['code' => 'CLASSROOM'],
            ['name' => 'Classroom', 'is_auditorium' => false, 'requires_checkin' => true]
        );

        return Room::firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'building' => 'Building B',
                'category_id' => $cat->id,
                'capacity' => 50,
                'dimensions' => '8m x 10m',
                'operating_hours' => '07:00 - 17:00 WIB',
                'lead_time_days' => 3,
                'status' => Room::AVAILABLE,
            ]
        );
    }

    protected function createRoomDecision(
        User $requester,
        Room $room,
        string $referenceNo,
        string $eventName,
        string $toStatus,
        ?User $actor,
        ?string $reason
    ): StatusHistory {
        $eventTypeId = EventType::orderBy('id')->value('id') ?? EventType::create([
            'code' => 'SEMINAR_DH',
            'name' => 'Academic Seminar',
        ])->id;

        $req = RequestModel::create([
            'reference_no' => $referenceNo,
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'reviewed_by' => $actor?->id,
            'status' => $toStatus,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => $eventName,
            'event_type_id' => $eventTypeId,
            'description' => 'Decision history search test',
            'participant_count' => 25,
            'event_date' => Carbon::now('Asia/Jakarta')->addDays(5)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
        ]);

        return StatusHistory::create([
            'request_id' => $req->id,
            'from_status' => RequestModel::PENDING,
            'to_status' => $toStatus,
            'changed_by' => $actor?->id,
            'changed_at' => Carbon::now('Asia/Jakarta'),
            'reason' => $reason,
        ]);
    }

    protected function createBannerDecision(
        User $requester,
        string $referenceNo,
        string $bannerTitle,
        string $locationName,
        string $toStatus,
        ?User $actor,
        ?string $reason
    ): StatusHistory {
        $bannerType = BannerType::orderBy('id')->first() ?? BannerType::create([
            'code' => 'X_BANNER',
            'name' => 'X Banner',
        ]);

        $bannerLoc = BannerLocation::firstOrCreate(
            ['code' => strtoupper(str_replace(' ', '_', $locationName))],
            ['name' => $locationName]
        );

        \App\Models\BannerTypeLocation::firstOrCreate([
            'banner_type_id' => $bannerType->id,
            'banner_location_id' => $bannerLoc->id,
        ]);

        $req = RequestModel::create([
            'reference_no' => $referenceNo,
            'request_type' => RequestModel::BANNER_REQUEST,
            'requester_id' => $requester->id,
            'reviewed_by' => $actor?->id,
            'status' => $toStatus,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        BannerRequest::create([
            'request_id' => $req->id,
            'title' => $bannerTitle,
            'banner_type_id' => $bannerType->id,
            'banner_location_id' => $bannerLoc->id,
            'banner_size' => '60cm x 160cm',
            'start_date' => Carbon::now('Asia/Jakarta')->addDays(5)->toDateString(),
            'end_date' => Carbon::now('Asia/Jakarta')->addDays(12)->toDateString(),
        ]);

        return StatusHistory::create([
            'request_id' => $req->id,
            'from_status' => RequestModel::PENDING,
            'to_status' => $toStatus,
            'changed_by' => $actor?->id,
            'changed_at' => Carbon::now('Asia/Jakarta'),
            'reason' => $reason,
        ]);
    }

    /**
     * a) q matches a reference_no exactly (for example MS-2611-0033) and returns only that request's history rows.
     */
    public function test_a_q_matches_reference_no_exactly_and_returns_only_that_requests_rows(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('a');
        $room = $this->getOrCreateRoom();

        $this->createRoomDecision($requester, $room, 'MS-2699-0033', 'Target Ref Event', RequestModel::APPROVED, $ga, 'Approved target');
        $this->createRoomDecision($requester, $room, 'MS-2699-0099', 'Other Unrelated Event', RequestModel::APPROVED, $ga, 'Approved other');

        $response = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'MS-2699-0033']));
        $response->assertStatus(200);

        $histories = $response->viewData('histories');
        $this->assertSame(1, $histories->total());
        $this->assertSame('MS-2699-0033', $histories->items()[0]->reference_no);
        $response->assertSee('Target Ref Event');
        $response->assertDontSee('Other Unrelated Event');
    }

    /**
     * b) q matches part of an event name, case-insensitive ("gex" matches "Savriel Gex").
     */
    public function test_b_q_matches_part_of_event_name_case_insensitive(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('b');
        $room = $this->getOrCreateRoom();

        $this->createRoomDecision($requester, $room, 'MS-2699-0101', 'Savriel Gex Annual Concert', RequestModel::APPROVED, $ga, 'Concert approved');
        $this->createRoomDecision($requester, $room, 'MS-2699-0102', 'Calculus Study Group', RequestModel::APPROVED, $ga, 'Study approved');

        $response = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'gex']));
        $response->assertStatus(200);

        $histories = $response->viewData('histories');
        $this->assertGreaterThanOrEqual(1, $histories->total());
        foreach ($histories as $h) {
            $haystack = mb_strtolower($h->booking_event_name . ' ' . $h->banner_title . ' ' . $h->reason . ' ' . $h->reference_no);
            $this->assertStringContainsString('gex', $haystack);
        }
        $response->assertSee('Savriel Gex Annual Concert');
        $response->assertDontSee('Calculus Study Group');
    }

    /**
     * c) q matches a banner title and a banner location name.
     */
    public function test_c_q_matches_banner_title_and_banner_location_name(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('c');

        $this->createBannerDecision($requester, 'MS-2699-0201', 'Festival Musik Kampus', 'Promenade Walkway North', RequestModel::APPROVED, $ga, 'Banner ok');
        $this->createBannerDecision($requester, 'MS-2699-0202', 'Career Expo Poster', 'Main Gate West', RequestModel::APPROVED, $ga, 'Banner ok');

        // Match by banner title
        $resTitle = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'Festival Musik Kampus']));
        $resTitle->assertStatus(200);
        $this->assertSame(1, $resTitle->viewData('histories')->total());
        $resTitle->assertSee('Festival Musik Kampus');
        $resTitle->assertDontSee('Career Expo Poster');

        // Match by banner location name
        $resLoc = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'Promenade Walkway North']));
        $resLoc->assertStatus(200);
        $this->assertSame(1, $resLoc->viewData('histories')->total());
        $resLoc->assertSee('Festival Musik Kampus');
        $resLoc->assertDontSee('Career Expo Poster');
    }

    /**
     * d) q matches the user name of the person who made the change (changed_by).
     */
    public function test_d_q_matches_changed_by_user_name(): void
    {
        $anthony = $this->createGaStaff('Anthony Wiranata UniqueTester');
        $otherGa = $this->createGaStaff('Ephraim UniqueTester');
        $requester = $this->createRequester('d');
        $room = $this->getOrCreateRoom();

        $this->createRoomDecision($requester, $room, 'MS-2699-0301', 'Anthony Reviewed Seminar', RequestModel::APPROVED, $anthony, 'Reviewed');
        $this->createRoomDecision($requester, $room, 'MS-2699-0302', 'Ephraim Reviewed Seminar', RequestModel::APPROVED, $otherGa, 'Reviewed');

        $response = $this->actingAs($anthony)->get(route('ga.decision-history.index', ['q' => 'Anthony Wiranata UniqueTester']));
        $response->assertStatus(200);
        $this->assertSame(1, $response->viewData('histories')->total());
        $response->assertSee('Anthony Reviewed Seminar');
        $response->assertDontSee('Ephraim Reviewed Seminar');
    }

    /**
     * e) q matches text in status_histories.reason.
     */
    public function test_e_q_matches_text_in_status_histories_reason(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('e');
        $room = $this->getOrCreateRoom();

        $this->createRoomDecision($requester, $room, 'MS-2699-0401', 'Vendor Docs Missing Event', RequestModel::REJECTED, $ga, 'Missing signed JSA safety clearance certificate');
        $this->createRoomDecision($requester, $room, 'MS-2699-0402', 'Standard Approved Event', RequestModel::APPROVED, $ga, 'All documents verified');

        $response = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'JSA safety clearance']));
        $response->assertStatus(200);
        $this->assertSame(1, $response->viewData('histories')->total());
        $response->assertSee('Vendor Docs Missing Event');
        $response->assertDontSee('Standard Approved Event');
    }

    /**
     * f) q "%" returns zero rows, not all rows, because the wildcard is escaped.
     */
    public function test_f_q_percent_wildcard_is_escaped_and_returns_zero_rows(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('f');
        $room = $this->getOrCreateRoom();

        $this->createRoomDecision($requester, $room, 'MS-2699-0501', 'Wildcard Test Event', RequestModel::APPROVED, $ga, 'Normal reason without percent');

        $response = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => '%']));
        $response->assertStatus(200);
        $this->assertSame(0, $response->viewData('histories')->total());
        $response->assertSee('No decisions match "%".', false);
    }

    /**
     * g) q combined with Status=APPROVED returns only rows that match both.
     */
    public function test_g_q_combined_with_status_approved_returns_only_rows_matching_both(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('g');
        $room = $this->getOrCreateRoom();

        $this->createRoomDecision($requester, $room, 'MS-2699-0601', 'CombinedGex Approved Talk', RequestModel::APPROVED, $ga, 'Approved talk');
        $this->createRoomDecision($requester, $room, 'MS-2699-0602', 'CombinedGex Rejected Talk', RequestModel::REJECTED, $ga, 'Rejected talk');

        $response = $this->actingAs($ga)->get(route('ga.decision-history.index', [
            'q' => 'CombinedGex',
            'status' => 'APPROVED',
        ]));
        $response->assertStatus(200);
        $this->assertSame(1, $response->viewData('histories')->total());
        $response->assertSee('CombinedGex Approved Talk');
        $response->assertDontSee('CombinedGex Rejected Talk');
    }

    /**
     * h) Pagination: with 25 matching rows, page 2 keeps q in its links.
     */
    public function test_h_pagination_with_25_matching_rows_keeps_q_on_page_2(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('h');
        $room = $this->getOrCreateRoom();

        for ($i = 1; $i <= 25; $i++) {
            $this->createRoomDecision(
                $requester,
                $room,
                sprintf('MS-2699-8%03d', $i),
                sprintf('PaginatedDecisionBatch %02d', $i),
                RequestModel::APPROVED,
                $ga,
                'Batch decision reason'
            );
        }

        $page1 = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'PaginatedDecisionBatch']));
        $page1->assertStatus(200);
        $paginator1 = $page1->viewData('histories');
        $this->assertSame(25, $paginator1->total());
        $this->assertCount(20, $paginator1->items());
        $page1->assertSee('q=PaginatedDecisionBatch', false);

        $page2 = $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'PaginatedDecisionBatch', 'page' => 2]));
        $page2->assertStatus(200);
        $paginator2 = $page2->viewData('histories');
        $this->assertCount(5, $paginator2->items());
        $page2->assertSee('q=PaginatedDecisionBatch', false);
    }

    /**
     * i) GA_STAFF gets 200. REQUESTER and ITD_ADMIN get 403.
     */
    public function test_i_role_access_control_on_decision_history_search(): void
    {
        $ga = $this->createGaStaff();
        $requester = $this->createRequester('i');
        $itd = $this->createItdAdmin();

        $this->actingAs($requester)->get(route('ga.decision-history.index', ['q' => 'MS']))->assertStatus(403);
        $this->actingAs($itd)->get(route('ga.decision-history.index', ['q' => 'MS']))->assertStatus(403);
        $this->actingAs($ga)->get(route('ga.decision-history.index', ['q' => 'MS']))->assertStatus(200);
    }

    /**
     * j) A query with no matches shows "No decisions match".
     */
    public function test_j_query_with_no_matches_shows_no_decisions_match_and_clear_search_link(): void
    {
        $ga = $this->createGaStaff();

        $response = $this->actingAs($ga)->get(route('ga.decision-history.index', [
            'q' => 'NonExistentQuery999XYZ',
            'status' => 'APPROVED',
        ]));
        $response->assertStatus(200);
        $response->assertSee('No decisions match "NonExistentQuery999XYZ".', false);
        $response->assertSee('Clear search');
        $response->assertSee('status=APPROVED', false);
    }
}
