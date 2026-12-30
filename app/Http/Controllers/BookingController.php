<?php

namespace App\Http\Controllers;

use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Schedule;
use App\Services\SimBriefService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator as ValidationValidator;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $airframes = AirframeType::query()->orderBy('manufacturer')->orderBy('name')->get();
        $airports = Airport::query()->orderBy('icao')->get();

        $search = null;
        $searchError = null;

        if ($request->filled(['airframe_type_id', 'departure', 'arrival'])) {
            $validator = $this->makeSearchValidator($request);

            if ($validator->fails()) {
                $searchError = $validator->errors()->first();
            } else {
                $search = $this->resolveSearch($validator->validated());
            }
        }

        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

        return view('pages.book', compact('airframes', 'airports', 'search', 'searchError', 'pilot'));
    }

    public function storeCustom(Request $request): RedirectResponse
    {
        $request->merge([
            'custom_flight_number' => Str::upper(trim((string) $request->input('custom_flight_number'))),
            'custom_departure' => Str::upper(trim((string) $request->input('custom_departure'))),
            'custom_arrival' => Str::upper(trim((string) $request->input('custom_arrival'))),
        ]);

        $fields = [
            'custom_airframe_type_id',
            'custom_flight_number',
            'custom_departure',
            'custom_arrival',
            'custom_distance_nm',
        ];

        $backWithErrors = fn ($errors): RedirectResponse => redirect()
            ->to(route('book.index').'#custom-flight')
            ->withErrors($errors)
            ->withInput($request->only($fields));

        $validator = Validator::make(
            $request->only($fields),
            [
                'custom_airframe_type_id' => ['required', 'integer', 'exists:airframe_types,id'],
                'custom_flight_number' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9-]*\d$/'],
                'custom_departure' => ['required', 'string', 'size:4', 'exists:airports,icao'],
                'custom_arrival' => ['required', 'string', 'size:4', 'exists:airports,icao', 'different:custom_departure'],
                'custom_distance_nm' => ['required', 'integer', 'min:1', 'max:20000'],
            ],
            [
                'custom_airframe_type_id.required' => 'Select an aircraft from the fleet.',
                'custom_airframe_type_id.exists' => 'That aircraft is not in the fleet.',
                'custom_flight_number.required' => 'Enter a flight number.',
                'custom_flight_number.regex' => 'Use letters, numbers and hyphens, and end the flight number with numbers (for example RBV900).',
                'custom_departure.required' => 'Select a departure airport.',
                'custom_departure.exists' => 'That departure airport is not in the airport list.',
                'custom_arrival.required' => 'Select an arrival airport.',
                'custom_arrival.exists' => 'That arrival airport is not in the airport list.',
                'custom_arrival.different' => 'The departure and arrival airports must be different.',
                'custom_distance_nm.required' => 'Enter the route distance in nautical miles.',
                'custom_distance_nm.min' => 'Enter a distance of at least 1 nm.',
                'custom_distance_nm.max' => 'Enter a distance of 20,000 nm or less.',
            ],
            [
                'custom_airframe_type_id' => 'aircraft',
                'custom_flight_number' => 'flight number',
                'custom_departure' => 'departure airport',
                'custom_arrival' => 'arrival airport',
                'custom_distance_nm' => 'distance',
            ],
        );

        if ($validator->fails()) {
            return $backWithErrors($validator);
        }

        $data = $validator->validated();
        $airframe = AirframeType::query()->findOrFail($data['custom_airframe_type_id']);
        $departure = Airport::query()->where('icao', $data['custom_departure'])->firstOrFail();
        $arrival = Airport::query()->where('icao', $data['custom_arrival'])->firstOrFail();
        $distance = (int) $data['custom_distance_nm'];

        if ($distance > (int) $airframe->range_nm) {
            return $backWithErrors(['custom_distance_nm' => 'This route is too long for the selected aircraft. Choose another aircraft or a shorter distance.']);
        }

        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $data['custom_flight_number'],
            'schedule_id' => null,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'distance_nm' => $distance,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_type' => $airframe->type,
        ]);

        return redirect()
            ->route('book.show', $booking->reference)
            ->with('success', "Custom flight {$booking->reference} is confirmed. It is now available as a bid in WingACARS.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = $this->makeSearchValidator($request);

        if ($validator->fails()) {
            return redirect()->route('book.index')->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $search = $this->resolveSearch($data);
        $query = [
            'airframe_type_id' => $data['airframe_type_id'],
            'departure' => $data['departure'],
            'arrival' => $data['arrival'],
        ];

        /** @var Schedule|null $schedule */
        $schedule = $search['schedule'];
        $airframe = $search['airframe'];
        $departure = $search['departure'];
        $arrival = $search['arrival'];

        if ($schedule === null) {
            return redirect()
                ->route('book.index', $query)
                ->withInput()
                ->withErrors(['booking' => "There is no scheduled flight from {$departure->icao} to {$arrival->icao} yet. Schedules are created when a PIREP for the route is approved."]);
        }

        if (! $search['within_range']) {
            return redirect()
                ->route('book.index', $query)
                ->withInput()
                ->withErrors(['booking' => sprintf(
                    'The %s has a published range of %s nm. This route is %s nm, so choose another airframe type.',
                    $airframe->full_name,
                    number_format($airframe->range_nm),
                    number_format($schedule->distance_nm),
                )]);
        }

        if (! $search['type_matches']) {
            $message = $schedule->isCargo()
                ? "The {$airframe->full_name} is a passenger aircraft. Choose a cargo aircraft type."
                : "The {$airframe->full_name} is a cargo aircraft. Choose a passenger aircraft type.";

            return redirect()
                ->route('book.index', $query)
                ->withInput()
                ->withErrors(['booking' => $message]);
        }

        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'flight_type' => $schedule->flight_type,
        ]);

        return redirect()
            ->route('book.show', $booking->reference)
            ->with('success', "Booking {$booking->reference} is confirmed. It is now available as a bid in WingACARS.");
    }

    public function show(Booking $booking, SimBriefService $simBrief): View
    {
        abort_unless((int) $booking->pilot_id === (int) Auth::guard('pilot')->id(), 404);

        $booking->load(['departureAirport', 'arrivalAirport', 'airframeType', 'pirep', 'pilot']);

        $simbrief = ! $booking->isFlown() ? $simBrief->dispatchFor($booking) : null;

        return view('pages.booking-confirmed', compact('booking', 'simbrief'));
    }

    public function simbriefCallback(Request $request, Booking $booking, SimBriefService $simBrief): RedirectResponse
    {
        abort_unless((int) $booking->pilot_id === (int) Auth::guard('pilot')->id(), 404);

        $ofpId = trim((string) $request->query('ofp_id', ''));

        if (! preg_match('/^\d{10}_[A-Za-z0-9]{10}$/', $ofpId)) {
            return redirect()
                ->route('book.show', $booking->reference)
                ->with('error', 'SimBrief did not return a valid flight plan reference.');
        }

        if (! $simBrief->enabled()) {
            return redirect()
                ->route('book.show', $booking->reference)
                ->with('error', 'SimBrief integration is not configured.');
        }

        $result = $simBrief->syncBooking($booking, $ofpId);

        if ($result['available']) {
            return redirect()
                ->route('book.show', $booking->reference)
                ->with('success', 'SimBrief briefing saved.');
        }

        return redirect()
            ->route('book.show', $booking->reference)
            ->with('warning', 'SimBrief reference saved, but the briefing was not ready yet. Try reloading the briefing in a moment.');
    }

    private function makeSearchValidator(Request $request): ValidationValidator
    {
        $request->merge([
            'departure' => strtoupper(trim((string) $request->input('departure'))),
            'arrival' => strtoupper(trim((string) $request->input('arrival'))),
        ]);

        return Validator::make(
            $request->only(['airframe_type_id', 'departure', 'arrival']),
            [
                'airframe_type_id' => ['required', 'integer', 'exists:airframe_types,id'],
                'departure' => ['required', 'string', 'size:4', 'exists:airports,icao'],
                'arrival' => ['required', 'string', 'size:4', 'exists:airports,icao', 'different:departure'],
            ],
            [
                'airframe_type_id.required' => 'Select an airframe type from the fleet.',
                'airframe_type_id.exists' => 'That airframe type is not in the fleet.',
                'departure.required' => 'Select a departure airport.',
                'departure.exists' => 'That departure airport is not in the airport list.',
                'arrival.required' => 'Select an arrival airport.',
                'arrival.exists' => 'That arrival airport is not in the airport list.',
                'arrival.different' => 'The departure and arrival airports must be different.',
            ],
        );
    }

    /**
     * @param  array{airframe_type_id: int|string, departure: string, arrival: string}  $data
     * @return array{airframe: AirframeType, departure: Airport, arrival: Airport, schedule: Schedule|null, within_range: bool|null, type_matches: bool}
     */
    private function resolveSearch(array $data): array
    {
        $airframe = AirframeType::query()->findOrFail($data['airframe_type_id']);
        $departure = Airport::query()->where('icao', $data['departure'])->firstOrFail();
        $arrival = Airport::query()->where('icao', $data['arrival'])->firstOrFail();

        $schedule = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->where('departure_airport_id', $departure->id)
            ->where('arrival_airport_id', $arrival->id)
            ->first();

        return [
            'airframe' => $airframe,
            'departure' => $departure,
            'arrival' => $arrival,
            'schedule' => $schedule,
            'within_range' => $schedule !== null ? $airframe->range_nm >= $schedule->distance_nm : null,
            'type_matches' => $schedule !== null && $airframe->type === $schedule->flight_type,
        ];
    }
}
