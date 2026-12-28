<?php

use App\Http\Controllers\Api\AirportController;
use App\Http\Controllers\Api\BidController;
use App\Http\Controllers\Api\FleetController;
use App\Http\Controllers\Api\PirepController;
use App\Http\Middleware\AuthenticatePilotApi;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WingACARS / phpVMS-compatible pilot API
|--------------------------------------------------------------------------
|
| WingACARS sends the pilot's API key in the X-API-Key header. These routes
| are registered under /api by bootstrap/app.php and are stateless.
|
*/
Route::middleware(AuthenticatePilotApi::class)->group(function (): void {
    Route::get('user/bids', [BidController::class, 'index'])->name('api.user.bids');
    Route::get('user/fleet', [FleetController::class, 'index'])->name('api.user.fleet');
    Route::get('airports/{icao}', [AirportController::class, 'show'])->name('api.airports.show');

    Route::post('pireps/prefile', [PirepController::class, 'prefile'])->name('api.pireps.prefile');
    Route::get('pireps/{pirep}', [PirepController::class, 'show'])->whereNumber('pirep')->name('api.pireps.show');
    Route::post('pireps/{pirep}/update', [PirepController::class, 'update'])->whereNumber('pirep')->name('api.pireps.update');
    Route::post('pireps/{pirep}/acars/position', [PirepController::class, 'positions'])->whereNumber('pirep')->name('api.pireps.positions');
    Route::post('pireps/{pirep}/file', [PirepController::class, 'file'])->whereNumber('pirep')->name('api.pireps.file');
    Route::delete('pireps/{pirep}/cancel', [PirepController::class, 'cancel'])->whereNumber('pirep')->name('api.pireps.cancel');
});
