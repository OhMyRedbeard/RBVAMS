@extends('admin::layouts.app')

@section('title', $tour->exists ? 'Edit tour' : 'Add tour')
@section('eyebrow', 'Tours module')

@section('content')
    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.modules.index') }}">Modules</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.tours.index') }}">Tours</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $tour->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $tour->exists ? 'Edit tour' : 'Add tour' }}</h2>
            <p>{{ $tour->exists ? 'Change the tour details or reorder its legs. Pilots see the changes at once.' : 'Give the tour a name and difficulty, then add its legs in the order pilots should fly them.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.tours.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to tours</a>
        </div>
    </div>

    @php
        $legRows = old('legs', $tour->exists
            ? $tour->legs->map(fn ($leg) => [
                'departure_airport_id' => (string) $leg->departure_airport_id,
                'arrival_airport_id' => (string) $leg->arrival_airport_id,
                'note' => (string) $leg->note,
            ])->all()
            : []);

        if (! is_array($legRows) || count($legRows) === 0) {
            $legRows = [['departure_airport_id' => '', 'arrival_airport_id' => '', 'note' => '']];
        }
    @endphp

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="adm-card">
                <div class="adm-card-body pt-4">
                    <form method="POST" action="{{ $tour->exists ? route('admin.tours.update', $tour) : route('admin.tours.store') }}" class="adm-form" novalidate>
                        @csrf
                        @if ($tour->exists)
                            @method('PUT')
                        @endif

                        <div class="adm-fieldset">
                            <h3 class="adm-fieldset-title"><i class="bi bi-map" aria-hidden="true"></i> Tour details</h3>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="title">Tour title <span class="adm-required" aria-hidden="true">*</span></label>
                                    <input type="text" name="title" id="title" value="{{ old('title', $tour->title) }}" maxlength="150" required autofocus class="form-control @error('title') is-invalid @enderror" placeholder="Great Lakes Loop">
                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label" for="slug">Web address slug <span class="fw-normal text-muted">(optional)</span></label>
                                    <input type="text" name="slug" id="slug" value="{{ old('slug', $tour->slug) }}" maxlength="160" class="form-control @error('slug') is-invalid @enderror" placeholder="great-lakes-loop">
                                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Leave blank to build it from the title. A duplicate slug gets a number added.</div>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label" for="difficulty">Difficulty <span class="adm-required" aria-hidden="true">*</span></label>
                                    <select name="difficulty" id="difficulty" required class="form-select @error('difficulty') is-invalid @enderror">
                                        @foreach (\Modules\Tours\Models\Tour::DIFFICULTIES as $value => $label)
                                            <option value="{{ $value }}" @selected(old('difficulty', $tour->difficulty ?: 'standard') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('difficulty') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <div class="form-text">Shown as a badge to pilots. It does not limit who can fly the tour.</div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="summary">Short summary <span class="fw-normal text-muted">(optional)</span></label>
                                    <textarea name="summary" id="summary" rows="2" maxlength="300" class="form-control @error('summary') is-invalid @enderror" placeholder="One or two lines for the tour card.">{{ old('summary', $tour->summary) }}</textarea>
                                    @error('summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="description">Description <span class="fw-normal text-muted">(optional)</span></label>
                                    <textarea name="description" id="description" rows="5" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="Tell pilots what makes this tour special and anything they should know before starting.">{{ old('description', $tour->description) }}</textarea>
                                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <div>
                                    <h3 class="adm-fieldset-title mb-1"><i class="bi bi-signpost-split" aria-hidden="true"></i> Tour legs</h3>
                                    <p class="adm-card-sub mb-0">Keep the legs in the order pilots should fly them. Each leg needs two different airports.</p>
                                </div>
                                <button type="button" class="btn adm-btn-outline adm-btn-sm" data-add-leg>
                                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Add leg
                                </button>
                            </div>

                            @if ($errors->has('legs') || $errors->has('legs.*'))
                                <div class="alert alert-danger py-2 mb-3" role="alert">
                                    @foreach (collect($errors->get('legs'))->flatten()->merge(collect($errors->get('legs.*'))->flatten())->unique() as $legError)
                                        <div>{{ $legError }}</div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="adm-leg-builder" data-leg-builder data-next-index="{{ count($legRows) }}">
                                @foreach ($legRows as $index => $legRow)
                                    @include('tours::admin.partials.leg-row', ['index' => $index, 'leg' => $legRow, 'airports' => $airports])
                                @endforeach
                            </div>

                            <template data-leg-template>
                                @include('tours::admin.partials.leg-row', ['index' => '__INDEX__', 'leg' => [], 'airports' => $airports])
                            </template>

                            <div class="adm-decision-box mt-3">
                                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                Leg progress is matched by city pair: a pilot needs an approved PIREP from the leg's departure airport to its arrival airport. Order does not lock progress, so pilots can fly legs in any order they like.
                            </div>
                        </div>

                        <div class="adm-fieldset">
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="is_featured" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_featured" id="is_featured" value="1" @checked((bool) old('is_featured', $tour->is_featured))>
                                <label class="form-check-label fw-semibold" for="is_featured">Feature this tour</label>
                            </div>
                            <div class="form-text mb-3">Featured tours sort first on the public tours page and carry a Featured badge.</div>

                            <div class="form-check form-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1" @checked((bool) old('is_active', $tour->exists ? $tour->is_active : true))>
                                <label class="form-check-label fw-semibold" for="is_active">Visible to pilots</label>
                            </div>
                            <div class="form-text">Turn this off to hide the tour from the public site. Nothing is deleted.</div>
                        </div>

                        <div class="adm-form-actions">
                            <button type="submit" class="btn adm-btn-primary">
                                <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $tour->exists ? 'Save changes' : 'Create tour' }}
                            </button>
                            <a class="btn adm-btn-ghost" href="{{ route('admin.tours.index') }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h3 class="adm-card-title">How tours work</h3>
                        <p class="adm-card-sub">A pilot-focused extra you can switch off at any time.</p>
                    </div>
                </div>
                <div class="adm-card-body">
                    <div class="adm-decision-box">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Active tours appear under <strong>Tours</strong> in the public navigation bar. Signed-in pilots see their progress from their approved PIREPs, and each leg links to booking and PIREP filing.
                    </div>
                    @if ($tour->exists && $tour->is_active)
                        <a class="btn adm-btn-outline w-100 mt-3" href="{{ route('tours.show', $tour) }}" target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open public tour
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const builder = document.querySelector('[data-leg-builder]');
            const template = document.querySelector('[data-leg-template]');
            const addButton = document.querySelector('[data-add-leg]');

            if (!builder || !template || !addButton) {
                return;
            }

            const renumber = () => {
                const rows = builder.querySelectorAll('[data-leg-row]');

                rows.forEach((row, index) => {
                    const marker = row.querySelector('[data-leg-number]');
                    const remove = row.querySelector('[data-remove-leg]');

                    if (marker) {
                        marker.textContent = index + 1;
                    }

                    if (remove) {
                        remove.disabled = rows.length <= 1;
                    }
                });
            };

            addButton.addEventListener('click', () => {
                const nextIndex = Number(builder.dataset.nextIndex || builder.querySelectorAll('[data-leg-row]').length);
                builder.dataset.nextIndex = nextIndex + 1;

                const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
                builder.insertAdjacentHTML('beforeend', html);
                renumber();

                const rows = builder.querySelectorAll('[data-leg-row]');
                const added = rows[rows.length - 1];
                const firstField = added ? added.querySelector('select, input') : null;

                if (firstField) {
                    firstField.focus();
                }
            });

            builder.addEventListener('click', (event) => {
                const button = event.target.closest('[data-remove-leg]');

                if (!button || builder.querySelectorAll('[data-leg-row]').length <= 1) {
                    return;
                }

                const row = button.closest('[data-leg-row]');

                if (row) {
                    row.remove();
                    renumber();
                }
            });

            renumber();
        })();
    </script>
@endpush
