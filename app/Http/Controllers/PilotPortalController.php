<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use App\Services\PilotService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PilotPortalController extends Controller
{
    public function dashboard(PilotService $pilots): View
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();
        $stats = $pilots->statsForPilot($pilot);
        $bookings = Booking::query()
            ->where('pilot_id', $pilot->id)
            ->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeClass', 'scheduleFare', 'pirep'])
            ->latest()
            ->limit(5)
            ->get();
        $unflownCount = Booking::query()->where('pilot_id', $pilot->id)->unflown()->count();
        $recentPireps = Pirep::query()
            ->where('pilot_id', $pilot->id)
            ->with(['departureAirport', 'arrivalAirport'])
            ->latest()
            ->limit(5)
            ->get();

        return view('pages.pilot-dashboard', compact('pilot', 'stats', 'bookings', 'unflownCount', 'recentPireps'));
    }

    public function bookings(): View
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();
        $bookings = Booking::query()
            ->where('pilot_id', $pilot->id)
            ->with(['schedule.departureAirport', 'schedule.arrivalAirport', 'airframeType', 'airframeClass', 'scheduleFare', 'pirep'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('pages.pilot-bookings', compact('pilot', 'bookings'));
    }

    public function regenerateApiKey(): RedirectResponse
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();
        $pilot->regenerateApiKey();

        return redirect()
            ->back()
            ->with('success', 'Your API key was regenerated. The old key no longer works.');
    }

    public function editProfile(): View
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

        return view('pages.pilot-profile', compact('pilot'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var Pilot $pilot */
        $pilot = Auth::guard('pilot')->user();

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('pilots', 'email')->ignore($pilot->id)],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'That email address is already used by another pilot account.',
            'current_password.required_with' => 'Enter your current password to choose a new one.',
        ], [
            'name' => 'full name',
            'email' => 'email address',
            'current_password' => 'current password',
            'password' => 'new password',
        ]);

        if (! empty($data['password']) && ! Hash::check((string) ($data['current_password'] ?? ''), $pilot->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $pilot->name = trim($data['name']);
        $pilot->email = $data['email'];

        if (! empty($data['password'])) {
            $pilot->password = $data['password'];
        }

        $pilot->save();

        return redirect()
            ->route('pilot.profile.edit')
            ->with('success', 'Your pilot profile was updated.');
    }
}
