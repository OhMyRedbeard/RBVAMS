<?php

namespace Modules\Destinations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\PilotService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Destinations\Services\DestinationProgress;

class DestinationController extends Controller
{
    public function index(Request $request, DestinationProgress $progress, PilotService $pilots): View
    {
        $currentYear = (int) now()->year;
        $currentMonth = (int) now()->month;

        $years = $progress->years();
        $configuredYears = $progress->configuredYears();
        $requestedYear = (int) $request->query('year', 0);

        if (in_array($requestedYear, $years, true)) {
            $year = $requestedYear;
        } elseif (in_array($currentYear, $configuredYears, true)) {
            $year = $currentYear;
        } else {
            $year = $configuredYears[0] ?? $currentYear;
        }

        $destinations = $progress->destinationsForYear($year);

        $currentPilot = Auth::guard('pilot')->user();
        $pilot = $currentPilot !== null ? $pilots->statsForPilot($currentPilot) : null;

        $yearProgress = $progress->forPilot($currentPilot, $year, $destinations);
        $awards = $progress->awardsForPilot($currentPilot);
        $hasDestinations = $configuredYears !== [];

        // The featured card only belongs to the live calendar: this month's destination.
        $currentRow = null;

        if ($year === $currentYear) {
            foreach ($yearProgress['destinations'] as $row) {
                if ($row['destination']->month === $currentMonth) {
                    $currentRow = $row;

                    break;
                }
            }
        }

        return view('destinations::index', compact(
            'years',
            'year',
            'currentYear',
            'currentMonth',
            'destinations',
            'currentPilot',
            'pilot',
            'yearProgress',
            'awards',
            'currentRow',
            'hasDestinations',
        ));
    }
}
