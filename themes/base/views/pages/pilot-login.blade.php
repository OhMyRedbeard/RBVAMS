@extends('layouts.app')

@section('title', 'Pilot sign in — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot center</p>
            <h1 class="rb-page-title">Pilot sign in</h1>
            <p class="rb-page-lead">Sign in to your pilot account to book flights, see your record, manage your WingACARS API key and file PIREPs.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    @if (session('success'))
                        <div class="rb-alert rb-alert-success mb-4" role="status">
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            <div>{{ session('success') }}</div>
                        </div>
                    @endif

                    @if ($errors->any())
                        @include('partials.errors')
                    @endif

                    <div class="rb-panel rb-form">
                        <h2 class="rb-panel-title">Welcome back</h2>
                        <p class="rb-panel-sub">Use the email address and password set up by your airline administrator.</p>

                        <form method="POST" action="{{ route('pilot.login.attempt') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label class="rb-label" for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control @error('email') is-invalid @enderror" placeholder="pilot@example.com">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="rb-label" for="password">Password <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="password" name="password" id="password" required autocomplete="current-password" class="form-control @error('password') is-invalid @enderror">
                                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="form-check mb-4">
                                <input type="checkbox" name="remember" id="remember" value="1" @checked(old('remember')) class="form-check-input">
                                <label class="form-check-label" for="remember">Keep me signed in on this device</label>
                            </div>

                            <div class="rb-form-actions justify-content-between">
                                <span class="rb-form-note">No account yet? <a href="{{ route('register') }}">Create a pilot account</a>.</span>
                                <button type="submit" class="btn rb-btn-primary btn-lg">
                                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in
                                </button>
                            </div>
                        </form>
                    </div>

                    <p class="rb-form-note text-center mt-3 mb-0">
                        <a href="{{ route('home') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to the crew center</a>
                    </p>
                    <p class="rb-form-note text-center mt-2 mb-0">
                        Airline administrators use this same account to reach the <a href="{{ route('admin.login') }}">admin panel</a>.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
