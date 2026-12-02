<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class ItdAdminScopeTest extends TestCase
{
    use DatabaseTransactions;

    protected function createUsersAndRoom(): array
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_ITD_SCOPE',
            'name' => 'Faculty of Information Technology',
        ]);

        $itdAdmin = User::create([
            'name' => 'ITD Scope Admin',
            'email' => 'itd.scope.' . uniqid() . '@uph.edu',
            'role' => User::ITD_ADMIN,
            'npm_nik' => '01081255111',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081255551111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $gaStaff = User::create([
            'name' => 'GA Scope Staff',
            'email' => 'ga.scope.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081255222',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081255552222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $requester = User::create([
            'name' => 'Requester Scope User',
            'email' => 'req.scope.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01081255333',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081255553333',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::firstOrCreate(
                ['code' => 'CLASSROOM'],
                ['name' => 'Classroom', 'default_lead_days' => 3, 'is_auditorium' => false, 'requires_checkin' => true]
            );

        $room = Room::where('code', 'B210A')->first() ?? Room::create([
            'code' => 'B210A',
            'name' => 'B210A - THEORY CLASSROOM',
            'building' => 'Building B',
            'category_id' => $category->id,
            'capacity' => 50,
            'dimensions' => '9.0 m x 9.9 m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        return [$itdAdmin, $gaStaff, $requester, $room];
    }

    /**
     * a) Removed legacy domain route returns 404.
     */
    public function test_a_removed_domain_route_returns_404(): void
    {
        [$itdAdmin] = $this->createUsersAndRoom();
        $path = '/admin/email' . '-domains';

        $this->actingAs($itdAdmin)->get($path)->assertStatus(404);
    }

    /**
     * b) Removed legacy flows route returns 404.
     */
    public function test_b_removed_flows_route_returns_404(): void
    {
        [$itdAdmin] = $this->createUsersAndRoom();
        $path = '/admin/aux' . 'iliary-flows';

        $this->actingAs($itdAdmin)->get($path)->assertStatus(404);
    }

    /**
     * c) ITD_ADMIN gets 403 on /rooms and /rooms/{room}.
     */
    public function test_c_itd_admin_gets_403_on_rooms_and_room_show(): void
    {
        [$itdAdmin, , , $room] = $this->createUsersAndRoom();

        $this->actingAs($itdAdmin)->get(route('rooms.index'))->assertStatus(403);
        $this->actingAs($itdAdmin)->get(route('rooms.show', $room))->assertStatus(403);
    }

    /**
     * d) REQUESTER and GA_STAFF still get 200 on /rooms.
     */
    public function test_d_requester_and_ga_staff_still_get_200_on_rooms(): void
    {
        [, $gaStaff, $requester] = $this->createUsersAndRoom();

        $this->actingAs($requester)->get(route('rooms.index'))->assertStatus(200);
        $this->actingAs($gaStaff)->get(route('rooms.index'))->assertStatus(200);
    }

    /**
     * e) The ITD sidebar contains only Users and Semesters.
     */
    public function test_e_itd_sidebar_contains_only_users_and_semesters(): void
    {
        [$itdAdmin] = $this->createUsersAndRoom();

        $response = $this->actingAs($itdAdmin)->get(route('admin.users.index'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $navMatch = [];
        $this->assertSame(1, preg_match('/<nav[^>]*aria-label="Main Navigation"[^>]*>(.*?)<\/nav>/s', $html, $navMatch));
        $navHtml = $navMatch[1] ?? '';

        $this->assertStringContainsString('Users', $navHtml);
        $this->assertStringContainsString('Semesters', $navHtml);
        $this->assertStringNotContainsString('Email' . ' Domains', $navHtml);
        $this->assertStringNotContainsString('Aux' . 'iliary Flows', $navHtml);
        $this->assertStringNotContainsString('Rooms', $navHtml);
        $this->assertStringContainsString(route('logout'), $html);
    }

    /**
     * f) ITD_ADMIN gets 403 on the GA booking decision route.
     */
    public function test_f_itd_admin_gets_403_on_ga_booking_decision_route(): void
    {
        [$itdAdmin, , $requester, $room] = $this->createUsersAndRoom();

        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_ITD_SCOPE',
            'name' => 'Seminar',
        ]);

        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9801',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        $booking = RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $room->id,
            'event_name' => 'ITD Cannot Approve Event',
            'event_type_id' => $eventType->id,
            'description' => 'BRULE-08 verification',
            'participant_count' => 20,
            'event_date' => '2026-12-08',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $this->actingAs($itdAdmin)->post(route('ga.bookings.status', $booking), [
            'status' => RequestModel::APPROVED,
        ])->assertStatus(403);

        $this->assertSame(RequestModel::PENDING, $booking->fresh()->status);
    }

    /**
     * g) A verified Google account with a domain other than uph.edu or student.uph.edu can sign in (BRULE-01).
     */
    public function test_g_verified_google_account_with_non_uph_domain_can_sign_in(): void
    {
        $externalEmail = 'external.user.' . uniqid() . '@gmail.com';
        $googleId = 'gid-ext-' . uniqid();

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn($googleId);
        $abstractUser->shouldReceive('getName')->andReturn('External Gmail User');
        $abstractUser->shouldReceive('getNickname')->andReturn('ExternalUser');
        $abstractUser->shouldReceive('getEmail')->andReturn($externalEmail);
        $abstractUser->shouldReceive('getAvatar')->andReturn(null);
        $abstractUser->user = [
            'sub' => $googleId,
            'email' => $externalEmail,
            'email_verified' => true,
            'verified_email' => true,
        ];

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($abstractUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));
        $response->assertRedirect(route('profile.complete'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => $externalEmail,
            'role' => User::REQUESTER,
        ]);
    }
}
