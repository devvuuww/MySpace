<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserRoleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $applySearch = function ($query) use ($search) {
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('npm_nik', 'like', "%{$search}%");
                });
            }
        };

        $activeQuery = User::with('facultyUnit')
            ->where('is_active', true)
            ->orderByRaw("CASE role WHEN 'ITD_ADMIN' THEN 1 WHEN 'GA_STAFF' THEN 2 WHEN 'REQUESTER' THEN 3 ELSE 4 END")
            ->orderBy('name');
        $applySearch($activeQuery);
        $activeUsers = $activeQuery->paginate(10, ['*'], 'active_page')->withQueryString();

        $deactivatedQuery = User::with('facultyUnit')
            ->where('is_active', false)
            ->orderBy('name');
        $applySearch($deactivatedQuery);
        $deactivatedUsers = $deactivatedQuery->paginate(10, ['*'], 'deactivated_page')->withQueryString();

        // Keep $users pointing to $activeUsers for backward compatibility if any view/test reads it
        $users = $activeUsers;

        return view('admin.users.index', compact(
            'activeUsers',
            'deactivatedUsers',
            'users',
            'search'
        ));
    }

    private function refuseIfSelf(User $target, string $message): ?RedirectResponse
    {
        if (auth()->check() && (int) $target->id === (int) auth()->id()) {
            return back()->with('error', $message);
        }

        return null;
    }

    public function assignRole(Request $request, User $user): RedirectResponse
    {
        if ($refusal = $this->refuseIfSelf($user, 'You cannot change your own role.')) {
            return $refusal;
        }

        return $this->updateRole($request, $user);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($refusal = $this->refuseIfSelf($user, 'You cannot change your own role.')) {
            return $refusal;
        }

        if ($request->has('role') && is_string($request->input('role'))) {
            $request->merge(['role' => strtoupper($request->input('role'))]);
        }

        $request->validate([
            'role' => ['required', Rule::in([User::REQUESTER, User::GA_STAFF, User::ITD_ADMIN])],
        ]);

        $newRole = $request->input('role');

        if ($user->role === User::ITD_ADMIN && $newRole !== User::ITD_ADMIN) {
            $adminCount = User::where('role', User::ITD_ADMIN)->where('is_active', true)->count();
            if ($adminCount <= 1) {
                return back()->with('error', 'Cannot remove the last ITD Admin account.');
            }
        }

        $oldRole = $user->role;

        $user->update([
            'role' => $newRole,
        ]);

        Log::info('UC-09 Role assignment updated by ITD Admin', [
            'actor_id' => auth()->id(),
            'target_id' => $user->id,
            'action' => 'ASSIGN_ROLE',
            'from_role' => $oldRole,
            'to_role' => $newRole,
            'timestamp' => now('Asia/Jakarta')->toIso8601String(),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Role for {$user->name} has been updated to {$newRole}.");
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($refusal = $this->refuseIfSelf($user, 'You cannot deactivate your own account.')) {
            return $refusal;
        }

        if ($user->role === User::ITD_ADMIN && $user->isActive()) {
            $activeAdminCount = User::where('role', User::ITD_ADMIN)->where('is_active', true)->count();
            if ($activeAdminCount <= 1) {
                return back()->with('error', 'At least one active ITD Admin must remain.');
            }
        }

        $user->update([
            'is_active' => false,
        ]);

        Log::info('UC-09 User deactivated by ITD Admin', [
            'actor_id' => auth()->id(),
            'target_id' => $user->id,
            'action' => 'DEACTIVATE',
            'timestamp' => now('Asia/Jakarta')->toIso8601String(),
        ]);

        return back()->with('success', "{$user->name} has been deactivated.");
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        if ($refusal = $this->refuseIfSelf($user, 'You cannot reactivate your own account.')) {
            return $refusal;
        }

        $user->update([
            'is_active' => true,
        ]);

        Log::info('UC-09 User reactivated by ITD Admin', [
            'actor_id' => auth()->id(),
            'target_id' => $user->id,
            'action' => 'REACTIVATE',
            'timestamp' => now('Asia/Jakarta')->toIso8601String(),
        ]);

        return back()->with('success', "{$user->name} has been reactivated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($refusal = $this->refuseIfSelf($user, 'You cannot delete your own account.')) {
            return $refusal;
        }

        if ($user->role === User::ITD_ADMIN && $user->isActive()) {
            $activeAdminCount = User::where('role', User::ITD_ADMIN)->where('is_active', true)->count();
            if ($activeAdminCount <= 1) {
                return back()->with('error', 'At least one active ITD Admin must remain.');
            }
        }

        $hasActivity = false;

        DB::transaction(function () use ($user, &$hasActivity) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $uid = $lockedUser->id;

            // Check every table and column referencing users(id) in myspace_v2
            $referenced = DB::table('blacklists')->where('user_id', $uid)->exists()
                || DB::table('classroom_verifications')->where('verified_by', $uid)->exists()
                || DB::table('notifications')->where('user_id', $uid)->exists()
                || DB::table('requests')->where('requester_id', $uid)->orWhere('reviewed_by', $uid)->exists()
                || DB::table('setup_responses')->where('proposed_by', $uid)->exists()
                || DB::table('status_histories')->where('changed_by', $uid)->exists()
                || DB::table('violations')->where('user_id', $uid)->exists();

            if ($referenced) {
                $hasActivity = true;

                return;
            }

            $lockedUser->delete();
        });

        if ($hasActivity) {
            return back()->with('error', 'This account has activity and cannot be deleted. Deactivate it instead.');
        }

        Log::info('UC-09 User deleted by ITD Admin', [
            'actor_id' => auth()->id(),
            'target_id' => $user->id,
            'action' => 'DELETE',
            'timestamp' => now('Asia/Jakarta')->toIso8601String(),
        ]);

        return back()->with('success', "Account {$user->name} has been permanently deleted.");
    }
}
