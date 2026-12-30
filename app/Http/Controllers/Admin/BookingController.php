<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pirep;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::query()
            ->with([
                'schedule.departureAirport',
                'schedule.arrivalAirport',
                'airframeType',
                'airframeClass',
                'pilot',
                'scheduleFare',
                'pirep',
            ])
            ->latest()
            ->paginate(15);

        return view('admin::bookings.index', compact('bookings'));
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $reference = $booking->reference;

        DB::transaction(function () use ($booking): void {
            Pirep::query()->where('booking_id', $booking->id)->update(['booking_id' => null]);
            $booking->delete();
        });

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', "Booking {$reference} was cancelled.");
    }
}
