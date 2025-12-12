<?php

namespace App\Providers;

use App\Http\Responses\Auth\LogoutResponse;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL; 

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // FIX: Force HTTPS in production (Cloud Run) so CSS/JS loads correctly
        if($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}