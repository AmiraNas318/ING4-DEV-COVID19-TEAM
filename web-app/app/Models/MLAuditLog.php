<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MLAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_record_id',
        'medical_staff_id',
        'patient_id',
        'decision_source',
        'ml_prediction',
        'ml_confidence',
        'final_decision',
        'model_version',
        'doctor_comment',
        'ml_request',
        'ml_response',
        'triggered_by_rule',
    ];

    protected $casts = [
        'ml_request' => 'array',
        'ml_response' => 'array',
        'ml_confidence' => 'decimal:4',
    ];

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function medicalStaff()
    {
        return $this->belongsTo(MedicalStaff::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
