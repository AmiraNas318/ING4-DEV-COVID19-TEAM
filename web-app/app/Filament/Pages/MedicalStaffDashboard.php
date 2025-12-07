<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\MedicalStaffOverview;
use App\Filament\Widgets\MedicalStaffCaseStatusChart;
use App\Filament\Widgets\MedicalStaffUpcomingFollowUps;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;

class MedicalStaffDashboard extends Dashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $slug = 'dashboard';

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'medical-assistant';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MedicalStaffOverview::class,
        ];
    }

    public function getWidgets(): array
    {
        return [
            MedicalStaffCaseStatusChart::class,
            MedicalStaffUpcomingFollowUps::class,
        ];
    }
}
