<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('medical_staff_patient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_staff_id')->constrained('medical_staff')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['medical_staff_id', 'patient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_staff_patient');
    }
};
