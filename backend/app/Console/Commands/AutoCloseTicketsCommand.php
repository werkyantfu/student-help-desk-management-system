<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\AutoCloseResolvedTicketsJob;
use Illuminate\Console\Command;

class AutoCloseTicketsCommand extends Command
{
    protected $signature = 'helpdesk:auto-close {--department-id= : Limit the pass to one department}';

    protected $description = 'Close resolved tickets that have been untouched for 72 hours';

    public function handle(): int
    {
        $departmentId = $this->option('department-id');

        dispatch(new AutoCloseResolvedTicketsJob(
            $departmentId !== null ? (int) $departmentId : null
        ));

        $this->info('Auto-close job dispatched.');

        return self::SUCCESS;
    }
}
