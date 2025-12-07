<?php

namespace Database\Seeders;

use App\Models\MedicalStaff;
use App\Models\Patient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicalStaffPatientSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/algerian_people.json');
        $data = json_decode(file_get_contents($path), true);

        DB::table('medical_staff_patient')->truncate();

        foreach ($data['patient_staff_links'] as $link) {
            $patient = Patient::where('email', $link['patient_email'])->first();
            $staff   = MedicalStaff::where('email', $link['medical_staff_email'])->first();

            if ($patient && $staff) {
                $patient->medicalStaff()->syncWithoutDetaching([$staff->id]);
            }
        }
    }
}