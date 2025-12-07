<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class AdminCovidStatusByGenderChart extends ChartWidget
{
    protected static ?string $heading = 'COVID status by gender';
    protected static ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $statuses = ['mild', 'moderate', 'severe', 'critical'];
        $genders = ['male', 'female'];

        $rows = DB::table('medical_records')
            ->join('patients', 'patients.id', '=', 'medical_records.patient_id')
            ->select('patients.gender', 'medical_records.covid_classification as status', DB::raw('COUNT(*) as total'))
            ->whereIn('medical_records.covid_classification', $statuses)
            ->groupBy('patients.gender', 'medical_records.covid_classification')
            ->get();

        $datasets = $genders->map(function ($gender) use ($statuses, $rows) {
            $data = collect($statuses)->map(function ($status) use ($gender, $rows) {
                return (int) $rows
                    ->firstWhere(fn ($row) => $row->gender === $gender && $row->status === $status)
                    ->total ?? 0;
            })->all();

            return [
                'label' => ucfirst($gender),
                'data' => $data,
            ];
        });

        return [
            'datasets' => $datasets->all(),
            'labels' => $statuses,
        ];
    }
}
