<?php

namespace App\Filament\Widgets;

use App\Services\CovidClassificationService;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MedicalStaffCaseStatusChart extends ChartWidget
{
    protected static ?string $heading = 'COVID Status Distribution';

    protected function getData(): array
    {
        $staffId = Auth::guard('medical_staff')->id();

        $assignedPatientIds = $staffId
            ? DB::table('medical_staff_patient')
                ->where('medical_staff_id', $staffId)
                ->pluck('patient_id')
            : collect();

        if ($assignedPatientIds->isEmpty()) {
            return [
                'datasets' => [
                    [
                        'label' => 'Cases',
                        'data' => [0, 0],
                        'backgroundColor' => [
                            'rgb(239, 68, 68)',   // Red for COVID positive
                            'rgb(34, 197, 94)',   // Green for No COVID
                        ],
                    ],
                ],
                'labels' => ['Has COVID-19', 'No COVID-19'],
            ];
        }

        $statusCounts = DB::table('medical_records')
            ->select('classification_final', DB::raw('COUNT(*) as total'))
            ->whereIn('patient_id', $assignedPatientIds)
            ->groupBy('classification_final')
            ->pluck('total', 'classification_final');

        $hasCovid = $statusCounts->get(CovidClassificationService::HAS_COVID, 0);
        $noCovid = $statusCounts->get(CovidClassificationService::NO_COVID, 0);

        return [
            'datasets' => [
                [
                    'label' => 'Cases',
                    'data' => [$hasCovid, $noCovid],
                    'backgroundColor' => [
                        'rgb(239, 68, 68)',   // Red for COVID positive
                        'rgb(34, 197, 94)',   // Green for No COVID
                    ],
                ],
            ],
            'labels' => ['Has COVID-19', 'No COVID-19'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
