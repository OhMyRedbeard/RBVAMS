<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\Admin\EventController as AdminEventController;
use Modules\Events\Http\Controllers\EventController;

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/events/{event:slug}/rsvp', [EventController::class, 'rsvp'])->middleware('auth:pilot')->name('events.rsvp');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('events', AdminEventController::class)
        ->except(['show'])
        ->parameters(['events' => 'event']);
});
