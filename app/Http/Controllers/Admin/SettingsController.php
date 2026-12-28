<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        $current = [
            'airline_name' => $settings->get('airline.name', 'Redbeard Virtual Airlines'),
            'airline_icao' => $settings->get('airline.icao', 'RBV'),
            'contact_email' => $settings->get('contact.email', ''),
            'currency_symbol' => $settings->get('currency.symbol', '$'),
        ];

        $simbriefConfigured = trim((string) $settings->get('simbrief.api_key', '')) !== '';

        return view('admin::settings.edit', compact('current', 'simbriefConfigured'));
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $request->merge([
            'airline_icao' => Str::upper(trim((string) $request->input('airline_icao'))),
            'currency_symbol' => trim((string) $request->input('currency_symbol')),
            'contact_email' => Str::lower(trim((string) $request->input('contact_email'))),
            'clear_simbrief_api_key' => $request->boolean('clear_simbrief_api_key'),
        ]);

        $data = $request->validate([
            'airline_name' => ['required', 'string', 'max:80'],
            'airline_icao' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'currency_symbol' => ['required', 'string', 'max:4'],
            'simbrief_api_key' => ['nullable', 'string', 'max:255'],
            'clear_simbrief_api_key' => ['boolean'],
        ], [
            'airline_icao.regex' => 'The airline ICAO code must be exactly three letters (for example RBV).',
            'currency_symbol.max' => 'Use a short currency symbol of up to 4 characters.',
        ], [
            'airline_name' => 'airline name',
            'airline_icao' => 'airline ICAO code',
            'contact_email' => 'contact email',
            'currency_symbol' => 'currency symbol',
            'simbrief_api_key' => 'SimBrief API key',
            'clear_simbrief_api_key' => 'remove SimBrief API key',
        ]);

        $updates = [
            'airline.name' => $data['airline_name'],
            'airline.icao' => $data['airline_icao'],
            'contact.email' => $data['contact_email'] ?? null,
            'currency.symbol' => $data['currency_symbol'],
        ];

        if ($data['clear_simbrief_api_key'] ?? false) {
            $updates['simbrief.api_key'] = null;
        } elseif (is_string($data['simbrief_api_key'] ?? null) && trim($data['simbrief_api_key']) !== '') {
            $updates['simbrief.api_key'] = trim($data['simbrief_api_key']);
        }

        $settings->setMany($updates);

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Airline settings were saved.');
    }
}
