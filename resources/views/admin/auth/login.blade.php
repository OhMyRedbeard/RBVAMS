<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in · RBVAMS</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="adm-body adm-login-body">
    <main class="adm-login-wrap">
        <div class="adm-login-card">
            <section class="adm-login-brand">
                <div>
                    <span class="adm-brand-mark">@include('admin::partials.logo')</span>
                    <div class="adm-login-brand-name">RBVAMS</div>
                    <div class="adm-login-brand-tag">Airline administration</div>
                    <h2>Run your virtual airline from one calm desk.</h2>
                    <p>Redbeard Virtual Airlines Management System keeps the fleet, schedules, PIREPs and class fares in one lean place.</p>
                    <ul class="adm-login-points">
                        <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> One fleet list, no subfleets</li>
                        <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Schedules built once from PIREPs</li>
                        <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> SimBrief airframes with per-airframe weight units and total capacity</li>
                        <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> One base theme, branded with your colours and logo</li>
                    </ul>
                </div>
                <div class="adm-login-brand-foot">&copy; {{ date('Y') }} {{ setting('airline.name', 'Redbeard Virtual Airlines') }} &middot; Powered by RBVAMS</div>
            </section>

            <section class="adm-login-form">
                <span class="adm-badge adm-badge-accent mb-3">Administration</span>
                <h1>Welcome back, captain.</h1>
                <p>Sign in with an administrator account to manage the airline. The same account also signs in at the pilot sign-in page to book flights and file PIREPs.</p>

                @if (session('status'))
                    <div class="adm-alert adm-alert-success" role="status">
                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        <div>{{ session('status') }}</div>
                    </div>
                @endif

                @include('admin::partials.errors')

                <form method="POST" action="{{ route('admin.login.attempt') }}" class="adm-form" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control @error('email') is-invalid @enderror" placeholder="admin@example.com">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" name="password" id="password" required autocomplete="current-password" class="form-control @error('password') is-invalid @enderror" placeholder="Your password">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                        <label class="form-check-label small fw-semibold" for="remember">Keep me signed in on this device</label>
                    </div>

                    <button type="submit" class="btn adm-btn-primary w-100 py-2">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in to admin
                    </button>
                </form>

                <a class="adm-login-back" href="{{ route('home') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to crew center</a>
            </section>
        </div>
    </main>
</body>
</html>
