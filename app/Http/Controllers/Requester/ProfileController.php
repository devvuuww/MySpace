<?php

namespace App\Http\Controllers\Requester;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\FacultyUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user()->load('facultyUnit');
        $facultyUnits = FacultyUnit::orderBy('id')->get();

        return view('profile.edit', compact('user', 'facultyUnits'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $facultyUnitId = $user->faculty_unit_id;
        if ($request->filled('faculty_unit_id')) {
            $facultyUnitId = (int) $request->input('faculty_unit_id');
        } elseif ($request->filled('faculty_unit')) {
            $raw = trim((string) $request->input('faculty_unit'));
            if (is_numeric($raw)) {
                $facultyUnitId = FacultyUnit::find((int) $raw)?->id ?? $facultyUnitId;
            } else {
                $found = FacultyUnit::where('name', $raw)
                    ->orWhere('code', strtoupper(str_replace(' ', '_', $raw)))
                    ->orWhere('name', 'like', "%{$raw}%")
                    ->first();
                $facultyUnitId = $found?->id ?? FacultyUnit::orderBy('id')->value('id');
            }
        }

        $user->name = $request->input('name', $user->name);
        $user->phone = $request->input('phone', $user->phone);
        $user->npm_nik = $request->input('npm_nik', $user->npm_nik);
        $user->faculty_unit_id = $facultyUnitId;
        if ($request->has('study_program')) {
            $user->study_program = $request->input('study_program');
        }
        $user->is_profile_complete = $user->hasRequiredProfileFields();
        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
    }

    public function complete(): View|RedirectResponse
    {
        $user = Auth::user()?->load('facultyUnit');

        if ($user && $user->isProfileComplete()) {
            return redirect()->route('rooms.index');
        }

        $facultyUnits = FacultyUnit::orderBy('id')->get();

        return view('auth.profile-complete', compact('user', 'facultyUnits'));
    }
}
