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
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->cascadeOnDelete();
            // Cascade on comment deletion so an internal note's attachment can never become
            // orphaned with comment_id = NULL and leak as a public ticket attachment.
            $table->foreignId('comment_id')
                ->nullable()
                ->constrained('ticket_comments')
                ->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['ticket_id', 'created_at'], 'idx_attachments_ticket_created');
            $table->index('comment_id', 'idx_attachments_comment');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE attachments ADD CONSTRAINT chk_attachments_size_bytes '
                .'CHECK (size_bytes > 0 AND size_bytes <= 5242880)'
            );
            DB::statement(
                "ALTER TABLE attachments ADD CONSTRAINT chk_attachments_mime_type "
                ."CHECK (mime_type IN ('image/jpeg', 'image/png', 'application/pdf'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
