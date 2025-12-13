<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ml_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medical_staff_id')->constrained('medical_staff')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('decision_source')->nullable();
            $table->string('ml_prediction')->nullable();
            $table->decimal('ml_confidence', 5, 4)->nullable();
            $table->string('final_decision')->nullable();
            $table->string('model_version')->nullable();
            $table->text('doctor_comment')->nullable();
            $table->json('ml_request')->nullable();
            $table->json('ml_response')->nullable();
            $table->boolean('triggered_by_rule')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_audit_logs');
    }
};
