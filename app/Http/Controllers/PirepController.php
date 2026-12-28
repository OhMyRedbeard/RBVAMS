<?php

namespace App\Http\Controllers;

use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PirepController extends Controller
{
    public function create(Request $request): View
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();
        $airframes = AirframeType::query()->orderBy('manufacturer')->orderBy('name')->get();
        $airports = Airport::query()->orderBy('icao')->get();

        $bookings = Booking::query()
            ->where('pilot_id', $pilot->id)
            ->unflown()
            ->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType', 'scheduleFare'])
            ->latest()
            ->get();

        $selectedBooking = null;
        $bookingReference = trim((string) $request->query('booking', ''));

        if ($bookingReference !== '') {
            $selectedBooking = $bookings->firstWhere('reference', $bookingReference);
        }

        if ($selectedBooking === null && old('booking_id')) {
            $selectedBooking = $bookings->firstWhere('id', (int) old('booking_id'));
        }

        $selectedAirframe = (string) old('airframe_type_id', $selectedBooking?->airframe_type_id ?? $request->query('airframe_type_id', ''));
        $selectedDeparture = strtoupper((string) old('departure', $selectedBooking?->schedule?->departureAirport?->icao ?? $request->query('departure', '')));
        $selectedArrival = strtoupper((string) old('arrival', $selectedBooking?->schedule?->arrivalAirport?->icao ?? $request->query('arrival', '')));
        $defaultFlightNumber = old('flight_number', $selectedBooking?->flight_number ?? $request->query('flight_number'));
        $defaultDistance = old('distance_nm', $selectedBooking?->schedule?->distance_nm ?? $request->query('distance_nm'));

        $departureAirport = $airports->firstWhere('icao', $selectedDeparture);
        $arrivalAirport = $airports->firstWhere('icao', $selectedArrival);
        $schedule = null;
        $fares = collect();
        $effectiveType = 'passenger';

        if ($selectedBooking !== null) {
            $schedule = $selectedBooking->schedule;
            $effectiveType = $selectedBooking->fare_type ?: ($schedule?->flight_type ?: 'passenger');
            $fares = $schedule !== null ? $schedule->faresForType($effectiveType) : collect();
        } elseif ($departureAirport !== null && $arrivalAirport !== null && $departureAirport->id !== $arrivalAirport->id) {
            $schedule = Schedule::query()
                ->where('departure_airport_id', $departureAirport->id)
                ->where('arrival_airport_id', $arrivalAirport->id)
                ->first();

            if ($schedule !== null) {
                $effectiveType = $schedule->flight_type ?: 'passenger';

                if ($schedule->defaultFareForType($effectiveType) === null) {
                    $schedule->ensureDefaultFare($effectiveType);
                }

                $fares = $schedule->faresForType($effectiveType);
            }
        }

        if ($schedule === null) {
            $effectiveType = (string) old('flight_type', $effectiveType);
        }

        return view('pages.pirep-create', compact(
            'airframes',
            'airports',
            'pilot',
            'bookings',
            'selectedBooking',
            'selectedAirframe',
            'selectedDeparture',
            'selectedArrival',
            'defaultFlightNumber',
            'defaultDistance',
            'schedule',
            'fares',
            'effectiveType',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

        $request->merge([
            'flight_number' => Str::upper(trim((string) $request->input('flight_number'))),
            'departure' => Str::upper(trim((string) $request->input('departure'))),
            'arrival' => Str::upper(trim((string) $request->input('arrival'))),
        ]);

        $data = $request->validate([
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'flight_number' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9-]+$/'],
            'airframe_type_id' => ['required', 'integer', 'exists:airframe_types,id'],
            'departure' => ['required', 'string', 'size:4', 'exists:airports,icao'],
            'arrival' => ['required', 'string', 'size:4', 'exists:airports,icao', 'different:departure'],
            'flight_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'flight_time_minutes' => ['required', 'integer', 'min:1', 'max:3000'],
            'distance_nm' => ['required', 'integer', 'min:1', 'max:20000'],
            'passengers' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'cargo_lbs' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'cruise_altitude_ft' => ['nullable', 'integer', 'min:500', 'max:60000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'flight_type' => ['nullable', 'in:passenger,cargo'],
            'schedule_fare_id' => ['nullable', 'integer', 'exists:schedule_fares,id'],
        ], [
            'flight_number.regex' => 'Use letters, numbers and hyphens only for the flight number.',
            'airframe_type_id.required' => 'Select the airframe type you flew.',
            'airframe_type_id.exists' => 'That airframe type is not in the fleet.',
            'departure.required' => 'Select the departure airport.',
            'departure.exists' => 'That departure airport is not in the airport list.',
            'arrival.required' => 'Select the arrival airport.',
            'arrival.exists' => 'That arrival airport is not in the airport list.',
            'arrival.different' => 'The departure and arrival airports must be different.',
            'flight_date.before_or_equal' => 'The flight date cannot be in the future.',
            'flight_date.after_or_equal' => 'Enter a flight date from 2000 or later.',
            'booking_id.exists' => 'That booking was not found.',
            'schedule_fare_id.exists' => 'That fare class was not found.',
        ], [
            'booking_id' => 'booking',
            'flight_number' => 'flight number',
            'airframe_type_id' => 'airframe type',
            'flight_date' => 'flight date',
            'flight_time_minutes' => 'flight time',
            'distance_nm' => 'distance',
            'cruise_altitude_ft' => 'cruise altitude',
            'passengers' => 'passenger count',
            'cargo_lbs' => 'cargo weight',
            'flight_type' => 'flight type',
            'schedule_fare_id' => 'fare class',
        ]);

        $airframe = AirframeType::query()->findOrFail($data['airframe_type_id']);
        $departure = Airport::query()->where('icao', $data['departure'])->firstOrFail();
        $arrival = Airport::query()->where('icao', $data['arrival'])->firstOrFail();
        $booking = null;
        $schedule = null;
        $fareId = null;
        $fareName = null;
        $farePrice = null;
        $effectiveType = 'passenger';

        if (! empty($data['booking_id'])) {
            $booking = Booking::query()->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'scheduleFare', 'pirep'])->find($data['booking_id']);

            if ($booking === null || (int) $booking->pilot_id !== (int) $pilot->id) {
                throw ValidationException::withMessages(['booking_id' => 'That booking is not available.']);
            }

            if ($booking->isFlown()) {
                throw ValidationException::withMessages(['booking_id' => 'A PIREP has already been filed for this booking.']);
            }

            $schedule = $booking->schedule;

            if ($schedule === null) {
                throw ValidationException::withMessages(['booking_id' => 'That booking does not have a schedule.']);
            }

            if ((int) $schedule->departure_airport_id !== (int) $departure->id || (int) $schedule->arrival_airport_id !== (int) $arrival->id) {
                throw ValidationException::withMessages(['booking_id' => 'The selected booking is for a different route.']);
            }

            if ($booking->airframe_type_id !== null && (int) $booking->airframe_type_id !== (int) $airframe->id) {
                throw ValidationException::withMessages(['airframe_type_id' => 'This booking is for '.$booking->airframe_name.'.']);
            }

            $effectiveType = $booking->fare_type ?: ($schedule->flight_type ?: 'passenger');
            $fareId = $booking->scheduleFare?->id;
            $fareName = $booking->fare_name ?: $booking->scheduleFare?->name;
            $farePrice = $booking->fare_price ?? $booking->scheduleFare?->price;
            $flightNumber = $booking->flight_number;
        } else {
            $schedule = Schedule::query()
                ->where('departure_airport_id', $departure->id)
                ->where('arrival_airport_id', $arrival->id)
                ->first();

            $effectiveType = $schedule !== null
                ? ($schedule->flight_type ?: 'passenger')
                : ($data['flight_type'] ?? 'passenger');

            if ($schedule !== null) {
                if (! empty($data['schedule_fare_id'])) {
                    $fare = ScheduleFare::query()
                        ->where('id', $data['schedule_fare_id'])
                        ->where('schedule_id', $schedule->id)
                        ->where('type', $effectiveType)
                        ->first();

                    if ($fare === null) {
                        throw ValidationException::withMessages(['schedule_fare_id' => 'Select a fare class for this flight.']);
                    }
                } else {
                    $fare = $schedule->ensureDefaultFare($effectiveType);
                }

                $fareId = $fare->id;
                $fareName = $fare->name;
                $farePrice = $fare->price;
            }

            $flightNumber = $data['flight_number'];
        }

        if ($effectiveType === 'cargo') {
            if (! $airframe->hasCargoCapacity()) {
                throw ValidationException::withMessages([
                    'cargo_lbs' => 'The selected airframe has no cargo capacity configured. Choose another airframe or set its cargo capacity in Admin → Fleet.',
                ]);
            }

            $cargoLbs = $data['cargo_lbs'] ?? null;

            if ($cargoLbs === null || (int) $cargoLbs < 1) {
                throw ValidationException::withMessages(['cargo_lbs' => 'Enter the cargo weight carried in pounds.']);
            }

            if ((int) $cargoLbs > $airframe->cargo_capacity_lbs) {
                throw ValidationException::withMessages([
                    'cargo_lbs' => "Cargo weight cannot exceed the {$airframe->name}'s capacity of ".number_format($airframe->cargo_capacity_lbs).' lb.',
                ]);
            }

            $passengers = 0;
            $cargoLbs = (int) $cargoLbs;
        } else {
            $passengers = $data['passengers'] ?? null;

            if ($passengers === null || (int) $passengers < 1) {
                throw ValidationException::withMessages(['passengers' => 'Enter the number of passengers carried.']);
            }

            if ((int) $passengers > $airframe->passenger_capacity) {
                throw ValidationException::withMessages([
                    'passengers' => "Passenger count cannot exceed the {$airframe->name}'s capacity of {$airframe->passenger_capacity}.",
                ]);
            }

            $passengers = (int) $passengers;
            $cargoLbs = null;
        }

        $pirep = Pirep::query()->create([
            'pilot_id' => $pilot->id,
            'pilot_name' => $pilot->name,
            'pilot_email' => $pilot->email,
            'booking_id' => $booking?->id,
            'schedule_id' => $schedule?->id,
            'schedule_fare_id' => $fareId,
            'fare_name' => $fareName,
            'fare_price' => $farePrice,
            'flight_type' => $effectiveType,
            'cargo_lbs' => $cargoLbs,
            'flight_number' => $flightNumber,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'flight_date' => $data['flight_date'],
            'flight_time_minutes' => $data['flight_time_minutes'],
            'distance_nm' => $data['distance_nm'],
            'passengers' => $passengers,
            'cruise_altitude_ft' => $data['cruise_altitude_ft'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'status' => Pirep::STATUS_PENDING,
            'source' => 'manual',
            'submitted_at' => now(),
        ]);

        if ($booking !== null) {
            $booking->forceFill(['pirep_id' => $pirep->id])->save();
        }

        return redirect()
            ->route('pireps.create', $booking !== null ? ['booking' => $booking->reference] : [])
            ->with('pirep_submitted', $pirep->reference)
            ->with('success', "PIREP {$pirep->reference} was submitted for review.");
    }
}
