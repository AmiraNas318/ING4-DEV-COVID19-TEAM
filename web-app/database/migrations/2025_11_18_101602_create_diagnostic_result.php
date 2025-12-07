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
        Schema::create('diagnostic_result', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('medical_record_id')->nullable();
            $table->unsignedBigInteger('reported_by')->nullable(); // staff id

            $table->enum('test_type', [
                'rt_pcr', 
                'antigen', 
                'antibody', 
                'chest_xray', 
                'ct_scan'
            ]);

            $table->dateTime('test_date')->nullable();
            $table->enum('result', ['positive', 'negative', 'inconclusive', 'pending'])
                  ->nullable();

            $table->enum('sample_type', ['nasal_swab', 'throat_swab', 'saliva', 'blood'])
                  ->nullable();

            $table->string('lab_name')->nullable();
            $table->decimal('ct_value', 5, 2)->nullable(); // PCR-specific

            $table->text('diagnostic_notes')->nullable();

            $table->dateTime('verified_at')->nullable();


            // Foreign keys
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('medical_record_id')->references('id')->on('medical_records')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diagnostic_result');
    }
};
