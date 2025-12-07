<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MedicalStaff extends Authenticatable
{
    use HasFactory;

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
}
