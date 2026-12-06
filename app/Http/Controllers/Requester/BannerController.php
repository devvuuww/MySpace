<?php

namespace App\Http\Controllers\Requester;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Requests\StoreBannerRequest;
use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\BannerTypeLocation;
use App\Models\Document;
use App\Models\FormTemplate;
use App\Models\Request as RequestModel;
use App\Models\StatusHistory;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PenaltyService;
use App\Services\ReferenceNumberService;
use App\Support\UploadedDocumentValidator;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BannerController extends Controller
{
    public function index(Request $request): View
    {
        $userId = auth()->id();
        $rawStatus = $request->query('status', 'all');
        $currentStatus = strtolower($rawStatus) === 'all' ? 'all' : strtoupper($rawStatus);

        $query = BannerRequest::with(['request', 'bannerType', 'bannerLocation'])
            ->whereHas('request', function ($q) use ($userId, $currentStatus) {
                $q->where('requester_id', $userId);
                if (in_array($currentStatus, [RequestModel::PENDING, RequestModel::APPROVED, RequestModel::REJECTED], true)) {
                    $q->where('status', $currentStatus);
                }
            })
            ->orderByDesc('request_id');

        $banners = $query->paginate(10)->withQueryString();

        $allCount = BannerRequest::whereHas('request', fn ($q) => $q->where('requester_id', $userId))->count();
        $pendingCount = BannerRequest::whereHas('request', fn ($q) => $q->where('requester_id', $userId)->where('status', RequestModel::PENDING))->count();
        $approvedCount = BannerRequest::whereHas('request', fn ($q) => $q->where('requester_id', $userId)->where('status', RequestModel::APPROVED))->count();
        $rejectedCount = BannerRequest::whereHas('request', fn ($q) => $q->where('requester_id', $userId)->where('status', RequestModel::REJECTED))->count();

        $counts = [
            'all' => $allCount,
            'ALL' => $allCount,
            RequestModel::PENDING => $pendingCount,
            RequestModel::APPROVED => $approvedCount,
            RequestModel::REJECTED => $rejectedCount,
        ];

        return view('banners.index', compact('banners', 'counts', 'currentStatus'));
    }

    public function create(Request $request): View
    {
        $user = auth()->user();
        $bannerTypes = BannerType::with(['bannerLocations' => fn ($q) => $q->orderBy('banner_locations.id')])
            ->orderBy('id')
            ->get();

        $rawDraftDocs = $request->session()->get('banner_draft_docs', []);
        $draftDocs = [];
        if (is_array($rawDraftDocs)) {
            foreach ($rawDraftDocs as $dKey => $dEntry) {
                if (! is_array($dEntry) || empty($dEntry['path']) || ! Storage::disk('local')->exists($dEntry['path'])) {
                    continue;
                }
                if (isset($dEntry['owner_id']) && (int) $dEntry['owner_id'] !== (int) $user->id) {
                    continue;
                }
                $dEntry['view_url'] = route('banners.draft-documents.show', ['docKey' => $dKey]);
                $draftDocs[$dKey] = $dEntry;
            }
        }

        return view('banners.create', compact('bannerTypes', 'draftDocs'));
    }

    public function uploadDraftDocument(Request $request): JsonResponse
    {
        $userId = (int) auth()->id();

        if ($request->filled('owner_id') && (int) $request->input('owner_id') !== $userId) {
            abort(403, 'Only the owner can change a file.');
        }

        $submittedBannerId = (int) $request->input('banner_id', $request->input('request_id', 0));
        if ($submittedBannerId > 0) {
            $existingBanner = BannerRequest::find($submittedBannerId);
            if ($existingBanner) {
                if ((int) $existingBanner->user_id !== $userId) {
                    abort(403, 'Only the owner can change a file.');
                }

                return response()->json([
                    'ok' => false,
                    'message' => 'Documents can only be changed while the request is still a draft.',
                ], 422);
            }
        }

        $request->validate([
            'doc_key' => ['required', 'string'],
        ]);

        $rawKey = trim((string) $request->input('doc_key'));
        $canonicalKey = StoreBannerRequest::DOC_KEY_MAP[$rawKey] ?? $rawKey;
        if (! in_array($canonicalKey, ['artwork', 'approval_letter'], true)) {
            return response()->json(['ok' => false, 'message' => 'Invalid document key.'], 422);
        }

        $existingEntry = $request->session()->get("banner_draft_docs.{$canonicalKey}");
        if (is_array($existingEntry) && isset($existingEntry['owner_id']) && (int) $existingEntry['owner_id'] !== $userId) {
            abort(403, 'Only the owner can change a file.');
        }

        $inputField = StoreBannerRequest::KEY_TO_INPUT[$canonicalKey] ?? 'file';
        $wrongTypeMsg = __('errors_myspace.documents.wrong_file_type');
        $tooLargeMsg = __('errors_myspace.documents.file_too_large');

        if (! $request->hasFile('file')) {
            $reqMsg = $canonicalKey === 'artwork'
                ? __('errors_myspace.documents.artwork_required')
                : __('errors_myspace.documents.approval_letter_required');

            return response()->json([
                'ok' => false,
                'message' => $reqMsg,
                'errors' => [
                    'file' => [$reqMsg],
                    $inputField => [$reqMsg],
                ],
            ], 422);
        }

        $file = $request->file('file');
        $err = UploadedDocumentValidator::validate($file, $wrongTypeMsg, $tooLargeMsg);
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

        $draftDir = "draft_banner_documents/{$userId}";
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $size = (int) $file->getSize();
        $storedPath = $file->storeAs($draftDir, bin2hex(random_bytes(16)) . '.' . $ext, 'local');

        if (is_array($existingEntry) && ! empty($existingEntry['path']) && Storage::disk('local')->exists($existingEntry['path'])) {
            Storage::disk('local')->delete($existingEntry['path']);
        }

        $entry = [
            'owner_id' => $userId,
            'path' => $storedPath,
            'name' => $file->getClientOriginalName(),
            'ext' => substr($ext, 0, 10),
            'size' => $size,
            'size_kb' => UploadedDocumentValidator::formatSizeLabel($size),
            'view_url' => route('banners.draft-documents.show', ['docKey' => $canonicalKey]),
        ];

        $request->session()->put("banner_draft_docs.{$canonicalKey}", $entry);

        return response()->json([
            'ok' => true,
            'key' => $canonicalKey,
            'doc' => $entry,
        ]);
    }

    public function viewDraftDocument(Request $request, string $docKey): Response
    {
        $userId = (int) auth()->id();
        if ($request->filled('owner_id') && (int) $request->input('owner_id') !== $userId) {
            abort(403, 'Only the owner can access this draft file.');
        }

        $canonicalKey = StoreBannerRequest::DOC_KEY_MAP[$docKey] ?? $docKey;
        $entry = $request->session()->get("banner_draft_docs.{$canonicalKey}");

        if (! is_array($entry)) {
            abort(404, 'Draft document not found.');
        }

        if (isset($entry['owner_id']) && (int) $entry['owner_id'] !== $userId) {
            abort(403, 'Only the owner can access this draft file.');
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

    public function removeDraftDocument(Request $request, string $docKey): JsonResponse
    {
        $userId = (int) auth()->id();

        if ($request->filled('owner_id') && (int) $request->input('owner_id') !== $userId) {
            abort(403, 'Only the owner can change a file.');
        }

        $submittedBannerId = (int) $request->input('banner_id', $request->input('request_id', 0));
        if ($submittedBannerId > 0) {
            $existingBanner = BannerRequest::find($submittedBannerId);
            if ($existingBanner) {
                if ((int) $existingBanner->user_id !== $userId) {
                    abort(403, 'Only the owner can change a file.');
                }

                return response()->json([
                    'ok' => false,
                    'message' => 'Documents can only be changed while the request is still a draft.',
                ], 422);
            }
        }

        $canonicalKey = StoreBannerRequest::DOC_KEY_MAP[$docKey] ?? $docKey;
        if (! in_array($canonicalKey, ['artwork', 'approval_letter'], true)) {
            return response()->json(['ok' => false, 'message' => 'Invalid document key.'], 422);
        }

        $entry = $request->session()->get("banner_draft_docs.{$canonicalKey}");
        if (is_array($entry) && isset($entry['owner_id']) && (int) $entry['owner_id'] !== $userId) {
            abort(403, 'Only the owner can change a file.');
        }

        if (is_array($entry)) {
            if (! empty($entry['path']) && Storage::disk('local')->exists($entry['path'])) {
                Storage::disk('local')->delete($entry['path']);
            }
            if (! empty($entry['document_id'])) {
                Document::where('id', (int) $entry['document_id'])->delete();
            }
        }

        $request->session()->forget("banner_draft_docs.{$canonicalKey}");

        return response()->json([
            'ok' => true,
            'key' => $canonicalKey,
            'status' => 'missing',
        ]);
    }

    public function replaceSubmittedDocument(Request $request, BannerRequest $banner, Document $document): Response
    {
        $user = auth()->user();
        if ((int) $banner->user_id !== (int) $user->id) {
            abort(403, 'Only the owner can change a file.');
        }

        if ((int) $document->request_id !== (int) $banner->request_id) {
            abort(404);
        }

        $msg = 'Documents can only be changed while the request is still a draft.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $msg], 422);
        }

        return redirect()->route('banners.show', $banner)->with('error', $msg);
    }

    public function removeSubmittedDocument(Request $request, BannerRequest $banner, Document $document): Response
    {
        $user = auth()->user();
        if ((int) $banner->user_id !== (int) $user->id) {
            abort(403, 'Only the owner can change a file.');
        }

        if ((int) $document->request_id !== (int) $banner->request_id) {
            abort(404);
        }

        $msg = 'Documents can only be changed while the request is still a draft.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $msg], 422);
        }

        return redirect()->route('banners.show', $banner)->with('error', $msg);
    }

    protected function resolveTypeAndLocation(StoreBannerRequest $request): array
    {
        $typeId = $request->input('banner_type_id');
        $locId = $request->input('banner_location_id');
        $bannerTypeStr = (string) $request->input('banner_type', $request->input('banner_size', ''));
        $locationStr = (string) $request->input('placement_location', '');

        if (! $typeId && $bannerTypeStr !== '') {
            if (is_numeric($bannerTypeStr)) {
                $typeId = BannerType::find((int) $bannerTypeStr)?->id;
            } else {
                $typeId = BannerType::where('name', $bannerTypeStr)
                    ->orWhere('code', strtoupper(str_replace([' ', '-'], '_', $bannerTypeStr)))
                    ->value('id');
            }
        }

        if (! $locId && $locationStr !== '') {
            if (is_numeric($locationStr)) {
                $locId = BannerLocation::find((int) $locationStr)?->id;
            } else {
                $locId = BannerLocation::where('name', $locationStr)
                    ->orWhere('code', strtoupper(str_replace([' ', '-'], '_', $locationStr)))
                    ->orWhere('name', 'like', "%{$locationStr}%")
                    ->value('id');
            }
        }

        if ($typeId && $locId) {
            $validPair = BannerTypeLocation::where('banner_type_id', $typeId)
                ->where('banner_location_id', $locId)
                ->first();
            if ($validPair) {
                return [(int) $typeId, (int) $locId];
            }
        }

        if ($locId) {
            $pairByLoc = BannerTypeLocation::where('banner_location_id', $locId)->first();
            if ($pairByLoc) {
                return [(int) $pairByLoc->banner_type_id, (int) $pairByLoc->banner_location_id];
            }
        }

        if ($typeId) {
            $pairByType = BannerTypeLocation::where('banner_type_id', $typeId)->first();
            if ($pairByType) {
                return [(int) $pairByType->banner_type_id, (int) $pairByType->banner_location_id];
            }
        }

        $fallbackPair = BannerTypeLocation::first();

        return [(int) ($fallbackPair->banner_type_id ?? 1), (int) ($fallbackPair->banner_location_id ?? 1)];
    }

    public function store(
        StoreBannerRequest $request,
        PenaltyService $penaltyService,
        NotificationService $emailService,
        ReferenceNumberService $referenceNumberService
    ): RedirectResponse {
        $user = $request->user();

        try {
            $banner = DB::transaction(function () use ($request, $user, $referenceNumberService) {
                $nowWib = Carbon::now('Asia/Jakarta');
                [$bannerTypeId, $bannerLocationId] = $this->resolveTypeAndLocation($request);

                $reqPayload = [
                    'request_type' => RequestModel::BANNER_REQUEST,
                    'requester_id' => $user->id,
                    'status' => RequestModel::PENDING,
                    'submitted_at' => $nowWib,
                ];

                $referenceNo = $referenceNumberService->generate('requests');
                try {
                    $reqModel = RequestModel::create(array_merge($reqPayload, [
                        'reference_no' => $referenceNo,
                    ]));
                } catch (QueryException $e) {
                    $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
                    if ($sqlState !== '23000') {
                        throw $e;
                    }
                    $retryReferenceNo = $referenceNumberService->generate('requests');
                    $reqModel = RequestModel::create(array_merge($reqPayload, [
                        'reference_no' => $retryReferenceNo,
                    ]));
                }

                $banner = BannerRequest::create([
                    'request_id' => $reqModel->id,
                    'title' => $request->input('title'),
                    'banner_type_id' => $bannerTypeId,
                    'banner_location_id' => $bannerLocationId,
                    'banner_size' => $request->input('banner_size'),
                    'start_date' => $request->input('start_date'),
                    'end_date' => $request->input('end_date'),
                ]);

                StatusHistory::create([
                    'request_id' => $reqModel->id,
                    'from_status' => null,
                    'to_status' => RequestModel::PENDING,
                    'changed_by' => $user->id,
                    'changed_at' => $nowWib,
                    'reason' => 'Initial banner placement submission',
                ]);

                $year = $nowWib->format('Y');
                $month = $nowWib->format('m');
                $storageDir = "documents/{$year}/{$month}";
                $draftDocs = $request->hasSession() ? $request->session()->get('banner_draft_docs', []) : [];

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
                    $srcPath = (string) ($draftItem['path'] ?? '');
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

                if ($request->hasFile('artwork_doc')) {
                    $saveDocument($request->file('artwork_doc'), Document::BANNER_ARTWORK);
                } elseif (! empty($draftDocs['artwork']) && is_array($draftDocs['artwork'])) {
                    $saveFromDraft($draftDocs['artwork'], Document::BANNER_ARTWORK);
                }

                if ($request->hasFile('approval_letter_doc')) {
                    $saveDocument($request->file('approval_letter_doc'), Document::BANNER_APPROVAL_LETTER);
                } elseif (! empty($draftDocs['approval_letter']) && is_array($draftDocs['approval_letter'])) {
                    $saveFromDraft($draftDocs['approval_letter'], Document::BANNER_APPROVAL_LETTER);
                }

                return $banner->load(['request.requester', 'bannerType', 'bannerLocation']);
            });
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();
            if ($sqlState === '23000') {
                return back()
                    ->withErrors(['general' => 'Banner request could not be saved, please try again.'])
                    ->withInput();
            }
            throw $e;
        }

        if ($request->hasSession()) {
            $completedDrafts = $request->session()->get('banner_draft_docs', []);
            if (is_array($completedDrafts)) {
                foreach ($completedDrafts as $dEntry) {
                    if (is_array($dEntry) && ! empty($dEntry['path']) && Storage::disk('local')->exists($dEntry['path'])) {
                        Storage::disk('local')->delete($dEntry['path']);
                    }
                }
            }
            $request->session()->forget('banner_draft_docs');
        }

        $emailService->sendBannerReceivedNotification($banner);

        return redirect()->route('banners.show', $banner)
            ->with('success', "Banner placement request submitted successfully! Reference Number: {$banner->reference_no}.");
    }

    public function show(BannerRequest $banner): View
    {
        $user = auth()->user();

        if ((int) $banner->user_id !== (int) $user->id && ! in_array($user->role, [User::GA_STAFF, User::ITD_ADMIN], true)) {
            abort(403, 'Unauthorized access to this banner request.');
        }

        $banner->load([
            'request.requester.facultyUnit',
            'bannerType',
            'bannerLocation',
            'documents',
            'statusHistories.changedByUser',
        ]);

        return view('banners.show', compact('banner'));
    }

    public function downloadDocument(BannerRequest $banner, Document $document): Response
    {
        return app(DocumentDownloadController::class)->downloadForBanner($banner, $document);
    }
}
