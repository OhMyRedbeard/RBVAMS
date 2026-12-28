<?php

namespace App\Http\Controllers;

use App\Services\Installation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class InstallController extends Controller
{
    public function __construct(private readonly Installation $installation) {}

    public function requirements(): View|RedirectResponse
    {
        if ($this->installation->isInstalled()) {
            return redirect()->route('install.complete');
        }

        $prepared = $this->installation->prepare();
        $checks = $this->installation->requirements();
        $passed = collect($checks)->every(fn (array $check) => $check['ok']);

        return view('install.requirements', compact('checks', 'passed', 'prepared'));
    }

    public function configure(): View|RedirectResponse
    {
        if ($this->installation->isInstalled()) {
            return redirect()->route('install.complete');
        }

        $this->installation->prepare();

        if (! $this->installation->requirementsPass()) {
            return redirect()->route('install.requirements');
        }

        // Prefer a real configured site address. Otherwise use the current request.
        $configuredUrl = rtrim((string) config('app.url'), '/');
        $configuredHost = parse_url($configuredUrl, PHP_URL_HOST);
        $useConfigured = $configuredUrl !== ''
            && filter_var($configuredUrl, FILTER_VALIDATE_URL)
            && ! in_array($configuredHost, ['localhost', '127.0.0.1', '::1'], true);

        $appUrl = old('app_url', $useConfigured ? $configuredUrl : request()->getSchemeAndHttpHost());

        return view('install.configure', compact('appUrl'));
    }

    public function install(Request $request): RedirectResponse
    {
        if ($this->installation->isInstalled()) {
            return redirect()->route('install.complete');
        }

        $this->installation->prepare();

        if (! $this->installation->requirementsPass()) {
            return redirect()->route('install.requirements');
        }

        $request->merge([
            'app_url' => rtrim((string) $request->input('app_url'), '/'),
            'airline_icao' => Str::upper(trim((string) $request->input('airline_icao'))),
            'admin_email' => Str::lower(trim((string) $request->input('admin_email'))),
            'db_host' => trim((string) $request->input('db_host')),
            'db_port' => trim((string) $request->input('db_port')),
            'db_database' => trim((string) $request->input('db_database')),
            'db_username' => trim((string) $request->input('db_username')),
        ]);

        $validator = Validator::make($request->all(), [
            'app_url' => ['required', 'string', 'max:255', 'url:http,https'],
            'airline_name' => ['required', 'string', 'max:80'],
            'airline_icao' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'db_host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._:\-\[\]]+$/'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'db_username' => ['required', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
        ], [
            'app_url.url' => 'Enter the full web address, starting with http:// or https://.',
            'airline_icao.regex' => 'The airline ICAO code must be exactly three letters (for example RBV).',
            'password.confirmed' => 'The two passwords do not match.',
            'db_host.regex' => 'The database host contains invalid characters.',
            'db_database.regex' => 'The database name can contain letters, numbers, underscores and hyphens only.',
            'db_port.between' => 'The database port must be between 1 and 65535.',
        ], [
            'app_url' => 'site address',
            'airline_name' => 'airline name',
            'airline_icao' => 'airline ICAO code',
            'admin_name' => 'admin name',
            'admin_email' => 'admin email',
            'password' => 'admin password',
            'db_host' => 'database host',
            'db_port' => 'database port',
            'db_database' => 'database name',
            'db_username' => 'database username',
            'db_password' => 'database password',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('install.configure')
                ->withErrors($validator)
                ->withInput($request->except(['password', 'password_confirmation', 'db_password']));
        }

        $data = $validator->validated();

        try {
            $this->installation->install([
                'app_url' => $data['app_url'],
                'airline_name' => $data['airline_name'],
                'airline_icao' => $data['airline_icao'],
                'admin' => [
                    'name' => $data['admin_name'],
                    'email' => $data['admin_email'],
                    'password' => $data['password'],
                ],
                'database' => [
                    'host' => $data['db_host'],
                    'port' => $data['db_port'],
                    'database' => $data['db_database'],
                    'username' => $data['db_username'],
                    'password' => $data['db_password'] ?? '',
                ],
            ]);
        } catch (Throwable $exception) {
            return redirect()
                ->route('install.configure')
                ->withErrors(['install' => $exception->getMessage()])
                ->withInput($request->except(['password', 'password_confirmation', 'db_password']));
        }

        $request->session()->put('install.complete', [
            'airline' => $data['airline_name'],
            'email' => $data['admin_email'],
        ]);

        return redirect()->route('install.complete');
    }

    public function complete(Request $request): View|RedirectResponse
    {
        if (! $this->installation->isInstalled()) {
            return redirect()->route('install.requirements');
        }

        $details = $request->session()->get('install.complete');
        $alreadyInstalled = $details === null;

        return view('install.complete', compact('details', 'alreadyInstalled'));
    }
}
