<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirframeType;
use App\Models\Booking;
use App\Models\FinanceEntry;
use App\Models\Livery;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Services\Finance;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(Finance $finance): View
    {
        $totals = $finance->totals();

        $counts = [
            'fleet' => AirframeType::query()->count(),
            'schedules' => Schedule::query()->count(),
            'pending' => Pirep::query()->where('status', Pirep::STATUS_PENDING)->count(),
            'bookings' => Booking::query()->count(),
            'pilots' => Pilot::query()->count(),
            'liveries' => Livery::query()->count(),
        ];

        $pendingPireps = Pirep::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->where('status', Pirep::STATUS_PENDING)
            ->oldest()
            ->limit(5)
            ->get();

        $recentEntries = FinanceEntry::query()
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentBookings = Booking::query()
            ->with(['pilot', 'schedule.departureAirport', 'schedule.arrivalAirport'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin::dashboard', compact('totals', 'counts', 'pendingPireps', 'recentEntries', 'recentBookings'));
    }
}
