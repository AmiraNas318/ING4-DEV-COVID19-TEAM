<?php

namespace App\Filament\Patient\Widgets;

use App\Models\DiagnosticResult;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class PatientOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $patientId = Auth::guard('patients')->id();

        if (! $patientId) {
            return [
                Stat::make('Diagnostics on file', '0')
                    ->description('Sign in to view diagnostics')
                    ->icon('heroicon-o-clipboard-document-list'),
                Stat::make('Positive results', '0')
                    ->description('Sign in to view diagnostics')
                    ->icon('heroicon-o-arrow-trending-up'),
                Stat::make('Latest test result', 'N/A')
                    ->description('Sign in to view diagnostics')
                    ->icon('heroicon-o-clock'),
            ];
        }

        $patientDiagnostics = DiagnosticResult::query()->where('patient_id', $patientId);

        $totalDiagnostics = (clone $patientDiagnostics)->count();
        $positiveDiagnostics = (clone $patientDiagnostics)
            ->where('result', 'positive')
            ->count();
        $latestResult = (clone $patientDiagnostics)
            ->orderByDesc('test_date')
            ->first();

        return [
            Stat::make('Diagnostics on file', number_format($totalDiagnostics))
                ->description('All recorded tests')
                ->icon('heroicon-o-clipboard-document-list'),
            Stat::make('Positive results', number_format($positiveDiagnostics))
                ->description('Lifetime total')
                ->icon('heroicon-o-arrow-trending-up')
                ->color('warning'),
            Stat::make(
                'Latest test result',
                $latestResult ? ucfirst($latestResult->result) : 'No result yet'
            )
                ->description(
                    $latestResult
                        ? $latestResult->test_date->format('M j, Y H:i')
                        : 'Awaiting diagnostics'
                )
                ->icon('heroicon-o-clock')
                ->color(
                    $latestResult
                        ? match ($latestResult->result) {
                            'positive' => 'danger',
                            'negative' => 'success',
                            'inconclusive' => 'warning',
                            'pending' => 'gray',
                            default => 'gray',
                        }
                        : 'gray'
                ),
        ];
    }
}
