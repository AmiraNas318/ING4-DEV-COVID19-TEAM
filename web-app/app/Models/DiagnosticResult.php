<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiagnosticResult extends Model
{
    use HasFactory;

    protected $table = 'diagnostic_result';

    protected $fillable = [
        'patient_id',
        'medical_record_id',
        'reported_by',
        'created_by',
        'test_type',
        'test_date',
        'result',
        'sample_type',
        'lab_name',
        'ct_value',
        'diagnostic_notes',
        'verified_at',
    ];

    protected $casts = [
        'patient_id' => 'integer',
        'medical_record_id' => 'integer',
        'reported_by' => 'integer',
        'created_by' => 'integer',
        'test_type' => 'string',
        'test_date' => 'datetime',
        'result' => 'string',
        'sample_type' => 'string',
        'lab_name' => 'string',
        'ct_value' => 'decimal:2',
        'diagnostic_notes' => 'string',
        'verified_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function reportedBy()
    {
        return $this->belongsTo(MedicalStaff::class, 'reported_by');
    }

    public function createdBy()
    {
        return $this->belongsTo(MedicalStaff::class, 'created_by');
    }
}
