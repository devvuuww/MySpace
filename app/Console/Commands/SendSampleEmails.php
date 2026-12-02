<?php

namespace App\Console\Commands;

use App\Mail\BannerRequestReceived;
use App\Mail\BookingCancelled;
use App\Mail\CheckInReminder;
use App\Mail\DailyRecap;
use App\Mail\NoShowReleased;
use App\Mail\RequestApproved;
use App\Mail\RequestRejected;
use App\Mail\RoomBookingReceived;
use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class SendSampleEmails extends Command
{
    protected $signature = 'myspace:send-samples {--type=all : one type or all}';

    protected $description = 'Send one sample of every MySpace email type to registered Gmail accounts without writing to the database.';

    public function handle(): int
    {
        $typeFilter = strtolower(trim((string) $this->option('type') ?: 'all'));

        $requesters = User::where('role', User::REQUESTER)
            ->where('is_active', true)
            ->where('email', 'not like', 'demo.%')
            ->where('email', 'not like', 'ganti.email%')
            ->orderBy('id')
            ->get();

        $gaUsers = User::where('role', User::GA_STAFF)
            ->where('is_active', true)
            ->where('email', 'not like', 'demo.%')
            ->where('email', 'not like', 'ganti.email%')
            ->orderBy('id')
            ->get();

        $definitions = [
            [
                'key' => 'RoomBookingReceived',
                'group' => 'RoomBookingReceived',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new RoomBookingReceived($this->makeSampleBooking($u)),
            ],
            [
                'key' => 'BannerRequestReceived',
                'group' => 'BannerRequestReceived',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new BannerRequestReceived($this->makeSampleBanner($u)),
            ],
            [
                'key' => 'RequestApproved (room)',
                'group' => 'RequestApproved',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new RequestApproved($this->makeSampleBooking($u, RequestModel::APPROVED)),
            ],
            [
                'key' => 'RequestApproved (banner)',
                'group' => 'RequestApproved',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new RequestApproved($this->makeSampleBanner($u, RequestModel::APPROVED)),
            ],
            [
                'key' => 'RequestRejected',
                'group' => 'RequestRejected',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new RequestRejected(
                    $this->makeSampleBooking($u, RequestModel::REJECTED),
                    'Sample rejection reason for testing'
                ),
            ],
            [
                'key' => 'BookingCancelled (no penalty)',
                'group' => 'BookingCancelled',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new BookingCancelled(
                    $this->makeSampleBooking($u, RequestModel::CANCELLED),
                    null
                ),
            ],
            [
                'key' => 'BookingCancelled (D-Day warning)',
                'group' => 'BookingCancelled',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new BookingCancelled(
                    $this->makeSampleBooking($u, RequestModel::CANCELLED),
                    'Warning: this cancellation is recorded as a violation. Your next violation will result in a blacklist until 31 Dec 2026.'
                ),
            ],
            [
                'key' => 'BookingCancelled (D-Day blacklist)',
                'group' => 'BookingCancelled',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new BookingCancelled(
                    $this->makeSampleBooking($u, RequestModel::CANCELLED),
                    'Blacklisted until 31 Dec 2026. Room booking is blocked until then.'
                ),
            ],
            [
                'key' => 'CheckInReminder',
                'group' => 'CheckInReminder',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new CheckInReminder($this->makeSampleBooking($u, RequestModel::APPROVED)),
            ],
            [
                'key' => 'NoShowReleased',
                'group' => 'NoShowReleased',
                'role' => User::REQUESTER,
                'build' => fn (User $u): Mailable => new NoShowReleased(
                    $this->makeSampleBooking($u, RequestModel::RELEASED),
                    'Blacklisted until 31 Dec 2026. Room booking is blocked until then.'
                ),
            ],
            [
                'key' => 'DailyRecap',
                'group' => 'DailyRecap',
                'role' => User::GA_STAFF,
                'build' => fn (User $u): Mailable => new DailyRecap(
                    '01 Dec 2026',
                    [
                        [
                            'type' => 'Room Booking',
                            'reference' => 'MS-2611-0099',
                            'title' => 'Sample Event',
                            'location' => 'B210A - THEORY CLASSROOM',
                            'event_date' => '01 Dec 2026',
                            'urgency' => 'HIGH',
                        ],
                    ],
                    $u->name,
                    1
                ),
            ],
        ];

        $isFirstSend = true;

        foreach ($definitions as $def) {
            if (! $this->matchesTypeFilter($typeFilter, $def['key'], $def['group'])) {
                continue;
            }

            $recipients = $def['role'] === User::GA_STAFF ? $gaUsers : $requesters;

            foreach ($recipients as $recipientUser) {
                if (! $isFirstSend && ! app()->runningUnitTests()) {
                    sleep(2);
                }
                $isFirstSend = false;

                try {
                    /** @var Mailable $mailable */
                    $mailable = ($def['build'])($recipientUser);
                    $baseSubject = (string) $mailable->envelope()->subject;
                    if (! str_starts_with($baseSubject, '[SAMPLE] ')) {
                        $mailable->subject('[SAMPLE] ' . $baseSubject);
                    }

                    Mail::to($recipientUser->email)->send($mailable);
                    $this->line("{$def['key']} -> {$recipientUser->email}: SENT");
                } catch (\Throwable $e) {
                    $class = get_class($e);
                    $msg = str_replace(["\r", "\n"], ' ', $e->getMessage());
                    $this->line("{$def['key']} -> {$recipientUser->email}: FAILED: {$class} {$msg}");
                }
            }
        }

        return self::SUCCESS;
    }

    protected function matchesTypeFilter(string $filter, string $key, string $group): bool
    {
        if ($filter === '' || $filter === 'all') {
            return true;
        }

        return strtolower($key) === $filter || strtolower($group) === $filter;
    }

    protected function makeSampleBooking(User $user, string $status = RequestModel::PENDING): RoomBooking
    {
        $room = new Room([
            'code' => 'B210A',
            'name' => 'B210A - THEORY CLASSROOM',
            'building' => 'Building B',
            'capacity' => 50,
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
        $room->id = 3;

        $reqModel = new RequestModel([
            'reference_no' => 'MS-2611-0099',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $user->id,
            'status' => $status,
            'submitted_at' => Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'),
        ]);
        $reqModel->id = 99;
        $reqModel->setRelation('requester', $user);

        $booking = new RoomBooking([
            'request_id' => 99,
            'room_id' => 3,
            'event_name' => 'Sample Event',
            'description' => 'Sample event for inbox verification',
            'participant_count' => 30,
            'event_date' => '2026-12-01',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);
        $booking->setRelation('request', $reqModel);
        $booking->setRelation('room', $room);

        return $booking;
    }

    protected function makeSampleBanner(User $user, string $status = RequestModel::PENDING): BannerRequest
    {
        $location = new BannerLocation([
            'code' => 'BUILDING_B',
            'name' => 'Building B',
        ]);
        $location->id = 1;

        $type = new BannerType([
            'code' => 'STANDING_BANNER',
            'name' => 'Standing Banner',
        ]);
        $type->id = 1;

        $reqModel = new RequestModel([
            'reference_no' => 'MS-2611-0099',
            'request_type' => RequestModel::BANNER_REQUEST,
            'requester_id' => $user->id,
            'status' => $status,
            'submitted_at' => Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'),
        ]);
        $reqModel->id = 99;
        $reqModel->setRelation('requester', $user);

        $banner = new BannerRequest([
            'request_id' => 99,
            'title' => 'Sample Event',
            'banner_type_id' => 1,
            'banner_location_id' => 1,
            'banner_size' => '60cm x 160cm',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-07',
        ]);
        $banner->setRelation('request', $reqModel);
        $banner->setRelation('bannerLocation', $location);
        $banner->setRelation('bannerType', $type);

        return $banner;
    }
}
