<?php

namespace Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Events\Models\Event;
use Modules\Events\Models\EventRsvp;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->published()
            ->withCount('rsvps')
            ->with(['departureAirport', 'arrivalAirport', 'airframeType'])
            ->orderBy('starts_at')
            ->get();

        $upcoming = $events->filter(fn (Event $event): bool => $event->isUpcoming())->values();
        $past = $events->reject(fn (Event $event): bool => $event->isUpcoming())
            ->sortByDesc('starts_at')
            ->values();

        return view('events::index', compact('upcoming', 'past'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->is_published, 404);

        $event->load(['departureAirport', 'arrivalAirport', 'airframeType'])->loadCount('rsvps');

        $hasSchedule = false;

        if ($event->hasRoute()) {
            $hasSchedule = Schedule::query()
                ->where('departure_airport_id', $event->departure_airport_id)
                ->where('arrival_airport_id', $event->arrival_airport_id)
                ->exists();
        }

        $rsvps = $event->rsvps()->orderBy('pilot_name')->get();
        $currentPilot = current_pilot();
        $myRsvp = null;

        if ($currentPilot !== null) {
            $myRsvp = $rsvps->first(fn (EventRsvp $rsvp): bool => (int) $rsvp->pilot_id === (int) $currentPilot->id);
        }

        return view('events::show', compact('event', 'hasSchedule', 'rsvps', 'currentPilot', 'myRsvp'));
    }

    public function rsvp(Event $event): RedirectResponse
    {
        abort_unless($event->is_published, 404);

        $pilot = Auth::guard('pilot')->user();

        if ($pilot === null) {
            return redirect()->route('pilot.login');
        }

        if (! $event->isUpcoming()) {
            return redirect()
                ->route('events.show', $event)
                ->withErrors(['rsvp' => 'This event has already ended. RSVPs are closed.']);
        }

        // RSVPs belong to pilot accounts. Email addresses are kept only as a
        // display snapshot and are never used to match a pilot.
        $existing = EventRsvp::query()
            ->where('event_id', $event->id)
            ->where('pilot_id', $pilot->id)
            ->first();

        if ($existing !== null) {
            $existing->forceFill([
                'pilot_id' => $pilot->id,
                'pilot_name' => $pilot->name,
                'pilot_email' => mb_strtolower(trim((string) $pilot->email)),
            ])->save();
        } else {
            EventRsvp::query()->create([
                'event_id' => $event->id,
                'pilot_id' => $pilot->id,
                'pilot_name' => $pilot->name,
                'pilot_email' => mb_strtolower(trim((string) $pilot->email)),
            ]);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('rsvp_success', 'You are on the list for '.$event->title.'. See you in the skies!');
    }
}
