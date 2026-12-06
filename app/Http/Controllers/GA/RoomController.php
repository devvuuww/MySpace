<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Support\LikeQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class RoomController extends Controller
{
    protected function resolveCategory(?int $categoryId, ?string $categoryNameOrCode): RoomCategory
    {
        if ($categoryId) {
            $cat = RoomCategory::find($categoryId);
            if ($cat) {
                return $cat;
            }
        }

        if ($categoryNameOrCode) {
            $code = strtoupper(str_replace(' ', '_', trim($categoryNameOrCode)));
            $cat = RoomCategory::where('code', $code)
                ->orWhere('name', $categoryNameOrCode)
                ->first();
            if ($cat) {
                return $cat;
            }
        }

        return RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();
    }

    public function index(Request $request): View
    {
        $q = LikeQuery::normalize($request->query('q'));
        $totalCount = Room::count();

        $query = Room::query()
            ->select([
                'rooms.id',
                'rooms.code',
                'rooms.name',
                'rooms.building',
                'rooms.category_id',
                'rooms.capacity',
                'rooms.photo',
                'rooms.layout_image',
                'rooms.operating_hours',
                'rooms.lead_time_days',
                'rooms.qr_token',
                'rooms.status',
            ])
            ->with('category:id,code,name,requires_checkin,is_auditorium');

        if ($q !== '') {
            $pattern = LikeQuery::containsPattern($q);
            $query->where(function ($sub) use ($pattern) {
                $sub->where('rooms.name', 'like', $pattern)
                    ->orWhere('rooms.code', 'like', $pattern)
                    ->orWhere('rooms.building', 'like', $pattern)
                    ->orWhereHas('category', function ($catQ) use ($pattern) {
                        $catQ->where('name', 'like', $pattern);
                    });
            });
        }

        $rooms = $query
            ->orderBy('rooms.building')
            ->orderBy('rooms.name')
            ->paginate(20)
            ->withQueryString();

        return view('ga.rooms.index', compact('rooms', 'q', 'totalCount'));
    }

    public function create(): View
    {
        $roomCategories = RoomCategory::orderBy('id')->get();
        return view('ga.rooms.form', compact('roomCategories'));
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $category = $this->resolveCategory($request->input('category_id'), $request->input('category'));

        $photo = null;
        if ($request->hasFile('photo')) {
            $ext = strtolower((string) ($request->file('photo')->getClientOriginalExtension() ?: $request->file('photo')->guessExtension() ?: 'jpg'));
            $photo = $request->file('photo')->storeAs('rooms/photos', bin2hex(random_bytes(16)) . '.' . $ext, 'public');
        }

        $layoutImage = null;
        if ($request->hasFile('layout_image')) {
            $ext = strtolower((string) ($request->file('layout_image')->getClientOriginalExtension() ?: $request->file('layout_image')->guessExtension() ?: 'jpg'));
            $layoutImage = $request->file('layout_image')->storeAs('rooms/layouts', bin2hex(random_bytes(16)) . '.' . $ext, 'public');
        }

        $code = $request->input('code') ?: strtoupper(Str::slug($validated['name'])) . '-' . random_int(10, 99);
        $qrToken = $category->requires_checkin ? bin2hex(random_bytes(16)) : null;
        $status = $request->input('status')
            ?: ($request->boolean('is_active', true) ? Room::AVAILABLE : Room::CLOSED);

        $room = Room::create([
            'code' => substr($code, 0, 30),
            'name' => $validated['name'],
            'building' => $validated['building'],
            'category_id' => $category->id,
            'capacity' => $validated['capacity'],
            'dimensions' => $validated['dimensions'],
            'operating_hours' => $validated['operating_hours'],
            'lead_time_days' => $validated['lead_time_days'],
            'description' => $validated['description'] ?? null,
            'fixed_assets' => $validated['fixed_assets'] ?? null,
            'facility_rules' => $request->input('facility_rules', $request->input('room_rules')),
            'photo' => $photo,
            'layout_image' => $layoutImage,
            'qr_token' => $qrToken,
            'status' => $status,
        ]);

        return redirect()->route('ga.rooms.index')
            ->with('success', "Room '{$room->name}' created successfully.");
    }

    public function edit(Room $room): View
    {
        $room->load('category');
        $roomCategories = RoomCategory::orderBy('id')->get();
        return view('ga.rooms.form', compact('room', 'roomCategories'));
    }

    public function update(StoreRoomRequest $request, Room $room): RedirectResponse
    {
        $validated = $request->validated();
        $category = $this->resolveCategory(
            $request->input('category_id', $room->category_id),
            $request->input('category')
        );

        $payload = [
            'name' => $validated['name'],
            'building' => $validated['building'],
            'category_id' => $category->id,
            'capacity' => $validated['capacity'],
            'dimensions' => $validated['dimensions'],
            'operating_hours' => $validated['operating_hours'],
            'lead_time_days' => $validated['lead_time_days'],
            'description' => $validated['description'] ?? $room->description,
            'fixed_assets' => $validated['fixed_assets'] ?? $room->fixed_assets,
            'facility_rules' => $request->input('facility_rules', $request->input('room_rules', $room->facility_rules)),
        ];

        if ($request->hasFile('photo')) {
            $ext = strtolower((string) ($request->file('photo')->getClientOriginalExtension() ?: $request->file('photo')->guessExtension() ?: 'jpg'));
            $payload['photo'] = $request->file('photo')->storeAs('rooms/photos', bin2hex(random_bytes(16)) . '.' . $ext, 'public');
        }

        if ($request->hasFile('layout_image')) {
            $ext = strtolower((string) ($request->file('layout_image')->getClientOriginalExtension() ?: $request->file('layout_image')->guessExtension() ?: 'jpg'));
            $payload['layout_image'] = $request->file('layout_image')->storeAs('rooms/layouts', bin2hex(random_bytes(16)) . '.' . $ext, 'public');
        }

        if ($category->requires_checkin && empty($room->qr_token)) {
            $payload['qr_token'] = bin2hex(random_bytes(16));
        }

        if ($request->filled('status')) {
            $payload['status'] = strtoupper($request->input('status'));
        } elseif ($request->has('is_active')) {
            $payload['status'] = $request->boolean('is_active') ? Room::AVAILABLE : Room::CLOSED;
        }

        $room->update($payload);

        $redirectParams = array_filter(['q' => LikeQuery::normalize($request->input('_q'))]);

        return redirect()->route('ga.rooms.index', $redirectParams)
            ->with('success', "Room '{$room->name}' updated successfully.");
    }

    public function deactivate(Room $room): RedirectResponse
    {
        $newStatus = $room->status === Room::AVAILABLE ? Room::CLOSED : Room::AVAILABLE;
        $room->update(['status' => $newStatus]);

        $actionText = $newStatus === Room::AVAILABLE ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Room '{$room->name}' has been {$actionText}.");
    }

    public function qr(Room $room): View
    {
        $room->load('category');
        if (! $room->requiresCheckin()) {
            abort(404, 'Only classrooms have printable QR check-in codes.');
        }

        if (empty($room->qr_token)) {
            $room->update(['qr_token' => bin2hex(random_bytes(16))]);
        }

        $checkinUrl = url('/check-in?token=' . $room->qr_token);
        $qrCode = QrCode::size(280)->generate($checkinUrl);

        return view('ga.rooms.qr', compact('room', 'qrCode', 'checkinUrl'));
    }
}
