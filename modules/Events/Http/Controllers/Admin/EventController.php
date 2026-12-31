<?php

namespace Modules\Events\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirframeType;
use App\Models\Airport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Events\Models\Event;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->withCount('rsvps')
            ->with(['departureAirport', 'arrivalAirport', 'airframeType'])
            ->orderByDesc('starts_at')
            ->paginate(15);

        return view('events::admin.index', compact('events'));
    }

    public function create(): View
    {
        return view('events::admin.form', [
            'event' => new Event,
            'airports' => $this->airports(),
            'airframes' => $this->airframes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $event = Event::query()->create($data + ['slug' => $this->uniqueSlug($request)]);

        return redirect()
            ->route('admin.events.index')
            ->with('success', $event->title.' was published. '.($event->is_published ? 'It is live on the public events page.' : 'It is saved as a draft.'));
    }

    public function edit(Event $event): View
    {
        $event->load(['departureAirport', 'arrivalAirport', 'airframeType', 'rsvps' => fn ($query) => $query->orderByDesc('created_at')]);

        return view('events::admin.form', [
            'event' => $event,
            'airports' => $this->airports(),
            'airframes' => $this->airframes(),
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $data = $this->validated($request);
        $event->update($data + ['slug' => $this->uniqueSlug($request, $event)]);

        return redirect()
            ->route('admin.events.index')
            ->with('success', $event->title.' was updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $title = $event->title;
        $event->delete();

        return redirect()
            ->route('admin.events.index')
            ->with('success', $title.' was deleted.');
    }

    /**
     * @return Collection<int, Airport>
     */
    private function airports()
    {
        return Airport::query()->orderBy('icao')->get();
    }

    /**
     * @return Collection<int, AirframeType>
     */
    private function airframes()
    {
        return AirframeType::query()->orderBy('manufacturer')->orderBy('name')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $request->merge([
            'airframe_type_id' => $request->filled('airframe_type_id') ? $request->input('airframe_type_id') : null,
            'is_published' => $request->boolean('is_published'),
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:150'],
            'departure_airport_id' => ['nullable', 'required_with:arrival_airport_id', 'integer', 'exists:airports,id'],
            'arrival_airport_id' => ['nullable', 'required_with:departure_airport_id', 'integer', 'different:departure_airport_id', 'exists:airports,id'],
            'airframe_type_id' => ['nullable', 'integer', 'exists:airframe_types,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_published' => ['boolean'],
        ], [
            'departure_airport_id.required_with' => 'Choose a departure airport when a route is part of the event.',
            'arrival_airport_id.required_with' => 'Choose an arrival airport when a route is part of the event.',
            'arrival_airport_id.different' => 'The departure and arrival airports must be different.',
            'airframe_type_id.exists' => 'That aircraft is not in the fleet.',
            'ends_at.after_or_equal' => 'The end time must be on or after the start time.',
            'starts_at.required' => 'Enter the date and time the event starts.',
        ], [
            'title' => 'event title',
            'summary' => 'short summary',
            'description' => 'description',
            'location' => 'location',
            'departure_airport_id' => 'departure airport',
            'arrival_airport_id' => 'arrival airport',
            'airframe_type_id' => 'aircraft',
            'starts_at' => 'start date and time',
            'ends_at' => 'end date and time',
            'is_published' => 'published status',
        ]);
    }

    private function uniqueSlug(Request $request, ?Event $ignore = null): string
    {
        $requested = Str::slug((string) $request->input('slug'));
        $base = $requested !== '' ? $requested : Str::slug((string) $request->input('title'));
        $base = $base !== '' ? $base : 'event';
        $slug = $base;
        $counter = 2;

        while (
            Event::query()
                ->where('slug', $slug)
                ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return Str::limit($slug, 170, '');
    }
}
