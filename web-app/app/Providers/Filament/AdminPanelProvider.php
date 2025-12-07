<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\UnifiedLogin;
use App\Filament\Pages\AdminDashboard;
use App\Filament\Resources\MedicalStaffResource;
use App\Filament\Resources\PatientResource;
use App\Filament\Widgets\AdminCaseStatusChart;
use App\Filament\Widgets\AdminCovidStatusByGenderChart;
use App\Filament\Widgets\AdminOverview;
use App\Filament\Widgets\AdminPatientTrendChart;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(UnifiedLogin::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->resources([
                MedicalStaffResource::class,
                PatientResource::class,
            ])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                AdminDashboard::class,
            ])
            ->widgets([
                AdminOverview::class,
                AdminPatientTrendChart::class,
                AdminCovidStatusByGenderChart::class,
                AdminCaseStatusChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
