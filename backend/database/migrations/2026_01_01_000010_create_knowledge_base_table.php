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
        Schema::create('knowledge_base', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();
            $table->foreignId('author_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->boolean('is_published')->default(false);
            $table->timestampsTz();

            $table->index(['department_id', 'is_published'], 'idx_knowledge_base_department_published');
            $table->index('author_id', 'idx_knowledge_base_author');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE INDEX idx_knowledge_base_search_fts ON knowledge_base "
                ."USING GIN (to_tsvector('english', coalesce(title, '') || ' ' || coalesce(body, '')))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_base');
    }
};
