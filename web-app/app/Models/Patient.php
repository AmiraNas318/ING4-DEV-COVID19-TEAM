<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Patient extends Authenticatable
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
}
