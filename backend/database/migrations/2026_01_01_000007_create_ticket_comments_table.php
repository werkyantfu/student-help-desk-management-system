<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')
                ->constrained('tickets')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('message');
            $table->boolean('is_internal')->default(false);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['ticket_id', 'is_internal', 'created_at'], 'idx_ticket_comments_ticket_visibility_created');
            $table->index('user_id', 'idx_ticket_comments_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_comments');
    }
};
