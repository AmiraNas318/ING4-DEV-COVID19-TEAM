<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ml_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained()->onDelete('cascade');
            $table->foreignId('medical_staff_id')->constrained()->onDelete('cascade');
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->string('decision_source'); // ML_AUTOMATIC, ML_ACCEPTED, HUMAN_OVERRIDE, RULE_TRIGGERED
            $table->integer('ml_prediction')->nullable();
            $table->decimal('ml_confidence', 5, 4)->nullable();
            $table->integer('final_decision');
            $table->string('model_version')->nullable();
            $table->text('doctor_comment')->nullable();
            $table->json('ml_request')->nullable();
            $table->json('ml_response')->nullable();
            $table->string('triggered_by_rule')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_audit_logs');
    }
};
