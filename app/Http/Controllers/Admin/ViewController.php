<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ViewController extends Controller
{
    /**
     * Start the "View As User" preview and open the public crew center.
     */
    public function start(Request $request): RedirectResponse
    {
        $request->session()->put('admin.view_as_user', true);

        return redirect()->route('home');
    }

    /**
     * End the preview and return to the admin panel.
     */
    public function stop(Request $request): RedirectResponse
    {
        $request->session()->forget('admin.view_as_user');

        return redirect()->route('admin.dashboard');
    }
}
