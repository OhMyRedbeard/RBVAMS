<?php

namespace Modules\Destinations\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Destinations\Models\DestinationMonth;

class DestinationController extends Controller
{
    public function index(): View
    {
        $destinations = DestinationMonth::query()
            ->with('airport')
            ->orderByDesc('year')
            ->orderBy('month')
            ->paginate(24);

        return view('destinations::admin.index', compact('destinations'));
    }

    public function create(): View
    {
        return view('destinations::admin.form', [
            'destination' => new DestinationMonth([
                'year' => (int) now()->year,
                'month' => (int) now()->month,
            ]),
            'airports' => $this->airports(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $destination = DestinationMonth::query()->create($data);

        $destination->loadMissing('airport');

        return redirect()
            ->route('admin.destinations.index')
            ->with('success', $destination->airport->icao.' is the destination for '.$destination->monthLabel().'.');
    }

    public function edit(DestinationMonth $destination): View
    {
        return view('destinations::admin.form', [
            'destination' => $destination,
            'airports' => $this->airports(),
        ]);
    }

    public function update(Request $request, DestinationMonth $destination): RedirectResponse
    {
        $data = $this->validated($request, $destination);
        $destination->update($data);
        $destination->loadMissing('airport');

        return redirect()
            ->route('admin.destinations.index')
            ->with('success', $destination->airport->icao.' is now the destination for '.$destination->monthLabel().'.');
    }

    public function destroy(DestinationMonth $destination): RedirectResponse
    {
        $label = $destination->monthLabel();
        $destination->delete();

        return redirect()
            ->route('admin.destinations.index')
            ->with('success', 'The '.$label.' destination was removed.');
    }

    /**
     * @return Collection<int, Airport>
     */
    private function airports()
    {
        return Airport::query()->orderBy('icao')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?DestinationMonth $ignore = null): array
    {
        $request->merge([
            'year' => $request->filled('year') ? trim((string) $request->input('year')) : $request->input('year'),
            'note' => $request->filled('note') ? trim((string) $request->input('note')) : null,
        ]);

        $year = (int) $request->input('year');

        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('destination_months', 'month')
                    ->where(fn ($query) => $query->where('year', $year))
                    ->ignore($ignore?->id),
            ],
            'airport_id' => ['required', 'integer', 'exists:airports,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'year.min' => 'Enter a year from 2000 to 2100.',
            'year.max' => 'Enter a year from 2000 to 2100.',
            'month.between' => 'Choose a month from the list.',
            'month.unique' => 'A destination is already set for that month. Edit the existing destination instead.',
            'airport_id.exists' => 'Choose a destination airport from the airport list.',
        ], [
            'year' => 'year',
            'month' => 'month',
            'airport_id' => 'destination airport',
            'note' => 'note',
        ]);

        $data['year'] = (int) $data['year'];
        $data['month'] = (int) $data['month'];
        $data['note'] = isset($data['note']) && trim((string) $data['note']) !== '' ? trim((string) $data['note']) : null;

        return $data;
    }
}
