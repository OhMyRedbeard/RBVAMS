@extends('admin::layouts.app')

@section('title', $livery->exists ? 'Edit livery link' : 'Add livery link')
@section('eyebrow', 'Downloads')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.downloads.index') }}">Downloads</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $livery->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $livery->exists ? 'Edit livery link' : 'Add livery link' }}</h2>
            <p>{{ $livery->exists ? 'Update this livery link. Changes appear on the public downloads page immediately.' : 'Publish a download link for a livery. It appears on the public downloads page right away.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.downloads.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to downloads</a>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <form method="POST" action="{{ $livery->exists ? route('admin.downloads.update', $livery) : route('admin.downloads.store') }}" class="adm-form" novalidate>
                @csrf
                @if ($livery->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="title">Livery title <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title', $livery->title) }}" maxlength="150" required autofocus class="form-control @error('title') is-invalid @enderror" placeholder="Redbeard House Livery — 737-800">
                        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="version">Version <span class="fw-normal text-muted">(optional)</span></label>
                        <input type="text" name="version" id="version" value="{{ old('version', $livery->version) }}" maxlength="32" class="form-control @error('version') is-invalid @enderror" placeholder="1.0">
                        @error('version') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="airframe_type_id">Airframe type <span class="fw-normal text-muted">(optional)</span></label>
                        <select name="airframe_type_id" id="airframe_type_id" class="form-select @error('airframe_type_id') is-invalid @enderror">
                            <option value="">All airframes / not aircraft-specific</option>
                            @foreach ($airframes as $airframe)
                                <option value="{{ $airframe->id }}" @selected((string) old('airframe_type_id', $livery->airframe_type_id) === (string) $airframe->id)>{{ $airframe->full_name }}</option>
                            @endforeach
                        </select>
                        @error('airframe_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Leave as “All airframes” if the paint works on any type or applies to several.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="url">Download link <span class="adm-required" aria-hidden="true">*</span></label>
                        <input type="url" name="url" id="url" value="{{ old('url', $livery->url) }}" maxlength="2048" required class="form-control @error('url') is-invalid @enderror" placeholder="https://example.com/liveries/redbeard-b738.zip">
                        @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Full web address starting with https:// (or http://). It opens in a new tab for visitors.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="description">Description <span class="fw-normal text-muted">(optional)</span></label>
                        <textarea name="description" id="description" rows="3" maxlength="1000" class="form-control @error('description') is-invalid @enderror" placeholder="What is included? Which simulators or formats does it support?">{{ old('description', $livery->description) }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $livery->exists ? 'Save changes' : 'Publish livery link' }}
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.downloads.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
