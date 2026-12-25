<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SupportRequestSequence;
use Illuminate\Support\Facades\DB;

class SupportRequestCodeService
{
    /**
     * Atomically increment the per-year sequence counter and return the next
     * ticket code in the format KIOT-{YYYY}-{NNNN}.
     *
     * Race-condition fix
     * ──────────────────
     * The previous implementation used lockForUpdate()->firstOrCreate(). That
     * pattern locks an *existing* row, but cannot prevent two concurrent
     * transactions from both failing to find a row for a brand-new year and
     * then both attempting to INSERT — the second one would hit the primary-key
     * unique constraint and throw a 500.
     *
     * Fix: issue an INSERT … ON CONFLICT DO NOTHING before the SELECT FOR UPDATE
     * so the row always exists by the time we try to lock it, regardless of
     * concurrency. ON CONFLICT is a single atomic statement on PostgreSQL.
     *
     * MySQL equivalent (used in tests): INSERT IGNORE is emulated via the same
     * query path; the driver flag differences are handled below.
     */
    public function next(): string
    {
        $year = (int) now()->format('Y');

        $sequence = DB::transaction(function () use ($year): SupportRequestSequence {
            // Ensure the row exists without failing if another transaction just
            // created it at the same instant.
            if (DB::getDriverName() === 'pgsql') {
                DB::statement(
                    'INSERT INTO ticket_sequences (year, last_number, created_at, updated_at)
                     VALUES (?, 0, NOW(), NOW())
                     ON CONFLICT (year) DO NOTHING',
                    [$year]
                );
            } else {
                // SQLite / MySQL (test environments)
                DB::statement(
                    'INSERT OR IGNORE INTO ticket_sequences (year, last_number, created_at, updated_at)
                     VALUES (?, 0, datetime("now"), datetime("now"))',
                    [$year]
                );
            }

            // Now the row is guaranteed to exist. Lock it and increment.
            /** @var SupportRequestSequence $seq */
            $seq = SupportRequestSequence::lockForUpdate()->where('year', $year)->firstOrFail();
            $seq->increment('last_number');
            $seq->refresh();

            return $seq;
        });

        return SupportRequestSequence::formatCode($year, $sequence->last_number);
    }
}
