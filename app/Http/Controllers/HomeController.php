<?php

namespace App\Http\Controllers;

use App\Models\AirframeType;
use App\Models\Pirep;
use App\Models\Schedule;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'fleet' => AirframeType::query()->count(),
            'routes' => Schedule::query()->count(),
            'pireps' => Pirep::query()->where('status', Pirep::STATUS_APPROVED)->count(),
        ];

        $featured = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->withCount('bookings')
            ->orderBy('id')
            ->first();

        $routes = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentPireps = Pirep::query()
            ->with(['departureAirport', 'arrivalAirport', 'airframeType'])
            ->where('status', Pirep::STATUS_APPROVED)
            ->orderByDesc('reviewed_at')
            ->limit(5)
            ->get();

        return view('pages.home', compact('stats', 'featured', 'routes', 'recentPireps'));
    }
}
