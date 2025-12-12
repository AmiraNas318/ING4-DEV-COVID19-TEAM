<?php

namespace App\Models;

// FIX 1: Import Filament Contracts
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

// FIX 2: Implement the interface
class MedicalStaff extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = ['name','email','position','phone','password'];
    protected $hidden = ['password','remember_token'];

    public function setPasswordAttribute($value)
    {
        if ($value) {
            $this->attributes['password'] = bcrypt($value);
        }
    }

    public function medicalRecords()
    {
        return $this->hasMany(MedicalRecord::class, 'medical_staff_id');
    }

    public function reportedDiagnosticResults()
    {
        return $this->hasMany(DiagnosticResult::class, 'reported_by');
    }

    public function patients()
    {
        return $this->belongsToMany(Patient::class)->withTimestamps();
    }

    // FIX 3: The "Unlock Door" Method
    public function canAccessPanel(Panel $panel): bool
    {
        // Allow access to the panel
        return true; 
    }
}