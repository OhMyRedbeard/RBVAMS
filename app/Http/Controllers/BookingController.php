<?php

namespace App\Http\Controllers;

use App\Models\AirframeClass;
use App\Models\AirframeType;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Schedule;
use App\Services\SimBriefService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $airframes = AirframeType::query()->with('classes')->orderBy('manufacturer')->orderBy('name')->get();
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

        if (! $search['type_matches']) {
            $message = $schedule->isCargo()
                ? "The {$airframe->full_name} is a passenger aircraft with no cargo class. Choose a cargo aircraft type."
                : "The {$airframe->full_name} is a cargo aircraft with no passenger seats. Choose a passenger aircraft type.";

            return redirect()
                ->route('book.index', $query)
                ->withInput()
                ->withErrors(['booking' => $message]);
        }

        /** @var Collection<int, AirframeClass> $classes */
        $classes = $search['classes'];

        if ($classes->isEmpty()) {
            return redirect()
                ->route('book.index', $query)
                ->withInput()
                ->withErrors(['booking' => "The {$airframe->full_name} has no ".($schedule->isCargo() ? 'cargo' : 'passenger').' classes configured. An administrator can set them in Admin → Fleet.']);
        }

        $requestedClassId = $data['airframe_class_id'] ?? null;
        $class = null;

        if ($requestedClassId !== null) {
            $class = $classes->firstWhere('id', (int) $requestedClassId);

            if ($class === null) {
                return redirect()
                    ->route('book.index', $query + ['airframe_class_id' => $requestedClassId])
                    ->withInput()
                    ->withErrors(['airframe_class_id' => 'Select a class that this airframe offers for this flight.']);
            }
        } else {
            $preferredCode = $schedule->isCargo() ? AirframeClass::CODE_CARGO : AirframeClass::CODE_ECONOMY;
            $class = $classes->firstWhere('code', $preferredCode) ?? $classes->first();
        }

        $booking = Booking::query()->create([
            'pilot_id' => $pilot->id,
            'flight_number' => $schedule->flight_number,
            'schedule_id' => $schedule->id,
            'airframe_type_id' => $airframe->id,
            'airframe_name' => $airframe->full_name,
            'airframe_class_id' => $class->id,
            'fare_code' => $class->code,
            'fare_name' => $class->name,
            'fare_price' => $class->price,
            'fare_type' => $schedule->flight_type,
            'fare_unit' => $class->unit(),
            'class_capacity' => $airframe->totalCapacity(),
        ]);

        return redirect()
            ->route('book.show', $booking->reference)
            ->with('success', "Booking {$booking->reference} is confirmed. It is now available as a bid in WingACARS.");
    }

    public function show(Booking $booking, SimBriefService $simBrief): View
    {
        abort_unless((int) $booking->pilot_id === (int) Auth::guard('pilot')->id(), 404);

        $booking->load(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType', 'airframeClass', 'scheduleFare', 'pirep', 'pilot']);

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
            $request->only(['airframe_type_id', 'departure', 'arrival', 'airframe_class_id']),
            [
                'airframe_type_id' => ['required', 'integer', 'exists:airframe_types,id'],
                'departure' => ['required', 'string', 'size:4', 'exists:airports,icao'],
                'arrival' => ['required', 'string', 'size:4', 'exists:airports,icao', 'different:departure'],
                'airframe_class_id' => ['nullable', 'integer', 'exists:airframe_classes,id'],
            ],
            [
                'airframe_type_id.required' => 'Select an airframe type from the fleet.',
                'airframe_type_id.exists' => 'That airframe type is not in the fleet.',
                'departure.required' => 'Select a departure airport.',
                'departure.exists' => 'That departure airport is not in the airport list.',
                'arrival.required' => 'Select an arrival airport.',
                'arrival.exists' => 'That arrival airport is not in the airport list.',
                'arrival.different' => 'The departure and arrival airports must be different.',
                'airframe_class_id.exists' => 'That fare class is not available for this flight.',
            ],
        );
    }

    /**
     * @param  array{airframe_type_id: int|string, departure: string, arrival: string, airframe_class_id?: int|string|null}  $data
     * @return array{airframe: AirframeType, departure: Airport, arrival: Airport, schedule: Schedule|null, within_range: bool|null, type_matches: bool, classes: Collection<int, AirframeClass>}
     */
    private function resolveSearch(array $data): array
    {
        $airframe = AirframeType::query()->with('classes')->findOrFail($data['airframe_type_id']);
        $departure = Airport::query()->where('icao', $data['departure'])->firstOrFail();
        $arrival = Airport::query()->where('icao', $data['arrival'])->firstOrFail();

        $schedule = Schedule::query()
            ->with(['departureAirport', 'arrivalAirport'])
            ->where('departure_airport_id', $departure->id)
            ->where('arrival_airport_id', $arrival->id)
            ->first();

        $typeMatches = $schedule !== null && $airframe->type === $schedule->flight_type;
        $classes = collect();

        if ($schedule !== null && $typeMatches) {
            $classes = $airframe->classesForType($schedule->flight_type);
        }

        return [
            'airframe' => $airframe,
            'departure' => $departure,
            'arrival' => $arrival,
            'schedule' => $schedule,
            'within_range' => $schedule !== null ? $airframe->range_nm >= $schedule->distance_nm : null,
            'type_matches' => $typeMatches,
            'classes' => $classes,
        ];
    }
}
