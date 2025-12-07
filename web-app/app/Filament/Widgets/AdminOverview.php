<?php

namespace App\Filament\Widgets;

use App\Services\CovidClassificationService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class AdminOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalPatients = DB::table('patients')->count();
        $totalMedicalStaff = DB::table('medical_staff')->count();
        $covidPositiveCases = DB::table('medical_records')
            ->where('classification_final', CovidClassificationService::HAS_COVID)
            ->count();
        $hospitalizedCases = DB::table('medical_records')
            ->where('patient_type', 2)
            ->count();

        return [
            Stat::make('Total Patients', number_format($totalPatients))
                ->description('Registered in system')
                ->icon('heroicon-o-user-group'),
            Stat::make('Medical Staff', number_format($totalMedicalStaff))
                ->description('Active staff members')
                ->icon('heroicon-o-users')
                ->color('info'),
            Stat::make('COVID Positive', number_format($covidPositiveCases))
                ->description('Confirmed cases')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),
            Stat::make('Hospitalized', number_format($hospitalizedCases))
                ->description('Currently hospitalized')
                ->icon('heroicon-o-building-office-2')
                ->color('warning'),
        ];
    }
}
