<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (! $user->isProfileComplete()) {
                return redirect()->route('profile.complete');
            }
            if ($user->isGaStaff()) {
                return redirect()->route('ga.dashboard');
            }
            if ($user->isItdAdmin()) {
                return redirect()->route('admin.users.index');
            }
            return redirect()->route('rooms.index');
        }

        return view('auth.login');
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->with('error', 'Google sign-in was cancelled or failed. Please try again.');
        }

        try {
            $driver = Socialite::driver('google');
            if (method_exists($driver, 'setHttpClient')) {
                $driver->setHttpClient(new \GuzzleHttp\Client([
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                    'timeout' => 15,
                ]));
            }
            $googleUser = $driver->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('error', 'Google sign-in was cancelled or failed. Please try again.');
        }

        $rawUser = is_array($googleUser->user ?? null) ? $googleUser->user : [];
        $verifiedClaim = $rawUser['email_verified'] ?? $rawUser['verified_email'] ?? null;
        $isVerified = $verifiedClaim === true;

        $email = trim((string) $googleUser->getEmail());

        if (! $isVerified || $email === '') {
            return redirect()->route('login')->with('error', 'Google sign-in rejected: Your Google email is not verified.');
        }

        // Look up user by email (case-insensitive). Role comes ONLY from the database.
        $user = User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

        if (! $user) {
            $user = User::create([
                'google_id' => $googleUser->getId(),
                'name' => $googleUser->getName() ?: ($googleUser->getNickname() ?: 'UPH User'),
                'email' => $email,
                'role' => User::REQUESTER,
                'is_profile_complete' => false,
                'is_active' => true,
            ]);
        } else {
            if (! $user->isActive()) {
                return redirect()->route('login')
                    ->with('error', 'This account has been deactivated. Please contact ITD.');
            }

            if (empty($user->google_id) && $googleUser->getId()) {
                $user->google_id = $googleUser->getId();
                $user->save();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->isProfileComplete()) {
            return redirect()->route('profile.complete')->with('info', 'Please complete your profile to continue.');
        }

        if ($user->isGaStaff()) {
            return redirect()->route('ga.dashboard');
        }

        if ($user->isItdAdmin()) {
            return redirect()->route('admin.users.index');
        }

        return redirect()->route('rooms.index');
    }

    public function devLogin(Request $request, string $email): RedirectResponse
    {
        $devEnabled = filter_var(env('DEV_LOGIN_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        if (! app()->environment('local') || ! $devEnabled) {
            abort(403);
        }

        $normalizedEmail = strtolower(trim($email));
        $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Dev user not found.');
        }

        if (! $user->isActive()) {
            return redirect()->route('login')
                ->with('error', 'This account has been deactivated. Please contact ITD.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->isProfileComplete()) {
            return redirect()->route('profile.complete');
        }

        if ($user->isGaStaff()) {
            return redirect()->route('ga.dashboard');
        }

        if ($user->isItdAdmin()) {
            return redirect()->route('admin.users.index');
        }

        return redirect()->route('rooms.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out successfully.');
    }
}
