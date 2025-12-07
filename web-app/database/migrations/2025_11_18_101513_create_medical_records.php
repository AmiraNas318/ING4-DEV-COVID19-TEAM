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
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('medical_staff_id')->nullable();

            $table->dateTime('visit_date')->nullable();
            $table->json('symptoms')->nullable();
            $table->json('vital_signs')->nullable(); // temp, bp, spo2, hr

            $table->longText('physical_exam_notes')->nullable();

            $table->enum('covid_classification', ['suspected', 'probable', 'confirmed', 'recovered'])
                  ->nullable();

            $table->longText('treatment_plan')->nullable();
            $table->enum('hospitalization_status', ['home_isolation', 'ward', 'icu'])
                  ->nullable();

            $table->date('next_follow_up')->nullable();
            $table->text('notes')->nullable();

            // Foreign keys
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('medical_staff_id')->references('id')->on('medical_staff')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
