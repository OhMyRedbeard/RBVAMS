<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Appearance;
use App\Support\Color;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AppearanceController extends Controller
{
    public function edit(Appearance $appearance): View
    {
        $colors = $appearance->colors();
        $defaults = Appearance::COLORS;
        $images = Appearance::IMAGES;
        $wording = [];

        foreach (Appearance::WORDING as $key => $definition) {
            $wording[$key] = $appearance->wordingForForm($key);
        }

        $imageUrls = [];

        foreach (array_keys(Appearance::IMAGES) as $image) {
            $imageUrls[$image] = $appearance->imageUrl($image);
        }

        $customCss = $appearance->customCss();

        return view('admin::appearance.edit', compact('colors', 'defaults', 'images', 'wording', 'imageUrls', 'customCss'));
    }

    public function update(Request $request, Appearance $appearance): RedirectResponse
    {
        // Normalise hex values before validation so 3-digit and 6-digit input both work.
        $rawColors = $request->input('colors', []);
        $inputColors = is_array($rawColors) ? $rawColors : [];
        $normalizedColors = [];

        foreach (array_keys(Appearance::COLORS) as $name) {
            $raw = $inputColors[$name] ?? null;
            // Keep the raw value when it is not a valid colour so the error
            // message can point at it instead of silently blanking the field.
            $normalizedColors[$name] = is_string($raw) ? (Color::normalize($raw, '') ?? trim($raw)) : '';
        }

        $request->merge(['colors' => $normalizedColors]);

        $rules = [];
        $attributes = [];

        foreach (Appearance::COLORS as $name => $definition) {
            $rules['colors.'.$name] = ['required', 'string', 'regex:/^#[0-9a-f]{6}$/'];
            $attributes['colors.'.$name] = strtolower($definition['label']);
        }

        foreach (Appearance::WORDING as $key => $definition) {
            $field = $this->wordingField($key);
            $rules[$field] = ['nullable', 'string', 'max:'.$definition['max']];
            $attributes[$field] = strtolower($definition['label']);
        }

        $rules['custom_css'] = ['nullable', 'string', 'max:20000'];
        $attributes['custom_css'] = 'custom CSS';

        foreach (Appearance::IMAGES as $image => $definition) {
            $mimes = $image === 'favicon' ? 'png,jpg,jpeg,webp,ico' : 'png,jpg,jpeg,webp';
            $rules[$image] = ['nullable', 'file', 'mimes:'.$mimes, 'max:'.$definition['max_kb']];
            $rules['remove_'.$image] = ['nullable', 'boolean'];
            $attributes[$image] = strtolower($definition['label']);
        }

        $validator = Validator::make($request->all(), $rules, [
            'colors.*.required' => 'Enter a colour for every palette item, for example #c8102e.',
            'colors.*.regex' => 'Enter colours as a six-digit hex value, for example #c8102e.',
        ], $attributes);

        $validator->setAttributeNames($attributes);

        if ($validator->fails()) {
            return redirect()
                ->route('admin.appearance.edit')
                ->withErrors($validator)
                ->withInput($request->except(['logo', 'hero_image', 'favicon']));
        }

        $data = $validator->validated();

        foreach ($normalizedColors as $name => $hex) {
            $appearance->setColor($name, $hex);
        }

        foreach (array_keys(Appearance::WORDING) as $key) {
            $appearance->setWording($key, $data[$this->wordingField($key)] ?? null);
        }

        $appearance->setCustomCss($data['custom_css'] ?? null);

        try {
            foreach (array_keys(Appearance::IMAGES) as $image) {
                if (! empty($data['remove_'.$image])) {
                    $appearance->removeImage($image);
                }

                if ($request->hasFile($image)) {
                    $appearance->storeImage($image, $request->file($image));
                }
            }
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.appearance.edit')
                ->withInput($request->except(['logo', 'hero_image', 'favicon']))
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.appearance.edit')
            ->with('success', 'Appearance saved. The crew center now uses your branding.');
    }

    public function reset(Appearance $appearance): RedirectResponse
    {
        $appearance->reset();

        return redirect()
            ->route('admin.appearance.edit')
            ->with('success', 'Appearance reset to the RBVAMS defaults.');
    }

    private function wordingField(string $key): string
    {
        return 'wording_'.str_replace('.', '_', $key);
    }
}
