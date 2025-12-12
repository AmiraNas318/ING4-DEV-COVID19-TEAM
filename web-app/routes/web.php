<?php

use App\Filament\Pages\Auth\UnifiedLogin;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Root redirects to the shared Filament login experience
Route::redirect('/', '/login');

// Shared Filament login page rendered outside of any specific panel path
Route::middleware([
	'web',
	'auth.session',
	'panel:admin',
	DisableBladeIconComponents::class,
	DispatchServingFilamentEvent::class,
])->get('/login', UnifiedLogin::class)->name('login');

// Keep an app-level logout endpoint that resets every guard then returns to /login
Route::middleware('web')->post('/logout', function (Request $request) {
	foreach (['web', 'medical_staff', 'patients'] as $guard) {
		Auth::guard($guard)->logout();
	}

	$request->session()->invalidate();
	$request->session()->regenerateToken();

	return redirect()->route('login');
})->name('logout');


Route::get('/setup-project', function () {
    $dbPath = '/tmp/database.sqlite';
    // 1. Create the empty file if missing
    if (!File::exists($dbPath)) {
        File::put($dbPath, '');
    }
    // 2. Run migrations
    Artisan::call('migrate:fresh --force');
    
    return "Database created and Migrations run successfully!";
});