<?php

declare(strict_types=1);

use App\Enums\Priority;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();
            $table->string('name', 120);
            $table->string('default_priority', 10)->default(Priority::Medium->value);
            $table->unsignedInteger('sla_hours');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['department_id', 'name'], 'uq_categories_department_name');
            $table->index(['department_id', 'is_active'], 'idx_categories_department_active');
        });

        if (DB::getDriverName() === 'pgsql') {
            $priorities = implode("', '", Priority::values());
            DB::statement(
                "ALTER TABLE categories ADD CONSTRAINT chk_categories_default_priority "
                ."CHECK (default_priority IN ('{$priorities}'))"
            );
            DB::statement('ALTER TABLE categories ADD CONSTRAINT chk_categories_sla_hours CHECK (sla_hours > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
