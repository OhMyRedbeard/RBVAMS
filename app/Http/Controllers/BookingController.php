<?php

namespace App\Http\Controllers;

use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Schedule;
use App\Models\ScheduleFare;
use App\Services\SimBriefService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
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

    public function store(Request $request): RedirectResponse
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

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

        if ($schedule->isCargo() && ! $airframe->hasCargoCapacity()) {
            return redirect()
                ->route('book.index', $query)
                ->withInput()
                ->withErrors(['booking' => "The {$airframe->full_name} has no cargo capacity configured. Choose another airframe type."]);
        }

        $requestedFareId = $data['schedule_fare_id'] ?? null;
        $fare = null;

        if ($requestedFareId !== null) {
            $fare = ScheduleFare::query()
                ->where('id', $requestedFareId)
                ->where('schedule_id', $schedule->id)
                ->where('type', $schedule->flight_type)
                ->first();

            if ($fare === null) {
                return redirect()
                    ->route('book.index', $query + ['schedule_fare_id' => $requestedFareId])
                    ->withInput()
                    ->withErrors(['schedule_fare_id' => 'Select a fare class for this flight.']);
            }
        } else {
            $fare = $schedule->ensureDefaultFare($schedule->flight_type);
        }

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'schedule_fare_id' => $fare->id,
            'fare_name' => $fare->name,
            'fare_price' => $fare->price,
            'fare_type' => $fare->type,
        ]);

        return redirect()
            ->route('book.show', $booking->reference)
            ->with('success', "Booking {$booking->reference} is confirmed. It is now available as a bid in WingACARS.");
    }

    public function show(Booking $booking, SimBriefService $simBrief): View
    {
        abort_unless((int) $booking->pilot_id === (int) Auth::guard('pilot')->id(), 404);

        $booking->load(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType', 'scheduleFare', 'pirep', 'pilot']);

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
            $request->only(['airframe_type_id', 'departure', 'arrival', 'schedule_fare_id']),
            [
                'airframe_type_id' => ['required', 'integer', 'exists:airframe_types,id'],
                'departure' => ['required', 'string', 'size:4', 'exists:airports,icao'],
                'arrival' => ['required', 'string', 'size:4', 'exists:airports,icao', 'different:departure'],
                'schedule_fare_id' => ['nullable', 'integer', 'exists:schedule_fares,id'],
            ],
            [
                'airframe_type_id.required' => 'Select an airframe type from the fleet.',
                'airframe_type_id.exists' => 'That airframe type is not in the fleet.',
                'departure.required' => 'Select a departure airport.',
                'departure.exists' => 'That departure airport is not in the airport list.',
                'arrival.required' => 'Select an arrival airport.',
                'arrival.exists' => 'That arrival airport is not in the airport list.',
                'arrival.different' => 'The departure and arrival airports must be different.',
                'schedule_fare_id.exists' => 'That fare class is not available for this flight.',
            ],
        );
    }

    /**
     * @param  array{airframe_type_id: int|string, departure: string, arrival: string, schedule_fare_id?: int|string|null}  $data
     * @return array{airframe: AirframeType, departure: Airport, arrival: Airport, schedule: Schedule|null, within_range: bool|null, fares: \Illuminate\Support\Collection<int, ScheduleFare>}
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

        $fares = collect();

        if ($schedule !== null) {
            $schedule->ensureDefaultFare($schedule->flight_type);
            $fares = $schedule->faresForType($schedule->flight_type);
        }

        return [
            'airframe' => $airframe,
            'departure' => $departure,
            'arrival' => $arrival,
            'schedule' => $schedule,
            'within_range' => $schedule !== null ? $airframe->range_nm >= $schedule->distance_nm : null,
            'fares' => $fares,
        ];
    }
}
