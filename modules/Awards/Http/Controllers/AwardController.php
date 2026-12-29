<?php

namespace Modules\Awards\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\PilotService;
use Illuminate\Contracts\View\View;
use Modules\Awards\Models\Award;

class AwardController extends Controller
{
    public function index(PilotService $pilots): View
    {
        $awards = Award::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('threshold')
            ->orderBy('title')
            ->get();

        $currentPilot = current_pilot();
        $pilot = $currentPilot !== null ? $pilots->statsForPilot($currentPilot) : null;

        return view('awards::index', compact('awards', 'currentPilot', 'pilot'));
    }
}
