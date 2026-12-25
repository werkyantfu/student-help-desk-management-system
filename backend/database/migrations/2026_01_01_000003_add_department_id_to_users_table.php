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
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('department_id')
                ->nullable()
                ->after('role')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->index(['department_id', 'role', 'is_active'], 'idx_users_department_role_active');
        });

        if (DB::getDriverName() === 'pgsql') {
            $staffRoles = implode("', '", [Role::Technician->value, Role::FacilityServiceManager->value]);
            DB::statement(
                'ALTER TABLE users ADD CONSTRAINT chk_users_staff_department '
                ."CHECK (role NOT IN ('{$staffRoles}') OR department_id IS NOT NULL)"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_staff_department');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('idx_users_department_role_active');
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
