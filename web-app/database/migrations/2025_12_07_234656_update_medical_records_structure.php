<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            // Drop old columns
            $table->dropColumn([
                'symptoms',
                'vital_signs',
                'physical_exam_notes',
                'covid_classification',
                'treatment_plan',
                'hospitalization_status',
                'next_follow_up',
                'notes',
            ]);
        });

        Schema::table('medical_records', function (Blueprint $table) {
            // Add new columns based on the dataset
            $table->tinyInteger('usmer')->default(2); // 1=yes, 2=no
            $table->tinyInteger('medical_unit')->default(1); // 1-13
            $table->tinyInteger('sex')->default(1); // 1=female, 2=male
            $table->tinyInteger('patient_type')->default(1); // 1=returned home, 2=hospitalized
            $table->date('date_died')->nullable(); // date or 9999-99-99 for alive
            $table->tinyInteger('intubed')->default(97); // 1=yes, 2=no, 97=not applicable, 99=unknown
            $table->tinyInteger('pneumonia')->default(2); // 1=yes, 2=no, 99=unknown
            $table->tinyInteger('age')->default(0); // 0-121
            $table->tinyInteger('pregnant')->default(97); // 1=yes, 2=no, 97=not applicable, 98=ignored
            $table->tinyInteger('diabetes')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('copd')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('asthma')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('inmsupr')->default(2); // 1=yes, 2=no, 98=unknown (immunosuppression)
            $table->tinyInteger('hipertension')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('other_disease')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('cardiovascular')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('obesity')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('renal_chronic')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('tobacco')->default(2); // 1=yes, 2=no, 98=unknown
            $table->tinyInteger('classification_final')->default(7); // 1-3=COVID positive, 4-7=other/negative
            $table->tinyInteger('icu')->default(97); // 1=yes, 2=no, 97=not applicable, 99=unknown
            
            // Additional fields for notes
            $table->text('clinical_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            // Drop new columns
            $table->dropColumn([
                'usmer', 'medical_unit', 'sex', 'patient_type', 'date_died',
                'intubed', 'pneumonia', 'age', 'pregnant', 'diabetes',
                'copd', 'asthma', 'inmsupr', 'hipertension', 'other_disease',
                'cardiovascular', 'obesity', 'renal_chronic', 'tobacco',
                'classification_final', 'icu', 'clinical_notes'
            ]);
        });

        Schema::table('medical_records', function (Blueprint $table) {
            // Restore old columns
            $table->json('symptoms')->nullable();
            $table->json('vital_signs')->nullable();
            $table->text('physical_exam_notes')->nullable();
            $table->string('covid_classification')->nullable();
            $table->text('treatment_plan')->nullable();
            $table->string('hospitalization_status')->nullable();
            $table->date('next_follow_up')->nullable();
            $table->text('notes')->nullable();
        });
    }
};
