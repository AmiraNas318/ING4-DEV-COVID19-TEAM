<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Admin User (if missing)
        if (!User::where('email', 'admin@admin.com')->exists()) {
            User::create([
                'name' => 'Admin',
                'email' => 'admin@admin.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
        }

        // 2. Call your other seeders
        $this->call([
            MedicalStaffSeeder::class,
            PatientSeeder::class,
            MedicalStaffPatientSeeder::class,
            MedicalRecordSeeder::class,
            DiagnosticResultSeeder::class,
        ]);
    }
}
