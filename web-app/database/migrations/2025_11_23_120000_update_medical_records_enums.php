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
        // We use raw SQL because changing enums without doctrine/dbal can be tricky in Laravel
        // and we want to ensure the new values are accepted.
        
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN covid_classification ENUM('mild', 'moderate', 'severe', 'critical') NULL");
        
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN hospitalization_status ENUM('home_quarantine', 'admitted', 'discharged', 'deceased') NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original values
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN covid_classification ENUM('suspected', 'probable', 'confirmed', 'recovered') NULL");
        
        DB::statement("ALTER TABLE medical_records MODIFY COLUMN hospitalization_status ENUM('home_isolation', 'ward', 'icu') NULL");
    }
};
