<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Install') · RBVAMS</title>
    <meta name="robots" content="noindex, nofollow">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    @endif

    <style>
        :root {
            --inst-navy: #061321;
            --inst-navy-2: #0f2c45;
            --inst-ink: #122539;
            --inst-muted: #697a8c;
            --inst-line: rgba(18, 37, 57, 0.11);
            --inst-accent: #c8102e;
            --inst-accent-dark: #a30f25;
            --inst-success: #1b8a5a;
            --inst-warn: #9a5c08;
            --inst-font: 'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        body.inst-body {
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(900px 520px at 8% 0%, rgba(200, 16, 46, 0.22), transparent 62%),
                radial-gradient(900px 560px at 95% 100%, rgba(43, 104, 156, 0.3), transparent 62%),
                #061321;
            color: var(--inst-ink);
            font-family: var(--inst-font);
            -webkit-font-smoothing: antialiased;
        }

        .inst-wrap {
            width: 100%;
            max-width: 920px;
            margin: 0 auto;
            padding: 1.5rem 1rem 2.5rem;
        }

        .inst-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }

        .inst-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            color: #fff !important;
            text-decoration: none;
        }

        .inst-brand svg {
            display: block;
            width: 2.55rem;
            height: 2.55rem;
            filter: drop-shadow(0 6px 14px rgba(200, 16, 46, 0.35));
        }

        .inst-brand strong {
            display: block;
            color: #fff;
            font-size: 1.08rem;
            font-weight: 800;
            letter-spacing: 0.01em;
            line-height: 1.1;
        }

        .inst-brand small {
            display: block;
            margin-top: 0.2rem;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.15em;
            text-transform: uppercase;
        }

        .inst-secure {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.38rem 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.06);
            color: rgba(255, 255, 255, 0.75);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .inst-card {
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 1.5rem;
            background: #fffdf9;
            box-shadow: 0 34px 80px rgba(0, 0, 0, 0.42);
        }

        .inst-progress {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.5rem;
            padding: 1.1rem 1.25rem 0.95rem;
            border-bottom: 1px solid var(--inst-line);
            background: #f8f5ef;
        }

        .inst-step {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            min-width: 0;
            color: #8a97a5;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .inst-step-num {
            display: grid;
            place-items: center;
            width: 1.8rem;
            height: 1.8rem;
            flex: none;
            border: 1px solid var(--inst-line);
            border-radius: 50%;
            background: #fff;
            color: #8a97a5;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .inst-step span.inst-step-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .inst-step.active {
            color: var(--inst-ink);
        }

        .inst-step.active .inst-step-num {
            border-color: var(--inst-accent);
            background: var(--inst-accent);
            color: #fff;
            box-shadow: 0 6px 14px rgba(200, 16, 46, 0.25);
        }

        .inst-step.done {
            color: var(--inst-success);
        }

        .inst-step.done .inst-step-num {
            border-color: #bfe6d3;
            background: #e9f7f0;
            color: var(--inst-success);
        }

        .inst-card-body {
            padding: clamp(1.4rem, 4vw, 2.5rem);
        }

        .inst-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
            color: var(--inst-accent);
            font-size: 0.71rem;
            font-weight: 800;
            letter-spacing: 0.15em;
            text-transform: uppercase;
        }

        .inst-card-body h1 {
            margin: 0 0 0.7rem;
            color: var(--inst-ink);
            font-size: clamp(1.7rem, 3.4vw, 2.3rem);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.04em;
        }

        .inst-lead {
            max-width: 42rem;
            margin: 0 0 1.5rem;
            color: #51657a;
            font-size: 0.95rem;
            line-height: 1.7;
        }

        .inst-group + .inst-group {
            margin-top: 1.35rem;
        }

        .inst-group-title {
            margin: 0 0 0.55rem;
            color: var(--inst-muted);
            font-size: 0.67rem;
            font-weight: 800;
            letter-spacing: 0.13em;
            text-transform: uppercase;
        }

        .inst-checks {
            overflow: hidden;
            border: 1px solid var(--inst-line);
            border-radius: 0.95rem;
            background: #fff;
        }

        .inst-check {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.72rem 0.95rem;
            border-bottom: 1px solid #edf1f5;
            font-size: 0.87rem;
        }

        .inst-check:last-child {
            border-bottom: 0;
        }

        .inst-check > i {
            flex: none;
            font-size: 1rem;
        }

        .inst-check-ok > i {
            color: var(--inst-success);
        }

        .inst-check-fail {
            background: #fdf3f4;
        }

        .inst-check-fail > i {
            color: var(--inst-accent);
        }

        .inst-check-label {
            flex: 1;
            color: var(--inst-ink);
            font-weight: 600;
        }

        .inst-check-detail {
            color: var(--inst-muted);
            font-size: 0.76rem;
            font-weight: 600;
            text-align: right;
            white-space: nowrap;
        }

        .inst-check-fail .inst-check-detail {
            color: #961428;
        }

        .inst-alert {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            margin-bottom: 1.25rem;
            padding: 0.9rem 1.05rem;
            border: 1px solid transparent;
            border-radius: 0.9rem;
            font-size: 0.86rem;
            font-weight: 500;
            line-height: 1.55;
        }

        .inst-alert > i {
            flex: none;
            margin-top: 0.08rem;
        }

        .inst-alert-success {
            border-color: #bfe6d3;
            background: #e9f7f0;
            color: #12633f;
        }

        .inst-alert-danger {
            border-color: #f6c5ce;
            background: #fdecef;
            color: #961428;
        }

        .inst-alert-warning {
            border-color: #f4ddb1;
            background: #fff6e5;
            color: #7c4f08;
        }

        .inst-alert ul {
            margin: 0.3rem 0 0;
            padding-left: 1.1rem;
        }

        .inst-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.65rem;
            margin-top: 1.5rem;
        }

        .btn.inst-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.78rem 1.3rem;
            border-radius: 999px;
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
        }

        .btn.inst-btn-primary {
            border: 1px solid var(--inst-accent);
            background: var(--inst-accent);
            color: #fff;
            box-shadow: 0 10px 22px rgba(200, 16, 46, 0.25);
        }

        .btn.inst-btn-primary:hover:not(:disabled),
        .btn.inst-btn-primary:focus-visible:not(:disabled) {
            transform: translateY(-1px);
            border-color: var(--inst-accent-dark);
            background: var(--inst-accent-dark);
            color: #fff;
        }

        .btn.inst-btn-primary:disabled {
            opacity: 0.5;
            box-shadow: none;
        }

        .btn.inst-btn-outline {
            border: 1px solid #cfd9e3;
            background: #fff;
            color: var(--inst-ink);
        }

        .btn.inst-btn-outline:hover,
        .btn.inst-btn-outline:focus-visible {
            border-color: #9fb0c2;
            background: #f8fafc;
            color: var(--inst-ink);
        }

        .inst-note {
            margin: 0.85rem 0 0;
            color: var(--inst-muted);
            font-size: 0.78rem;
            line-height: 1.6;
        }

        .inst-form-section + .inst-form-section {
            margin-top: 1.6rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--inst-line);
        }

        .inst-form-section-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0 0 1rem;
            color: var(--inst-ink);
            font-size: 0.73rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .inst-form-section-title i {
            color: var(--inst-accent);
            font-size: 0.95rem;
        }

        .inst-form .form-label {
            margin-bottom: 0.35rem;
            color: var(--inst-ink);
            font-size: 0.79rem;
            font-weight: 700;
        }

        .inst-form .form-control,
        .inst-form .form-select {
            padding: 0.64rem 0.85rem;
            border: 1px solid #d4dde6;
            border-radius: 0.75rem;
            background-color: #fff;
            color: var(--inst-ink);
            font-size: 0.89rem;
            font-weight: 500;
        }

        .inst-form .form-control:focus {
            border-color: var(--inst-accent);
            box-shadow: 0 0 0 0.2rem rgba(200, 16, 46, 0.1);
        }

        .inst-form .form-control::placeholder {
            color: #98a5b3;
            font-weight: 400;
        }

        .inst-form .form-text {
            color: var(--inst-muted);
            font-size: 0.76rem;
            line-height: 1.5;
        }

        .inst-form .input-group-text {
            border-color: #d4dde6;
            border-radius: 0.75rem;
            background: #f4f6f9;
            color: var(--inst-muted);
            font-size: 0.82rem;
            font-weight: 700;
        }

        .inst-form .form-control.is-invalid {
            border-color: var(--inst-accent);
        }

        .inst-form .invalid-feedback {
            font-size: 0.76rem;
            font-weight: 600;
        }

        .inst-required {
            color: var(--inst-accent);
        }

        .inst-success-mark {
            display: grid;
            place-items: center;
            width: 4.4rem;
            height: 4.4rem;
            margin-bottom: 1.25rem;
            border-radius: 1.4rem;
            background: #e9f7f0;
            color: var(--inst-success);
            font-size: 2rem;
            box-shadow: 0 14px 30px rgba(27, 138, 90, 0.16);
        }

        .inst-summary {
            overflow: hidden;
            margin: 1.35rem 0 0;
            border: 1px solid var(--inst-line);
            border-radius: 0.95rem;
        }

        .inst-summary-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem 1rem;
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #edf1f5;
            font-size: 0.86rem;
        }

        .inst-summary-row:last-child {
            border-bottom: 0;
        }

        .inst-summary-row span {
            color: var(--inst-muted);
            font-weight: 600;
        }

        .inst-summary-row strong {
            color: var(--inst-ink);
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .inst-foot {
            margin: 1.2rem 0 0;
            color: rgba(255, 255, 255, 0.42);
            font-size: 0.75rem;
            text-align: center;
        }

        @media (max-width: 575.98px) {
            .inst-step-label {
                display: none;
            }

            .inst-step {
                justify-content: center;
            }

            .inst-check {
                flex-wrap: wrap;
            }

            .inst-check-detail {
                width: 100%;
                padding-left: 1.75rem;
                text-align: left;
                white-space: normal;
            }
        }
    </style>
</head>
<body class="inst-body">
    @php
        $step = (int) trim($__env->yieldContent('step', '1'));
    @endphp
    <main class="inst-wrap">
        <header class="inst-top">
            <a class="inst-brand" href="{{ route('install.requirements') }}">
                <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect width="48" height="48" rx="14" fill="#C8102E"/>
                    <path d="M9.5 33.8 38.6 11.6l-7.8 23.7-6.4-8.1-7.6 5.3 1.1-9.1z" fill="#FFFFFF"/>
                    <path d="m20.8 31.2 6.4-11.2-10 7.2z" fill="#FFD4AD"/>
                </svg>
                <span>
                    <strong>RBVAMS</strong>
                    <small>Installer</small>
                </span>
            </a>
            <span class="inst-secure"><i class="bi bi-shield-lock" aria-hidden="true"></i> Initial setup</span>
        </header>

        <div class="inst-card">
            <div class="inst-progress" aria-label="Installation progress">
                <div class="inst-step {{ $step > 1 ? 'done' : ($step === 1 ? 'active' : '') }}" @if ($step === 1) aria-current="step" @endif>
                    <span class="inst-step-num">@if ($step > 1)<i class="bi bi-check-lg" aria-hidden="true"></i>@else 1 @endif</span>
                    <span class="inst-step-label">Requirements</span>
                </div>
                <div class="inst-step {{ $step > 2 ? 'done' : ($step === 2 ? 'active' : '') }}" @if ($step === 2) aria-current="step" @endif>
                    <span class="inst-step-num">@if ($step > 2)<i class="bi bi-check-lg" aria-hidden="true"></i>@else 2 @endif</span>
                    <span class="inst-step-label">Configure</span>
                </div>
                <div class="inst-step {{ $step === 3 ? 'active' : '' }}" @if ($step === 3) aria-current="step" @endif>
                    <span class="inst-step-num">3</span>
                    <span class="inst-step-label">Finish</span>
                </div>
            </div>

            <div class="inst-card-body">
                @yield('content')
            </div>
        </div>

        <p class="inst-foot">RBVAMS &middot; Redbeard Virtual Airlines Management System &middot; PHP 8 + MySQL + Laravel</p>
    </main>
</body>
</html>
