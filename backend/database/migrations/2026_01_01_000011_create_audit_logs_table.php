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
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 80);
            $table->string('entity_id', 64);
            $table->foreignId('ticket_id')
                ->nullable()
                ->constrained('tickets')
                ->restrictOnDelete();
            // Nullable for automated system actions (SLA escalation, auto-close).
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('action', 80);
            $table->jsonb('old_value')->nullable();
            $table->jsonb('new_value')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            // Recommended SRS indexes
            $table->index(['entity_type', 'entity_id', 'created_at'], 'idx_audit_logs_entity_created');
            $table->index(['ticket_id', 'created_at'], 'idx_audit_logs_ticket_created');

            // Operational audit query indexes
            $table->index(['actor_id', 'created_at'], 'idx_audit_logs_actor_created');
            $table->index(['action', 'created_at'], 'idx_audit_logs_action_created');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE OR REPLACE FUNCTION prevent_audit_log_mutation()
                RETURNS TRIGGER AS $$
                BEGIN
                    RAISE EXCEPTION 'audit_logs is append-only: % is not permitted', TG_OP;
                END;
                $$ LANGUAGE plpgsql;
            SQL);

            DB::statement(<<<'SQL'
                CREATE TRIGGER trg_audit_logs_immutable
                BEFORE UPDATE OR DELETE ON audit_logs
                FOR EACH ROW
                EXECUTE FUNCTION prevent_audit_log_mutation();
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS trg_audit_logs_immutable ON audit_logs');
            DB::statement('DROP FUNCTION IF EXISTS prevent_audit_log_mutation()');
        }

        Schema::dropIfExists('audit_logs');
    }
};
