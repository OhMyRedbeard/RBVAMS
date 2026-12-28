<?php

namespace Modules\Tours\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Services\PilotService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Modules\Tours\Models\Tour;
use Modules\Tours\Services\TourProgress;

class TourController extends Controller
{
    public function index(): View
    {
        $tours = Tour::query()
            ->active()
            ->with(['legs.departureAirport', 'legs.arrivalAirport'])
            ->orderByDesc('is_featured')
            ->orderBy('title')
            ->get();

        return view('tours::index', compact('tours'));
    }

    public function show(Tour $tour, PilotService $pilots, TourProgress $tourProgress): View
    {
        abort_unless($tour->is_active, 404);

        $tour->load(['legs.departureAirport', 'legs.arrivalAirport']);

        $currentPilot = Auth::guard('pilot')->user();
        $pilot = null;
        $progress = null;

        if ($currentPilot !== null) {
            $pilot = $pilots->statsForPilot($currentPilot);
            $progress = $tourProgress->forPilot($tour, $currentPilot);
        }

        $routeKeys = $tour->legs->map(fn ($leg): string => $leg->routeKey())->all();
        $schedules = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->get()
            ->filter(fn (Schedule $schedule): bool => in_array($schedule->departure_airport_id.'-'.$schedule->arrival_airport_id, $routeKeys, true))
            ->keyBy(fn (Schedule $schedule): string => $schedule->departure_airport_id.'-'.$schedule->arrival_airport_id);

        return view('tours::show', compact('tour', 'currentPilot', 'pilot', 'progress', 'schedules'));
    }
}
