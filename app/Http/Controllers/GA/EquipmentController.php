<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEquipmentRequest;
use App\Models\EquipmentItem;
use App\Support\LikeQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    /**
     * Display a listing of equipment items in master data.
     */
    public function index(Request $request): View
    {
        $q = LikeQuery::normalize($request->query('q'));
        $totalCount = EquipmentItem::count();

        $query = EquipmentItem::query()
            ->select(['id', 'standard_name', 'detail', 'category', 'photo', 'total_stock', 'is_active']);

        if ($q !== '') {
            $pattern = LikeQuery::containsPattern($q);
            $query->where(function ($sub) use ($pattern) {
                $sub->where('standard_name', 'like', $pattern)
                    ->orWhere('detail', 'like', $pattern)
                    ->orWhere('category', 'like', $pattern);
            });
        }

        $equipment = $query
            ->orderBy('category')
            ->orderBy('standard_name')
            ->paginate(20)
            ->withQueryString();

        return view('ga.equipment.index', compact('equipment', 'q', 'totalCount'));
    }

    /**
     * Show form to create a new equipment item.
     *
     * @return View
     */
    public function create(): View
    {
        return view('ga.equipment.form');
    }

    /**
     * Store a newly created equipment item in master data.
     *
     * @param StoreEquipmentRequest $request
     * @return RedirectResponse
     */
    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('photo')) {
            $ext = strtolower((string) ($request->file('photo')->getClientOriginalExtension() ?: $request->file('photo')->guessExtension() ?: 'jpg'));
            $validated['photo'] = $request->file('photo')->storeAs('equipment', bin2hex(random_bytes(16)) . '.' . $ext, 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        $item = EquipmentItem::create($validated);

        return redirect()->route('ga.equipment.index')
            ->with('success', "Equipment '{$item->standard_name}' created successfully.");
    }

    /**
     * Show form to edit an existing equipment item.
     *
     * @param EquipmentItem $item
     * @return View
     */
    public function edit(EquipmentItem $item): View
    {
        return view('ga.equipment.form', compact('item'));
    }

    /**
     * Update equipment item details in master data.
     *
     * @param StoreEquipmentRequest $request
     * @param EquipmentItem $item
     * @return RedirectResponse
     */
    public function update(StoreEquipmentRequest $request, EquipmentItem $item): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('photo')) {
            $ext = strtolower((string) ($request->file('photo')->getClientOriginalExtension() ?: $request->file('photo')->guessExtension() ?: 'jpg'));
            $validated['photo'] = $request->file('photo')->storeAs('equipment', bin2hex(random_bytes(16)) . '.' . $ext, 'public');
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        $item->update($validated);

        $redirectParams = array_filter(['q' => LikeQuery::normalize($request->input('_q'))]);

        return redirect()->route('ga.equipment.index', $redirectParams)
            ->with('success', "Equipment '{$item->standard_name}' updated successfully.");
    }

    /**
     * Deactivate an equipment item instead of hard-deleting when reservations exist.
     *
     * @param EquipmentItem $item
     * @return RedirectResponse
     */
    public function deactivate(EquipmentItem $item): RedirectResponse
    {
        $newStatus = ! $item->is_active;
        $item->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Equipment '{$item->standard_name}' has been {$statusText}.");
    }
}
