@extends('admin::layouts.app')

@section('title', $admin->exists ? 'Edit administrator' : 'Add administrator')
@section('eyebrow', 'Administrators')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.admins.index') }}">Administrators</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $admin->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $admin->exists ? 'Edit administrator' : 'Add administrator' }}</h2>
            <p>{{ $admin->exists ? ($admin->is(auth()->user()) ? 'Update your own name, email or password. They are also your pilot sign-in details for bookings and PIREPs.' : 'Update this administrator’s details or set a new password. The same login also works on the pilot center.') : 'Create another pilot account with admin access. It signs in to the admin panel and the crew center with the same email and password. All administrators have the same full access.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.admins.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to administrators</a>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <form method="POST" action="{{ $admin->exists ? route('admin.admins.update', $admin) : route('admin.admins.store') }}" class="adm-form" novalidate>
                @csrf
                @if ($admin->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $admin->name) }}" maxlength="100" required autofocus autocomplete="name" class="form-control @error('name') is-invalid @enderror" placeholder="Alex Morgan">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email address <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email', $admin->email) }}" maxlength="255" required autocomplete="email" class="form-control @error('email') is-invalid @enderror" placeholder="admin@example.com">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Used for both the admin panel and the pilot center.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="password">Password @if (! $admin->exists)<span class="adm-required" aria-hidden="true">*</span>@else <span class="fw-normal text-muted">(leave blank to keep the current one)</span>@endif</label>
                        <input type="password" name="password" id="password" @if (! $admin->exists) required @endif autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $admin->exists ? 'New password' : 'At least 8 characters' }}">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Confirm password @if (! $admin->exists)<span class="adm-required" aria-hidden="true">*</span>@endif</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" @if (! $admin->exists) required @endif autocomplete="new-password" class="form-control" placeholder="Repeat the password">
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $admin->exists ? 'Save changes' : 'Add administrator' }}
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.admins.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
