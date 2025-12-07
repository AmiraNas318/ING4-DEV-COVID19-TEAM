<?php

namespace App\Filament\Resources\MedicalRecordResource\Pages;

use App\Filament\Resources\MedicalRecordResource;
use App\Models\MLAuditLog;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateMedicalRecord extends CreateRecord
{
    protected static string $resource = MedicalRecordResource::class;

    protected function afterCreate(): void
    {
        // Save ML audit log if AI was used
        if (!empty($this->data['_ai_prediction'])) {
            MLAuditLog::create([
                'medical_record_id' => $this->record->id,
                'medical_staff_id' => Filament::auth()->id(),
                'patient_id' => $this->record->patient_id,
                'decision_source' => $this->data['_decision_source'] ?? 'ML_ACCEPTED',
                'ml_prediction' => $this->data['_ai_prediction'],
                'ml_confidence' => $this->data['_ai_confidence'],
                'final_decision' => $this->record->classification_final,
                'model_version' => 'v1.0.0',
                'doctor_comment' => $this->data['_override_reason'] ?? null,
                'ml_request' => json_decode($this->data['_ai_request'] ?? '{}', true),
                'ml_response' => json_decode($this->data['_ai_response'] ?? '{}', true),
                'triggered_by_rule' => $this->data['_triggered_by_rule'] ?? null,
            ]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Remove temporary fields before saving
        unset(
            $data['_ai_prediction'],
            $data['_ai_confidence'],
            $data['_ai_request'],
            $data['_ai_response'],
            $data['_ai_accepted'],
            $data['_decision_source'],
            $data['_override_reason'],
            $data['_triggered_by_rule']
        );

        return $data;
    }
}
