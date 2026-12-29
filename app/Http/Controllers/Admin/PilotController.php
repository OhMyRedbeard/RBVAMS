<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pilot;
use App\Models\Pirep;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PilotController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $pilots = Pilot::query()
            ->withCount(['pireps', 'bookings'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin::pilots.index', compact('pilots', 'search'));
    }

    public function create(): View
    {
        return view('admin::pilots.form', ['pilot' => new Pilot]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $pilot = Pilot::query()->create($data);

        return redirect()
            ->route('admin.pilots.edit', $pilot)
            ->with('success', "Pilot {$pilot->name} was added. Share their sign-in details and API key securely.");
    }

    public function edit(Pilot $pilot): View
    {
        $pilot->loadCount(['pireps', 'bookings']);

        return view('admin::pilots.form', compact('pilot'));
    }

    public function update(Request $request, Pilot $pilot): RedirectResponse
    {
        $data = $this->validated($request, $pilot);

        if ($pilot->is($request->user()) && ! $data['is_active']) {
            return redirect()
                ->route('admin.pilots.edit', $pilot)
                ->withErrors(['is_active' => 'You cannot deactivate your own account.'])
                ->withInput();
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $pilot->update($data);

        return redirect()
            ->route('admin.pilots.edit', $pilot)
            ->with('success', "{$pilot->name}'s pilot account was updated.");
    }

    public function destroy(Request $request, Pilot $pilot): RedirectResponse
    {
        if ($pilot->is_admin) {
            return redirect()
                ->route('admin.pilots.index')
                ->with('error', 'Administrator accounts are managed under Administrators. Remove admin access there first.');
        }

        if ($pilot->is($request->user())) {
            return redirect()
                ->route('admin.pilots.index')
                ->with('error', 'You cannot remove your own account.');
        }

        $name = $pilot->name;

        DB::transaction(function () use ($pilot): void {
            Pirep::query()->where('pilot_id', $pilot->id)->update(['pilot_id' => null]);
            Booking::query()->where('pilot_id', $pilot->id)->update(['pilot_id' => null]);
            DB::table('event_rsvps')->where('pilot_id', $pilot->id)->update(['pilot_id' => null]);
            $pilot->delete();
        });

        return redirect()
            ->route('admin.pilots.index')
            ->with('success', "{$name}'s pilot account was removed. Past PIREPs and bookings were kept.");
    }

    public function regenerateApiKey(Pilot $pilot): RedirectResponse
    {
        $pilot->regenerateApiKey();

        return redirect()
            ->route('admin.pilots.edit', $pilot)
            ->with('success', 'API key regenerated. The old key no longer works for WingACARS.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Pilot $pilot = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'is_active' => $request->boolean('is_active'),
        ]);

        $passwordRules = $pilot === null
            ? ['required', 'string', 'min:8', 'max:255', 'confirmed']
            : ['nullable', 'string', 'min:8', 'max:255', 'confirmed'];

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('pilots', 'email')->ignore($pilot?->id)],
            'password' => $passwordRules,
            'is_active' => ['boolean'],
        ], [
            'email.unique' => 'That email address already belongs to another pilot account.',
            'password.min' => 'Use at least 8 characters for the pilot password.',
            'password.confirmed' => 'The password confirmation does not match.',
        ], [
            'name' => 'pilot name',
            'email' => 'email address',
            'password' => 'password',
            'is_active' => 'account status',
        ]);
    }
}
