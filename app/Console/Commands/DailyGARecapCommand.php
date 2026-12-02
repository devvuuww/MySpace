<?php

namespace App\Console\Commands;

use App\Services\RecapService;
use Illuminate\Console\Command;

class DailyGARecapCommand extends Command
{
    protected $signature = 'emails:daily-recap';

    protected $aliases = ['bookings:daily-recap'];

    protected $description = 'Send daily morning recap of pending requests to GA staff at 08:00 WIB on working days.';

    public function handle(RecapService $recapService): int
    {
        $result = $recapService->sendDailyRecapIfDue();

        if (! $result['sent']) {
            $this->info("Daily recap skipped: {$result['reason']}");
            return Command::SUCCESS;
        }

        $this->info("Daily recap dispatched to GA staff ({$result['bookings_count']} bookings, {$result['banners_count']} banners).");
        return Command::SUCCESS;
    }
}
