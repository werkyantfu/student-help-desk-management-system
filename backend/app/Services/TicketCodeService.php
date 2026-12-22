<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TicketSequence;
use Illuminate\Support\Facades\DB;

class TicketCodeService
{
    public function next(): string
    {
        $year = (int) now()->format('Y');

        $sequence = DB::transaction(function () use ($year): TicketSequence {
            /** @var TicketSequence $seq */
            $seq = TicketSequence::lockForUpdate()->firstOrCreate(
                ['year' => $year],
                ['last_number' => 0],
            );

            $seq->increment('last_number');
            $seq->refresh();

            return $seq;
        });

        return TicketSequence::formatCode($year, $sequence->last_number);
    }
}
