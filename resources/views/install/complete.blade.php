@extends('install.layout')

@section('title', 'Installation complete')
@section('step', '3')

@section('content')
    @if ($alreadyInstalled)
        <div class="inst-success-mark"><i class="bi bi-shield-check" aria-hidden="true"></i></div>
        <p class="inst-eyebrow">Installer locked</p>
        <h1>RBVAMS is already installed.</h1>
        <p class="inst-lead">The installer is closed because this copy of RBVAMS is already set up. Sign in to the admin panel to manage the airline, or visit the public crew center.</p>

        <div class="inst-actions">
            <a class="btn inst-btn inst-btn-primary" href="{{ route('admin.login') }}">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Open admin sign in
            </a>
            <a class="btn inst-btn inst-btn-outline" href="{{ route('home') }}">Visit crew center</a>
        </div>
    @else
        <div class="inst-success-mark"><i class="bi bi-check-lg" aria-hidden="true"></i></div>
        <p class="inst-eyebrow">Step 3 of 3 &middot; Complete</p>
        <h1>RBVAMS is ready for boarding.</h1>
        <p class="inst-lead">Installation is complete. RBVAMS created the environment file, application key, database tables, starter airport list and your admin account automatically. No terminal commands were needed.</p>

        <div class="inst-summary">
            @if (is_array($details))
                <div class="inst-summary-row">
                    <span>Airline</span>
                    <strong>{{ $details['airline'] ?? 'Redbeard Virtual Airlines' }}</strong>
                </div>
                <div class="inst-summary-row">
                    <span>Admin sign-in</span>
                    <strong>{{ $details['email'] ?? '' }}</strong>
                </div>
            @endif
            <div class="inst-summary-row">
                <span>Automatic setup</span>
                <strong>Environment file, application key, tables, airports and the storage link (when allowed)</strong>
            </div>
            <div class="inst-summary-row">
                <span>Theme</span>
                <strong>One base theme, branded in Admin &rarr; Appearance</strong>
            </div>
            <div class="inst-summary-row">
                <span>Next steps</span>
                <strong>Add airframe types, publish liveries, then approve PIREPs</strong>
            </div>
        </div>

        <div class="inst-actions">
            <a class="btn inst-btn inst-btn-primary" href="{{ route('admin.login') }}">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Open admin sign in
            </a>
            <a class="btn inst-btn inst-btn-outline" href="{{ route('home') }}">Visit crew center</a>
        </div>
        <p class="inst-note">For security, the installer is now closed. The lock file is <code>storage/app/installed.lock</code>.</p>
    @endif
@endsection
