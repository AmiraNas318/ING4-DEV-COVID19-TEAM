<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AdminCaseStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Case load by status (all patients)';
    protected static ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $statuses = ['mild', 'moderate', 'severe', 'critical'];

        $rows = DB::table('medical_records')
            ->select('covid_classification as status', DB::raw('COUNT(*) as total'))
            ->whereIn('covid_classification', $statuses)
            ->groupBy('covid_classification')
            ->get()
            ->keyBy('status');

        $data = collect($statuses)->map(fn ($status) => (int) ($rows[$status]->total ?? 0))->all();

        return [
            'datasets' => [
                [
                    'label' => 'Patients',
                    'data' => $data,
                    'backgroundColor' => 'rgba(217, 119, 6, 0.65)',
                ],
            ],
            'labels' => $statuses,
        ];
    }
}
