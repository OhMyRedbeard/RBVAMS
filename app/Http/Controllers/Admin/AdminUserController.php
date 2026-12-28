<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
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
        $admins = User::query()->orderBy('name')->get();

        return view('admin::admins.index', compact('admins'));
    }

    public function create(): View
    {
        return view('admin::admins.form', ['admin' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        User::query()->create($data);

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "{$data['name']} can now sign in to the admin panel.");
    }

    public function edit(User $admin): View
    {
        return view('admin::admins.form', compact('admin'));
    }

    public function update(Request $request, User $admin): RedirectResponse
    {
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

    public function destroy(Request $request, User $admin): RedirectResponse
    {
        if ($admin->is($request->user())) {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'You cannot remove your own account.');
        }

        if (User::query()->count() <= 1) {
            return redirect()
                ->route('admin.admins.index')
                ->with('error', 'At least one administrator account must remain.');
        }

        $name = $admin->name;
        $admin->delete();

        return redirect()
            ->route('admin.admins.index')
            ->with('success', "{$name}'s administrator account was removed.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $admin = null): array
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $passwordRules = $admin === null
            ? ['required', 'string', 'confirmed', Password::min(8)]
            : ['nullable', 'string', 'confirmed', Password::min(8)];

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin?->id)],
            'password' => $passwordRules,
        ], [
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters for the password.',
        ], [
            'name' => 'name',
            'email' => 'email address',
            'password' => 'password',
        ]);
    }
}
