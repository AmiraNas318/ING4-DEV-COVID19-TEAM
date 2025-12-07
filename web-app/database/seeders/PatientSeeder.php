<?php

namespace Database\Seeders;

use App\Models\Patient;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/algerian_people.json');
        $data = json_decode(file_get_contents($path), true);

        foreach ($data['patients'] as $patientData) {
            Patient::updateOrCreate(
                ['email' => $patientData['email']],
                [
                    'name'         => $patientData['name'],
                    'phone'        => $patientData['phone'],
                    'date_of_birth'=> $patientData['date_of_birth'],
                    'gender'       => $patientData['gender'],
                    'password'     => $patientData['password'], // mutator hashes
                ]
            );
        }
    }
}