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
        Schema::create('feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')
                ->unique('uq_feedback_ticket')
                ->constrained('tickets')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('rating');
            $table->text('comment')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('student_id', 'idx_feedback_student');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE feedback ADD CONSTRAINT chk_feedback_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
