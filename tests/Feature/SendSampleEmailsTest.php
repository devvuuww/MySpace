<?php

namespace Tests\Feature;

use App\Mail\BannerRequestReceived;
use App\Mail\BookingCancelled;
use App\Mail\CheckInReminder;
use App\Mail\DailyRecap;
use App\Mail\NoShowReleased;
use App\Mail\RequestApproved;
use App\Mail\RequestRejected;
use App\Mail\RoomBookingReceived;
use App\Models\FacultyUnit;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendSampleEmailsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    /**
     * a) The command does not send to ITD_ADMIN or to demo or placeholder emails.
     */
    public function test_a_command_does_not_send_to_itd_admin_or_demo_or_placeholder_emails(): void
    {
        $facultyId = FacultyUnit::orderBy('id')->value('id') ?? 1;

        $demoUser = User::create([
            'name' => 'Demo Excluded User',
            'email' => 'demo.excluded.sample@student.uph.edu',
            'role' => User::REQUESTER,
            'npm_nik' => '01089990001',
            'faculty_unit_id' => $facultyId,
            'phone' => '081200000001',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $placeholderUser = User::create([
            'name' => 'Placeholder Excluded User',
            'email' => 'ganti.email.9990002@gmail.com',
            'role' => User::REQUESTER,
            'npm_nik' => '01089990002',
            'faculty_unit_id' => $facultyId,
            'phone' => '081200000002',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $itdAdminEmails = User::where('role', User::ITD_ADMIN)->pluck('email')->all();

        Artisan::call('myspace:send-samples');

        $allMailableClasses = [
            RoomBookingReceived::class,
            BannerRequestReceived::class,
            RequestApproved::class,
            RequestRejected::class,
            BookingCancelled::class,
            CheckInReminder::class,
            NoShowReleased::class,
            DailyRecap::class,
        ];

        $excludedEmails = array_merge($itdAdminEmails, [$demoUser->email, $placeholderUser->email]);

        foreach ($allMailableClasses as $mailableClass) {
            foreach ($excludedEmails as $excludedEmail) {
                Mail::assertNotSent($mailableClass, fn ($mail) => $mail->hasTo($excludedEmail));
            }
        }
    }

    /**
     * b) Each REQUESTER type is sent to requester accounts only.
     */
    public function test_b_each_requester_type_is_sent_to_requester_accounts_only(): void
    {
        $requesterEmails = User::where('role', User::REQUESTER)
            ->where('is_active', true)
            ->where('email', 'not like', 'demo.%')
            ->where('email', 'not like', 'ganti.email%')
            ->pluck('email')
            ->all();

        $nonRequesterEmails = User::where('role', '!=', User::REQUESTER)
            ->pluck('email')
            ->all();

        $this->assertNotEmpty($requesterEmails);

        Artisan::call('myspace:send-samples');

        $requesterMailableClasses = [
            RoomBookingReceived::class,
            BannerRequestReceived::class,
            RequestApproved::class,
            RequestRejected::class,
            BookingCancelled::class,
            CheckInReminder::class,
            NoShowReleased::class,
        ];

        foreach ($requesterMailableClasses as $mailableClass) {
            foreach ($requesterEmails as $reqEmail) {
                Mail::assertSent($mailableClass, function ($mail) use ($reqEmail) {
                    return $mail->hasTo($reqEmail)
                        && str_starts_with((string) $mail->envelope()->subject, '[SAMPLE] ');
                });
            }

            foreach ($nonRequesterEmails as $nonReqEmail) {
                Mail::assertNotSent($mailableClass, fn ($mail) => $mail->hasTo($nonReqEmail));
            }
        }
    }

    /**
     * c) DailyRecap is sent to GA_STAFF accounts only.
     */
    public function test_c_daily_recap_is_sent_to_ga_staff_accounts_only(): void
    {
        $gaEmails = User::where('role', User::GA_STAFF)
            ->where('is_active', true)
            ->where('email', 'not like', 'demo.%')
            ->where('email', 'not like', 'ganti.email%')
            ->pluck('email')
            ->all();

        $nonGaEmails = User::where('role', '!=', User::GA_STAFF)
            ->pluck('email')
            ->all();

        $this->assertNotEmpty($gaEmails);

        Artisan::call('myspace:send-samples');

        Mail::assertSent(DailyRecap::class, count($gaEmails));

        foreach ($gaEmails as $gaEmail) {
            Mail::assertSent(DailyRecap::class, function (DailyRecap $mail) use ($gaEmail) {
                return $mail->hasTo($gaEmail)
                    && str_starts_with((string) $mail->envelope()->subject, '[SAMPLE] ');
            });
        }

        foreach ($nonGaEmails as $nonGaEmail) {
            Mail::assertNotSent(DailyRecap::class, fn ($mail) => $mail->hasTo($nonGaEmail));
        }
    }

    /**
     * d) No row is added to the notifications table.
     */
    public function test_d_no_row_is_added_to_notifications_table(): void
    {
        $beforeCount = Notification::count();

        Artisan::call('myspace:send-samples');

        $this->assertSame($beforeCount, Notification::count());
    }
}
