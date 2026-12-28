<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\ModuleManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Throwable;

class ModuleController extends Controller
{
    public function index(ModuleManager $modules): View
    {
        $all = $modules->all();
        $enabled = $modules->enabledSlugs();

        return view('admin::modules.index', [
            'modules' => $all,
            'enabled' => $enabled,
            'customCount' => collect($all)->where('builtIn', false)->count(),
        ]);
    }

    public function enable(string $module, ModuleManager $modules): RedirectResponse
    {
        $found = $modules->find($module);

        if ($found === null) {
            return redirect()->route('admin.modules.index')->with('error', 'That module was not found.');
        }

        try {
            $modules->enable($found->slug);
        } catch (Throwable $exception) {
            return redirect()->route('admin.modules.index')->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.modules.index')
            ->with('success', $found->name.' is enabled. Its pages and menus are live now.');
    }

    public function disable(string $module, ModuleManager $modules): RedirectResponse
    {
        $found = $modules->find($module);

        if ($found === null) {
            return redirect()->route('admin.modules.index')->with('error', 'That module was not found.');
        }

        $modules->disable($found->slug);

        return redirect()
            ->route('admin.modules.index')
            ->with('success', $found->name.' is disabled. Its pages and menus are hidden until you enable it again. No data was deleted.');
    }
}
