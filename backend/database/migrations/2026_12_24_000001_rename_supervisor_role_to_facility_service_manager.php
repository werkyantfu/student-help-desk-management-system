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
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role');
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_staff_department');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(40)');
        }

        DB::table('users')
            ->where('role', 'supervisor')
            ->update(['role' => Role::FacilityServiceManager->value]);

        if ($driver === 'pgsql') {
            $roles = implode("', '", Role::values());
            $staffRoles = implode("', '", [Role::Technician->value, Role::FacilityServiceManager->value]);
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('{$roles}'))");
            DB::statement(
                'ALTER TABLE users ADD CONSTRAINT chk_users_staff_department '
                ."CHECK (role NOT IN ('{$staffRoles}') OR department_id IS NOT NULL)"
            );
        }

        if (Schema::hasColumn('departments', 'supervisor_id')) {
            if ($driver === 'pgsql') {
                DB::statement('ALTER INDEX IF EXISTS idx_departments_supervisor RENAME TO idx_departments_fsm');
            }

            Schema::table('departments', function (Blueprint $table): void {
                $table->renameColumn('supervisor_id', 'facility_service_manager_id');
            });
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_role');
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_staff_department');
        }

        DB::table('users')
            ->where('role', Role::FacilityServiceManager->value)
            ->update(['role' => 'supervisor']);

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(20)');
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role CHECK (role IN ('student', 'technician', 'supervisor', 'admin'))");
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_staff_department CHECK (role NOT IN ('technician', 'supervisor') OR department_id IS NOT NULL)");
        }

        if (Schema::hasColumn('departments', 'facility_service_manager_id')) {
            Schema::table('departments', function (Blueprint $table): void {
                $table->renameColumn('facility_service_manager_id', 'supervisor_id');
            });

            if ($driver === 'pgsql') {
                DB::statement('ALTER INDEX IF EXISTS idx_departments_fsm RENAME TO idx_departments_supervisor');
            }
        }
    }
};
