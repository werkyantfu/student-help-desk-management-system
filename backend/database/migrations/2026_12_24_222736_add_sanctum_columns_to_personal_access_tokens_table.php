<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            if (! Schema::hasColumn('personal_access_tokens', 'name')) {
                $table->string('name');
            }

            if (! Schema::hasColumn('personal_access_tokens', 'abilities')) {
                $table->text('abilities')->nullable();
            }

            if (! Schema::hasColumn('personal_access_tokens', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            if (Schema::hasColumn('personal_access_tokens', 'expires_at')) {
                $table->dropColumn('expires_at');
            }

            if (Schema::hasColumn('personal_access_tokens', 'abilities')) {
                $table->dropColumn('abilities');
            }

            if (Schema::hasColumn('personal_access_tokens', 'name')) {
                $table->dropColumn('name');
            }
        });
    }
};
