<?php

namespace Tests\Feature;

use App\Models\BannerRequest;
use App\Models\Notification;
use App\Models\RoomBooking;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_eleven_email_methods_write_to_notifications(): void
    {
        Mail::fake();

        Notification::query()->delete();

        $user = User::where('role', User::REQUESTER)->firstOrFail();
        $booking = RoomBooking::with(['request.requester', 'room'])->first();
        if (! $booking) {
            $room = \App\Models\Room::firstOrFail();
            $eventType = \App\Models\EventType::firstOrFail();
            $req = \App\Models\Request::create([
                'reference_no' => 'MS-2611-9001',
                'request_type' => \App\Models\Request::ROOM_BOOKING,
                'requester_id' => $user->id,
                'status' => \App\Models\Request::PENDING,
                'submitted_at' => now('Asia/Jakarta'),
            ]);
            $booking = RoomBooking::create([
                'request_id' => $req->id,
                'room_id' => $room->id,
                'event_name' => 'Email Test Seminar',
                'event_type_id' => $eventType->id,
                'description' => 'Email service test',
                'participant_count' => 20,
                'event_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'requester_type' => RoomBooking::STUDENT,
                'room_setup' => 'Default',
            ])->load(['request.requester', 'room']);
        }

        $banner = BannerRequest::with(['request.requester', 'bannerLocation', 'bannerType'])->first();
        if (! $banner) {
            $btl = \App\Models\BannerTypeLocation::firstOrFail();
            $reqB = \App\Models\Request::create([
                'reference_no' => 'MS-2611-9002',
                'request_type' => \App\Models\Request::BANNER_REQUEST,
                'requester_id' => $user->id,
                'status' => \App\Models\Request::PENDING,
                'submitted_at' => now('Asia/Jakarta'),
            ]);
            $banner = BannerRequest::create([
                'request_id' => $reqB->id,
                'title' => 'Email Test Banner',
                'banner_type_id' => $btl->banner_type_id,
                'banner_location_id' => $btl->banner_location_id,
                'banner_size' => '60cm x 160cm',
                'start_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
                'end_date' => now('Asia/Jakarta')->addDays(10)->toDateString(),
            ])->load(['request.requester', 'bannerLocation', 'bannerType']);
        }

        $service = app(EmailService::class);

        $this->assertTrue($service->sendBookingReceivedNotification($booking));
        $this->assertTrue($service->sendBookingApprovedNotification($booking));
        $this->assertTrue($service->sendBookingRejectedNotification($booking, 'Room unavailable for maintenance'));
        $this->assertTrue($service->sendBookingCancelledNotification($booking, 'Cancelled with no penalty'));
        $this->assertTrue($service->sendBookingReleasedNotification($booking, 'Warning issued'));
        $this->assertTrue($service->sendCheckInReminder($booking));
        $this->assertTrue($service->sendBlacklistNotification($user, '31 Dec 2026', $booking->request_id));
        $this->assertTrue($service->sendBannerReceivedNotification($banner));
        $this->assertTrue($service->sendBannerApprovedNotification($banner));
        $this->assertTrue($service->sendBannerRejectedNotification($banner, 'Artwork size incompatible'));
        $this->assertTrue($service->sendGaDailyRecap(['pending_bookings_count' => 3, 'pending_banners_count' => 2]));

        $activeGaCount = max(1, User::where('role', User::GA_STAFF)->where('is_active', true)->count());
        $expectedCount = 10 + $activeGaCount;

        $this->assertSame($expectedCount, Notification::count());
        $this->assertSame($expectedCount, Notification::where('send_status', Notification::SENT)->count());
    }
}
