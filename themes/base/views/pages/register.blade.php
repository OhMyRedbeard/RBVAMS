@extends('layouts.app')

@section('title', 'Create your account — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot center</p>
            <h1 class="rb-page-title">Create your pilot account</h1>
            <p class="rb-page-lead">Join the crew in one step. Your account is ready right away, so you can book flights, file PIREPs and connect WingACARS.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    @if ($errors->any())
                        @include('partials.errors')
                    @endif

                    <div class="rb-panel rb-form">
                        <h2 class="rb-panel-title">Join the crew</h2>
                        <p class="rb-panel-sub">Already have an account? <a href="{{ route('pilot.login') }}">Sign in</a>.</p>

                        <form method="POST" action="{{ route('register.store') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label class="rb-label" for="name">Full name <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="text" name="name" id="name" value="{{ old('name') }}" maxlength="100" required autofocus autocomplete="name" class="form-control @error('name') is-invalid @enderror" placeholder="Jamie Cole">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="rb-label" for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email" class="form-control @error('email') is-invalid @enderror" placeholder="pilot@example.com">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="rb-label" for="password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Use at least 8 characters.</div>
                            </div>

                            <div class="mb-4">
                                <label class="rb-label" for="password_confirmation">Confirm password <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password" class="form-control">
                            </div>

                            <div class="rb-form-actions justify-content-between">
                                <span class="rb-form-note">No email confirmation is needed. You are signed in after you register.</span>
                                <button type="submit" class="btn rb-btn-primary btn-lg">
                                    <i class="bi bi-person-plus" aria-hidden="true"></i> Create account
                                </button>
                            </div>
                        </form>
                    </div>

                    <p class="rb-form-note text-center mt-3 mb-0">
                        <a href="{{ route('home') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to the crew center</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
