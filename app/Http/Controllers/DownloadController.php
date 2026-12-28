<?php

namespace App\Http\Controllers;

use App\Models\Livery;
use Illuminate\Contracts\View\View;

class DownloadController extends Controller
{
    public function __invoke(): View
    {
        $liveries = Livery::query()
            ->with('airframeType')
            ->latest()
            ->get();

        return view('pages.downloads', compact('liveries'));
    }
}
