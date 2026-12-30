<?php

namespace App\Http\Controllers;

use App\Models\AirframeClass;
use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Models\Schedule;
use App\Support\Weight;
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
        $airframes = AirframeType::query()->with('classes')->orderBy('manufacturer')->orderBy('name')->get();
        $airports = Airport::query()->orderBy('icao')->get();

        $bookings = Booking::query()
            ->where('pilot_id', $pilot->id)
            ->unflown()
            ->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType.classes', 'airframeClass', 'scheduleFare'])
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
        $selectedClassId = (string) old('airframe_class_id', $selectedBooking?->airframe_class_id ?? $request->query('airframe_class_id', ''));

        $departureAirport = $airports->firstWhere('icao', $selectedDeparture);
        $arrivalAirport = $airports->firstWhere('icao', $selectedArrival);
        $selectedAirframeModel = $airframes->firstWhere('id', (int) $selectedAirframe);
        $schedule = null;
        $effectiveType = 'passenger';

        if ($selectedBooking !== null) {
            $schedule = $selectedBooking->schedule;
            $effectiveType = $selectedBooking->fare_type ?: ($schedule?->flight_type ?: ($selectedAirframeModel?->type ?? 'passenger'));
        } elseif ($departureAirport !== null && $arrivalAirport !== null && $departureAirport->id !== $arrivalAirport->id) {
            $schedule = Schedule::query()
                ->where('departure_airport_id', $departureAirport->id)
                ->where('arrival_airport_id', $arrivalAirport->id)
                ->first();
        }

        if ($selectedBooking === null) {
            if ($selectedAirframeModel !== null) {
                $effectiveType = $selectedAirframeModel->type;
            } elseif ($schedule !== null) {
                $effectiveType = $schedule->flight_type ?: 'passenger';
            } else {
                $effectiveType = in_array(old('flight_type', 'passenger'), ['passenger', 'cargo'], true)
                    ? (string) old('flight_type', 'passenger')
                    : 'passenger';
            }
        }

        $bookingUnit = $selectedBooking !== null && in_array($selectedBooking->fare_unit, ['kg', 'lbs'], true)
            ? $selectedBooking->fare_unit
            : null;
        $weightUnitLabel = Weight::label($bookingUnit ?? $selectedAirframeModel?->weightUnit());

        return view('pages.pirep-create', compact(
            'airframes',
            'airports',
            'pilot',
            'bookings',
            'selectedBooking',
            'selectedAirframe',
            'selectedClassId',
            'selectedDeparture',
            'selectedArrival',
            'defaultFlightNumber',
            'defaultDistance',
            'schedule',
            'effectiveType',
            'weightUnitLabel',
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
            'airframe_class_id' => ['nullable', 'integer', 'exists:airframe_classes,id'],
            'departure' => ['required', 'string', 'size:4', 'exists:airports,icao'],
            'arrival' => ['required', 'string', 'size:4', 'exists:airports,icao', 'different:departure'],
            'flight_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'flight_time_minutes' => ['required', 'integer', 'min:1', 'max:3000'],
            'distance_nm' => ['required', 'integer', 'min:1', 'max:20000'],
            'passengers' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'cargo_weight' => ['nullable', 'integer', 'min:0', 'max:'.Weight::MAX_LBS],
            'cruise_altitude_ft' => ['nullable', 'integer', 'min:500', 'max:60000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'flight_type' => ['nullable', 'in:passenger,cargo'],
        ], [
            'flight_number.regex' => 'Use letters, numbers and hyphens only for the flight number.',
            'airframe_type_id.required' => 'Select the airframe type you flew.',
            'airframe_type_id.exists' => 'That airframe type is not in the fleet.',
            'airframe_class_id.exists' => 'That fare class was not found on the selected airframe.',
            'departure.required' => 'Select the departure airport.',
            'departure.exists' => 'That departure airport is not in the airport list.',
            'arrival.required' => 'Select the arrival airport.',
            'arrival.exists' => 'That arrival airport is not in the airport list.',
            'arrival.different' => 'The departure and arrival airports must be different.',
            'flight_date.before_or_equal' => 'The flight date cannot be in the future.',
            'flight_date.after_or_equal' => 'Enter a flight date from 2000 or later.',
            'booking_id.exists' => 'That booking was not found.',
            'cargo_weight.integer' => 'Enter the cargo weight as a whole number.',
            'cargo_weight.max' => 'Cargo weight is too large.',
        ], [
            'booking_id' => 'booking',
            'flight_number' => 'flight number',
            'airframe_type_id' => 'airframe type',
            'airframe_class_id' => 'fare class',
            'flight_date' => 'flight date',
            'flight_time_minutes' => 'flight time',
            'distance_nm' => 'distance',
            'cruise_altitude_ft' => 'cruise altitude',
            'passengers' => 'passenger count',
            'cargo_weight' => 'cargo weight',
            'flight_type' => 'flight type',
        ]);

        $airframe = AirframeType::query()->with('classes')->findOrFail($data['airframe_type_id']);
        $departure = Airport::query()->where('icao', $data['departure'])->firstOrFail();
        $arrival = Airport::query()->where('icao', $data['arrival'])->firstOrFail();
        $booking = null;
        $schedule = null;
        $class = null;
        $fareCode = null;
        $fareName = null;
        $farePrice = null;
        $fareUnit = null;
        $classCapacity = null;
        $effectiveType = 'passenger';

        if (! empty($data['booking_id'])) {
            $booking = Booking::query()->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeClass', 'pirep'])->find($data['booking_id']);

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
            $class = $booking->airframeClass;
            $fareCode = $booking->fare_code ?: $class?->code;
            $fareName = $booking->fare_name ?: $class?->name;
            $farePrice = $booking->fare_price ?? $class?->price;
            $fareUnit = $booking->fare_unit ?: ($effectiveType === 'cargo' ? '100lbs' : 'seat');
            $classCapacity = $booking->class_capacity;
            $flightNumber = $booking->flight_number;
        } else {
            $schedule = Schedule::query()
                ->where('departure_airport_id', $departure->id)
                ->where('arrival_airport_id', $arrival->id)
                ->first();

            if ($schedule !== null) {
                $routeType = $schedule->flight_type ?: 'passenger';

                if ($airframe->type !== $routeType) {
                    throw ValidationException::withMessages([
                        'airframe_type_id' => "This route is a {$schedule->flight_type_label} schedule. Choose a ".($routeType === 'cargo' ? 'cargo' : 'passenger').' aircraft type.',
                    ]);
                }

                $effectiveType = $routeType;
            } else {
                $effectiveType = $airframe->type;
            }

            $requestedClassId = $data['airframe_class_id'] ?? null;

            if ($requestedClassId === null) {
                throw ValidationException::withMessages(['airframe_class_id' => 'Select a fare class for the selected airframe.']);
            }

            $class = AirframeClass::query()
                ->where('id', $requestedClassId)
                ->where('airframe_type_id', $airframe->id)
                ->first();

            if ($class === null || $class->type !== $effectiveType) {
                throw ValidationException::withMessages(['airframe_class_id' => 'Select a fare class that belongs to the selected airframe and flight type.']);
            }

            $fareCode = $class->code;
            $fareName = $class->name;
            $farePrice = (string) $class->price;
            $fareUnit = $class->unit();
            $classCapacity = $airframe->totalCapacity();
            $flightNumber = $data['flight_number'];
        }

        // Capacity is a total per airframe, not a per-class limit. A booking
        // keeps the snapshot taken when it was made; otherwise use the airframe.
        $classCapacity = (int) (($booking?->class_capacity) ?: $airframe->totalCapacity());

        if ($effectiveType === 'cargo') {
            if (! $airframe->isCargo()) {
                throw ValidationException::withMessages([
                    'airframe_type_id' => 'The selected airframe is a passenger aircraft with no cargo class. Choose a cargo aircraft.',
                ]);
            }

            $maxLbs = $classCapacity;

            if ($maxLbs < 1) {
                throw ValidationException::withMessages([
                    'airframe_type_id' => 'The selected airframe has no cargo capacity configured. Set it in Admin → Fleet.',
                ]);
            }

            $cargoUnit = $booking !== null && in_array($booking->fare_unit, ['kg', 'lbs'], true)
                ? $booking->fare_unit
                : $airframe->weightUnit();
            $cargoInput = $data['cargo_weight'] ?? null;

            if ($cargoInput === null || (int) $cargoInput < 1) {
                throw ValidationException::withMessages(['cargo_weight' => 'Enter the cargo weight carried in '.Weight::label($cargoUnit).'.']);
            }

            $cargoLbs = Weight::toLbs((int) $cargoInput, $cargoUnit);

            if ($cargoLbs > $maxLbs) {
                throw ValidationException::withMessages([
                    'cargo_weight' => 'Cargo weight cannot exceed the aircraft capacity of '.weight($maxLbs, $cargoUnit).'.',
                ]);
            }

            $passengers = 0;
            $cargoLbs = max(1, $cargoLbs);
        } else {
            if ($airframe->isCargo()) {
                throw ValidationException::withMessages([
                    'airframe_type_id' => 'The selected airframe is a cargo aircraft with no passenger seats. Choose a passenger aircraft.',
                ]);
            }

            $maxSeats = $classCapacity;
            $passengers = $data['passengers'] ?? null;

            if ($passengers === null || (int) $passengers < 1) {
                throw ValidationException::withMessages(['passengers' => 'Enter the number of passengers carried.']);
            }

            if ((int) $passengers > $maxSeats) {
                throw ValidationException::withMessages([
                    'passengers' => "Passenger count cannot exceed the aircraft capacity of {$maxSeats} seats.",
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
            'airframe_class_id' => $class?->id,
            'fare_code' => $fareCode,
            'fare_name' => $fareName,
            'fare_price' => $farePrice,
            'fare_unit' => $fareUnit,
            'class_capacity' => $classCapacity,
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
