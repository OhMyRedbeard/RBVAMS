<?php

use Illuminate\Support\Facades\Route;
use Modules\Awards\Http\Controllers\Admin\AwardController as AdminAwardController;
use Modules\Awards\Http\Controllers\AwardController;

Route::get('/awards', [AwardController::class, 'index'])->name('awards.index');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('awards', AdminAwardController::class)
        ->except(['show'])
        ->parameters(['awards' => 'award']);
});
