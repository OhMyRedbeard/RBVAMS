<?php

use Illuminate\Support\Facades\Route;
use Modules\Destinations\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use Modules\Destinations\Http\Controllers\DestinationController;

Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('destinations', AdminDestinationController::class)
        ->except(['show'])
        ->parameters(['destinations' => 'destination']);
});
