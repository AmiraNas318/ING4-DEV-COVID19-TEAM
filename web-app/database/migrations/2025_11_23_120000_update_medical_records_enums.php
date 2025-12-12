<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // FIX: The correct method is 'connection()', not 'getConnection()'.
        // This check prevents the MySQL-only command from crashing your SQLite cloud database.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // These commands only run if you are using MySQL (like on your local Sail setup)
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN covid_classification ENUM('mild', 'moderate', 'severe', 'critical') NULL");
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN hospitalization_status ENUM('home_quarantine', 'admitted', 'discharged', 'deceased') NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE medical_records MODIFY COLUMN covid_classification ENUM('suspected', 'probable', 'confirmed', 'recovered') NULL");
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN hospitalization_status ENUM('home_isolation', 'ward', 'icu') NULL");
    }
};