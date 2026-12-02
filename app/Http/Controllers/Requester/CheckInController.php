<?php

namespace App\Http\Controllers\Requester;

use App\Http\Controllers\Controller;
use App\Services\CheckInService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function scan(Request $request, CheckInService $checkInService): View
    {
        $token = $request->query('token');

        if ($token) {
            $result = $checkInService->processTokenScan((string) $token, auth()->user());
            return view('check-in.result', $result);
        }

        return view('check-in.scan');
    }

    public function store(Request $request, CheckInService $checkInService): View
    {
        $token = $request->input('token', $request->input('qr_token'));

        $request->merge(['token' => $token]);
        $request->validate([
            'token' => ['required', 'string'],
        ], [
            'token.required' => 'Please provide or scan a valid classroom QR code token.',
        ]);

        $result = $checkInService->processTokenScan((string) $token, auth()->user());

        return view('check-in.result', $result);
    }
}
