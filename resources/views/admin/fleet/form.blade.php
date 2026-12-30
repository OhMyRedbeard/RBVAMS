@extends('admin::layouts.app')

@section('title', $airframe->exists ? 'Edit airframe type' : 'Add airframe type')
@section('eyebrow', 'Fleet')

@section('content')
    @php
        $selectedType = old('type', $airframe->type ?: \App\Models\AirframeType::TYPE_PASSENGER);
        $selectedUnit = old('weight_unit', $airframe->weight_unit ?: \App\Support\Weight::UNIT_LBS);
        $weightLabel = weight_unit_label($selectedUnit);
        $variantId = old('simbrief_airframe_id', $airframe->simbrief_airframe_id);
        $variantIdDisplay = $variantId ?: 'Type default';
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.fleet.index') }}">Fleet</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $airframe->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $airframe->exists ? 'Edit airframe type' : 'Add airframe type' }}</h2>
            <p>{{ $airframe->exists ? 'Update this airframe type. Existing PIREPs and bookings keep their saved aircraft name and flight details.' : 'Choose the aircraft type and SimBrief variant. SimBrief fills the weight unit, role, range and cruise speed.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.fleet.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to fleet</a>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <div class="adm-decision-box mb-4">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                Enter an ICAO type code and use <strong>Fetch from SimBrief</strong> to pick the exact airframe variant. SimBrief fills the weight unit, role, range and cruise speed. When the variant has a SimBrief airframe ID, the app saves it and sends it with SimBrief flight plans.
            </div>

            <form method="POST" action="{{ $airframe->exists ? route('admin.fleet.update', $airframe) : route('admin.fleet.store') }}" class="adm-form" novalidate id="fleet-form">
                @csrf
                @if ($airframe->exists)
                    @method('PUT')
                @endif
                <input type="hidden" name="weight_unit" id="weight_unit" value="{{ $selectedUnit }}">
                <input type="hidden" name="range_nm" id="range_nm" value="{{ old('range_nm', $airframe->range_nm) }}">
                <input type="hidden" name="cruise_speed_kts" id="cruise_speed_kts" value="{{ old('cruise_speed_kts', $airframe->cruise_speed_kts) }}">
                <input type="hidden" name="simbrief_airframe_id" id="simbrief_airframe_id" value="{{ $variantId }}">

                <div class="adm-fieldset">
                    <h3 class="adm-fieldset-title"><i class="bi bi-airplane" aria-hidden="true"></i> Aircraft type</h3>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="icao_code">ICAO type code <span class="adm-required" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input type="text" name="icao_code" id="icao_code" value="{{ old('icao_code', $airframe->icao_code) }}" maxlength="8" required class="form-control text-uppercase @error('icao_code') is-invalid @enderror" placeholder="A20N">
                                <button type="button" class="btn adm-btn-soft" id="simbrief-fetch">
                                    <i class="bi bi-cloud-arrow-down" aria-hidden="true"></i> <span>Fetch from SimBrief</span>
                                </button>
                            </div>
                            @error('icao_code') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <div class="form-text">2 to 8 letters or numbers, for example B738 or A20N.</div>
                            <div class="form-text" id="simbrief-status" role="status" aria-live="polite"></div>
                            <div class="mt-2 d-none" id="simbrief-picker">
                                <label class="form-label" for="simbrief-variant">SimBrief airframe variant</label>
                                <select id="simbrief-variant" class="form-select"></select>
                                <div class="form-text" id="simbrief-variant-help">Select a variant to fill the weight unit, role, range and variant ID.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">Airframe weight unit</label>
                            <div class="adm-decision-box" id="weight-unit-display">
                                <i class="bi bi-rulers me-1" aria-hidden="true"></i>
                                <span class="js-weight-label">{{ $weightLabel }}</span>
                                <div class="adm-cell-sub mt-1">Taken from the SimBrief airframe variant.</div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="manufacturer">Manufacturer <span class="adm-required" aria-hidden="true">*</span></label>
                            <input type="text" name="manufacturer" id="manufacturer" value="{{ old('manufacturer', $airframe->manufacturer) }}" maxlength="100" required class="form-control @error('manufacturer') is-invalid @enderror" placeholder="Airbus">
                            @error('manufacturer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="name">Aircraft name <span class="adm-required" aria-hidden="true">*</span></label>
                            <input type="text" name="name" id="name" value="{{ old('name', $airframe->name) }}" maxlength="150" required class="form-control @error('name') is-invalid @enderror" placeholder="A320-200N">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="type">Aircraft role <span class="adm-required" aria-hidden="true">*</span></label>
                            <select name="type" id="type" required class="form-select @error('type') is-invalid @enderror">
                                @foreach (\App\Models\AirframeType::TYPES as $value => $label)
                                    <option value="{{ $value }}" @selected($selectedType === $value)>
                                        {{ $label }} — {{ $value === 'cargo' ? 'no passenger seats' : 'passenger seats' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">SimBrief sets the role when you pick a variant.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label d-block">SimBrief variant ID</label>
                            <div class="adm-decision-box" id="variant-id-display">
                                <i class="bi bi-cloud-check me-1" aria-hidden="true"></i>
                                <span class="fw-semibold adm-mono" id="simbrief-airframe-id-display">{{ $variantIdDisplay }}</span>
                                <div class="adm-cell-sub mt-1">Sent with SimBrief flight plans. Type default means no variant ID.</div>
                            </div>
                            @error('simbrief_airframe_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $airframe->exists ? 'Save changes' : 'Add to fleet' }}
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('admin.fleet.index') }}">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('fleet-form');
    if (!form) return;

    const weightInput = document.getElementById('weight_unit');
    const rangeInput = document.getElementById('range_nm');
    const cruiseInput = document.getElementById('cruise_speed_kts');
    const variantIdInput = document.getElementById('simbrief_airframe_id');
    const variantIdDisplay = document.getElementById('simbrief-airframe-id-display');
    const typeSelect = document.getElementById('type');
    const icaoInput = document.getElementById('icao_code');
    const manufacturerInput = document.getElementById('manufacturer');
    const nameInput = document.getElementById('name');
    const fetchButton = document.getElementById('simbrief-fetch');
    const statusBox = document.getElementById('simbrief-status');
    const picker = document.getElementById('simbrief-picker');
    const variantSelect = document.getElementById('simbrief-variant');
    const variantHelp = document.getElementById('simbrief-variant-help');
    const fetchUrl = @json(route('admin.fleet.simbrief'));

    let simbriefData = null;

    function weightLabel() {
        return weightInput.value === 'kg' ? 'kg' : 'lb';
    }

    function setStatus(message, tone) {
        if (!statusBox) return;
        statusBox.textContent = message || '';
        statusBox.className = 'form-text' + (tone === 'error' ? ' text-danger' : (tone === 'ok' ? ' text-success' : ''));
    }

    function syncUnitLabels() {
        const label = weightLabel();
        document.querySelectorAll('.js-weight-label').forEach(function (node) {
            node.textContent = label;
        });
    }

    function applyVariant(index) {
        if (!simbriefData || index === '') return;
        const option = simbriefData.options[index];
        if (!option) return;

        if (simbriefData.manufacturer) {
            manufacturerInput.value = simbriefData.manufacturer;
        }
        if (option.name) {
            nameInput.value = option.name;
        }

        variantIdInput.value = option.airframe_id || '';
        if (variantIdDisplay) {
            variantIdDisplay.textContent = option.airframe_id || 'Type default';
        }

        rangeInput.value = option.range_nm ? String(option.range_nm) : '';
        cruiseInput.value = option.cruise_speed_kts ? String(option.cruise_speed_kts) : '';
        typeSelect.value = option.is_cargo ? 'cargo' : 'passenger';
        weightInput.value = option.weight_unit === 'kg' ? 'kg' : 'lbs';

        syncUnitLabels();

        const details = [
            option.name,
            option.comments,
            option.engines,
            'Weight unit: ' + option.weight_label,
            option.airframe_id ? 'Variant ID: ' + option.airframe_id : 'SimBrief type default',
        ].filter(Boolean);

        setStatus('Loaded from SimBrief: ' + details.join(' · ') + '. Save to add it to the fleet.', 'ok');
        if (variantHelp) {
            variantHelp.textContent = 'Weight unit, role, range and variant ID come from SimBrief.';
        }
    }

    fetchButton.addEventListener('click', function () {
        const icao = icaoInput.value.trim().toUpperCase();
        icaoInput.value = icao;

        if (!/^[A-Z0-9]{2,8}$/.test(icao)) {
            setStatus('Enter a valid ICAO type code first (2 to 8 letters or numbers).', 'error');
            picker.classList.add('d-none');
            return;
        }

        const original = fetchButton.innerHTML;
        fetchButton.disabled = true;
        fetchButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Fetching…';
        setStatus('Looking up ' + icao + ' on SimBrief…', '');
        picker.classList.add('d-none');

        fetch(fetchUrl + '?icao=' + encodeURIComponent(icao), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(async function (response) {
                let payload = {};
                try { payload = await response.json(); } catch (error) { payload = {}; }
                if (!response.ok) {
                    throw new Error(payload.message || 'SimBrief airframe lookup failed.');
                }
                return payload;
            })
            .then(function (data) {
                simbriefData = data;
                variantSelect.innerHTML = '';
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = data.options.length
                    ? 'Choose a SimBrief variant…'
                    : 'No variants found';
                variantSelect.appendChild(placeholder);

                data.options.forEach(function (option) {
                    const opt = document.createElement('option');
                    opt.value = String(option.index);
                    const parts = [option.name];
                    if (option.comments) parts.push(option.comments);
                    if (option.engines) parts.push(option.engines);
                    parts.push(option.weight_label);
                    opt.textContent = parts.join(' · ');
                    variantSelect.appendChild(opt);
                });

                picker.classList.remove('d-none');
                setStatus(data.options.length
                    ? 'SimBrief found ' + data.options.length + ' variant' + (data.options.length === 1 ? '' : 's') + ' for ' + data.icao + '. Choose one to fill the weight unit, role and range.'
                    : 'SimBrief has no variants for ' + data.icao + '. Try another ICAO type code.', data.options.length ? '' : 'error');
            })
            .catch(function (error) {
                setStatus(error.message || 'Could not load SimBrief airframe data.', 'error');
            })
            .finally(function () {
                fetchButton.disabled = false;
                fetchButton.innerHTML = original;
            });
    });

    variantSelect.addEventListener('change', function () {
        applyVariant(this.value);
    });

    syncUnitLabels();
})();
</script>
@endpush
