@extends('admin::layouts.app')

@section('title', 'Modules')
@section('eyebrow', 'System')

@section('content')
    @php
        $moduleList = collect($modules);
        $builtInModules = $moduleList->filter(fn ($module) => $module->builtIn);
        $customModules = $moduleList->reject(fn ($module) => $module->builtIn);
        $enabledModules = $moduleList->filter(fn ($module) => in_array($module->slug, $enabled, true));
        $problemModules = $moduleList->filter(fn ($module) => ! $module->valid);
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Modules</p>
            <h2>Modules</h2>
            <p>Turn built-in pilot features on or off, or add your own module. A disabled module disappears from the menus and its pages return a 404. Nothing is ever deleted.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View crew center
            </a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-4">
            <div class="adm-card adm-stat-card">
                <div class="adm-card-body d-flex align-items-center gap-3">
                    <span class="adm-stat-icon"><i class="bi bi-grid-1x2-fill" aria-hidden="true"></i></span>
                    <div>
                        <p class="adm-stat-label">Modules installed</p>
                        <p class="adm-stat-value">{{ $moduleList->count() }}</p>
                        <p class="adm-stat-note">{{ $builtInModules->count() }} built-in, {{ $customModules->count() }} custom</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="adm-card adm-stat-card">
                <div class="adm-card-body d-flex align-items-center gap-3">
                    <span class="adm-stat-icon"><i class="bi bi-toggle-on" aria-hidden="true"></i></span>
                    <div>
                        <p class="adm-stat-label">Enabled now</p>
                        <p class="adm-stat-value">{{ $enabledModules->count() }}</p>
                        <p class="adm-stat-note">Live in the public navigation and admin menu</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="adm-card adm-stat-card">
                <div class="adm-card-body d-flex align-items-center gap-3">
                    <span class="adm-stat-icon"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i></span>
                    <div>
                        <p class="adm-stat-label">Need attention</p>
                        <p class="adm-stat-value">{{ $problemModules->count() }}</p>
                        <p class="adm-stat-note">Invalid or incomplete module manifests</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($builtInModules->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h3 class="adm-section-title mb-0">Built-in modules</h3>
            <span class="adm-badge adm-badge-neutral">Shipped with RBVAMS &middot; ready to enable</span>
        </div>

        <div class="row g-3 mb-4">
            @foreach ($builtInModules as $module)
                @include('admin::modules.partials.card', ['module' => $module])
            @endforeach
        </div>
    @endif

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <h3 class="adm-section-title mb-0">Custom modules</h3>
        <span class="adm-badge adm-badge-neutral">Added by you in <code>modules/</code></span>
    </div>

    @if ($customModules->isEmpty())
        <div class="adm-card mb-4">
            <div class="adm-card-body">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7">
                        <h3 class="adm-card-title mb-2">No custom modules yet</h3>
                        <p class="adm-card-sub mb-0">RBVAMS discovers any folder in <code>modules/</code> that contains a <code>module.json</code>. Add a provider, optionally some routes, views and migrations, and your module appears here. You can then switch it on or off without touching the core code.</p>
                    </div>
                    <div class="col-lg-5">
                        <div class="adm-decision-box">
                            <strong class="d-block mb-2">Quick start</strong>
                            <ol class="adm-step-list mb-0">
                                <li>Copy <code>modules/README.md</code> guidance and create <code>modules/YourModule/module.json</code>.</li>
                                <li>Add a service provider extending <code>AbstractModuleServiceProvider</code>.</li>
                                <li>Run <code>composer dump-autoload</code>, then enable it here.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row g-3 mb-4">
            @foreach ($customModules as $module)
                @include('admin::modules.partials.card', ['module' => $module])
            @endforeach
        </div>
    @endif

    <div class="adm-card">
        <div class="adm-card-head">
            <div>
                <h3 class="adm-card-title">How modules work</h3>
                <p class="adm-card-sub">Pilot features without bloating the core.</p>
            </div>
        </div>
        <div class="adm-card-body pt-0">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="adm-decision-box h-100">
                        <strong class="d-block mb-1"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i> Built-in modules</strong>
                        Events, Tours, Destination of the Month and Awards ship with RBVAMS. Enable the ones that suit your airline and disable the rest. Their tables are part of the core database, so switching them on or off is instant.
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="adm-decision-box h-100">
                        <strong class="d-block mb-1"><i class="bi bi-puzzle me-1" aria-hidden="true"></i> Custom modules</strong>
                        Each custom module lives in its own folder under <code>modules/</code> with its own manifest, routes, views and optional migrations. When you enable one, its migrations run first; if they fail, it stays disabled and reports why.
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="adm-decision-box h-100">
                        <strong class="d-block mb-1"><i class="bi bi-shield-check me-1" aria-hidden="true"></i> Safe to switch</strong>
                        Disabling a module hides its public pages, admin pages and menu links immediately. Its data stays in the database, ready for the next time you enable it.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
