<?php

namespace App\Http\Controllers;

use App\Models\Pilot;
use App\Modules\ModuleManager;
use App\Services\PilotService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Modules\Awards\Models\Award;
use Modules\Destinations\Services\DestinationProgress;
use Modules\Tours\Models\Tour;
use Modules\Tours\Services\TourProgress;

class PilotController extends Controller
{
    public function __invoke(PilotService $pilots): View
    {
        $roster = $pilots->roster();

        /** @var Pilot|null $currentPilot */
        $currentPilot = Auth::guard('pilot')->user();
        $selectedPilot = $currentPilot;
        $selected = null;
        $awards = null;
        $tours = null;
        $destinationAwards = null;

        if ($currentPilot !== null) {
            $selected = $pilots->statsForPilot($currentPilot);

            $modules = app(ModuleManager::class);

            if ($modules->isEnabled('awards') && class_exists(Award::class)) {
                $awards = Award::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('threshold')
                    ->get()
                    ->map(fn ($award): array => [
                        'award' => $award,
                        'earned' => $award->isEarnedBy($selected),
                        'progress' => $award->progressPercent($selected),
                    ]);
            }

            if ($modules->isEnabled('tours') && class_exists(Tour::class)) {
                $tourProgress = app(TourProgress::class);
                $routeCounts = $pilots->routeCountsFor($currentPilot);

                $tours = Tour::query()
                    ->where('is_active', true)
                    ->with(['legs.departureAirport', 'legs.arrivalAirport'])
                    ->orderByDesc('is_featured')
                    ->orderBy('title')
                    ->get()
                    ->map(function ($tour) use ($tourProgress, $currentPilot, $routeCounts): array {
                        $progress = $tourProgress->forPilot($tour, $currentPilot, $routeCounts);

                        return [
                            'tour' => $tour,
                            'completed' => $progress['completed'],
                            'total' => $progress['total'],
                        ];
                    });
            }

            if ($modules->isEnabled('destinations') && class_exists(DestinationProgress::class)) {
                $awardsForDestinations = app(DestinationProgress::class)->awardsForPilot($currentPilot);

                if ($awardsForDestinations !== []) {
                    $destinationAwards = $awardsForDestinations;
                }
            }
        }

        return view('pages.pilots', compact('roster', 'selected', 'selectedPilot', 'currentPilot', 'awards', 'tours', 'destinationAwards'));
    }
}
