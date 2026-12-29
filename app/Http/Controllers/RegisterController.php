<?php

namespace App\Http\Controllers;

use App\Models\Pilot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (current_pilot() !== null) {
            return redirect()->route('pilot.dashboard');
        }

        return view('pages.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('pilots', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Enter your full name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'An account with that email address already exists. Sign in instead.',
            'password.required' => 'Choose a password.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters for the password.',
        ], [
            'name' => 'full name',
            'email' => 'email address',
            'password' => 'password',
        ]);

        $pilot = Pilot::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
            'is_admin' => false,
        ]);

        Auth::guard('pilot')->login($pilot);
        $request->session()->regenerate();
        $request->session()->forget('admin.view_as_user');

        return redirect()
            ->route('pilot.dashboard')
            ->with('success', 'Welcome to '.setting('airline.name', 'the airline').'! Your pilot account is ready.');
    }
}
