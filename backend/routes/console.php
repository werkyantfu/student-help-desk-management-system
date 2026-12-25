<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// SLA pass: flag and escalate support requests past their due time.
Schedule::command('helpdesk:escalate-overdue')->hourly();

// Lifecycle pass: close resolved support requests untouched for 72 hours.
Schedule::command('helpdesk:auto-close')->everySixHours();
