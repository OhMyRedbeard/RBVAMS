@extends('admin::layouts.app')

@section('title', $pilot->exists ? 'Edit pilot' : 'Add pilot')
@section('eyebrow', 'Pilots')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.pilots.index') }}">Pilots</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $pilot->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $pilot->exists ? 'Edit pilot' : 'Add pilot' }}</h2>
            <p>
                @if ($pilot->exists)
                    Update {{ $pilot->name }}’s sign-in details, account status or WingACARS API key.
                @else
                    Create a pilot account. The pilot signs in to the crew center at <span class="adm-mono">{{ route('pilot.login') }}</span> with the email and password you set here. Pilots can also create their own account from the public registration page.
                @endif
            </p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.pilots.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to pilots</a>
        </div>
    </div>

    @if ($pilot->exists)
        <div class="adm-card adm-form-narrow mb-3">
            <div class="adm-card-body pt-4">
                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <div>
                        <h3 class="adm-card-title h5 mb-1">WingACARS API key</h3>
                        <p class="adm-card-sub mb-0">The pilot pastes this key into WingACARS as their API key. Treat it like a password.</p>
                    </div>
                    @if ($pilot->is_active)
                        <span class="adm-badge adm-badge-approved">Active account</span>
                    @else
                        <span class="adm-badge adm-badge-neutral">Inactive account</span>
                    @endif
                </div>

                <label class="form-label" for="pilot_api_key">API key</label>
                <div class="input-group mb-2">
                    <input type="text" id="pilot_api_key" class="form-control adm-mono" value="{{ $pilot->api_key }}" readonly>
                    <button type="button" class="btn adm-btn-soft" data-copy-target="pilot_api_key">
                        <i class="bi bi-clipboard" aria-hidden="true"></i> Copy
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span class="form-text mb-0">
                        Site URL for WingACARS: <span class="adm-mono">{{ url('/') }}</span> &middot;
                        {{ $pilot->pireps_count }} {{ \Illuminate\Support\Str::plural('PIREP', $pilot->pireps_count) }} &middot;
                        {{ $pilot->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $pilot->bookings_count) }}
                    </span>
                    <form method="POST" action="{{ route('admin.pilots.api-key', $pilot) }}" onsubmit="return confirm('Regenerate this pilot’s API key? The old key stops working in WingACARS immediately.');">
                        @csrf
                        <button type="submit" class="btn adm-btn-outline adm-btn-sm">
                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Regenerate key
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($pilot->exists && $pilot->is_admin)
        <div class="adm-alert adm-alert-success adm-form-narrow mb-3" role="note">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
            <div>This account has administrator access. Its email and password also sign in to the admin panel. Manage admin access on the <a href="{{ route('admin.admins.index') }}">Administrators</a> page.</div>
        </div>
    @endif

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <form method="POST" action="{{ $pilot->exists ? route('admin.pilots.update', $pilot) : route('admin.pilots.store') }}" class="adm-form" novalidate>
                @csrf
                @if ($pilot->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Pilot name <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $pilot->name) }}" maxlength="100" required autofocus autocomplete="name" class="form-control @error('name') is-invalid @enderror" placeholder="Jamie Cole">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Shown on the roster and with their PIREPs.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email address <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email', $pilot->email) }}" maxlength="255" required autocomplete="email" class="form-control @error('email') is-invalid @enderror" placeholder="pilot@example.com">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Used to sign in to the pilot portal.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="password">Password @if (! $pilot->exists)<span class="adm-required" aria-hidden="true">*</span>@else <span class="fw-normal text-muted">(leave blank to keep the current one)</span>@endif</label>
                        <input type="password" name="password" id="password" @if (! $pilot->exists) required @endif autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $pilot->exists ? 'New password' : 'At least 8 characters' }}">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Confirm password @if (! $pilot->exists)<span class="adm-required" aria-hidden="true">*</span>@endif</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" @if (! $pilot->exists) required @endif autocomplete="new-password" class="form-control" placeholder="Repeat the password">
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" id="is_active" value="1" class="form-check-input @error('is_active') is-invalid @enderror" @checked(old('is_active', $pilot->exists ? $pilot->is_active : true))>
                            <label class="form-check-label" for="is_active">Active pilot account</label>
                            @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Inactive pilots cannot sign in or use their WingACARS API key. Their history stays on file.</div>
                        </div>
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $pilot->exists ? 'Save changes' : 'Add pilot' }}
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.pilots.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-copy-target]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.dataset.copyTarget);
                if (!input) return;
                input.focus();
                input.select();
                input.setSelectionRange(0, input.value.length);

                var done = function () {
                    var old = button.innerHTML;
                    button.innerHTML = '<i class="bi bi-check-lg" aria-hidden="true"></i> Copied';
                    window.setTimeout(function () { button.innerHTML = old; }, 1600);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(input.value).then(done).catch(function () {
                        document.execCommand('copy');
                        done();
                    });
                } else {
                    document.execCommand('copy');
                    done();
                }
            });
        });
    </script>
@endpush
