<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSemesterRequest;
use App\Models\SemesterConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(): View
    {
        $semesters = SemesterConfig::orderBy('start_date', 'asc')->get();

        return view('admin.semesters.index', compact('semesters'));
    }

    public function store(StoreSemesterRequest $request): RedirectResponse
    {
        $this->validateNoOverlap($request->start_date, $request->end_date);

        $semester = SemesterConfig::create([
            'semester_name' => $request->input('semester_name', $request->input('name')),
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return redirect()->route('admin.semesters.index')
            ->with('success', "Semester '{$semester->semester_name}' configured successfully.");
    }

    public function update(StoreSemesterRequest $request, SemesterConfig $semester): RedirectResponse
    {
        $this->validateNoOverlap($request->start_date, $request->end_date, $semester->id);

        $semester->update([
            'semester_name' => $request->input('semester_name', $request->input('name')),
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return redirect()->route('admin.semesters.index')
            ->with('success', "Semester '{$semester->semester_name}' updated successfully.");
    }

    public function destroy(SemesterConfig $semester): RedirectResponse
    {
        $semesterName = $semester->semester_name;
        $semester->delete();

        return redirect()->route('admin.semesters.index')
            ->with('success', "Semester '{$semesterName}' deleted.");
    }

    protected function validateNoOverlap(string $startDate, string $endDate, ?int $ignoreId = null): void
    {
        $overlap = SemesterConfig::when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->first();

        if ($overlap) {
            $startFormatted = $overlap->start_date->format('d M Y');
            $endFormatted = $overlap->end_date->format('d M Y');

            throw ValidationException::withMessages([
                'start_date' => "Semester date range overlaps with existing semester: {$overlap->semester_name} ({$startFormatted} - {$endFormatted}).",
            ]);
        }
    }
}
