<?php

namespace Tests\Feature;

use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function createUserWithRole(string $role, string $suffix = '1', bool $isActive = true): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_UM',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        return User::create([
            'name' => "UserMgmt {$role} {$suffix}",
            'email' => strtolower($role) . ".um.{$suffix}." . uniqid() . '@uph.edu',
            'role' => $role,
            'npm_nik' => '01081254' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081234567890',
            'is_profile_complete' => true,
            'is_active' => $isActive,
        ]);
    }

    protected function mockGoogleCallback(string $email, string $name = 'Test Google User', string $googleId = 'gid-um-100'): void
    {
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
            'email_verified' => true,
        ]);

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('setHttpClient')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider)->byDefault();
    }

    /**
     * a) ITD deactivates a REQUESTER: is_active becomes 0.
     */
    public function test_a_itd_deactivates_requester_and_is_active_becomes_zero(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'a_itd');
        $requester = $this->createUserWithRole(User::REQUESTER, 'a_req', true);

        $response = $this->actingAs($itd)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $requester));

        $response->assertRedirect(route('admin.users.index'));
        $this->assertFalse($requester->fresh()->isActive());
        $this->assertSame(0, (int) $requester->fresh()->getRawOriginal('is_active'));
    }

    /**
     * b) A deactivated user signing in through the Google callback is not logged in and sees the deactivated message.
     */
    public function test_b_deactivated_user_signing_in_via_google_callback_is_rejected_with_message(): void
    {
        $deactivatedUser = $this->createUserWithRole(User::REQUESTER, 'b_req', false);
        $this->mockGoogleCallback($deactivatedUser->email, $deactivatedUser->name, 'gid-deactivated-b');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'This account has been deactivated. Please contact ITD.');
        $this->assertGuest();
    }

    /**
     * c) A deactivated user with an active session is logged out on the next request.
     */
    public function test_c_deactivated_user_with_active_session_is_logged_out_on_next_request(): void
    {
        $user = $this->createUserWithRole(User::REQUESTER, 'c_req', true);

        // First request while active succeeds
        $this->actingAs($user)->get(route('rooms.index'))->assertStatus(200);

        // Deactivate account in DB while session is active
        $user->update(['is_active' => false]);

        // Next request logs out and redirects to login with the deactivated message
        $nextRes = $this->actingAs($user)->get(route('rooms.index'));
        $nextRes->assertRedirect(route('login'));
        $nextRes->assertSessionHas('error', 'This account has been deactivated. Please contact ITD.');
        $this->assertGuest();
    }

    /**
     * d) ITD cannot deactivate their own account.
     */
    public function test_d_itd_cannot_deactivate_their_own_account(): void
    {
        $itd1 = $this->createUserWithRole(User::ITD_ADMIN, 'd_itd1', true);
        $this->createUserWithRole(User::ITD_ADMIN, 'd_itd2', true);

        $response = $this->actingAs($itd1)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $itd1));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error', 'You cannot deactivate your own account.');
        $this->assertTrue($itd1->fresh()->isActive());
    }

    /**
     * e) ITD cannot deactivate the last active ITD_ADMIN.
     */
    public function test_e_itd_cannot_deactivate_last_active_itd_admin(): void
    {
        // Mark all existing ITD_ADMINs inactive except one active target
        User::where('role', User::ITD_ADMIN)->update(['is_active' => false]);
        $soleActiveItd = $this->createUserWithRole(User::ITD_ADMIN, 'e_sole_itd', true);
        $actorRequesterTurnedItd = $this->createUserWithRole(User::REQUESTER, 'e_actor', true);

        // Even if actor has role ITD_ADMIN in memory while target is the only active ITD_ADMIN row in DB
        $actorRequesterTurnedItd->role = User::ITD_ADMIN;
        $this->assertSame(1, User::where('role', User::ITD_ADMIN)->where('is_active', true)->count());

        $response = $this->actingAs($actorRequesterTurnedItd)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $soleActiveItd));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error', 'At least one active ITD Admin must remain.');
        $this->assertTrue($soleActiveItd->fresh()->isActive());
    }

    /**
     * f) Reactivate restores sign-in.
     */
    public function test_f_reactivate_restores_sign_in(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'f_itd', true);
        $user = $this->createUserWithRole(User::REQUESTER, 'f_req', false);

        $reactivateRes = $this->actingAs($itd)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.reactivate', $user));

        $reactivateRes->assertRedirect(route('admin.users.index'));
        $this->assertTrue($user->fresh()->isActive());

        // Now Google sign-in succeeds
        $this->mockGoogleCallback($user->email, $user->name, 'gid-reactivated-f');
        $loginRes = $this->get(route('auth.google.callback'));
        $loginRes->assertRedirect(route('rooms.index'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    /**
     * g) Delete succeeds for a user with no activity.
     */
    public function test_g_delete_succeeds_for_user_with_no_activity(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'g_itd', true);
        $noActivityUser = $this->createUserWithRole(User::REQUESTER, 'g_req', true);
        $targetId = $noActivityUser->id;

        $response = $this->actingAs($itd)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $noActivityUser));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $targetId]);
    }

    /**
     * h) Delete is refused for a user with at least one request, and the row stays.
     */
    public function test_h_delete_is_refused_for_user_with_activity_and_row_stays(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'h_itd', true);
        $activeRequester = $this->createUserWithRole(User::REQUESTER, 'h_req', true);

        RequestModel::create([
            'reference_no' => 'MS-2611-' . random_int(1000, 9999) . substr(uniqid(), -3),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $activeRequester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => now('Asia/Jakarta'),
        ]);

        $response = $this->actingAs($itd)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $activeRequester));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error', 'This account has activity and cannot be deleted. Deactivate it instead.');
        $this->assertDatabaseHas('users', ['id' => $activeRequester->id]);
    }

    /**
     * i) GA_STAFF and REQUESTER get 403 on all three routes and on /admin/users.
     */
    public function test_i_ga_staff_and_requester_get_403_on_all_admin_user_routes(): void
    {
        $ga = $this->createUserWithRole(User::GA_STAFF, 'i_ga', true);
        $requester = $this->createUserWithRole(User::REQUESTER, 'i_req', true);
        $target = $this->createUserWithRole(User::REQUESTER, 'i_target', true);

        foreach ([$ga, $requester] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.users.index'))->assertStatus(403);
            $this->actingAs($nonAdmin)->patch(route('admin.users.deactivate', $target))->assertStatus(403);
            $this->actingAs($nonAdmin)->patch(route('admin.users.reactivate', $target))->assertStatus(403);
            $this->actingAs($nonAdmin)->delete(route('admin.users.destroy', $target))->assertStatus(403);
        }
    }

    /**
     * j) GET /admin/users shows "Active Users" before "Deactivated Users".
     */
    public function test_j_admin_users_page_shows_active_users_before_deactivated_users(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'j_itd', true);

        $response = $this->actingAs($itd)->get(route('admin.users.index'));
        $response->assertStatus(200);
        $response->assertSeeInOrder(['Active Users', 'Deactivated Users']);
        $response->assertSee('These accounts cannot sign in. Their records are kept for audit.');
    }

    /**
     * k) A deactivated user appears only under Deactivated Users, and that row has no role dropdown.
     */
    public function test_k_deactivated_user_appears_only_under_deactivated_users_without_role_dropdown(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'k_itd', true);
        $deactivated = $this->createUserWithRole(User::GA_STAFF, 'k_deact_unique', false);

        $response = $this->actingAs($itd)->get(route('admin.users.index'));
        $response->assertStatus(200);

        $activeIds = $response->viewData('activeUsers')->pluck('id')->all();
        $deactivatedIds = $response->viewData('deactivatedUsers')->pluck('id')->all();

        $this->assertNotContains($deactivated->id, $activeIds);
        $this->assertContains($deactivated->id, $deactivatedIds);

        $html = $response->getContent();
        $splitPos = strpos($html, 'id="deactivatedUsersSection"');
        $this->assertNotFalse($splitPos);

        $activeSectionHtml = substr($html, 0, $splitPos);
        $deactivatedSectionHtml = substr($html, $splitPos);

        $this->assertStringNotContainsString($deactivated->email, $activeSectionHtml);
        $this->assertStringContainsString($deactivated->email, $deactivatedSectionHtml);
        $this->assertStringNotContainsString('<select', $deactivatedSectionHtml);
        $this->assertStringNotContainsString('Save changes', $deactivatedSectionHtml);
    }

    /**
     * l) Role change via assignRole / updateRole still works for active users.
     */
    public function test_l_role_change_via_assign_role_still_works_for_active_users(): void
    {
        $itd = $this->createUserWithRole(User::ITD_ADMIN, 'l_itd', true);
        $activeUser = $this->createUserWithRole(User::REQUESTER, 'l_req', true);

        $response = $this->actingAs($itd)
            ->put(route('admin.users.role', $activeUser), ['role' => User::GA_STAFF]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertSame(User::GA_STAFF, $activeUser->fresh()->role);
    }
}
