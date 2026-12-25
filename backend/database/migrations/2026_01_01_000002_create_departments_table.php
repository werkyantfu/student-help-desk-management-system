<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 32)->unique();
            $table->foreignId('facility_service_manager_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index('facility_service_manager_id', 'idx_departments_fsm');
            $table->index('is_active', 'idx_departments_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
