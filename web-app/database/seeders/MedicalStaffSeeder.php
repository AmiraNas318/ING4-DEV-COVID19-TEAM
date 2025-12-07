<?php

namespace Database\Seeders;

use App\Models\MedicalStaff;
use Illuminate\Database\Seeder;

class MedicalStaffSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/algerian_people.json');
        $data = json_decode(file_get_contents($path), true);

        foreach ($data['medical_staff'] as $staffData) {
            MedicalStaff::updateOrCreate(
                ['email' => $staffData['email']],
                [
                    'name'     => $staffData['name'],
                    'position' => $staffData['position'],
                    'phone'    => $staffData['phone'],
                    'password' => $staffData['password'], // hashed by mutator
                ]
            );
        }
    }
}