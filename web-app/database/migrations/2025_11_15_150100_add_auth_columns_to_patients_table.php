<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'password')) {
                // Adjust the "after" column name if needed.
                $table->string('password')->after('phone');
            }
            if (!Schema::hasColumn('patients', 'remember_token')) {
                $table->rememberToken();
            }
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'remember_token')) {
                $table->dropColumn('remember_token');
            }
            if (Schema::hasColumn('patients', 'password')) {
                $table->dropColumn('password');
            }
        });
    }
};
