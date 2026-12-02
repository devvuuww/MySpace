<?php

namespace Tests\Feature;

use App\Models\FacultyUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SignInTest extends TestCase
{
    use DatabaseTransactions;

    protected function mockGoogleUser(
        string $email,
        string $name = 'Google Test User',
        string $googleId = 'google-uid-12345',
        mixed $emailVerified = true
    ): void {
        $socialiteUser = new SocialiteUser();
        $socialiteUser->map([
            'id' => $googleId,
            'name' => $name,
            'email' => $email,
        ]);
        $socialiteUser->setRaw([
            'sub' => $googleId,
            'name' => $name,
            'email' => $email,
            'email_verified' => $emailVerified,
        ]);

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('setHttpClient')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider)->byDefault();
    }

    protected function createCompleteUser(string $role, string $suffix = '1'): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_SIGNIN',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        return User::create([
            'name' => "{$role} User {$suffix}",
            'email' => strtolower($role) . ".signin.{$suffix}." . uniqid() . '@uph.edu',
            'role' => $role,
            'npm_nik' => '01081255' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081234567890',
            'is_profile_complete' => true,
        ]);
    }

    /**
     * a) Unverified Google email: denied, no session, no user created.
     */
    public function test_a_unverified_google_email_is_denied_with_no_session_and_no_user_created(): void
    {
        $unverifiedEmail = 'unverified.' . uniqid() . '@gmail.com';
        $this->mockGoogleUser($unverifiedEmail, 'Unverified User', 'gid-unverified', false);

        $beforeCount = User::count();

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertSame($beforeCount, User::count());
        $this->assertDatabaseMissing('users', ['email' => $unverifiedEmail]);
    }

    /**
     * b) Unknown verified email: user created as REQUESTER with is_profile_complete = 0, redirected to /profile/complete.
     */
    public function test_b_unknown_verified_email_creates_requester_with_incomplete_profile_and_redirects_to_profile_complete(): void
    {
        $newEmail = 'new.student.' . uniqid() . '@student.uph.edu';
        $this->mockGoogleUser($newEmail, 'New Verified Student', 'gid-new-student-99', true);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('profile.complete'));
        $this->assertAuthenticated();

        $user = User::where('email', $newEmail)->first();
        $this->assertNotNull($user);
        $this->assertSame(User::REQUESTER, $user->role);
        $this->assertFalse((bool) $user->is_profile_complete);
        $this->assertSame('gid-new-student-99', $user->google_id);
    }

    /**
     * c) Known email with role GA_STAFF: logs in as GA_STAFF and reaches /ga/dashboard.
     */
    public function test_c_known_email_with_role_ga_staff_logs_in_as_ga_staff_and_reaches_ga_dashboard(): void
    {
        $gaUser = $this->createCompleteUser(User::GA_STAFF, 'c');
        $this->mockGoogleUser(strtoupper($gaUser->email), $gaUser->name, 'gid-ga-staff-77', true);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('ga.dashboard'));
        $this->assertAuthenticatedAs($gaUser);
        $this->assertSame(User::GA_STAFF, auth()->user()->role);
        $this->assertSame('gid-ga-staff-77', $gaUser->fresh()->google_id);

        $dashboardRes = $this->actingAs($gaUser->fresh())->get(route('ga.dashboard'));
        $dashboardRes->assertStatus(200);
    }

    /**
     * d) A REQUESTER opening /ga/dashboard or /admin/users: 403.
     */
    public function test_d_requester_opening_ga_dashboard_or_admin_users_gets_403(): void
    {
        $requester = $this->createCompleteUser(User::REQUESTER, 'd');

        $this->actingAs($requester)->get(route('ga.dashboard'))->assertStatus(403);
        $this->actingAs($requester)->get(route('admin.users.index'))->assertStatus(403);
    }

    /**
     * e) A GA_STAFF opening /admin/users: 403.
     */
    public function test_e_ga_staff_opening_admin_users_gets_403(): void
    {
        $gaUser = $this->createCompleteUser(User::GA_STAFF, 'e');

        $this->actingAs($gaUser)->get(route('admin.users.index'))->assertStatus(403);
    }

    /**
     * f) A request with a role parameter (for example ?role=ga_staff) does not change the role.
     */
    public function test_f_request_with_role_parameter_does_not_change_the_role(): void
    {
        $requester = $this->createCompleteUser(User::REQUESTER, 'f');
        $this->mockGoogleUser($requester->email, $requester->name, 'gid-req-f', true);

        // Passing ?role=ga_staff or ?role=ITD_ADMIN to callback or protected routes must not elevate or alter role
        $callbackRes = $this->get(route('auth.google.callback', ['role' => 'ga_staff']));
        $callbackRes->assertRedirect(route('rooms.index'));
        $this->assertSame(User::REQUESTER, $requester->fresh()->role);

        $this->actingAs($requester->fresh())->get('/ga/dashboard?role=ga_staff')->assertStatus(403);
        $this->actingAs($requester->fresh())->get('/admin/users?role=ITD_ADMIN')->assertStatus(403);
        $this->assertSame(User::REQUESTER, $requester->fresh()->role);
    }

    /**
     * g) Incomplete profile: /bookings redirects to /profile/complete.
     */
    public function test_g_incomplete_profile_redirects_bookings_to_profile_complete(): void
    {
        $incompleteRequester = User::create([
            'name' => 'Incomplete Requester',
            'email' => 'incomplete.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => null,
            'faculty_unit_id' => null,
            'phone' => null,
            'is_profile_complete' => false,
        ]);

        $response = $this->actingAs($incompleteRequester)->get(route('bookings.index'));
        $response->assertRedirect(route('profile.complete'));

        $roomsRes = $this->actingAs($incompleteRequester)->get(route('rooms.index'));
        $roomsRes->assertRedirect(route('profile.complete'));
    }

    /**
     * h) Only ITD_ADMIN can change roles; the last ITD_ADMIN cannot be demoted.
     */
    public function test_h_only_itd_admin_can_change_roles_and_last_itd_admin_cannot_be_demoted(): void
    {
        $requester = $this->createCompleteUser(User::REQUESTER, 'h1');
        $gaUser = $this->createCompleteUser(User::GA_STAFF, 'h2');
        $targetUser = $this->createCompleteUser(User::REQUESTER, 'h3');

        // Ensure there is exactly 1 ITD_ADMIN in the current transaction
        User::where('role', User::ITD_ADMIN)->update(['role' => User::REQUESTER]);
        $soleAdmin = $this->createCompleteUser(User::ITD_ADMIN, 'admin');
        $this->assertSame(1, User::where('role', User::ITD_ADMIN)->count());

        // REQUESTER and GA_STAFF cannot change roles (403)
        $this->actingAs($requester)
            ->put(route('admin.users.role', $targetUser), ['role' => User::GA_STAFF])
            ->assertStatus(403);
        $this->assertSame(User::REQUESTER, $targetUser->fresh()->role);

        $this->actingAs($gaUser)
            ->put(route('admin.users.role', $targetUser), ['role' => User::GA_STAFF])
            ->assertStatus(403);
        $this->assertSame(User::REQUESTER, $targetUser->fresh()->role);

        // ITD_ADMIN can promote targetUser to GA_STAFF
        $promoteRes = $this->actingAs($soleAdmin)
            ->put(route('admin.users.role', $targetUser), ['role' => User::GA_STAFF]);
        $promoteRes->assertRedirect(route('admin.users.index'));
        $this->assertSame(User::GA_STAFF, $targetUser->fresh()->role);

        // Last ITD_ADMIN cannot be demoted
        $demoteRes = $this->actingAs($soleAdmin)
            ->from(route('admin.users.index'))
            ->put(route('admin.users.role', $soleAdmin), ['role' => User::REQUESTER]);
        $demoteRes->assertRedirect(route('admin.users.index'));
        $demoteRes->assertSessionHas('error');
        $this->assertSame(User::ITD_ADMIN, $soleAdmin->fresh()->role);
    }

    /**
     * Step 9 end-to-end verification flow:
     * - Log in with teukuahmaddeva@gmail.com through Google: lands on /admin/users as ITD_ADMIN.
     * - Log in with a second Google account not yet in DB: lands on /profile/complete as REQUESTER.
     * - As ITD Admin, change that account to GA_STAFF. Log out, log in again: lands on /ga/dashboard.
     * - Try /admin/users as that GA account: 403.
     */
    public function test_i_step_9_end_to_end_google_and_role_promotion_flow(): void
    {
        $teuku = User::where('email', 'teukuahmaddeva@gmail.com')->first();
        if (! $teuku) {
            $faculty = FacultyUnit::orderBy('id')->first();
            $teuku = User::create([
                'name' => 'Teuku Ahmad Devanio',
                'email' => 'teukuahmaddeva@gmail.com',
                'role' => User::ITD_ADMIN,
                'npm_nik' => '01081250013',
                'faculty_unit_id' => $faculty?->id,
                'phone' => '081200000003',
                'is_profile_complete' => true,
            ]);
        }

        // 1. teukuahmaddeva@gmail.com logs in through Google -> lands on /admin/users as ITD_ADMIN
        $this->mockGoogleUser('teukuahmaddeva@gmail.com', 'Teuku Ahmad Devanio', 'gid-teuku-1', true);
        $resTeuku = $this->get(route('auth.google.callback'));
        $resTeuku->assertRedirect(route('admin.users.index'));
        $this->assertSame(User::ITD_ADMIN, auth()->user()->role);

        $this->post(route('logout'))->assertRedirect(route('login'));

        // 2. Second Google account not yet in DB -> lands on /profile/complete as REQUESTER
        $secondEmail = 'second.account.' . uniqid() . '@gmail.com';
        $this->mockGoogleUser($secondEmail, 'Second Google User', 'gid-second-2', true);
        $resSecond = $this->get(route('auth.google.callback'));
        $resSecond->assertRedirect(route('profile.complete'));
        $secondUser = User::where('email', $secondEmail)->firstOrFail();
        $this->assertSame(User::REQUESTER, $secondUser->role);
        $this->assertFalse((bool) $secondUser->is_profile_complete);

        // Complete profile for secondUser
        $faculty = FacultyUnit::orderBy('id')->firstOrFail();
        $secondUser->update([
            'npm_nik' => '01081259988',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081299887766',
            'is_profile_complete' => true,
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));

        // 3. As ITD Admin, change secondUser to GA_STAFF
        $this->actingAs($teuku)
            ->put(route('admin.users.role', $secondUser), ['role' => User::GA_STAFF])
            ->assertRedirect(route('admin.users.index'));
        $this->assertSame(User::GA_STAFF, $secondUser->fresh()->role);

        $this->post(route('logout'))->assertRedirect(route('login'));

        // 4. Log in again as secondUser -> lands on /ga/dashboard
        $this->mockGoogleUser($secondEmail, 'Second Google User', 'gid-second-2', true);
        $resPromoted = $this->get(route('auth.google.callback'));
        $resPromoted->assertRedirect(route('ga.dashboard'));

        // 5. Try /admin/users as that GA account -> 403
        $this->actingAs($secondUser->fresh())->get(route('admin.users.index'))->assertStatus(403);
    }
}
