<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\EscalateOverdueTicketsJob;
use Illuminate\Console\Command;

class EscalateOverdueTicketsCommand extends Command
{
    protected $signature = 'helpdesk:escalate-overdue {--department-id= : Limit the pass to one department}';

    protected $description = 'Flag past-due tickets as overdue, audit and notify stakeholders';

    public function handle(): int
    {
        $departmentId = $this->option('department-id');

        dispatch(new EscalateOverdueTicketsJob(
            $departmentId !== null ? (int) $departmentId : null
        ));

        $this->info('SLA escalation job dispatched.');

        return self::SUCCESS;
    }
}
