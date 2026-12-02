<?php

namespace App\Console\Commands;

use App\Models\Blacklist;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ExpireBlacklistsCommand extends Command
{
    protected $signature = 'blacklists:expire';

    protected $description = 'Report blacklists whose end_date has passed in Asia/Jakarta timezone';

    public function handle(): int
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $expiredCount = Blacklist::whereDate('end_date', '<', $today)->count();

        $this->info("Expired {$expiredCount} blacklist record(s).");

        return self::SUCCESS;
    }
}
