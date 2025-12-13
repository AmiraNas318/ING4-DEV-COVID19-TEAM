<?php

namespace App\Models;

use App\Services\CovidClassificationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'medical_staff_id',
        'visit_date',
        'usmer',
        'medical_unit',
        'sex',
        'patient_type',
        'date_died',
        'intubed',
        'pneumonia',
        'age',
        'pregnant',
        'diabetes',
        'copd',
        'asthma',
        'inmsupr',
        'hipertension',
        'other_disease',
        'cardiovascular',
        'obesity',
        'renal_chronic',
        'tobacco',
        'contact_other_covid',
        'clasiffcation_final',
        'icu',
        'clinical_notes',
    ];

    protected $casts = [
        'patient_id' => 'integer',
        'medical_staff_id' => 'integer',
        'visit_date' => 'datetime',
        'date_died' => 'date',
        'usmer' => 'integer',
        'medical_unit' => 'integer',
        'sex' => 'integer',
        'patient_type' => 'integer',
        'intubed' => 'integer',
        'pneumonia' => 'integer',
        'age' => 'integer',
        'pregnant' => 'integer',
        'diabetes' => 'integer',
        'copd' => 'integer',
        'asthma' => 'integer',
        'inmsupr' => 'integer',
        'hipertension' => 'integer',
        'other_disease' => 'integer',
        'cardiovascular' => 'integer',
        'obesity' => 'integer',
        'renal_chronic' => 'integer',
        'tobacco' => 'integer',
        'contact_other_covid' => 'integer',
        'clasiffcation_final' => 'integer',
        'icu' => 'integer',
        'clinical_notes' => 'string',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (MedicalRecord $record) {
            if ((int) ($record->sex ?? 0) === 2) {
                $record->pregnant = 97;
            }

            // Do not auto-classify; keep clasiffcation_final nullable by default.
            // $record->autoClassify();
        });
    }

    public function autoClassify(): void
    {
        $service = new CovidClassificationService();
        $this->clasiffcation_final = $service->classifySimple($this->toArray());
    }

    public function getClassificationDetails(): array
    {
        $service = new CovidClassificationService();
        return $service->classify($this->toArray());
    }

    public function isCovidPositive(): bool
    {
        return $this->clasiffcation_final === CovidClassificationService::HAS_COVID;
    }

    public function isAlive(): bool
    {
        return $this->date_died === null || $this->date_died->format('Y-m-d') === '9999-99-99';
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalStaff()
    {
        return $this->belongsTo(MedicalStaff::class, 'medical_staff_id');
    }

    public function diagnosticResults()
    {
        return $this->hasMany(DiagnosticResult::class);
    }

    public function getClassificationFinalAttribute(): ?int
    {
        return $this->attributes['clasiffcation_final'] ?? null;
    }

    public function setClassificationFinalAttribute($value): void
    {
        $this->attributes['clasiffcation_final'] = $value;
    }
}
