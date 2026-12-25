<?php

declare(strict_types=1);

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('university_id', 50)->unique();
            $table->string('full_name', 150);
            $table->string('email', 255)->unique();
            $table->string('password');
            $table->string('role', 40)->default(Role::Student->value);
            // department_id is added in 2026_01_01_000003_add_department_id_to_users_table.php
            // to resolve the circular FK between users and departments.
            $table->boolean('is_active')->default(true);
            $table->timestampTz('email_verified_at')->nullable();
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->rememberToken();
            $table->timestampsTz();

            $table->index(['role', 'is_active'], 'idx_users_role_active');
        });

        if (DB::getDriverName() === 'pgsql') {
            $roles = implode("', '", Role::values());
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('{$roles}'))");
            DB::statement('ALTER TABLE users ADD CONSTRAINT chk_users_failed_attempts CHECK (failed_attempts >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
