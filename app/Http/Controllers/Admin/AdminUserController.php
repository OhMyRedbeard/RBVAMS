<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pilot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index(): View
    {
        $admins = Pilot::query()
            ->where('is_admin', true)
            ->orderBy('name')
            ->get();

        return view('admin::admins.index', compact('admins'));
    }

    public function create(): View
    {
        return view('admin::admins.form', ['admin' => new Pilot(['is_admin' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Pilot::query()->create(array_merge($data, [
            'is_admin' => true,
            'is_active' => true,
        ]));

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "{$data['name']} can now sign in to the admin panel and pilot center.");
    }

    public function edit(Pilot $admin): View
    {
        abort_unless($admin->is_admin, 404);

        return view('admin::admins.form', compact('admin'));
    }

    public function update(Request $request, Pilot $admin): RedirectResponse
    {
        abort_unless($admin->is_admin, 404);

        $data = $this->validated($request, $admin);

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        $admin->update($data);

        $message = $admin->is($request->user())
            ? 'Your account was updated.'
            : "{$admin->name}'s account was updated.";

        return redirect()->route('admin.admins.index')->with('success', $message);
    }

    public function destroy(Request $request, Pilot $admin): RedirectResponse
    {
        abort_unless($admin->is_admin, 404);

        if ($admin->is($request->user())) {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'You cannot remove your own administrator access.');
        }

        if (Pilot::query()->where('is_admin', true)->count() <= 1) {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'At least one administrator account must remain.');
        }

        $name = $admin->name;
        $admin->forceFill(['is_admin' => false])->save();

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "Administrator access was removed from {$name}. The account can still sign in as a pilot.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Pilot $admin = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $passwordRules = $admin === null
            ? ['required', 'string', 'confirmed', Password::min(8)]
            : ['nullable', 'string', 'confirmed', Password::min(8)];

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('pilots', 'email')->ignore($admin?->id)],
            'password' => $passwordRules,
        ], [
            'email.unique' => 'That email address already belongs to another account.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters for the password.',
        ], [
            'name' => 'name',
            'email' => 'email address',
            'password' => 'password',
        ]);
    }
}
