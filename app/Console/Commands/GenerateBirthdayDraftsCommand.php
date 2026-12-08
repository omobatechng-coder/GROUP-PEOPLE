<?php

namespace App\Console\Commands;

use App\Services\BirthdayService;
use Illuminate\Console\Command;

class GenerateBirthdayDraftsCommand extends Command
{
    protected $signature = 'teamhub:generate-birthdays {--days=30 : Days ahead to scan for upcoming birthdays}';

    protected $description = 'Scan upcoming staff birthdays across all companies and create draft greetings awaiting management approval';

    public function handle(BirthdayService $service): int
    {
        $days = (int) $this->option('days');
        $count = $service->generateUpcomingDrafts($days);
        $this->info("Generated {$count} new draft birthday greeting(s) awaiting management approval.");

        return self::SUCCESS;
    }
}
