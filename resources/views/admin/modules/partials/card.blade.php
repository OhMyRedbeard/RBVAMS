@php
    $isEnabled = in_array($module->slug, $enabled, true);
@endphp

<div class="col-lg-6 col-xxl-4">
    <div class="adm-card adm-module-card {{ $isEnabled ? 'is-enabled' : '' }} {{ ! $module->valid ? 'is-broken' : '' }}">
        <div class="adm-card-body d-flex flex-column h-100">
            <div class="d-flex align-items-start gap-3">
                <span class="adm-module-icon {{ $isEnabled ? 'is-enabled' : '' }}" aria-hidden="true">
                    <i class="bi {{ $module->icon }}"></i>
                </span>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h3 class="adm-module-name mb-0">{{ $module->name }}</h3>
                        @if ($module->builtIn)
                            <span class="adm-badge adm-badge-accent">Built-in</span>
                        @else
                            <span class="adm-badge adm-badge-neutral">Custom</span>
                        @endif
                    </div>
                    <div class="adm-cell-sub">Version {{ $module->version }} &middot; {{ $module->author }} &middot; <code>{{ $module->slug }}</code></div>
                </div>
                <div class="flex-shrink-0">
                    @if (! $module->valid)
                        <span class="adm-badge adm-badge-danger"><i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i> Needs attention</span>
                    @elseif ($isEnabled)
                        <span class="adm-badge adm-badge-approved"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Enabled</span>
                    @else
                        <span class="adm-badge adm-badge-neutral"><i class="bi bi-pause-circle" aria-hidden="true"></i> Disabled</span>
                    @endif
                </div>
            </div>

            <p class="adm-module-desc">{{ $module->description ?: 'This module has not provided a description yet.' }}</p>

            @if (! $module->valid)
                <div class="adm-module-error" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div>
                        <strong>This module cannot be enabled.</strong>
                        <span>{{ $module->error }}</span>
                    </div>
                </div>
            @endif

            @if ($module->builtIn)
                <div class="adm-module-note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Pages appear in the public navigation and under <strong>Pilot experience</strong> in this sidebar when enabled.</span>
                </div>
            @else
                <div class="adm-module-note">
                    <i class="bi bi-database-gear" aria-hidden="true"></i>
                    <span>Custom module. Any migrations in <code>database/migrations</code> run when you enable it.</span>
                </div>
            @endif

            <div class="adm-module-foot mt-auto">
                @if (! $module->valid)
                    <button type="button" class="btn adm-btn-outline w-100" disabled>
                        <i class="bi bi-tools" aria-hidden="true"></i> Fix the module manifest first
                    </button>
                @elseif ($isEnabled)
                    <form method="POST" action="{{ route('admin.modules.disable', $module->slug) }}" class="w-100" onsubmit="return confirm('Disable this module? Its pages and menu links are hidden until you enable it again. No data is deleted.');">
                        @csrf
                        <button type="submit" class="btn adm-btn-soft w-100">
                            <i class="bi bi-pause-circle" aria-hidden="true"></i> Disable module
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.modules.enable', $module->slug) }}" class="w-100">
                        @csrf
                        <button type="submit" class="btn adm-btn-primary w-100">
                            <i class="bi bi-play-circle" aria-hidden="true"></i> Enable module
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
