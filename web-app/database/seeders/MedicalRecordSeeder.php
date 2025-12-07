<?php

namespace Database\Seeders;

use App\Models\MedicalRecord;
use App\Models\MedicalStaff;
use App\Models\Patient;
use Illuminate\Database\Seeder;

class MedicalRecordSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/algerian_people.json');
        $data = json_decode(file_get_contents($path), true);

        foreach ($data['medical_records'] as $recordData) {
            $patient = Patient::where('email', $recordData['patient_email'])->first();
            if (! $patient) {
                continue;
            }

            $staff = null;
            if (! empty($recordData['medical_staff_email'])) {
                $staff = MedicalStaff::where('email', $recordData['medical_staff_email'])->first();
            }

            MedicalRecord::create([
                'patient_id' => $patient->id,
                'medical_staff_id' => $staff?->id,
                'visit_date' => $recordData['visit_date'],
                'usmer' => $recordData['usmer'] ?? 2,
                'medical_unit' => $recordData['medical_unit'] ?? 1,
                'sex' => $recordData['sex'] ?? ($patient->gender === 'female' ? 1 : 2),
                'patient_type' => $recordData['patient_type'] ?? 1,
                'date_died' => $recordData['date_died'] ?? null,
                'intubed' => $recordData['intubed'] ?? 97,
                'pneumonia' => $recordData['pneumonia'] ?? 2,
                'age' => $recordData['age'] ?? ($patient->date_of_birth ? $patient->date_of_birth->age : 0),
                'pregnant' => $recordData['pregnant'] ?? 97,
                'diabetes' => $recordData['diabetes'] ?? 2,
                'copd' => $recordData['copd'] ?? 2,
                'asthma' => $recordData['asthma'] ?? 2,
                'inmsupr' => $recordData['inmsupr'] ?? 2,
                'hipertension' => $recordData['hipertension'] ?? 2,
                'other_disease' => $recordData['other_disease'] ?? 2,
                'cardiovascular' => $recordData['cardiovascular'] ?? 2,
                'obesity' => $recordData['obesity'] ?? 2,
                'renal_chronic' => $recordData['renal_chronic'] ?? 2,
                'tobacco' => $recordData['tobacco'] ?? 2,
                'classification_final' => $recordData['classification_final'] ?? 7,
                'icu' => $recordData['icu'] ?? 97,
                'clinical_notes' => $recordData['clinical_notes'] ?? null,
            ]);
        }
    }
}