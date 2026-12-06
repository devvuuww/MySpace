<?php

namespace App\Http\Controllers;

use App\Models\BannerRequest;
use App\Models\Document;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DocumentDownloadController extends Controller
{
    public function download(Document $document): Response
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $ownerId = $document->request?->requester_id;
        $isStaffOrAdmin = in_array($user->role, [User::GA_STAFF, User::ITD_ADMIN], true);

        if ((int) $user->id !== (int) $ownerId && ! $isStaffOrAdmin) {
            abort(403, 'Unauthorized access to document.');
        }

        $fileName = (string) $document->file_name;
        $headers = ['Content-Type' => $document->mime_type];

        if (Storage::disk('local')->exists($fileName)) {
            return Storage::disk('local')->download($fileName, basename($fileName), $headers);
        }

        $demoPath = base_path('database/myspace_db/storage/' . ltrim($fileName, '/'));
        if (file_exists($demoPath)) {
            return response()->download($demoPath, basename($fileName), $headers);
        }

        abort(404, 'File not found on private storage.');
    }

    public function downloadForBooking(RoomBooking $booking, Document $document): Response
    {
        if ((int) $document->request_id !== (int) $booking->request_id) {
            abort(404);
        }

        return $this->download($document);
    }

    public function downloadForBanner(BannerRequest $banner, Document $document): Response
    {
        if ((int) $document->request_id !== (int) $banner->request_id) {
            abort(404);
        }

        return $this->download($document);
    }
}
