<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AdminPatientTrendChart extends ChartWidget
{
    protected static ?string $heading = 'New patients (last 6 months)';
    protected static ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $labels = $months->map(fn ($date) => $date->format('M Y'))->all();

        $data = $months->map(function ($month) {
            return DB::table('patients')
                ->whereBetween('created_at', [$month, $month->copy()->endOfMonth()])
                ->count();
        })->all();

        return [
            'datasets' => [
                [
                    'label' => 'New patients',
                    'data' => $data,
                    'borderColor' => '#d97706',
                    'backgroundColor' => 'rgba(251, 191, 36, 0.35)',
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
