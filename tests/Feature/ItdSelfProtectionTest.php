<?php

namespace Tests\Feature;

use App\Models\FacultyUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ItdSelfProtectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role, string $tag, bool $isActive = true): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_SELF_PROT',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        return User::create([
            'name' => "SelfProt {$role} {$tag}",
            'email' => strtolower($role) . ".selfprot.{$tag}." . uniqid() . '@uph.edu',
            'role' => $role,
            'npm_nik' => '01081260' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081260001111',
            'is_profile_complete' => true,
            'is_active' => $isActive,
        ]);
    }

    protected function isolateActiveAdmins(int $count): array
    {
        User::where('role', User::ITD_ADMIN)->update(['is_active' => false]);

        $admins = [];
        for ($i = 1; $i <= $count; $i++) {
            $admins[] = $this->makeUser(User::ITD_ADMIN, "iso_{$i}", true);
        }

        $this->assertSame(
            $count,
            User::where('role', User::ITD_ADMIN)->where('is_active', true)->count()
        );

        return $admins;
    }

    /**
     * a) With TWO active ITD Admins, admin A changing admin A's own role is refused, and the database still shows ITD_ADMIN.
     */
    public function test_a_two_active_itd_admins_admin_a_changing_own_role_is_refused(): void
    {
        [$adminA, $adminB] = $this->isolateActiveAdmins(2);
        $this->assertNotSame($adminA->id, $adminB->id);

        foreach ([User::GA_STAFF, User::REQUESTER] as $targetRole) {
            $res = $this->actingAs($adminA)
                ->from(route('admin.users.index'))
                ->put(route('admin.users.role', $adminA), ['role' => $targetRole]);

            $res->assertRedirect(route('admin.users.index'));
            $res->assertSessionHas('error', 'You cannot change your own role.');
            $this->assertSame(User::ITD_ADMIN, $adminA->fresh()->role);
        }
    }

    /**
     * b) With TWO active ITD Admins, admin A deactivating admin A is refused, and is_active stays 1.
     */
    public function test_b_two_active_itd_admins_admin_a_deactivating_self_is_refused(): void
    {
        [$adminA] = $this->isolateActiveAdmins(2);

        $res = $this->actingAs($adminA)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $adminA));

        $res->assertRedirect(route('admin.users.index'));
        $res->assertSessionHas('error', 'You cannot deactivate your own account.');
        $this->assertTrue($adminA->fresh()->isActive());
        $this->assertSame(1, (int) $adminA->fresh()->getRawOriginal('is_active'));
    }

    /**
     * c) With TWO active ITD Admins, admin A deleting admin A is refused, and the row still exists.
     */
    public function test_c_two_active_itd_admins_admin_a_deleting_self_is_refused(): void
    {
        [$adminA] = $this->isolateActiveAdmins(2);

        $res = $this->actingAs($adminA)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $adminA));

        $res->assertRedirect(route('admin.users.index'));
        $res->assertSessionHas('error', 'You cannot delete your own account.');
        $this->assertDatabaseHas('users', [
            'id' => $adminA->id,
            'role' => User::ITD_ADMIN,
            'is_active' => 1,
        ]);
    }

    /**
     * d) With TWO active ITD Admins, admin A changing admin B's role is allowed.
     */
    public function test_d_two_active_itd_admins_admin_a_changing_admin_b_role_is_allowed(): void
    {
        [$adminA, $adminB] = $this->isolateActiveAdmins(2);

        $res = $this->actingAs($adminA)
            ->from(route('admin.users.index'))
            ->put(route('admin.users.role', $adminB), ['role' => User::GA_STAFF]);

        $res->assertRedirect(route('admin.users.index'));
        $res->assertSessionHas('success');
        $this->assertSame(User::GA_STAFF, $adminB->fresh()->role);
        $this->assertSame(User::ITD_ADMIN, $adminA->fresh()->role);
    }

    /**
     * e) With ONE active ITD Admin, the own-account change is still refused (and reactivate on self is also refused).
     */
    public function test_e_one_active_itd_admin_own_account_changes_are_still_refused(): void
    {
        [$soleAdmin] = $this->isolateActiveAdmins(1);

        $roleRes = $this->actingAs($soleAdmin)
            ->from(route('admin.users.index'))
            ->put(route('admin.users.role', $soleAdmin), ['role' => User::REQUESTER]);
        $roleRes->assertRedirect(route('admin.users.index'));
        $roleRes->assertSessionHas('error', 'You cannot change your own role.');
        $this->assertSame(User::ITD_ADMIN, $soleAdmin->fresh()->role);

        $deactRes = $this->actingAs($soleAdmin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $soleAdmin));
        $deactRes->assertRedirect(route('admin.users.index'));
        $deactRes->assertSessionHas('error', 'You cannot deactivate your own account.');
        $this->assertSame(1, (int) $soleAdmin->fresh()->getRawOriginal('is_active'));

        $delRes = $this->actingAs($soleAdmin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $soleAdmin));
        $delRes->assertRedirect(route('admin.users.index'));
        $delRes->assertSessionHas('error', 'You cannot delete your own account.');
        $this->assertDatabaseHas('users', ['id' => $soleAdmin->id]);

        $reactRes = $this->actingAs($soleAdmin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.reactivate', $soleAdmin));
        $reactRes->assertRedirect(route('admin.users.index'));
        $reactRes->assertSessionHas('error');
    }

    /**
     * f) A GA_STAFF or REQUESTER calling these routes gets 403, and nothing changes.
     */
    public function test_f_ga_staff_and_requester_get_403_and_nothing_changes(): void
    {
        [$adminTarget] = $this->isolateActiveAdmins(2);
        $gaStaff = $this->makeUser(User::GA_STAFF, 'f_ga', true);
        $requester = $this->makeUser(User::REQUESTER, 'f_req', true);
        $inactiveUser = $this->makeUser(User::REQUESTER, 'f_inactive', false);

        foreach ([$gaStaff, $requester] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.users.index'))->assertStatus(403);

            $this->actingAs($nonAdmin)
                ->put(route('admin.users.role', $adminTarget), ['role' => User::REQUESTER])
                ->assertStatus(403);

            $this->actingAs($nonAdmin)
                ->patch(route('admin.users.deactivate', $adminTarget))
                ->assertStatus(403);

            $this->actingAs($nonAdmin)
                ->patch(route('admin.users.reactivate', $inactiveUser))
                ->assertStatus(403);

            $this->actingAs($nonAdmin)
                ->delete(route('admin.users.destroy', $adminTarget))
                ->assertStatus(403);
        }

        $this->assertSame(User::ITD_ADMIN, $adminTarget->fresh()->role);
        $this->assertSame(1, (int) $adminTarget->fresh()->getRawOriginal('is_active'));
        $this->assertSame(0, (int) $inactiveUser->fresh()->getRawOriginal('is_active'));
        $this->assertDatabaseHas('users', ['id' => $adminTarget->id]);
    }

    /**
     * g) The error message text matches the messages in Step 2 (both with 1 admin and 2 admins),
     *    and the signed-in admin's row shows "Current session" without role dropdown, Deactivate, or Delete.
     */
    public function test_g_error_messages_match_step_2_and_own_row_ui_matches_step_3(): void
    {
        // Check exact messages with 2 active admins
        [$adminA, $adminB] = $this->isolateActiveAdmins(2);

        $r1 = $this->actingAs($adminA)->from(route('admin.users.index'))
            ->put(route('admin.users.role', $adminA), ['role' => User::GA_STAFF]);
        $this->assertSame('You cannot change your own role.', session('errors')?->first() ?? session('error'));

        $r2 = $this->actingAs($adminA)->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $adminA));
        $this->assertSame('You cannot deactivate your own account.', session('error'));

        $r3 = $this->actingAs($adminA)->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $adminA));
        $this->assertSame('You cannot delete your own account.', session('error'));

        // Check exact messages with 1 active admin (own-account check runs before last-ITD-Admin check)
        $adminB->update(['is_active' => false]);
        $this->assertSame(1, User::where('role', User::ITD_ADMIN)->where('is_active', true)->count());

        $this->actingAs($adminA)->from(route('admin.users.index'))
            ->put(route('admin.users.role', $adminA), ['role' => User::GA_STAFF]);
        $this->assertSame('You cannot change your own role.', session('error'));

        $this->actingAs($adminA)->from(route('admin.users.index'))
            ->patch(route('admin.users.deactivate', $adminA));
        $this->assertSame('You cannot deactivate your own account.', session('error'));

        $this->actingAs($adminA)->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $adminA));
        $this->assertSame('You cannot delete your own account.', session('error'));

        // Verify Step 3 UI: own row filtered via search has "Current session", no role <select>, no Deactivate, no Delete
        $ownRowPage = $this->actingAs($adminA)->get(route('admin.users.index', ['search' => $adminA->email]));
        $ownRowPage->assertStatus(200);
        $ownHtml = $ownRowPage->getContent();
        $activeTableHtml = explode('id="deactivatedUsersSection"', $ownHtml)[0];

        $this->assertStringContainsString($adminA->email, $activeTableHtml);
        $this->assertStringContainsString('Current session', $activeTableHtml);
        $this->assertStringNotContainsString('<select', $activeTableHtml);
        $this->assertStringNotContainsString('Save changes', $activeTableHtml);
        $this->assertStringNotContainsString('>Deactivate<', $activeTableHtml);
        $this->assertStringNotContainsString('>Delete<', $activeTableHtml);

        // Verify other active user's row still renders role <select>, Deactivate, and Delete
        $otherActive = $this->makeUser(User::REQUESTER, 'g_other_active', true);
        $otherRowPage = $this->actingAs($adminA)->get(route('admin.users.index', ['search' => $otherActive->email]));
        $otherRowPage->assertStatus(200);
        $otherActiveHtml = explode('id="deactivatedUsersSection"', $otherRowPage->getContent())[0];

        $this->assertStringContainsString($otherActive->email, $otherActiveHtml);
        $this->assertStringContainsString('<select', $otherActiveHtml);
        $this->assertStringContainsString('Deactivate', $otherActiveHtml);
        $this->assertStringContainsString('Delete', $otherActiveHtml);
    }
}
