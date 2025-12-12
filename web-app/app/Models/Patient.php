<?php

namespace App\Models;

// FIX 1: Import Filament Contracts
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

// FIX 2: Implement the interface
class Patient extends Authenticatable implements FilamentUser
{
    use HasFactory;

    protected $fillable = ['name','email','phone','date_of_birth','password','gender'];
    protected $hidden = ['password','remember_token'];
    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function setPasswordAttribute($value)
    {
        if ($value) {
            $this->attributes['password'] = bcrypt($value);
        }
    }

    public function medicalRecords()
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function diagnosticResults()
    {
        return $this->hasMany(DiagnosticResult::class);
    }

    public function medicalStaff()
    {
        return $this->belongsToMany(MedicalStaff::class)->withTimestamps();
    }

    // FIX 3: The "Unlock Door" Method for Patients
    public function canAccessPanel(Panel $panel): bool
    {
        return true; 
    }
}