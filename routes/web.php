<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AirportController;
use App\Http\Controllers\Admin\AppearanceController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\FleetController;
use App\Http\Controllers\Admin\LiveryController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\PilotController as AdminPilotController;
use App\Http\Controllers\Admin\PirepController as AdminPirepController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\ScheduleFareController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ViewController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PilotAuthController;
use App\Http\Controllers\PilotController;
use App\Http\Controllers\PilotPortalController;
use App\Http\Controllers\PirepController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ThemeAssetController;
use App\Http\Middleware\EnsurePilotIsActive;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Installer
|--------------------------------------------------------------------------
*/
Route::prefix('install')->name('install.')->group(function (): void {
    Route::get('/', [InstallController::class, 'requirements'])->name('requirements');
    Route::get('configure', [InstallController::class, 'configure'])->name('configure');
    Route::post('configure', [InstallController::class, 'install'])->name('run');
    Route::get('complete', [InstallController::class, 'complete'])->name('complete');
});

/*
|--------------------------------------------------------------------------
| Public crew center
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/schedules', ScheduleController::class)->name('schedules.index');
Route::get('/pilots', PilotController::class)->name('pilots.index');
Route::get('/downloads', DownloadController::class)->name('downloads.index');
Route::get('/register', [RegisterController::class, 'show'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1')->name('register.store');

// One base theme: its static assets and the administrator's uploaded images.
Route::get('/theme-assets/{path}', ThemeAssetController::class)
    ->where('path', '.*')
    ->name('theme.asset');

Route::get('/media/{file}', MediaController::class)
    ->where('file', '[A-Za-z0-9][A-Za-z0-9._-]*')
    ->name('media.show');

/*
|--------------------------------------------------------------------------
| Pilot portal: sign in, pilot record, API key, bookings and profile
|--------------------------------------------------------------------------
*/
Route::prefix('pilot')->name('pilot.')->group(function (): void {
    Route::get('login', [PilotAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [PilotAuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth:pilot', EnsurePilotIsActive::class])->group(function (): void {
        Route::post('logout', [PilotAuthController::class, 'logout'])->name('logout');
        Route::get('/', [PilotPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('bookings', [PilotPortalController::class, 'bookings'])->name('bookings.index');
        Route::post('api-key', [PilotPortalController::class, 'regenerateApiKey'])->name('api-key.regenerate');
        Route::get('profile', [PilotPortalController::class, 'editProfile'])->name('profile.edit');
        Route::put('profile', [PilotPortalController::class, 'updateProfile'])->name('profile.update');
    });
});

/*
|--------------------------------------------------------------------------
| Pilot actions: bookings, SimBrief and manual PIREPs (signed-in pilots)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:pilot', EnsurePilotIsActive::class])->group(function (): void {
    Route::get('/book', [BookingController::class, 'index'])->name('book.index');
    Route::post('/book', [BookingController::class, 'store'])->name('book.store');
    Route::get('/bookings/{booking:reference}', [BookingController::class, 'show'])->name('book.show');
    Route::get('/bookings/{booking:reference}/simbrief/callback', [BookingController::class, 'simbriefCallback'])->name('book.simbrief.callback');

    Route::get('/pireps/new', [PirepController::class, 'create'])->name('pireps.create');
    Route::post('/pireps', [PirepController::class, 'store'])->name('pireps.store');
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::post('view-as-user', [ViewController::class, 'start'])->name('view-as-user.start');
        Route::post('view-as-user/exit', [ViewController::class, 'stop'])->name('view-as-user.stop');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('fleet', FleetController::class)
            ->except(['show'])
            ->parameters(['fleet' => 'airframeType']);

        Route::resource('airports', AirportController::class)->except(['show']);

        Route::get('schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
        Route::get('schedules/{schedule}/fares', [ScheduleFareController::class, 'edit'])->name('schedules.fares.edit');
        Route::put('schedules/{schedule}', [AdminScheduleController::class, 'update'])->name('schedules.update');
        Route::post('schedules/{schedule}/fares', [ScheduleFareController::class, 'store'])->name('schedules.fares.store');
        Route::put('schedules/{schedule}/fares/{fare}', [ScheduleFareController::class, 'update'])->name('schedules.fares.update');
        Route::delete('schedules/{schedule}/fares/{fare}', [ScheduleFareController::class, 'destroy'])->name('schedules.fares.destroy');

        Route::resource('pilots', AdminPilotController::class)
            ->except(['show'])
            ->parameters(['pilots' => 'pilot']);
        Route::post('pilots/{pilot}/api-key', [AdminPilotController::class, 'regenerateApiKey'])->name('pilots.api-key');

        Route::get('pireps', [AdminPirepController::class, 'index'])->name('pireps.index');
        Route::get('pireps/{pirep}', [AdminPirepController::class, 'show'])->name('pireps.show');
        Route::post('pireps/{pirep}/approve', [AdminPirepController::class, 'approve'])->name('pireps.approve');
        Route::post('pireps/{pirep}/reject', [AdminPirepController::class, 'reject'])->name('pireps.reject');

        Route::get('finances', [FinanceController::class, 'index'])->name('finances.index');
        Route::post('finances', [FinanceController::class, 'store'])->name('finances.store');
        Route::delete('finances/{entry}', [FinanceController::class, 'destroy'])->name('finances.destroy');

        Route::get('bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::delete('bookings/{booking}', [AdminBookingController::class, 'destroy'])->name('bookings.destroy');

        Route::resource('downloads', LiveryController::class)
            ->except(['show'])
            ->parameters(['downloads' => 'livery']);

        // One base theme, branded here: colours, images, wording and custom CSS.
        Route::get('appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('appearance', [AppearanceController::class, 'update'])->name('appearance.update');
        Route::post('appearance/reset', [AppearanceController::class, 'reset'])->name('appearance.reset');

        // Built-in and custom modules: enable or disable each one.
        Route::get('modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::post('modules/{module}/enable', [ModuleController::class, 'enable'])->name('modules.enable');
        Route::post('modules/{module}/disable', [ModuleController::class, 'disable'])->name('modules.disable');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::resource('admins', AdminUserController::class)
            ->except(['show'])
            ->parameters(['admins' => 'admin']);
    });
});
