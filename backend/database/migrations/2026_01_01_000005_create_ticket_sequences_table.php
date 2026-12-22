<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_sequences', function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE ticket_sequences ADD CONSTRAINT chk_ticket_sequences_year CHECK (year BETWEEN 2000 AND 9999)');
            DB::statement('ALTER TABLE ticket_sequences ADD CONSTRAINT chk_ticket_sequences_last_number CHECK (last_number >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_sequences');
    }
};
