<?php

namespace App\Console\Commands;

use App\Services\Notifications\WeekWarningService;
use Illuminate\Console\Command;

class SendWeekWarningNotifications extends Command
{
    protected $signature = 'notifications:week-warning';

    protected $description = 'Send due week-5 grade warnings to students and active guardians';

    public function handle(WeekWarningService $warnings): int
    {
        $count = $warnings->sendDueWarnings();
        $this->info("Processed {$count} student subject warning(s).");

        return self::SUCCESS;
    }
}
