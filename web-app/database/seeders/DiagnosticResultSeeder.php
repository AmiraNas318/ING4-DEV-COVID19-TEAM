<?php

namespace Database\Seeders;

use App\Models\DiagnosticResult;
use App\Models\MedicalRecord;
use App\Models\MedicalStaff;
use App\Models\Patient;
use Illuminate\Database\Seeder;

class DiagnosticResultSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/algerian_people.json');
        $data = json_decode(file_get_contents($path), true);

        foreach ($data['diagnostic_results'] as $item) {
            $patient = Patient::where('email', $item['patient_email'])->first();
            if (! $patient) {
                continue;
            }

            $record = null;
            if (! empty($item['medical_record_index'])) {
                // Look up medical record by patient + visit_date from JSON
                $recordConfig = $data['medical_records'][$item['medical_record_index']];
                $record = MedicalRecord::where('patient_id', $patient->id)
                    ->where('visit_date', $recordConfig['visit_date'])
                    ->first();
            }

            $reporter = null;
            if (! empty($item['reported_by_email'])) {
                $reporter = MedicalStaff::where('email', $item['reported_by_email'])->first();
            }

            DiagnosticResult::create([
                'patient_id'       => $patient->id,
                'medical_record_id'=> $record?->id,
                'reported_by'      => $reporter?->id,
                'created_by'       => $reporter?->id,
                'test_type'        => $item['test_type'],
                'test_date'        => $item['test_date'],
                'result'           => $item['result'],
                'sample_type'      => $item['sample_type'],
                'lab_name'         => $item['lab_name'],
                'ct_value'         => $item['ct_value'],
                'diagnostic_notes' => $item['diagnostic_notes'],
                'verified_at'      => $item['verified_at'],
            ]);
        }
    }
}