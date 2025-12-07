<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AdminOverview;
use App\Filament\Widgets\AdminPatientTrendChart;
use App\Filament\Widgets\AdminCovidStatusByGenderChart;
use Filament\Pages\Dashboard;

class AdminDashboard extends Dashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $slug = 'dashboard';

    protected function getHeaderWidgets(): array
    {
        return [
            AdminOverview::class,
        ];
    }

    public function getWidgets(): array
    {
        return [
            AdminPatientTrendChart::class,
            AdminCovidStatusByGenderChart::class,
        ];
    }
}
