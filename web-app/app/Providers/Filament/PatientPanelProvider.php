<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\UnifiedLogin;
use App\Filament\Patient\Pages\PatientDashboard;
use App\Filament\Patient\Resources\DiagnosticResultResource;
use App\Filament\Patient\Widgets\PatientDiagnosticsHistory;
use App\Filament\Patient\Widgets\PatientOverview;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Pages;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PatientPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('patient')
            ->path('patient')
            ->login(UnifiedLogin::class)
            ->colors(['primary' => Color::Amber])
            ->resources([
                DiagnosticResultResource::class,
            ])
            ->discoverPages(in: app_path('Filament/Patient/Pages'), for: 'App\\Filament\\Patient\\Pages')
            ->pages([PatientDashboard::class])
            ->widgets([
                PatientOverview::class,
                PatientDiagnosticsHistory::class,
            ])
            ->authGuard('patients')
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
            ->authMiddleware([Authenticate::class]);
    }
}
