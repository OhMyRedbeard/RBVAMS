<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AirframeType;
use App\Models\Livery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LiveryController extends Controller
{
    public function index(): View
    {
        $liveries = Livery::query()
            ->with('airframeType')
            ->latest()
            ->paginate(15);

        return view('admin::downloads.index', compact('liveries'));
    }

    public function create(): View
    {
        $airframes = AirframeType::query()->orderBy('manufacturer')->orderBy('name')->get();

        return view('admin::downloads.form', [
            'livery' => new Livery,
            'airframes' => $airframes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Livery::query()->create($this->validated($request));

        return redirect()
            ->route('admin.downloads.index')
            ->with('success', 'Livery link added to the downloads page.');
    }

    public function edit(Livery $livery): View
    {
        $airframes = AirframeType::query()->orderBy('manufacturer')->orderBy('name')->get();

        return view('admin::downloads.form', compact('livery', 'airframes'));
    }

    public function update(Request $request, Livery $livery): RedirectResponse
    {
        $livery->update($this->validated($request));

        return redirect()
            ->route('admin.downloads.index')
            ->with('success', "{$livery->title} was updated.");
    }

    public function destroy(Livery $livery): RedirectResponse
    {
        $title = $livery->title;
        $livery->delete();

        return redirect()
            ->route('admin.downloads.index')
            ->with('success', "{$title} was removed from the downloads page.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $request->merge([
            'title' => trim((string) $request->input('title')),
            'url' => trim((string) $request->input('url')),
            'version' => trim((string) $request->input('version')),
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'airframe_type_id' => ['nullable', 'integer', 'exists:airframe_types,id'],
            'version' => ['nullable', 'string', 'max:32'],
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'url.url' => 'Enter a full download link starting with http:// or https://.',
        ], [
            'title' => 'livery title',
            'airframe_type_id' => 'airframe type',
            'version' => 'version',
            'url' => 'download link',
            'description' => 'description',
        ]);
    }
}
