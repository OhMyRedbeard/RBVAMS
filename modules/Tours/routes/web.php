<?php

use Illuminate\Support\Facades\Route;
use Modules\Tours\Http\Controllers\Admin\TourController as AdminTourController;
use Modules\Tours\Http\Controllers\TourController;

Route::get('/tours', [TourController::class, 'index'])->name('tours.index');
Route::get('/tours/{tour:slug}', [TourController::class, 'show'])->name('tours.show');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('tours', AdminTourController::class)
        ->except(['show'])
        ->parameters(['tours' => 'tour']);
});
