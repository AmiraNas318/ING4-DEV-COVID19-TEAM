<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // FIX: Use 'DB::connection()' instead of 'DB::getConnection()'
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // MySQL-only commands
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN covid_classification ENUM('mild', 'moderate', 'severe', 'critical') NULL");
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN hospitalization_status ENUM('home_quarantine', 'admitted', 'discharged', 'deceased') NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // FIX: Same check here
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // Revert to original values
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN covid_classification ENUM('suspected', 'probable', 'confirmed', 'recovered') NULL");
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN hospitalization_status ENUM('home_isolation', 'ward', 'icu') NULL");
    }
};