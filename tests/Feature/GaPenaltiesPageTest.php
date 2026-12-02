<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SemesterConfig;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GaPenaltiesPageTest extends TestCase
{
    use DatabaseTransactions;

    protected User $gaStaff;
    protected User $requester;
    protected Room $room;
    protected SemesterConfig $semester;

    protected function setUp(): void
    {
        parent::setUp();

        Blacklist::query()->delete();
        Violation::query()->delete();

        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $this->semester = SemesterConfig::first() ?? SemesterConfig::create([
            'semester_name' => 'Test Semester',
            'start_date' => $today->copy()->subMonth()->toDateString(),
            'end_date' => $today->copy()->addMonths(5)->toDateString(),
        ]);

        $this->gaStaff = User::where('role', User::GA_STAFF)->firstOrFail();
        $this->requester = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->firstOrFail();
        $this->room = Room::where('code', 'B210A')->firstOrFail();
    }

    protected function makeBooking(string $refNo): RoomBooking
    {
        $req = RequestModel::create([
            'reference_no' => $refNo,
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::RELEASED,
            'submitted_at' => Carbon::now('Asia/Jakarta')->subDays(4),
        ]);

        return RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $this->room->id,
            'event_name' => 'Colloquium Session',
            'event_type_id' => 1,
            'description' => 'Academic event',
            'participant_count' => 25,
            'event_date' => Carbon::now('Asia/Jakarta')->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
        ]);
    }

    public function test_ga_staff_sees_title_with_real_ampersand_and_read_only_subtitle(): void
    {
        $response = $this->actingAs($this->gaStaff)->get(route('ga.penalties.index'));

        $response->assertStatus(200);
        $response->assertSee('Penalties & Policy Violations', false);
        $response->assertDontSee('Penalties &amp; Policy Violations', false);
        $response->assertDontSee('(UC-', false);
        $response->assertSee('Review classroom no-shows, D-Day cancellation violations, and active blacklists across campus.');
        $response->assertSee('No violations have been recorded yet.');
    }

    public function test_requester_with_active_blacklist_shows_blacklisted_until_and_end_date(): void
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $endDate = $today->copy()->addMonths(3);

        $b1 = $this->makeBooking('MS-2611-9001');
        $b2 = $this->makeBooking('MS-2611-9002');

        Violation::create([
            'user_id' => $this->requester->id,
            'request_id' => $b1->request_id,
            'violation_type' => Violation::NO_SHOW,
            'confirmed_at' => $today->copy()->subDays(5),
            'sequence_no' => 1,
            'outcome' => Violation::WARNING,
        ]);

        $v2 = Violation::create([
            'user_id' => $this->requester->id,
            'request_id' => $b2->request_id,
            'violation_type' => Violation::D_DAY_CANCELLATION,
            'confirmed_at' => $today,
            'sequence_no' => 2,
            'outcome' => Violation::BLACKLIST,
        ]);

        Blacklist::create([
            'user_id' => $this->requester->id,
            'violation_id' => $v2->id,
            'semester_config_id' => $this->semester->id,
            'start_date' => $today->toDateString(),
            'end_date' => $endDate->toDateString(),
        ]);

        $response = $this->actingAs($this->gaStaff)->get(route('ga.penalties.index', [
            'user_id' => $this->requester->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Blacklisted until ' . $endDate->format('d M Y'));
        $response->assertSee('Active until ' . $endDate->format('d M Y'));
        $response->assertSee('Reason: D-Day Cancellation');
    }

    public function test_non_ga_requester_gets_403_on_ga_penalties(): void
    {
        $response = $this->actingAs($this->requester)->get(route('ga.penalties.index'));

        $response->assertStatus(403);
    }

    public function test_page_is_read_only_and_has_no_post_put_or_delete_forms(): void
    {
        $response = $this->actingAs($this->gaStaff)->get(route('ga.penalties.index'));

        $response->assertStatus(200);
        $html = $response->getContent();

        $this->assertDoesNotMatchRegularExpression('/<form[^>]*method\s*=\s*["\']?(post|put|delete)["\']?/i', $html);
        $this->assertDoesNotMatchRegularExpression('/name\s*=\s*["\']_method["\']\s+value\s*=\s*["\'](PUT|DELETE|PATCH|POST)["\']/i', $html);
    }
}
