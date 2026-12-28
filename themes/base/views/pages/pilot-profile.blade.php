@extends('layouts.app')

@section('title', 'My profile — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot center</p>
            <h1 class="rb-page-title">My profile</h1>
            <p class="rb-page-lead">Update your pilot details or choose a new password. Your email address is used to sign in.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if (session('success'))
                <div class="rb-alert rb-alert-success mb-4" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                @include('partials.errors')
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="rb-panel rb-form">
                        <h2 class="rb-panel-title">Account details</h2>
                        <p class="rb-panel-sub">Your name appears on PIREPs, the pilot roster and your public pilot record.</p>

                        <form method="POST" action="{{ route('pilot.profile.update') }}" novalidate>
                            @csrf
                            @method('PUT')

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="rb-label" for="name">Full name <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="text" name="name" id="name" value="{{ old('name', $pilot->name) }}" maxlength="100" required autocomplete="name" class="form-control @error('name') is-invalid @enderror">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="rb-label" for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="email" name="email" id="email" value="{{ old('email', $pilot->email) }}" maxlength="255" required autocomplete="email" class="form-control @error('email') is-invalid @enderror">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="rb-fieldset mt-4">
                                <h3 class="rb-fieldset-title"><i class="bi bi-shield-lock" aria-hidden="true"></i> Change password</h3>
                                <p class="rb-panel-sub">Leave these fields blank to keep your current password.</p>
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="rb-label" for="current_password">Current password</label>
                                        <input type="password" name="current_password" id="current_password" autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror">
                                        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="rb-label" for="password">New password</label>
                                        <input type="password" name="password" id="password" autocomplete="new-password" minlength="8" class="form-control @error('password') is-invalid @enderror">
                                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        <div class="form-text">At least 8 characters.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="rb-label" for="password_confirmation">Confirm new password</label>
                                        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" minlength="8" class="form-control">
                                    </div>
                                </div>
                            </div>

                            <div class="rb-form-actions justify-content-between mt-4">
                                <span class="rb-form-note">Need your API key? It is on the pilot center dashboard.</span>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn rb-btn-ghost" href="{{ route('pilot.dashboard') }}">Cancel</a>
                                    <button type="submit" class="btn rb-btn-primary">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i> Save profile
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="rb-panel mb-4">
                        <h2 class="rb-panel-title">Pilot account</h2>
                        <div class="rb-pilot-profile-meta mb-3">
                            <span><i class="bi bi-person-badge" aria-hidden="true"></i> {{ $pilot->name }}</span>
                            <span><i class="bi bi-envelope" aria-hidden="true"></i> {{ $pilot->email }}</span>
                            <span><i class="bi bi-calendar3" aria-hidden="true"></i> Joined {{ $pilot->created_at?->format('M j, Y') }}</span>
                            <span><i class="bi bi-circle-fill" aria-hidden="true"></i> {{ $pilot->is_active ? 'Active' : 'Inactive' }}</span>
                        </div>
                        <a class="btn rb-btn-soft w-100 mb-2" href="{{ route('pilot.dashboard') }}"><i class="bi bi-broadcast-pin" aria-hidden="true"></i> API key and WingACARS setup</a>
                        <a class="btn rb-btn-soft w-100" href="{{ route('pilots.index') }}"><i class="bi bi-person-badge" aria-hidden="true"></i> View my pilot record</a>
                    </div>

                    <div class="rb-panel">
                        <h2 class="rb-panel-title">Sign out</h2>
                        <p class="rb-panel-sub">Finished for now? Sign out on this device.</p>
                        <form method="POST" action="{{ route('pilot.logout') }}">
                            @csrf
                            <button type="submit" class="btn rb-btn-ghost w-100"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
