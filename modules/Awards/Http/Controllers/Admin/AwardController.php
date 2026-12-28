<?php

namespace Modules\Awards\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Awards\Models\Award;

class AwardController extends Controller
{
    public function index(): View
    {
        $awards = Award::query()
            ->orderBy('sort_order')
            ->orderBy('threshold')
            ->orderBy('title')
            ->paginate(20);

        return view('awards::admin.index', compact('awards'));
    }

    public function create(): View
    {
        return view('awards::admin.form', [
            'award' => new Award(['icon' => 'bi-trophy-fill', 'criteria' => 'flights', 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $award = Award::query()->create($data + ['slug' => $this->uniqueSlug($request)]);

        return redirect()
            ->route('admin.awards.index')
            ->with('success', $award->title.' was created.');
    }

    public function edit(Award $award): View
    {
        return view('awards::admin.form', compact('award'));
    }

    public function update(Request $request, Award $award): RedirectResponse
    {
        $data = $this->validated($request);
        $award->update($data + ['slug' => $this->uniqueSlug($request, $award)]);

        return redirect()
            ->route('admin.awards.index')
            ->with('success', $award->title.' was updated.');
    }

    public function destroy(Award $award): RedirectResponse
    {
        $title = $award->title;
        $award->delete();

        return redirect()
            ->route('admin.awards.index')
            ->with('success', $title.' was deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $request->merge([
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $request->filled('sort_order') ? $request->input('sort_order') : 0,
        ]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon' => ['required', Rule::in(array_keys(Award::ICONS))],
            'criteria' => ['required', Rule::in(array_keys(Award::CRITERIA))],
            'threshold' => ['required', 'integer', 'min:1', 'max:10000000'],
            'sort_order' => ['integer', 'min:0', 'max:65000'],
            'is_active' => ['boolean'],
        ], [
            'icon.in' => 'Choose an icon from the list.',
            'criteria.in' => 'Choose flights, hours or distance as the award criteria.',
            'threshold.required' => 'Enter the number that earns this award.',
            'threshold.min' => 'The threshold must be at least 1.',
            'sort_order.integer' => 'The sort order must be a whole number.',
        ], [
            'title' => 'award title',
            'description' => 'description',
            'icon' => 'icon',
            'criteria' => 'criteria',
            'threshold' => 'threshold',
            'sort_order' => 'sort order',
            'is_active' => 'active status',
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function uniqueSlug(Request $request, ?Award $ignore = null): string
    {
        $requested = Str::slug((string) $request->input('slug'));
        $base = $requested !== '' ? $requested : Str::slug((string) $request->input('title'));
        $base = $base !== '' ? $base : 'award';
        $slug = $base;
        $counter = 2;

        while (
            Award::query()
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
