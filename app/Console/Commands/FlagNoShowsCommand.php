<?php

namespace App\Console\Commands;

use App\Services\VerificationService;
use Illuminate\Console\Command;

class FlagNoShowsCommand extends Command
{
    protected $signature = 'bookings:flag-no-shows';

    protected $description = 'Flag approved classroom bookings that have passed start_time + 30 minutes with no check-in.';

    public function handle(VerificationService $verificationService): int
    {
        $count = $verificationService->flagDueNoShows();

        $this->info("Flagged {$count} no-show classroom booking(s) for GA on-site verification.");
        return Command::SUCCESS;
    }
}
