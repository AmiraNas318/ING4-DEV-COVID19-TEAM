<?php

namespace App\Filament\Patient\Resources\DiagnosticResultResource\Pages;

use App\Filament\Patient\Resources\DiagnosticResultResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\DiagnosticResult;

class ViewDiagnosticResult extends ViewRecord
{
    protected static string $resource = DiagnosticResultResource::class;

    protected static string $view = 'filament.patient.resources.diagnostic-result-resource.pages.view-diagnostic-result';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_pdf')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (DiagnosticResult $record) {
                    $record->loadMissing(['patient', 'reportedBy']);
                    $labName = $record->lab_name ?? config('app.name');

                    $data = [
                        'clinic' => [
                            'name' => $labName,
                            'address' => '123 Medical Center Dr.',
                            'phone' => '(555) 123-4567',
                            'footer' => $labName . ' • Confidential Diagnostic Report',
                        ],
                        'report' => [
                            'report_id' => $record->id,
                            'date_issued' => $record->test_date->format('F j, Y'),
                        ],
                        'patient' => [
                            'name' => $record->patient->name,
                            'id' => $record->patient->id,
                            'dob' => $record->patient->date_of_birth?->format('M d, Y') ?? 'N/A',
                            'age' => $record->patient->date_of_birth?->age ?? 'N/A',
                            'gender' => $record->patient->gender ? ucfirst($record->patient->gender) : 'N/A',
                        ],
                        'doctor' => [
                            'name' => $record->reportedBy->name ?? 'Medical Staff',
                            'id' => $record->reportedBy->id ?? 'N/A',
                            'department' => $record->reportedBy->position ?? 'General',
                        ],
                        'test' => [
                            'name' => match ($record->test_type) {
                                'rt_pcr' => 'RT-PCR',
                                'antigen' => 'Antigen',
                                'antibody' => 'Antibody',
                                'chest_xray' => 'Chest X-Ray',
                                'ct_scan' => 'CT Scan',
                                default => ucfirst(str_replace('_', ' ', $record->test_type)),
                            },
                            'sample_type' => ucfirst(str_replace('_', ' ', $record->sample_type ?? 'N/A')),
                            'sample_id' => 'N/A',
                            'collected_at' => $record->test_date->format('F j, Y H:i'),
                            'analyzed_at' => $record->verified_at?->format('F j, Y H:i') ?? 'Pending',
                            'method' => 'Standard Protocol',
                        ],
                        'results' => [
                            'result' => strtoupper($record->result),
                            'ct_value' => $record->ct_value,
                            'notes' => $record->diagnostic_notes,
                        ],
                        'interpretation' => match ($record->result) {
                            'positive' => 'The test result is POSITIVE. This indicates the presence of the specific pathogen or marker tested. Please consult with your healthcare provider for further evaluation and management.',
                            'negative' => 'The test result is NEGATIVE. This indicates that the specific pathogen or marker was not detected at the time of testing. However, a negative result does not rule out infection completely.',
                            default => 'The test result is ' . strtoupper($record->result) . '. Please consult with your healthcare provider for interpretation.',
                        },
                        'recommendations' => 'Please follow the advice of your healthcare provider. If symptoms persist or worsen, seek medical attention immediately. Maintain good hygiene practices.',
                    ];

                    return response()->streamDownload(function () use ($data) {
                        echo Pdf::loadView('pdf.diagnostic-report-pdf', $data)->output();
                    }, 'diagnostic-report-' . $record->id . '.pdf');
                }),
        ];
    }
}
