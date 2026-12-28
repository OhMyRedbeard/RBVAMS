@extends('layouts.app')

@section('title', 'Awards — '.setting('airline.name', 'Redbeard Virtual Airlines'))

@section('content')
    <section class="rb-page-head">
        <div class="container">
            <p class="rb-page-eyebrow">Pilot recognition</p>
            <h1 class="rb-page-title">Awards</h1>
            <p class="rb-page-lead">Milestones for the flying you do. Awards are earned automatically from your approved PIREPs, so there is nothing to claim &mdash; just fly and watch them unlock.</p>
        </div>
    </section>

    <section class="rb-page-body">
        <div class="container">
            @if ($awards->isEmpty())
                <div class="rb-empty">
                    <div class="rb-empty-icon"><i class="bi bi-trophy" aria-hidden="true"></i></div>
                    <h3>No awards have been set up yet</h3>
                    <p>The airline has not published any awards yet. Check back soon, and keep filing those PIREPs.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a class="btn rb-btn-primary" href="{{ route('pireps.create') }}"><i class="bi bi-journal-plus" aria-hidden="true"></i> File a PIREP</a>
                        <a class="btn rb-btn-soft" href="{{ route('home') }}">Back to home</a>
                    </div>
                </div>
            @else
                @if ($currentPilot && $pilot)
                    @php
                        $earnedCount = $awards->filter(fn ($award) => $award->isEarnedBy($pilot))->count();
                    @endphp
                    <div class="rb-pilot-strip rb-panel mb-4" id="award-lookup">
                        <div class="rb-pilot-strip-main">
                            <span class="rb-rsvp-avatar rb-rsvp-avatar-lg" aria-hidden="true">{{ strtoupper(mb_substr($pilot['name'], 0, 1)) }}</span>
                            <div>
                                <span class="rb-pilot-strip-label">Your awards</span>
                                <strong class="rb-pilot-strip-name">{{ $pilot['name'] }}</strong>
                            </div>
                        </div>
                        <div class="rb-pilot-strip-stats">
                            <span><strong>{{ number_format($pilot['flights']) }}</strong> {{ \Illuminate\Support\Str::plural('flight', $pilot['flights']) }}</span>
                            <span><strong>{{ number_format($pilot['hours'], 1) }}</strong> hours</span>
                            <span><strong>{{ number_format($pilot['distance_nm']) }}</strong> nm</span>
                            <span class="rb-chip {{ $earnedCount > 0 ? 'rb-chip-success' : '' }}">
                                <i class="bi bi-trophy-fill" aria-hidden="true"></i> {{ $earnedCount }} of {{ $awards->count() }} earned
                            </span>
                        </div>
                    </div>
                @else
                    <div class="rb-panel rb-search-panel rb-form mb-4" id="award-lookup">
                        <div class="row g-4 align-items-center">
                            <div class="col-lg-8">
                                <h2 class="rb-panel-title">Sign in to see your awards</h2>
                                <p class="rb-panel-sub mb-0">Awards are tied to your pilot account. Sign in and we will match your approved flights against every award and show how close you are to each one.</p>
                            </div>
                            <div class="col-lg-4 text-lg-end">
                                <a class="btn rb-btn-primary" href="{{ route('pilot.login') }}">
                                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign in to your pilot account
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="rb-subhead mb-0">{{ $pilot ? 'Award progress' : 'Award catalogue' }}</h2>
                    <span class="rb-chip">{{ $awards->count() }} {{ \Illuminate\Support\Str::plural('award', $awards->count()) }}</span>
                </div>

                <div class="row g-4">
                    @foreach ($awards as $award)
                        @php
                            $earned = $pilot ? $award->isEarnedBy($pilot) : null;
                            $percent = $pilot ? $award->progressPercent($pilot) : 0;
                        @endphp
                        <div class="col-md-6 col-xl-4">
                            <article class="rb-award-card {{ $earned ? 'is-earned' : '' }} h-100">
                                <div class="rb-award-top">
                                    <span class="rb-award-icon" aria-hidden="true"><i class="bi {{ $award->iconClass() }}"></i></span>
                                    @if ($pilot)
                                        @if ($earned)
                                            <span class="rb-chip rb-chip-success"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Earned</span>
                                        @else
                                            <span class="rb-chip"><i class="bi bi-hourglass-split" aria-hidden="true"></i> {{ $percent }}% complete</span>
                                        @endif
                                    @else
                                        <span class="rb-chip"><i class="bi bi-flag-fill" aria-hidden="true"></i> Award</span>
                                    @endif
                                </div>

                                <h3 class="rb-award-title">{{ $award->title }}</h3>

                                @if ($award->description)
                                    <p class="rb-award-desc">{{ $award->description }}</p>
                                @endif

                                <div class="rb-award-target">
                                    <i class="bi bi-bullseye" aria-hidden="true"></i>
                                    <span>{{ $award->thresholdLabel() }}</span>
                                </div>

                                @if ($pilot)
                                    <div class="rb-award-progress">
                                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                                            <span>Your total: {{ $award->valueLabel($pilot) }}</span>
                                            <span>Goal: {{ number_format((int) $award->threshold) }}</span>
                                        </div>
                                        <div class="progress rb-progress" role="progressbar" aria-label="{{ $award->title }} progress" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <div class="rb-form-note mt-2">
                                            {{ $earned ? 'Unlocked by your approved PIREPs. Congratulations!' : 'Based on '.strtolower($award->criteriaLabel()).' in your approved PIREPs.' }}
                                        </div>
                                    </div>
                                @endif
                            </article>
                        </div>
                    @endforeach
                </div>

                @unless ($pilot)
                    <p class="rb-form-note mt-4 mb-0">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Awards are calculated from the same approved PIREPs that build the schedule board. Sign in with your pilot account to see your own progress.
                    </p>
                @endunless
            @endif
        </div>
    </section>
@endsection
