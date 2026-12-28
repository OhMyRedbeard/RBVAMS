@extends('admin::layouts.app')

@section('title', $award->exists ? 'Edit award' : 'Add award')
@section('eyebrow', 'Awards module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.awards.index') }}">Awards</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $award->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $award->exists ? 'Edit award' : 'Add award' }}</h2>
            <p>{{ $award->exists ? 'Update how this award looks and what a pilot needs to earn it.' : 'Name the award, choose an icon, and set the milestone that unlocks it.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.awards.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to awards</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="adm-card">
                <div class="adm-card-body pt-4">
                    <form method="POST" action="{{ $award->exists ? route('admin.awards.update', $award) : route('admin.awards.store') }}" class="adm-form" novalidate>
                        @csrf
                        @if ($award->exists)
                            @method('PUT')
                        @endif

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-trophy" aria-hidden="true"></i> Award details</h3>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="title">Award title <span class="adm-required" aria-hidden="true">*</span></label>
                                    <input type="text" name="title" id="title" value="{{ old('title', $award->title) }}" maxlength="150" required autofocus class="form-control @error('title') is-invalid @enderror" placeholder="First Officer">
                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label" for="slug">Web address slug <span class="fw-normal text-muted">(optional)</span></label>
                                    <input type="text" name="slug" id="slug" value="{{ old('slug', $award->slug) }}" maxlength="160" class="form-control @error('slug') is-invalid @enderror" placeholder="first-officer">
                                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Leave blank to build it from the title. A duplicate slug gets a number added.</div>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label" for="icon">Icon <span class="adm-required" aria-hidden="true">*</span></label>
                                    <select name="icon" id="icon" required class="form-select @error('icon') is-invalid @enderror">
                                        @foreach (\Modules\Awards\Models\Award::ICONS as $iconClass => $iconLabel)
                                            <option value="{{ $iconClass }}" @selected(old('icon', $award->icon ?: 'bi-trophy-fill') === $iconClass)>{{ $iconLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('icon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Shown in a round badge on the award card.</div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="description">Description <span class="fw-normal text-muted">(optional)</span></label>
                                    <textarea name="description" id="description" rows="3" maxlength="1000" class="form-control @error('description') is-invalid @enderror" placeholder="What does this award celebrate?">{{ old('description', $award->description) }}</textarea>
                                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-bullseye" aria-hidden="true"></i> How it is earned</h3>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="criteria">Criteria <span class="adm-required" aria-hidden="true">*</span></label>
                                    <select name="criteria" id="criteria" required class="form-select @error('criteria') is-invalid @enderror">
                                        @foreach (\Modules\Awards\Models\Award::CRITERIA as $criteriaValue => $criteriaLabel)
                                            <option value="{{ $criteriaValue }}" @selected(old('criteria', $award->criteria ?: 'flights') === $criteriaValue)>{{ $criteriaLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('criteria') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Uses the pilot's approved PIREPs.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="threshold">Threshold <span class="adm-required" aria-hidden="true">*</span></label>
                                    <input type="number" name="threshold" id="threshold" value="{{ old('threshold', $award->threshold) }}" min="1" max="10000000" step="1" required class="form-control @error('threshold') is-invalid @enderror" placeholder="10">
                                    @error('threshold') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Count of flights, whole flight hours, or nautical miles needed to unlock it.</div>
                                </div>
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-sliders" aria-hidden="true"></i> Display</h3>
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label" for="sort_order">Sort order</label>
                                    <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $award->sort_order ?? 0) }}" min="0" max="65000" step="1" class="form-control @error('sort_order') is-invalid @enderror" placeholder="0">
                                    @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Lower numbers appear first. Ties sort by threshold.</div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-check form-switch mb-2">
                                        <input type="hidden" name="is_active" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1" @checked((bool) old('is_active', $award->exists ? $award->is_active : true))>
                                        <label class="form-check-label fw-semibold" for="is_active">Visible to pilots</label>
                                    </div>
                                    <div class="form-text">Turn this off to hide the award from the public catalogue. Nothing is deleted.</div>
                                </div>
                            </div>
                        </div>

                        <div class="adm-form-actions">
                            <button type="submit" class="btn adm-btn-primary">
                                <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $award->exists ? 'Save changes' : 'Create award' }}
                            </button>
                            <a class="btn adm-btn-ghost" href="{{ route('admin.awards.index') }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">How awards work</h3>
                        <p class="adm-card-sub">A pilot-focused extra you can switch off at any time.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box mb-3">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Awards are calculated live from approved PIREPs. When a pilot signs in on the public awards page, they see what they have earned and how close they are to the rest.
                    </div>
                    <div class="adm-decision-box">
                        <strong class="d-block mb-1">Ideas to start with</strong>
                        First flight (1 approved flight), regular (10 flights), century club (100 flight hours), long hauler (10,000 nm flown).
                    </div>
                    @if ($award->exists && $award->is_active)
                        <a class="btn adm-btn-outline w-100 mt-3" href="{{ route('awards.index') }}" target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open public awards page
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
