<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\SupportRequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 20)->unique();
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('title', 200);
            $table->text('description');
            $table->string('building_room', 120);
            $table->string('priority', 10)->default(Priority::Medium->value);
            $table->string('status', 20)->default(SupportRequestStatus::Open->value);
            $table->timestampTz('due_at');
            $table->timestampTz('paused_at')->nullable();
            $table->boolean('is_overdue')->default(false);
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();

            // Recommended SRS indexes
            $table->index(['student_id', 'status'], 'idx_tickets_student_status');
            $table->index(['department_id', 'due_at'], 'idx_tickets_department_due');

            // Operational queue, FK, and scheduler indexes
            $table->index(['department_id', 'status', 'priority'], 'idx_tickets_department_queue');
            $table->index(['assigned_to', 'status'], 'idx_tickets_assignee_status');
            $table->index('category_id', 'idx_tickets_category');
            $table->index(['status', 'is_overdue', 'due_at'], 'idx_tickets_sla_scan');
            $table->index(['status', 'resolved_at'], 'idx_tickets_auto_close');
        });

        if (DB::getDriverName() === 'pgsql') {
            $priorities = implode("', '", Priority::values());
            $statuses = implode("', '", SupportRequestStatus::values());

            DB::statement(
                'ALTER TABLE tickets ADD CONSTRAINT chk_tickets_priority '
                ."CHECK (priority IN ('{$priorities}'))"
            );
            DB::statement(
                'ALTER TABLE tickets ADD CONSTRAINT chk_tickets_status '
                ."CHECK (status IN ('{$statuses}'))"
            );
            DB::statement(
                'ALTER TABLE tickets ADD CONSTRAINT chk_tickets_code_format '
                ."CHECK (ticket_code ~ '^KIOT-[0-9]{4}-[0-9]{4,}$')"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
