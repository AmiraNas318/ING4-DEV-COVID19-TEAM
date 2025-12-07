<?php

namespace App\Filament\Patient\Pages;

use App\Filament\Patient\Widgets\PatientOverview;
use App\Filament\Patient\Widgets\PatientDiagnosticsHistory;
use Filament\Pages\Dashboard;

class PatientDashboard extends Dashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-heart';
    protected static ?string $slug = 'dashboard';

    protected function getHeaderWidgets(): array
    {
        return [
            PatientOverview::class,
        ];
    }

    public function getWidgets(): array
    {
        return [
            PatientDiagnosticsHistory::class,
        ];
    }
}
