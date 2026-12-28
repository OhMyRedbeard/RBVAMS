<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Contracts\View\View;

class ScheduleController extends Controller
{
    public function __invoke(): View
    {
        $schedules = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->withCount('bookings')
            ->orderBy('id')
            ->get();

        return view('pages.schedules', compact('schedules'));
    }
}
