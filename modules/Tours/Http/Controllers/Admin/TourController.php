<?php

namespace Modules\Tours\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Tours\Models\Tour;

class TourController extends Controller
{
    public function index(): View
    {
        $tours = Tour::query()
            ->withCount('legs')
            ->orderByDesc('is_featured')
            ->orderBy('title')
            ->paginate(15);

        return view('tours::admin.index', compact('tours'));
    }

    public function create(): View
    {
        return view('tours::admin.form', [
            'tour' => new Tour,
            'airports' => $this->airports(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $legs = $data['legs'];
        unset($data['legs']);

        $tour = DB::transaction(function () use ($data, $legs, $request): Tour {
            $tour = Tour::query()->create($data + ['slug' => $this->uniqueSlug($request)]);
            $this->replaceLegs($tour, $legs);

            return $tour;
        });

        return redirect()
            ->route('admin.tours.index')
            ->with('success', $tour->title.' was created with '.$tour->legs()->count().' '.\Illuminate\Support\Str::plural('leg', $tour->legs()->count()).'.');
    }

    public function edit(Tour $tour): View
    {
        $tour->load('legs');

        return view('tours::admin.form', [
            'tour' => $tour,
            'airports' => $this->airports(),
        ]);
    }

    public function update(Request $request, Tour $tour): RedirectResponse
    {
        $data = $this->validated($request);
        $legs = $data['legs'];
        unset($data['legs']);

        DB::transaction(function () use ($tour, $data, $legs, $request): void {
            $tour->update($data + ['slug' => $this->uniqueSlug($request, $tour)]);
            $tour->legs()->delete();
            $this->replaceLegs($tour, $legs);
        });

        return redirect()
            ->route('admin.tours.index')
            ->with('success', $tour->title.' was updated with '.$tour->legs()->count().' '.\Illuminate\Support\Str::plural('leg', $tour->legs()->count()).'.');
    }

    public function destroy(Tour $tour): RedirectResponse
    {
        $title = $tour->title;

        DB::transaction(function () use ($tour): void {
            $tour->legs()->delete();
            $tour->delete();
        });

        return redirect()
            ->route('admin.tours.index')
            ->with('success', $title.' was deleted.');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Airport>
     */
    private function airports()
    {
        return Airport::query()->orderBy('icao')->get();
    }

    /**
     * @param  array<int, array{departure_airport_id: int|string, arrival_airport_id: int|string, note?: ?string}>  $legs
     */
    private function replaceLegs(Tour $tour, array $legs): void
    {
        foreach (array_values($legs) as $position => $leg) {
            $tour->legs()->create([
                'position' => $position,
                'departure_airport_id' => $leg['departure_airport_id'],
                'arrival_airport_id' => $leg['arrival_airport_id'],
                'note' => isset($leg['note']) && trim((string) $leg['note']) !== '' ? trim((string) $leg['note']) : null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $request->merge([
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'difficulty' => ['required', Rule::in(array_keys(Tour::DIFFICULTIES))],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'legs' => ['required', 'array', 'min:1', 'max:50'],
            'legs.*' => ['array'],
        ];

        foreach (array_keys((array) $request->input('legs', [])) as $index) {
            $rules['legs.'.$index.'.departure_airport_id'] = ['required', 'integer', 'exists:airports,id'];
            $rules['legs.'.$index.'.arrival_airport_id'] = ['required', 'integer', 'exists:airports,id', 'different:legs.'.$index.'.departure_airport_id'];
            $rules['legs.'.$index.'.note'] = ['nullable', 'string', 'max:255'];
        }

        return $request->validate($rules, [
            'legs.required' => 'Add at least one leg to the tour.',
            'legs.min' => 'Add at least one leg to the tour.',
            'legs.max' => 'A tour can have at most 50 legs.',
            'legs.*.departure_airport_id.required' => 'Choose a departure airport for every leg.',
            'legs.*.departure_airport_id.exists' => 'Choose a departure airport from the airport list for every leg.',
            'legs.*.arrival_airport_id.required' => 'Choose an arrival airport for every leg.',
            'legs.*.arrival_airport_id.exists' => 'Choose an arrival airport from the airport list for every leg.',
            'legs.*.arrival_airport_id.different' => 'Each leg must arrive at a different airport than it departs from.',
            'difficulty.in' => 'Choose Easy, Standard or Expert for the difficulty.',
        ], [
            'title' => 'tour title',
            'summary' => 'short summary',
            'description' => 'description',
            'difficulty' => 'difficulty',
            'legs' => 'legs',
        ]);
    }

    private function uniqueSlug(Request $request, ?Tour $ignore = null): string
    {
        $requested = Str::slug((string) $request->input('slug'));
        $base = $requested !== '' ? $requested : Str::slug((string) $request->input('title'));
        $base = $base !== '' ? $base : 'tour';
        $slug = $base;
        $counter = 2;

        while (
            Tour::query()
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
