<?php

namespace App\Filament\Patient\Resources\MedicalRecordResource\Pages;

use App\Filament\Patient\Resources\MedicalRecordResource;
use App\Services\CovidClassificationService;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\MedicalRecord;

class ViewMedicalRecord extends ViewRecord
{
    protected static string $resource = MedicalRecordResource::class;

    protected static string $view = 'filament.patient.resources.medical-record-resource.pages.view-medical-record';

    public function getMaxContentWidth(): ?string
    {
        return 'full';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_pdf')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (MedicalRecord $record) {
                    $classificationDetails = $record->getClassificationDetails();
                    
                    $data = [
                        'clinic' => [
                            'name' => config('app.name'),
                            'address' => '123 Medical Center Dr.',
                            'phone' => '(555) 123-4567',
                        ],
                        'record' => [
                            'id' => $record->id,
                            'visit_date' => $record->visit_date->format('F j, Y H:i'),
                            'next_follow_up' => $record->next_follow_up?->format('F j, Y'),
                            'covid_classification' => CovidClassificationService::getClassificationIcon($record->covid_classification ?? '') . ' ' . ucfirst(str_replace('_', ' ', $record->covid_classification ?? '')),
                            'classification_reasons' => $classificationDetails['reasons'] ?? [],
                            'hospitalization_status' => ucfirst(str_replace('_', ' ', $record->hospitalization_status ?? '')),
                            'symptoms' => array_map(fn($s) => ucfirst(str_replace('_', ' ', $s)), $record->symptoms ?? []),
                            'vital_signs' => $record->vital_signs ?? [],
                            'physical_exam_notes' => $record->physical_exam_notes,
                            'treatment_plan' => $record->treatment_plan,
                            'notes' => $record->notes,
                        ],
                        'patient' => [
                            'name' => $record->patient->name,
                            'id' => $record->patient->id,
                            'dob' => $record->patient->date_of_birth?->format('M d, Y') ?? 'N/A',
                            'age' => $record->patient->date_of_birth?->age ?? 'N/A',
                        ],
                        'doctor' => [
                            'name' => $record->medicalStaff->name ?? 'Medical Staff',
                            'id' => $record->medicalStaff->id ?? 'N/A',
                            'position' => $record->medicalStaff->position ?? 'General',
                        ],
                    ];

                    return response()->streamDownload(function () use ($data) {
                        echo Pdf::loadView('pdf.medical-record-pdf', $data)->output();
                    }, 'medical-record-' . $record->id . '.pdf');
                }),
        ];
    }
}
