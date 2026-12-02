<?php

namespace App\Console\Commands;

use App\Services\CheckInService;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendCheckinRemindersCommand extends Command
{
    protected $signature = 'emails:check-in-reminders';

    protected $aliases = ['bookings:send-checkin-reminders'];

    protected $description = 'Send classroom check-in reminder emails for APPROVED classroom bookings starting within 30 minutes.';

    public function handle(CheckInService $checkInService, NotificationService $notificationService): int
    {
        $count = $checkInService->sendDueReminders($notificationService);

        $this->info("Sent {$count} classroom check-in reminder(s).");
        return Command::SUCCESS;
    }
}
