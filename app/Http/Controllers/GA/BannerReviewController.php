<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\BannerRequest;
use App\Models\Request as RequestModel;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\StatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BannerReviewController extends Controller
{
    public function show(BannerRequest $banner): View
    {
        $banner->load([
            'request.requester.facultyUnit',
            'bannerType',
            'bannerLocation',
            'documents',
            'statusHistories.changedByUser',
        ]);

        return view('ga.banners.review', compact('banner'));
    }

    public function updateStatus(
        Request $request,
        BannerRequest $banner,
        StatusService $statusService,
        NotificationService $notificationService
    ): RedirectResponse {
        $user = auth()->user();

        if ($user->role !== User::GA_STAFF) {
            abort(403, 'Unauthorized. Only General Affairs staff are authorized to decide banner requests.');
        }

        if ($request->has('status') && is_string($request->input('status'))) {
            $request->merge(['status' => strtoupper($request->input('status'))]);
        }

        $isRejecting = $request->input('status') === RequestModel::REJECTED;

        $request->validate([
            'status' => ['required', Rule::in([RequestModel::APPROVED, RequestModel::REJECTED, RequestModel::PENDING])],
            'rejection_reason' => array_merge(
                ['required_if:status,' . RequestModel::REJECTED, 'nullable', 'string'],
                $isRejecting ? ['min:10'] : []
            ),
        ], [
            'rejection_reason.required_if' => __('errors_myspace.ga.rejection_reason_min'),
            'rejection_reason.min' => __('errors_myspace.ga.rejection_reason_min'),
        ]);

        $newStatus = $request->input('status');

        if ($newStatus === RequestModel::REJECTED) {
            $reason = trim((string) $request->input('rejection_reason', ''));
            if ($reason === '') {
                return back()->withInput()->with('error', 'A rejection reason is required to reject a banner request.');
            }

            $statusService->rejectBanner($banner, $reason, $user);

            $banner->load('request.requester');
            $notificationService->sendBannerRejectedNotification($banner, $reason);

            return redirect()->route('ga.banners.review', $banner)
                ->with('success', "Banner request {$banner->reference_no} has been rejected.");
        }

        if ($newStatus === RequestModel::APPROVED) {
            $statusService->approveBanner($banner, $user);

            $banner->load('request.requester');
            $notificationService->sendBannerApprovedNotification($banner);

            return redirect()->route('ga.banners.review', $banner)
                ->with('success', "Banner request {$banner->reference_no} has been approved.");
        }

        return redirect()->route('ga.banners.review', $banner)
            ->with('info', "Banner request {$banner->reference_no} kept pending.");
    }
}
