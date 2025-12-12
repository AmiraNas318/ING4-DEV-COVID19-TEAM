<?php

use App\Filament\Pages\Auth\UnifiedLogin;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use App\Models\User; // <--- Import User Model
use Illuminate\Support\Facades\Hash; // <--- Import Hash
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
    // 1. Setup Database
    $dbPath = '/tmp/database.sqlite';
    if (!File::exists($dbPath)) {
        File::put($dbPath, '');
    }

    // 2. Clear Caches & Migrate
    Artisan::call('optimize:clear');
    Artisan::call('migrate:fresh --force');
    Artisan::call('db:seed --force');

    // 3. AUTO-CREATE FILAMENT ADMIN USER
    if (!User::where('email', 'admin@admin.com')->exists()) {
        User::create([
            'name' => 'admin',
            'email' => 'admin@admin.com',
            'password' => Hash::make('password'), // Or whatever password you want
        ]);
    }
    
    return "Database Ready! Admin User (admin@admin.com) Created Successfully!";
});



Route::get('/debug-system', function () {
    $results = [];

    // 1. Check if SQLite Driver is installed
    $results['Driver (pdo_sqlite)'] = extension_loaded('pdo_sqlite') ? 'INSTALLED ✅' : 'MISSING ❌';

    // 2. Check Database Config
    $dbPath = config('database.connections.sqlite.database');
    $results['Configured DB Path'] = $dbPath;

    // 3. Check if /tmp is writable
    $results['Is /tmp writable?'] = is_writable('/tmp') ? 'YES ✅' : 'NO ❌';

    // 4. Try to create the file
    try {
        if (!File::exists($dbPath)) {
            File::put($dbPath, '');
            $results['Database File Creation'] = 'SUCCESS (Created new file) ✅';
        } else {
            $results['Database File Creation'] = 'EXISTS (File already there) ✅';
        }
    } catch (\Exception $e) {
        $results['Database File Creation'] = 'FAILED: ' . $e->getMessage() . ' ❌';
    }

    // 5. Test Connection
    try {
        DB::connection()->getPdo();
        $results['Database Connection'] = 'SUCCESS (Connected!) ✅';
    } catch (\Exception $e) {
        $results['Database Connection'] = 'FAILED: ' . $e->getMessage() . ' ❌';
    }

    return $results;
});