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
use App\Models\Request as RequestModel;
use App\Models\StatusHistory;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PenaltyService;
use App\Services\ReferenceNumberService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function create(): View
    {
        $bannerTypes = BannerType::with(['bannerLocations' => fn ($q) => $q->orderBy('banner_locations.id')])
            ->orderBy('id')
            ->get();

        return view('banners.create', compact('bannerTypes'));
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

                $saveDocument = function ($file, string $documentType) use ($reqModel, $storageDir, $nowWib) {
                    $storedPath = $file->store($storageDir, 'local');
                    $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($storedPath, PATHINFO_EXTENSION) ?: 'pdf');

                    Document::create([
                        'request_id' => $reqModel->id,
                        'document_type' => $documentType,
                        'file_name' => $storedPath,
                        'file_format' => substr($ext, 0, 10),
                        'file_size' => $file->getSize() ?: 0,
                        'uploaded_at' => $nowWib,
                    ]);
                };

                if ($request->hasFile('artwork_doc')) {
                    $saveDocument($request->file('artwork_doc'), Document::BANNER_ARTWORK);
                }

                if ($request->hasFile('approval_letter_doc')) {
                    $saveDocument($request->file('approval_letter_doc'), Document::BANNER_APPROVAL_LETTER);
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

