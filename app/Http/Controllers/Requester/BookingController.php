<?php

namespace App\Http\Controllers\Requester;

use App\Exceptions\SemesterNotConfiguredException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Requests\StoreBookingRequest;
use App\Models\AuditoriumRequirement;
use App\Models\BookingEquipment;
use App\Models\Document;
use App\Models\EquipmentItem;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\FormTemplate;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\StatusHistory;
use App\Models\User;
use App\Models\VendorInfo;
use App\Services\BookingRulesService;
use App\Services\BookingTimeRules;
use App\Services\ConflictService;
use App\Services\EquipmentStockService;
use App\Services\NotificationService;
use App\Services\PenaltyService;
use App\Services\ReferenceNumberService;
use App\Services\SetupResponseService;
use App\Support\BookingWindow;
use App\Support\UploadedDocumentValidator;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $userId = auth()->id();
        $rawStatus = (string) $request->query('status', 'all');
        $currentStatus = strtolower($rawStatus) === 'all' ? 'all' : strtoupper($rawStatus);

        $rawWhen = strtolower(trim((string) $request->query('when', 'upcoming')));
        $currentWhen = in_array($rawWhen, ['upcoming', 'past', 'all'], true) ? $rawWhen : 'upcoming';

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $validStatuses = [
            RequestModel::PENDING,
            RequestModel::APPROVED,
            RequestModel::REJECTED,
            RequestModel::CANCELLED,
            RequestModel::RELEASED,
        ];

        $applyWhen = function ($q, string $whenMode) use ($today): void {
            if ($whenMode === 'upcoming') {
                $q->whereDate('event_date', '>=', $today);
            } elseif ($whenMode === 'past') {
                $q->whereDate('event_date', '<', $today);
            }
        };

        $query = RoomBooking::with(['room.category', 'request', 'checkIn', 'setupResponse'])
            ->whereHas('request', function ($q) use ($userId, $currentStatus, $validStatuses) {
                $q->where('requester_id', $userId);
                if (in_array($currentStatus, $validStatuses, true)) {
                    $q->where('status', $currentStatus);
                }
            });

        $applyWhen($query, $currentWhen);

        if ($currentWhen === 'upcoming') {
            $query->orderBy('event_date', 'asc')->orderBy('start_time', 'asc')->orderByDesc('request_id');
        } elseif ($currentWhen === 'past') {
            $query->orderBy('event_date', 'desc')->orderBy('start_time', 'desc')->orderByDesc('request_id');
        } else {
            $query->orderBy('event_date', 'desc')->orderByDesc('request_id');
        }

        $bookings = $query->paginate(10)->withQueryString()->appends([
            'when' => $currentWhen,
            'status' => $currentStatus,
        ]);

        $countWhen = function (string $whenMode) use ($userId, $currentStatus, $validStatuses, $applyWhen): int {
            $q = RoomBooking::whereHas('request', function ($rq) use ($userId, $currentStatus, $validStatuses) {
                $rq->where('requester_id', $userId);
                if (in_array($currentStatus, $validStatuses, true)) {
                    $rq->where('status', $currentStatus);
                }
            });
            $applyWhen($q, $whenMode);

            return $q->count();
        };

        $whenCounts = [
            'upcoming' => $countWhen('upcoming'),
            'past' => $countWhen('past'),
            'all' => $countWhen('all'),
        ];

        $countFor = function (?string $st = null) use ($userId, $currentWhen, $applyWhen): int {
            $q = RoomBooking::whereHas('request', function ($rq) use ($userId, $st) {
                $rq->where('requester_id', $userId);
                if ($st) {
                    $rq->where('status', $st);
                }
            });
            $applyWhen($q, $currentWhen);

            return $q->count();
        };

        $allCount = $countFor();
        $counts = [
            'all' => $allCount,
            'ALL' => $allCount,
            RequestModel::PENDING => $countFor(RequestModel::PENDING),
            RequestModel::APPROVED => $countFor(RequestModel::APPROVED),
            RequestModel::REJECTED => $countFor(RequestModel::REJECTED),
            RequestModel::CANCELLED => $countFor(RequestModel::CANCELLED),
            RequestModel::RELEASED => $countFor(RequestModel::RELEASED),
        ];

        return view('bookings.index', compact('bookings', 'counts', 'whenCounts', 'currentStatus', 'currentWhen'));
    }

    public function create(
        Request $request,
        Room $room,
        BookingRulesService $rulesService,
        BookingTimeRules $bookingTimeRules,
        PenaltyService $penaltyService,
        EquipmentStockService $stockService
    ) {
        $user = auth()->user();

        if ($penaltyService->isUserBlacklisted($user)) {
            $endDate = $penaltyService->getBlacklistEndDate($user);
            $dateFormatted = $endDate ? $endDate->format('d M Y') : 'the end of semester';

            return redirect()->route('blacklist.index')->with('error', __('errors_myspace.event.blacklisted', ['date' => $dateFormatted]));
        }

        $user->load('facultyUnit');
        $room->load('category');

        // R20: Rooms with status UNDER_RENOVATION or CLOSED cannot be booked.
        if (! $rulesService->isRoomBookable($room)) {
            return redirect()->route('rooms.index')->with('error', __('errors_myspace.event.room_unavailable'));
        }

        $earliestDate = $rulesService->getEarliestBookableDate($room);
        $latestDate = $rulesService->getLatestBookableDate();

        $hasOldOrSessionErrors = $request->hasSession()
            && ($request->session()->hasOldInput() || $request->session()->has('errors'));

        if ($hasOldOrSessionErrors && ! $request->hasAny(['date', 'start', 'end', 'start_time', 'end_time'])) {
            $chosenDate = (string) old('event_date', $earliestDate->toDateString());
            $chosenStart = substr((string) old('start_time', '09:00'), 0, 5);
            $chosenEnd = substr((string) old('end_time', '11:00'), 0, 5);
        } else {
            $rawDate = trim((string) $request->query('date', ''));
            $rawStart = trim((string) ($request->query('start') ?? $request->query('start_time', '')));
            $rawEnd = trim((string) ($request->query('end') ?? $request->query('end_time', '')));

            $redirectBackToRoom = function (string $errorMessage) use ($room, $rawDate, $rawStart, $rawEnd) {
                $params = ['room' => $room->id];
                if ($rawDate !== '') {
                    $params['date'] = $rawDate;
                }
                if ($rawStart !== '') {
                    $params['start'] = $rawStart;
                }
                if ($rawEnd !== '') {
                    $params['end'] = $rawEnd;
                }

                return redirect()
                    ->route('rooms.show', $params)
                    ->withErrors(['start_time' => $errorMessage])
                    ->with('error', $errorMessage);
            };

            if ($rawDate === '' || $rawStart === '' || $rawEnd === '') {
                return $redirectBackToRoom('Start and end must be on a 30-minute mark.');
            }

            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
                return $redirectBackToRoom('Please choose a valid event date.');
            }

            try {
                $parsedDate = Carbon::createFromFormat('!Y-m-d', $rawDate, 'Asia/Jakarta');
                if (! $parsedDate || $parsedDate->format('Y-m-d') !== $rawDate) {
                    return $redirectBackToRoom('Please choose a valid event date.');
                }
            } catch (\Throwable $e) {
                return $redirectBackToRoom('Please choose a valid event date.');
            }

            if (! BookingWindow::isBookable($room, $parsedDate)) {
                $leadDays = (int) $room->lead_time_days;
                if ($parsedDate->lt($earliestDate)) {
                    return $redirectBackToRoom(__('errors_myspace.event.lead_time', [
                        'days' => $leadDays,
                        'date' => $earliestDate->format('d M Y'),
                    ]));
                }

                return $redirectBackToRoom(__('errors_myspace.event.beyond_one_month'));
            }

            $timeError = $bookingTimeRules->validate($room, $rawStart, $rawEnd, null, $rawDate);
            if ($timeError !== null) {
                return $redirectBackToRoom($timeError);
            }

            $chosenDate = $rawDate;
            $chosenStart = substr($rawStart, 0, 5);
            $chosenEnd = substr($rawEnd, 0, 5);
        }

        $equipmentItems = EquipmentItem::where('is_active', true)
            ->orderByRaw("CASE standard_name WHEN 'Mic' THEN 1 WHEN 'Flip Chart' THEN 2 WHEN 'Kabel Extension Hitam Kotak' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->get();

        foreach ($equipmentItems as $eqItem) {
            $eqItem->available_stock = $stockService->getAvailableStock($eqItem, $chosenDate, $chosenStart, $chosenEnd);
        }

        $eventTypes = EventType::orderBy('id')->get();
        $eventActivities = EventActivity::orderBy('id')->get();
        $facultyUnits = FacultyUnit::orderBy('id')->get();
        $roomSetups = config('room_setups', []);

        $roomPermissionTemplate = FormTemplate::where('document_type', FormTemplate::ROOM_PERMISSION_FORM)->first();
        $workPermitTemplate = FormTemplate::where('document_type', FormTemplate::WORK_PERMIT_FORM)->first();
        $jsaTemplate = FormTemplate::where('document_type', FormTemplate::JSA)->first();
        $goodsTemplate = FormTemplate::where('document_type', FormTemplate::GOODS_IN_OUT_FORM)->first();

        $rawDraftDocs = $request->session()->get("booking_draft_docs.{$room->id}", []);
        $draftDocs = [];
        if (is_array($rawDraftDocs)) {
            foreach ($rawDraftDocs as $dKey => $dEntry) {
                if (! is_array($dEntry) || empty($dEntry['path']) || ! Storage::disk('local')->exists($dEntry['path'])) {
                    continue;
                }
                if (isset($dEntry['owner_id']) && (int) $dEntry['owner_id'] !== (int) $user->id) {
                    continue;
                }
                $dEntry['view_url'] = route('bookings.draft-documents.show', ['room' => $room->id, 'docKey' => $dKey]);
                $draftDocs[$dKey] = $dEntry;
            }
        }

        return view('bookings.create', compact(
            'room',
            'equipmentItems',
            'eventTypes',
            'eventActivities',
            'facultyUnits',
            'roomSetups',
            'roomPermissionTemplate',
            'workPermitTemplate',
            'jsaTemplate',
            'goodsTemplate',
            'earliestDate',
            'latestDate',
            'chosenDate',
            'chosenStart',
            'chosenEnd',
            'draftDocs'
        ));
    }

    protected function deleteDraftFilesFromStorage(?array $entry): void
    {
        if (! is_array($entry)) {
            return;
        }

        $paths = [];
        if (! empty($entry['path']) && is_string($entry['path'])) {
            $paths[] = $entry['path'];
        }
        if (! empty($entry['items']) && is_array($entry['items'])) {
            foreach ($entry['items'] as $it) {
                if (! empty($it['path']) && is_string($it['path'])) {
                    $paths[] = $it['path'];
                }
            }
        }

        foreach (array_unique($paths) as $p) {
            if (Storage::disk('local')->exists($p)) {
                Storage::disk('local')->delete($p);
            }
        }
    }

    public function uploadDraftDocument(Request $request): JsonResponse
    {
        $userId = (int) auth()->id();

        // Check if caller passed an explicit owner_id or submitted booking_id / request_id
        if ($request->filled('owner_id') && (int) $request->input('owner_id') !== $userId) {
            abort(403, 'Only the owner of the request can change a file.');
        }

        $submittedBookingId = (int) $request->input('booking_id', $request->input('request_id', 0));
        if ($submittedBookingId > 0) {
            $existingBooking = RoomBooking::find($submittedBookingId);
            if ($existingBooking) {
                if ((int) $existingBooking->user_id !== $userId) {
                    abort(403, 'Only the owner of the request can change a file.');
                }

                return response()->json([
                    'ok' => false,
                    'message' => 'Documents can only be changed while the request is still a draft.',
                ], 422);
            }
        }

        $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'doc_key' => ['required', 'string'],
        ]);

        $roomId = (int) $request->input('room_id');
        $rawKey = trim((string) $request->input('doc_key'));
        $canonicalKey = StoreBookingRequest::DOC_KEY_MAP[$rawKey] ?? $rawKey;

        $validKeys = ['room_permission', 'event_layout', 'event_rundown', 'work_permit', 'jsa', 'ktp', 'goods_in_out'];
        if (! in_array($canonicalKey, $validKeys, true)) {
            return response()->json(['ok' => false, 'message' => 'Invalid document key.'], 422);
        }

        $existingEntry = $request->session()->get("booking_draft_docs.{$roomId}.{$canonicalKey}");
        if (is_array($existingEntry) && isset($existingEntry['owner_id']) && (int) $existingEntry['owner_id'] !== $userId) {
            abort(403, 'Only the owner of the request can change a file.');
        }

        $draftDir = "draft_documents/{$userId}/{$roomId}";
        $wrongTypeMsg = __('errors_myspace.documents.wrong_file_type');
        $tooLargeMsg = __('errors_myspace.documents.file_too_large');
        $inputField = StoreBookingRequest::KEY_TO_INPUT[$canonicalKey] ?? 'file';

        // Support single file or ktp array upload
        $uploadedFiles = [];
        if ($canonicalKey === 'ktp' && $request->hasFile('files') && is_array($request->file('files'))) {
            $uploadedFiles = array_values(array_filter($request->file('files')));
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        if (empty($uploadedFiles)) {
            $reqMsg = match ($canonicalKey) {
                'room_permission' => __('errors_myspace.documents.room_permission_required'),
                'work_permit' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'Work Permit Form']),
                'jsa' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'JSA']),
                'ktp' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'KTP per worker']),
                'goods_in_out' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'Goods In/Out Form']),
                default => $wrongTypeMsg,
            };

            return response()->json([
                'ok' => false,
                'message' => $reqMsg,
                'errors' => [
                    'file' => [$reqMsg],
                    $inputField => [$reqMsg],
                ],
            ], 422);
        }

        foreach ($uploadedFiles as $uf) {
            $err = UploadedDocumentValidator::validate($uf, $wrongTypeMsg, $tooLargeMsg);
            if ($err !== null) {
                return response()->json([
                    'ok' => false,
                    'message' => $err,
                    'errors' => [
                        'file' => [$err],
                        $inputField => [$err],
                    ],
                ], 422);
            }
        }

        // Save new file(s) first, then delete the old file(s) from storage (Replace keeps one row)
        $storedItems = [];
        foreach ($uploadedFiles as $uf) {
            $ext = strtolower((string) $uf->getClientOriginalExtension());
            $size = (int) $uf->getSize();
            $storedPath = $uf->storeAs($draftDir, bin2hex(random_bytes(16)) . '.' . $ext, 'local');
            $storedItems[] = [
                'path' => $storedPath,
                'name' => $uf->getClientOriginalName(),
                'ext' => substr($ext, 0, 10),
                'size' => $size,
            ];
        }

        if (is_array($existingEntry)) {
            $this->deleteDraftFilesFromStorage($existingEntry);
        }

        $first = $storedItems[0];
        $viewUrl = route('bookings.draft-documents.show', ['room' => $roomId, 'docKey' => $canonicalKey]);

        $entry = [
            'owner_id' => $userId,
            'path' => $first['path'],
            'name' => $first['name'],
            'ext' => $first['ext'],
            'size' => $first['size'],
            'size_kb' => UploadedDocumentValidator::formatSizeLabel((int) $first['size']),
            'count' => count($storedItems),
            'view_url' => $viewUrl,
        ];

        if ($canonicalKey === 'ktp') {
            $entry['items'] = $storedItems;
        }

        $request->session()->put("booking_draft_docs.{$roomId}.{$canonicalKey}", $entry);

        return response()->json([
            'ok' => true,
            'key' => $canonicalKey,
            'doc' => $entry,
        ]);
    }

    public function viewDraftDocument(Request $request, Room $room, string $docKey): Response
    {
        $userId = (int) auth()->id();
        if ($request->filled('owner_id') && (int) $request->input('owner_id') !== $userId) {
            abort(403, 'Only the owner of the request can access this draft file.');
        }

        $canonicalKey = StoreBookingRequest::DOC_KEY_MAP[$docKey] ?? $docKey;
        $entry = $request->session()->get("booking_draft_docs.{$room->id}.{$canonicalKey}");

        if (! is_array($entry)) {
            abort(404, 'Draft document not found.');
        }

        if (isset($entry['owner_id']) && (int) $entry['owner_id'] !== $userId) {
            abort(403, 'Only the owner of the request can access this draft file.');
        }

        $path = (string) ($entry['path'] ?? '');
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Draft document file not found.');
        }

        $ext = strtolower((string) ($entry['ext'] ?? pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf'));
        $contentType = FormTemplate::DOWNLOAD_CONTENT_TYPES[$ext] ?? 'application/octet-stream';
        $downloadName = (string) ($entry['name'] ?? basename($path));

        return Storage::disk('local')->download($path, $downloadName, ['Content-Type' => $contentType]);
    }

    public function removeDraftDocument(Request $request, Room $room, string $docKey): JsonResponse
    {
        $userId = (int) auth()->id();

        if ($request->filled('owner_id') && (int) $request->input('owner_id') !== $userId) {
            abort(403, 'Only the owner of the request can change a file.');
        }

        $submittedBookingId = (int) $request->input('booking_id', $request->input('request_id', 0));
        if ($submittedBookingId > 0) {
            $existingBooking = RoomBooking::find($submittedBookingId);
            if ($existingBooking) {
                if ((int) $existingBooking->user_id !== $userId) {
                    abort(403, 'Only the owner of the request can change a file.');
                }

                return response()->json([
                    'ok' => false,
                    'message' => 'Documents can only be changed while the request is still a draft.',
                ], 422);
            }
        }

        $canonicalKey = StoreBookingRequest::DOC_KEY_MAP[$docKey] ?? $docKey;
        $validKeys = ['room_permission', 'event_layout', 'event_rundown', 'work_permit', 'jsa', 'ktp', 'goods_in_out'];
        if (! in_array($canonicalKey, $validKeys, true)) {
            return response()->json(['ok' => false, 'message' => 'Invalid document key.'], 422);
        }

        $entry = $request->session()->get("booking_draft_docs.{$room->id}.{$canonicalKey}");
        if (is_array($entry) && isset($entry['owner_id']) && (int) $entry['owner_id'] !== $userId) {
            abort(403, 'Only the owner of the request can change a file.');
        }

        if (is_array($entry)) {
            $this->deleteDraftFilesFromStorage($entry);

            // Also delete from documents table if a draft document_id was ever associated
            if (! empty($entry['document_id'])) {
                Document::where('id', (int) $entry['document_id'])->delete();
            }
        }

        $request->session()->forget("booking_draft_docs.{$room->id}.{$canonicalKey}");

        return response()->json([
            'ok' => true,
            'key' => $canonicalKey,
            'status' => 'missing',
        ]);
    }

    public function replaceSubmittedDocument(Request $request, RoomBooking $booking, Document $document): Response
    {
        $user = auth()->user();
        if ((int) $booking->user_id !== (int) $user->id) {
            abort(403, 'Only the owner of the request can change a file.');
        }

        if ((int) $document->request_id !== (int) $booking->request_id) {
            abort(404);
        }

        $msg = 'Documents can only be changed while the request is still a draft.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $msg], 422);
        }

        return redirect()->route('bookings.show', $booking)->with('error', $msg);
    }

    public function removeSubmittedDocument(Request $request, RoomBooking $booking, Document $document): Response
    {
        $user = auth()->user();
        if ((int) $booking->user_id !== (int) $user->id) {
            abort(403, 'Only the owner of the request can change a file.');
        }

        if ((int) $document->request_id !== (int) $booking->request_id) {
            abort(404);
        }

        $msg = 'Documents can only be changed while the request is still a draft.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $msg], 422);
        }

        return redirect()->route('bookings.show', $booking)->with('error', $msg);
    }

    public function validateStep(
        Request $request,
        BookingRulesService $rulesService,
        BookingTimeRules $bookingTimeRules,
        EquipmentStockService $stockService
    ): JsonResponse {
        $step = (int) $request->input('step', 0);
        $roomId = (int) $request->input('room_id', 0);
        $room = Room::findOrFail($roomId);

        if ($request->has('requester_type') && is_string($request->input('requester_type'))) {
            $request->merge(['requester_type' => strtoupper($request->input('requester_type'))]);
        }

        $errors = [];

        if ($step === 0) {
            $v = Validator::make($request->all(), [
                'requester_type' => ['required', 'string', Rule::in([
                    RoomBooking::STUDENT,
                    RoomBooking::ORGANIZATION,
                    RoomBooking::LECTURER,
                    RoomBooking::STAFF,
                ])],
                'event_name' => ['required', 'string', 'max:150'],
                'event_type' => ['nullable', 'string', 'max:120'],
                'event_type_id' => ['nullable', 'integer', 'exists:event_types,id'],
                'activities' => ['required', 'array', 'min:1'],
                'activities.*' => ['required'],
                'description' => ['required', 'string'],
                'participant_count' => ['required', 'integer', 'min:1', 'max:' . (int) $room->capacity],
                'event_date' => ['required', 'date', 'after_or_equal:today'],
                'start_time' => ['required', 'string'],
                'end_time' => ['required', 'string'],
            ], [
                'requester_type.required' => __('errors_myspace.event.requester_type_required'),
                'requester_type.in' => __('errors_myspace.event.requester_type_required'),
                'event_name.required' => __('errors_myspace.event.event_name_required'),
                'event_type_id.integer' => __('errors_myspace.event.event_type_required'),
                'event_type_id.exists' => __('errors_myspace.event.event_type_required'),
                'activities.required' => __('errors_myspace.event.activity_required'),
                'activities.array' => __('errors_myspace.event.activity_required'),
                'activities.min' => __('errors_myspace.event.activity_required'),
                'activities.*.required' => __('errors_myspace.event.activity_required'),
                'description.required' => __('errors_myspace.event.description_required'),
                'participant_count.required' => __('errors_myspace.event.participants_required'),
                'participant_count.integer' => __('errors_myspace.event.participants_min'),
                'participant_count.min' => __('errors_myspace.event.participants_min'),
                'participant_count.max' => __('errors_myspace.event.participants_max', ['capacity' => (int) $room->capacity]),
                'event_date.required' => __('errors_myspace.event.date_required'),
                'event_date.date' => __('errors_myspace.event.date_required'),
                'event_date.after_or_equal' => __('errors_myspace.event.date_past'),
                'start_time.required' => __('errors_myspace.event.time_required'),
                'end_time.required' => __('errors_myspace.event.time_required'),
            ]);

            $v->after(function ($validator) use ($request) {
                if (! $request->filled('event_type_id') && ! $request->filled('event_type') && $request->hasAny(['event_type_id', 'event_type'])) {
                    $validator->errors()->add('event_type_id', __('errors_myspace.event.event_type_required'));
                }
            });

            if ($v->fails()) {
                $errors = $v->errors()->toArray();
            } else {
                $timeErr = $bookingTimeRules->validate(
                    $room,
                    (string) $request->input('start_time'),
                    (string) $request->input('end_time'),
                    null,
                    (string) $request->input('event_date')
                );
                if ($timeErr !== null) {
                    $errors['start_time'][] = $timeErr;
                }
            }
        } elseif ($step === 1) {
            $v = Validator::make($request->all(), [
                'setup_note' => ['nullable', 'string', 'max:500'],
            ], [
                'setup_note.max' => __('errors_myspace.event.setup_note_max'),
            ]);
            if ($v->fails()) {
                $errors = $v->errors()->toArray();
            }
        } elseif ($step === 2) {
            if ($request->has('equipment') && is_array($request->input('equipment'))) {
                $eventDate = (string) $request->input('event_date', now('Asia/Jakarta')->toDateString());
                $startTime = (string) $request->input('start_time', '09:00');
                $endTime = (string) $request->input('end_time', '11:00');

                foreach ($request->input('equipment') as $idx => $item) {
                    $rawQty = $item['quantity'] ?? null;
                    if (! is_numeric($rawQty) || (int) $rawQty < 1 || (string) (int) $rawQty !== trim((string) $rawQty)) {
                        $errors["equipment.{$idx}.quantity"][] = __('errors_myspace.equipment.quantity_min');
                        continue;
                    }

                    $qty = (int) $rawQty;
                    $locMode = trim((string) ($item['location_mode'] ?? ''));
                    $locVal = trim((string) ($item['usage_location'] ?? ''));

                    if ($locMode === 'other_campus' && $locVal === '') {
                        $errors["equipment.{$idx}.usage_location"][] = __('errors_myspace.equipment.other_campus_area_required');
                    } elseif ($locVal === '') {
                        $errors["equipment.{$idx}.usage_location"][] = __('errors_myspace.equipment.location_required');
                    }

                    $eqItem = EquipmentItem::find($item['id'] ?? 0);
                    if ($eqItem) {
                        $avail = $stockService->getAvailableStock($eqItem, $eventDate, $startTime, $endTime);
                        if ($qty > $avail) {
                            $errors['equipment'][] = __('errors_myspace.equipment.quantity_max_stock', [
                                'n' => $avail,
                                'item' => $eqItem->standard_name,
                            ]);
                        }
                    }
                }
            }
        } elseif ($step === 3) {
            $hasVendor = filter_var($request->input('has_vendor', false), FILTER_VALIDATE_BOOLEAN);
            if ($hasVendor) {
                $v = Validator::make($request->all(), [
                    'vendor_company' => ['required', 'string', 'max:150'],
                    'pic_name' => ['required', 'string', 'max:100'],
                    'pic_phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s\-()]{5,24}$/'],
                    'rules_confirmed' => ['accepted'],
                ], [
                    'vendor_company.required' => __('errors_myspace.vendor.company_required'),
                    'pic_name.required' => __('errors_myspace.vendor.pic_name_required'),
                    'pic_phone.regex' => __('errors_myspace.vendor.pic_phone_invalid'),
                    'rules_confirmed.accepted' => __('errors_myspace.vendor.rules_not_confirmed'),
                ]);

                $v->after(function ($validator) use ($request) {
                    if (array_key_exists('pic_phone', $request->all()) && trim((string) $request->input('pic_phone')) === '') {
                        $validator->errors()->add('pic_phone', __('errors_myspace.vendor.pic_phone_invalid'));
                    }
                });

                if ($v->fails()) {
                    $errors = $v->errors()->toArray();
                }
            }
        } elseif ($step === 4) {
            $draftDocs = $request->session()->get("booking_draft_docs.{$roomId}", []);
            $hasDoc = function (string $dKey, string $inputName) use ($request, $draftDocs): bool {
                if ($request->hasFile($inputName)) {
                    return true;
                }
                if ($dKey === 'ktp' && ($request->hasFile('ktp_doc') || $request->hasFile('ktp_docs'))) {
                    return true;
                }
                $entry = $draftDocs[$dKey] ?? null;

                return is_array($entry) && ! empty($entry['path']) && Storage::disk('local')->exists($entry['path']);
            };

            if (! $hasDoc('room_permission', 'room_permission_form')) {
                $errors['room_permission_form'][] = __('errors_myspace.documents.room_permission_required');
            }

            $hasVendor = filter_var($request->input('has_vendor', false), FILTER_VALIDATE_BOOLEAN);
            $hasGoods = filter_var($request->input('has_goods_in_out', false), FILTER_VALIDATE_BOOLEAN);

            if ($hasVendor) {
                if (! $hasDoc('work_permit', 'work_permit_doc')) {
                    $errors['work_permit_doc'][] = __('errors_myspace.documents.vendor_doc_required', ['document' => 'Work Permit Form']);
                }
                if (! $hasDoc('jsa', 'jsa_doc')) {
                    $errors['jsa_doc'][] = __('errors_myspace.documents.vendor_doc_required', ['document' => 'JSA']);
                }
                if (! $hasDoc('ktp', 'ktp_docs')) {
                    $errors['ktp_doc'][] = __('errors_myspace.documents.vendor_doc_required', ['document' => 'KTP per worker']);
                }
                if ($hasGoods && ! $hasDoc('goods_in_out', 'goods_in_out_doc')) {
                    $errors['goods_in_out_doc'][] = __('errors_myspace.documents.vendor_doc_required', ['document' => 'Goods In/Out Form']);
                }
            }
        }

        if (! empty($errors)) {
            return response()->json([
                'ok' => false,
                'step' => $step,
                'errors' => $errors,
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'step' => $step,
        ]);
    }

    protected function resolveFacultyUnitId(Request $request, User $user): ?int
    {
        if ($request->filled('faculty_unit_id')) {
            return (int) $request->input('faculty_unit_id');
        }

        if ($request->filled('faculty_unit')) {
            $raw = trim((string) $request->input('faculty_unit'));
            if (is_numeric($raw)) {
                $found = FacultyUnit::find((int) $raw);
                if ($found) {
                    return $found->id;
                }
            }

            $found = FacultyUnit::where('name', $raw)
                ->orWhere('code', strtoupper(str_replace(' ', '_', $raw)))
                ->orWhere('name', 'like', "%{$raw}%")
                ->first();
            if ($found) {
                return $found->id;
            }
        }

        return $user->faculty_unit_id ?? FacultyUnit::orderBy('id')->value('id');
    }

    protected function resolveEventTypeId(Request $request): int
    {
        if ($request->filled('event_type_id')) {
            return (int) $request->input('event_type_id');
        }

        $raw = trim((string) $request->input('event_type', ''));
        if ($raw !== '') {
            if (is_numeric($raw)) {
                $found = EventType::find((int) $raw);
                if ($found) {
                    return $found->id;
                }
            }

            $code = strtoupper(str_replace(' ', '_', $raw));
            $found = EventType::where('code', $code)
                ->orWhere('name', $raw)
                ->orWhere('name', 'like', "%{$raw}%")
                ->first();
            if ($found) {
                return $found->id;
            }
        }

        return (int) (EventType::where('code', 'OTHER')->value('id') ?? EventType::orderBy('id')->value('id') ?? 1);
    }

    protected function resolveActivityIds(array $activities): array
    {
        $ids = [];
        foreach ($activities as $act) {
            if (is_numeric($act)) {
                $found = EventActivity::find((int) $act);
                if ($found) {
                    $ids[] = $found->id;
                    continue;
                }
            }

            $str = trim((string) $act);
            $code = strtoupper(str_replace(' ', '_', $str));
            $found = EventActivity::where('code', $code)
                ->orWhere('name', $str)
                ->orWhere('name', 'like', "%{$str}%")
                ->first();
            if ($found) {
                $ids[] = $found->id;
            }
        }

        if (empty($ids)) {
            $fallbackId = EventActivity::where('code', 'OTHER')->value('id') ?? EventActivity::orderBy('id')->value('id');
            if ($fallbackId) {
                $ids[] = (int) $fallbackId;
            }
        }

        return array_values(array_unique($ids));
    }

    public function store(
        StoreBookingRequest $request,
        BookingRulesService $rulesService,
        BookingTimeRules $bookingTimeRules,
        ConflictService $conflictService,
        EquipmentStockService $stockService,
        PenaltyService $penaltyService,
        NotificationService $notificationService,
        ReferenceNumberService $referenceNumberService
    ): RedirectResponse {
        $user = $request->user();

        // R10i. Blacklist blocks new ROOM booking submissions only.
        if ($penaltyService->isUserBlacklisted($user)) {
            $endDate = $penaltyService->getBlacklistEndDate($user);
            $dateFormatted = $endDate ? $endDate->format('d M Y') : 'the end of semester';

            throw ValidationException::withMessages([
                'event_date' => __('errors_myspace.event.blacklisted', ['date' => $dateFormatted]),
            ]);
        }

        try {
            $booking = DB::transaction(function () use (
                $request,
                $user,
                $rulesService,
                $bookingTimeRules,
                $conflictService,
                $stockService,
                $referenceNumberService
            ) {
                $facultyUnitId = $this->resolveFacultyUnitId($request, $user);
                $npmNik = $request->input('npm_nik', $user->npm_nik);
                $phone = $request->input('phone', $user->phone);

                $user->update([
                    'name' => $request->input('name', $user->name),
                    'npm_nik' => $npmNik,
                    'faculty_unit_id' => $facultyUnitId,
                    'phone' => $phone,
                    'is_profile_complete' => ! empty($npmNik) && ! empty($facultyUnitId) && ! empty($phone),
                ]);

                // R4: Lock room row first
                $room = $conflictService->lockRoom((int) $request->room_id);
                $room->load('category');

                // R20: Rooms with status UNDER_RENOVATION or CLOSED cannot be booked.
                if (! $rulesService->isRoomBookable($room)) {
                    throw ValidationException::withMessages([
                        'room_id' => __('errors_myspace.event.room_unavailable'),
                    ]);
                }

                // R2: Lead time uses rooms.lead_time_days, not category default.
                $leadDays = (int) $room->lead_time_days;
                $earliestBookable = $rulesService->getEarliestBookableDate($room);
                $latestBookable = $rulesService->getLatestBookableDate();

                $eventDate = Carbon::parse($request->event_date, 'Asia/Jakarta')->startOfDay();

                if ($eventDate->lt($earliestBookable)) {
                    throw ValidationException::withMessages([
                        'event_date' => __('errors_myspace.event.lead_time', [
                            'days' => $leadDays,
                            'date' => $earliestBookable->format('d M Y'),
                        ]),
                    ]);
                }

                // R3: Maximum advance <= today + 1 month
                if ($eventDate->gt($latestBookable)) {
                    throw ValidationException::withMessages([
                        'event_date' => __('errors_myspace.event.beyond_one_month'),
                    ]);
                }

                // STEP 8: Run BookingTimeRules first, then overlap check on the same range, then equipment stock check on the same range.
                $submittedStart = trim((string) $request->input('start_time', ''));
                $submittedEnd = trim((string) $request->input('end_time', ''));

                $timeError = $bookingTimeRules->validate(
                    $room,
                    $submittedStart,
                    $submittedEnd,
                    null,
                    $request->event_date
                );

                if ($timeError !== null) {
                    throw ValidationException::withMessages([
                        'start_time' => $timeError,
                        'end_time' => $timeError,
                    ]);
                }

                // R4: Check room schedule conflict (PENDING or APPROVED block)
                if ($conflictService->hasRoomConflict(
                    $room->id,
                    $request->event_date,
                    $submittedStart,
                    $submittedEnd
                )) {
                    throw ValidationException::withMessages([
                        'start_time' => __('errors_myspace.event.overlap'),
                        'end_time' => __('errors_myspace.event.overlap'),
                    ]);
                }

                // R6: Check equipment stock availability with row-level locks on equipment_items
                if ($request->filled('equipment') && is_array($request->input('equipment'))) {
                    foreach ($request->input('equipment') as $item) {
                        $qty = (int) ($item['quantity'] ?? 0);
                        if ($qty > 0) {
                            $eqItem = EquipmentItem::where('id', $item['id'])->lockForUpdate()->firstOrFail();
                            $available = $stockService->getAvailableStock(
                                $eqItem,
                                $request->event_date,
                                $submittedStart,
                                $submittedEnd
                            );

                            if ($qty > $available) {
                                throw ValidationException::withMessages([
                                    'equipment' => __('errors_myspace.equipment.quantity_max_stock', [
                                        'n' => $available,
                                        'item' => $eqItem->standard_name,
                                    ]),
                                ]);
                            }
                        }
                    }
                }

                $nowWib = Carbon::now('Asia/Jakarta');
                $hasVendor = $request->boolean('has_vendor');
                $eventTypeId = $this->resolveEventTypeId($request);

                // R1: Generate MS-YYMM-NNNN inside transaction with lockForUpdate and retry once on SQLSTATE 23000
                $reqModel = $referenceNumberService->createRequestWithRetry([
                    'request_type' => RequestModel::ROOM_BOOKING,
                    'requester_id' => $user->id,
                    'status' => RequestModel::PENDING,
                    'submitted_at' => $nowWib,
                ]);

                $bookingAttrs = [
                    'request_id' => $reqModel->id,
                    'room_id' => $room->id,
                    'event_name' => $request->input('event_name'),
                    'event_type_id' => $eventTypeId,
                    'description' => $request->input('description'),
                    'participant_count' => $request->integer('participant_count'),
                    'event_date' => $request->input('event_date'),
                    'start_time' => $request->input('start_time'),
                    'end_time' => $request->input('end_time'),
                    'requester_type' => strtoupper((string) $request->input('requester_type')),
                    'setup_note' => $request->filled('setup_note')
                        ? mb_substr((string) $request->input('setup_note'), 0, 255)
                        : null,
                ];
                if ($request->filled('room_setup')) {
                    $bookingAttrs['room_setup'] = mb_substr((string) $request->input('room_setup'), 0, 40);
                }

                $booking = RoomBooking::create($bookingAttrs);

                $activityIds = $this->resolveActivityIds($request->input('activities', []));
                if (! empty($activityIds)) {
                    $booking->activities()->sync($activityIds);
                }

                StatusHistory::create([
                    'request_id' => $reqModel->id,
                    'from_status' => null,
                    'to_status' => RequestModel::PENDING,
                    'changed_by' => $user->id,
                    'changed_at' => $nowWib,
                    'reason' => 'Initial booking submission',
                ]);

                // R7: Auditorium requirements stored ONLY when room's category is_auditorium = 1
                if ($rulesService->shouldStoreAuditoriumRequirements($room)) {
                    $mm = strtoupper((string) $request->input('multimedia_needs', AuditoriumRequirement::NONE));
                    if ($mm === 'CAMERA_CABLES') {
                        $mm = AuditoriumRequirement::CAMERA_AND_CABLES;
                    }
                    AuditoriumRequirement::create([
                        'request_id' => $reqModel->id,
                        'catering_needed' => $request->boolean('catering_needed'),
                        'musical_instruments' => $request->boolean('musical_instruments'),
                        'multimedia_needs' => $mm,
                        'vip_guests' => $request->boolean('vip_guests'),
                    ]);
                }

                // R8: Vendor info
                if ($hasVendor) {
                    VendorInfo::create([
                        'request_id' => $reqModel->id,
                        'vendor_company' => (string) $request->input('vendor_company', ''),
                        'pic_name' => (string) $request->input('pic_name', ''),
                        'rules_confirmed' => $request->boolean('rules_confirmed'),
                        'has_goods_in_out' => $request->boolean('has_goods_in_out'),
                    ]);
                }

                // R6: Attach equipment to room booking
                if ($request->filled('equipment') && is_array($request->input('equipment'))) {
                    $stockService->holdEquipmentForBooking($booking, $request->input('equipment'));
                }

                // R9: Store files under storage/app/private/documents/{YYYY}/{MM}/ with random names
                $year = $nowWib->format('Y');
                $month = $nowWib->format('m');
                $storageDir = "documents/{$year}/{$month}";
                $draftDocs = $request->hasSession()
                    ? $request->session()->get("booking_draft_docs.{$room->id}", [])
                    : [];

                $saveDocument = function ($file, string $documentType) use ($reqModel, $storageDir, $nowWib) {
                    $ext = strtolower((string) ($file->getClientOriginalExtension() ?: 'pdf'));
                    $storedPath = $file->storeAs($storageDir, bin2hex(random_bytes(20)) . '.' . $ext, 'local');

                    Document::create([
                        'request_id' => $reqModel->id,
                        'document_type' => $documentType,
                        'file_name' => $storedPath,
                        'file_format' => substr($ext, 0, 10),
                        'file_size' => $file->getSize() ?: 0,
                        'uploaded_at' => $nowWib,
                    ]);
                };

                $saveFromDraft = function (array $draftItem, string $documentType) use ($reqModel, $storageDir, $nowWib) {
                    $srcPath = $draftItem['path'] ?? '';
                    if ($srcPath === '' || ! Storage::disk('local')->exists($srcPath)) {
                        return;
                    }
                    $ext = strtolower((string) ($draftItem['ext'] ?? pathinfo($srcPath, PATHINFO_EXTENSION) ?: 'pdf'));
                    $destPath = $storageDir . '/' . bin2hex(random_bytes(20)) . '.' . $ext;
                    Storage::disk('local')->copy($srcPath, $destPath);

                    Document::create([
                        'request_id' => $reqModel->id,
                        'document_type' => $documentType,
                        'file_name' => $destPath,
                        'file_format' => substr($ext, 0, 10),
                        'file_size' => (int) ($draftItem['size'] ?? Storage::disk('local')->size($destPath) ?: 0),
                        'uploaded_at' => $nowWib,
                    ]);
                };

                if ($request->hasFile('room_permission_form')) {
                    $saveDocument($request->file('room_permission_form'), Document::ROOM_PERMISSION_FORM);
                } elseif (! empty($draftDocs['room_permission'])) {
                    $saveFromDraft($draftDocs['room_permission'], Document::ROOM_PERMISSION_FORM);
                }

                if ($request->hasFile('event_layout')) {
                    $saveDocument($request->file('event_layout'), Document::EVENT_LAYOUT);
                } elseif (! empty($draftDocs['event_layout'])) {
                    $saveFromDraft($draftDocs['event_layout'], Document::EVENT_LAYOUT);
                }

                if ($request->hasFile('event_rundown')) {
                    $saveDocument($request->file('event_rundown'), Document::EVENT_RUNDOWN);
                } elseif (! empty($draftDocs['event_rundown'])) {
                    $saveFromDraft($draftDocs['event_rundown'], Document::EVENT_RUNDOWN);
                }

                if ($hasVendor) {
                    if ($request->hasFile('work_permit_doc')) {
                        $saveDocument($request->file('work_permit_doc'), Document::WORK_PERMIT_FORM);
                    } elseif (! empty($draftDocs['work_permit'])) {
                        $saveFromDraft($draftDocs['work_permit'], Document::WORK_PERMIT_FORM);
                    }

                    if ($request->hasFile('jsa_doc')) {
                        $saveDocument($request->file('jsa_doc'), Document::JSA);
                    } elseif (! empty($draftDocs['jsa'])) {
                        $saveFromDraft($draftDocs['jsa'], Document::JSA);
                    }

                    $savedKtpFromUpload = false;
                    if ($request->hasFile('ktp_doc')) {
                        $saveDocument($request->file('ktp_doc'), Document::WORKER_ID);
                        $savedKtpFromUpload = true;
                    }
                    if ($request->hasFile('ktp_docs')) {
                        foreach ($request->file('ktp_docs') as $ktpFile) {
                            if ($ktpFile && $ktpFile->isValid()) {
                                $saveDocument($ktpFile, Document::WORKER_ID);
                                $savedKtpFromUpload = true;
                            }
                        }
                    }
                    if (! $savedKtpFromUpload && ! empty($draftDocs['ktp'])) {
                        $ktpEntry = $draftDocs['ktp'];
                        if (! empty($ktpEntry['items']) && is_array($ktpEntry['items'])) {
                            foreach ($ktpEntry['items'] as $ktpItem) {
                                $saveFromDraft($ktpItem, Document::WORKER_ID);
                            }
                        } else {
                            $saveFromDraft($ktpEntry, Document::WORKER_ID);
                        }
                    }

                    if ($request->boolean('has_goods_in_out')) {
                        if ($request->hasFile('goods_in_out_doc')) {
                            $saveDocument($request->file('goods_in_out_doc'), Document::GOODS_IN_OUT_FORM);
                        } elseif (! empty($draftDocs['goods_in_out'])) {
                            $saveFromDraft($draftDocs['goods_in_out'], Document::GOODS_IN_OUT_FORM);
                        }
                    }
                }

                return $booking->load(['request.requester', 'room']);
            });
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            if ($sqlState === '23000') {
                return back()
                    ->withErrors(['general' => 'Booking could not be saved, please try again.'])
                    ->withInput();
            }
            throw $e;
        }

        if ($request->hasSession()) {
            $completedDrafts = $request->session()->get("booking_draft_docs.{$booking->room_id}", []);
            if (is_array($completedDrafts)) {
                foreach ($completedDrafts as $dEntry) {
                    $this->deleteDraftFilesFromStorage(is_array($dEntry) ? $dEntry : null);
                }
            }
            $request->session()->forget("booking_draft_docs.{$booking->room_id}");
        }

        // R17: Notification failure never rolls back business data
        $notificationService->sendBookingReceivedNotification($booking);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Booking request submitted successfully! Your Reference Number is {$booking->reference_no}.");
    }

    public function show(RoomBooking $booking): View
    {
        $user = auth()->user();

        if ((int) $booking->user_id !== (int) $user->id && ! in_array($user->role, [User::GA_STAFF, User::ITD_ADMIN], true)) {
            abort(403, 'Unauthorized access to this booking.');
        }

        $booking->load([
            'room.category',
            'request.requester.facultyUnit',
            'eventType',
            'activities',
            'bookingEquipments.equipmentItem',
            'auditoriumRequirement',
            'vendorInfo',
            'checkIn',
            'classroomVerification',
            'setupResponse',
            'documents',
            'statusHistories.changedByUser',
        ]);

        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $eventDate = Carbon::parse($booking->event_date, 'Asia/Jakarta')->startOfDay();
        $daysBeforeEvent = $today->diffInDays($eventDate, false);

        return view('bookings.show', compact('booking', 'daysBeforeEvent'));
    }

    /**
     * R12. Cancellation: H-1 or earlier = no violation. Event day = checkbox confirmation required,
     * then a violation is recorded. Only the owner can cancel, and only PENDING or APPROVED bookings.
     */
    public function cancel(
        Request $request,
        RoomBooking $booking,
        PenaltyService $penaltyService,
        NotificationService $notificationService
    ): RedirectResponse {
        $user = auth()->user();

        // R12: Strictly only the owner can cancel
        if ((int) $booking->user_id !== (int) $user->id) {
            abort(403, 'Only the booking owner can cancel this booking.');
        }

        if (! in_array($booking->status, [RequestModel::PENDING, RequestModel::APPROVED], true)) {
            return redirect()->route('bookings.show', $booking)->with('error', 'This booking cannot be cancelled.');
        }

        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $eventDate = Carbon::parse($booking->event_date, 'Asia/Jakarta')->startOfDay();
        $isDDay = $eventDate->equalTo($today);

        if ($isDDay) {
            $confirmedPenalty = $request->boolean('confirm_dday') || $request->boolean('confirm_dday_penalty');
            if (! $confirmedPenalty) {
                return redirect()->route('bookings.show', $booking)
                    ->with('error', 'D-Day cancellation requires confirming the violation penalty checkbox. No changes were made.');
            }
        }

        $penaltyNotice = null;

        try {
            DB::transaction(function () use ($request, $booking, $user, $isDDay, $penaltyService, &$penaltyNotice) {
                $prevStatus = $booking->status;
                $nowWib = Carbon::now('Asia/Jakarta');

                $booking->request->update([
                    'status' => RequestModel::CANCELLED,
                ]);

                StatusHistory::create([
                    'request_id' => $booking->request_id,
                    'from_status' => $prevStatus,
                    'to_status' => RequestModel::CANCELLED,
                    'changed_by' => $user->id,
                    'changed_at' => $nowWib,
                    'reason' => $request->input('reason', $isDDay ? 'D-Day cancellation confirmed by requester' : 'Cancelled by requester'),
                ]);

                if ($isDDay) {
                    $penaltyResult = $penaltyService->recordCancellation($booking);
                    $penaltyNotice = $penaltyResult['notice'];
                }
            });
        } catch (SemesterNotConfiguredException $e) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', $e->getMessage());
        }

        $booking->load(['request.requester', 'room']);
        $notificationService->sendBookingCancelledNotification($booking, $penaltyNotice);

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking cancelled successfully.' . ($penaltyNotice ? " Notice: {$penaltyNotice}" : ''));
    }

    /**
     * R21. Show setup proposal response page.
     */
    public function setup(RoomBooking $booking): View
    {
        $user = auth()->user();

        if ((int) $booking->user_id !== (int) $user->id) {
            abort(403, 'Unauthorized access to this booking.');
        }

        $booking->load(['room.category', 'request.requester', 'setupResponse']);

        return view('bookings.setup', compact('booking'));
    }

    /**
     * R21. Store requester response (AGREED or DISAGREED) to a setup proposal.
     */
    public function respondSetup(
        Request $request,
        RoomBooking $booking,
        SetupResponseService $setupResponseService
    ): RedirectResponse {
        $user = auth()->user();

        if ((int) $booking->user_id !== (int) $user->id) {
            abort(403, 'Unauthorized access to this booking.');
        }

        $decision = $request->input('response', $request->input('decision', $request->input('setup_response', '')));
        $note = $request->input('response_note', $request->input('setup_note'));

        $setupResponse = $setupResponseService->respondToSetup($booking, $user, (string) $decision, $note);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Your setup response ({$setupResponse->response}) has been recorded.");
    }

    public function downloadDocument(RoomBooking $booking, Document $document): Response
    {
        return app(DocumentDownloadController::class)->downloadForBooking($booking, $document);
    }
}
