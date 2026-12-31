<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Maintenance;
use Illuminate\Http\RedirectResponse;
use Throwable;

class MaintenanceController extends Controller
{
    public function migrate(Maintenance $maintenance): RedirectResponse
    {
        try {
            $message = $maintenance->runMigrations();
        } catch (Throwable $exception) {
            return redirect()->route('admin.settings.edit')->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.settings.edit')->with('success', $message);
    }

    public function clearCaches(Maintenance $maintenance): RedirectResponse
    {
        try {
            $message = $maintenance->clearCaches();
        } catch (Throwable $exception) {
            return redirect()->route('admin.settings.edit')->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.settings.edit')->with('success', $message);
    }
}
