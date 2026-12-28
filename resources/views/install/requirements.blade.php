@extends('install.layout')

@section('title', 'Requirements')
@section('step', '1')

@section('content')
    <p class="inst-eyebrow">Step 1 of 3</p>
    <h1>Let's check the runway.</h1>
    <p class="inst-lead">RBVAMS needs PHP 8.3 or newer, the MySQL driver and a few writable folders. This check takes a few seconds. You do not need terminal access: the browser installer prepares the files and builds the tables for you.</p>

    @if (! empty($prepared))
        <div class="inst-alert inst-alert-success mb-4" role="status">
            <i class="bi bi-magic" aria-hidden="true"></i>
            <div>
                <strong>RBVAMS prepared these items automatically:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($prepared as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @php
        $groups = collect($checks)->groupBy('group');
    @endphp

    @foreach ($groups as $group => $groupChecks)
        <div class="inst-group">
            <h2 class="inst-group-title">{{ $group }}</h2>
            <div class="inst-checks">
                @foreach ($groupChecks as $check)
                    <div class="inst-check {{ $check['ok'] ? 'inst-check-ok' : 'inst-check-fail' }}">
                        <i class="bi {{ $check['ok'] ? 'bi-check-circle-fill' : 'bi-x-octagon-fill' }}" aria-hidden="true"></i>
                        <span class="visually-hidden">{{ $check['ok'] ? 'Passed:' : 'Failed:' }}</span>
                        <span class="inst-check-label">{{ $check['label'] }}</span>
                        <span class="inst-check-detail">{{ $check['detail'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    @if ($passed)
        <div class="inst-alert inst-alert-success mt-4" role="status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <div>All checks passed. You are ready to configure RBVAMS.</div>
        </div>

        <div class="inst-actions">
            <a class="btn inst-btn inst-btn-primary" href="{{ route('install.configure') }}">
                Continue to configuration <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <p class="inst-note">Before the next step, create an empty MySQL database and database user in your hosting control panel (for example with phpMyAdmin). Add the user to the database. On the next page, enter the site address, airline details, the first admin account and those database details. The installer writes <code>.env</code>, generates the application key, builds the tables inside your existing database, loads the starter airports and creates your admin account. No terminal commands are needed.</p>
    @else
        <div class="inst-alert inst-alert-danger mt-4" role="alert">
            <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
            <div>Some checks need attention. Fix the items marked with a red cross, then check again.</div>
        </div>

        <div class="inst-actions">
            <a class="btn inst-btn inst-btn-outline" href="{{ route('install.requirements') }}">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Check again
            </a>
            <button type="button" class="btn inst-btn inst-btn-primary" disabled>Continue to configuration</button>
        </div>
        <p class="inst-note">If the <code>.env</code> or storage folders are not writable, give the web server user write access to them from your hosting control panel or file manager, then reload this page. If you cannot change permissions, ask your hosting support. No terminal commands are needed.</p>
    @endif
@endsection
