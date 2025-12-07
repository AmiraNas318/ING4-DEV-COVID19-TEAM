<?php

namespace App\Filament\Widgets;

use App\Services\CovidClassificationService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MedicalStaffOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $staffId = Auth::guard('medical_staff')->id();

        $assignedPatientIds = $staffId
            ? DB::table('medical_staff_patient')
                ->where('medical_staff_id', $staffId)
                ->pluck('patient_id')
            : collect();

        $totalAssignedPatients = $assignedPatientIds->count();

        $covidPositiveCases = DB::table('medical_records')
            ->whereIn('patient_id', $assignedPatientIds)
            ->where('classification_final', CovidClassificationService::HAS_COVID)
            ->distinct('patient_id')
            ->count('patient_id');

        $hospitalizedCases = DB::table('medical_records')
            ->whereIn('patient_id', $assignedPatientIds)
            ->where('patient_type', 2)
            ->distinct('patient_id')
            ->count('patient_id');

        $criticalCases = DB::table('medical_records')
            ->whereIn('patient_id', $assignedPatientIds)
            ->where(function ($query) {
                $query->where('icu', 1)
                      ->orWhere('intubed', 1);
            })
            ->distinct('patient_id')
            ->count('patient_id');

        return [
            Stat::make('My Patients', number_format($totalAssignedPatients))
                ->description('Total assigned patients')
                ->icon('heroicon-o-user-group')
                ->color('primary'),
            Stat::make('COVID Positive', number_format($covidPositiveCases))
                ->description('Confirmed cases')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),
            Stat::make('Hospitalized', number_format($hospitalizedCases))
                ->description('Currently in hospital')
                ->icon('heroicon-o-building-office-2')
                ->color('warning'),
            Stat::make('Critical', number_format($criticalCases))
                ->description('ICU or Intubated')
                ->icon('heroicon-o-shield-exclamation')
                ->color('danger'),
        ];
    }
}
