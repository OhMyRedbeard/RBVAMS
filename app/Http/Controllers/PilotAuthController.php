<?php

namespace App\Http\Controllers;

use App\Models\Pilot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PilotAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        $pilot = current_pilot();

        if ($pilot !== null && $pilot->is_active) {
            return redirect()->route('pilot.dashboard');
        }

        return view('pages.pilot-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Enter your pilot email address.',
            'email.email' => 'Enter a valid email address.',
            'password.required' => 'Enter your password.',
        ], [
            'email' => 'email address',
            'password' => 'password',
        ]);

        $remember = $request->boolean('remember');
        $throttleKey = Str::transliterate($credentials['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ]);
        }

        if (Auth::guard('pilot')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $request->session()->forget('admin.view_as_user');

            return redirect()->intended(route('pilot.dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        $pilot = Pilot::query()->where('email', $credentials['email'])->first();

        if ($pilot !== null && ! $pilot->is_active && Hash::check($credentials['password'], $pilot->password)) {
            return back()
                ->withErrors(['email' => 'This pilot account is inactive. Contact an airline administrator.'])
                ->onlyInput('email');
        }

        return back()
            ->withErrors(['email' => 'Those credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('pilot')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been signed out.');
    }
}
