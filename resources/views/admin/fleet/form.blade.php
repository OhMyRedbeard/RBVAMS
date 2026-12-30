@extends('admin::layouts.app')

@section('title', $airframe->exists ? 'Edit airframe type' : 'Add airframe type')
@section('eyebrow', 'Fleet')

@section('content')
    @php
        $selectedType = old('type', $airframe->type ?: \App\Models\AirframeType::TYPE_PASSENGER);
        $selectedUnit = old('weight_unit', $airframe->weight_unit ?: \App\Support\Weight::UNIT_LBS);
        $weightLabel = weight_unit_label($selectedUnit);
        $passengerCapacityValue = old('passenger_capacity', $airframe->exists && ! $airframe->isCargo() ? $airframe->passenger_capacity : '');
        $cargoCapacityValue = old('cargo_capacity', $airframe->exists && $airframe->isCargo() ? weight_value($airframe->cargo_capacity_lbs, $selectedUnit) : '');
        $passengerCapacityDisplay = $passengerCapacityValue !== '' && (int) $passengerCapacityValue > 0
            ? number_format((int) $passengerCapacityValue).' seats'
            : 'Not filled. Fetch from SimBrief.';
        $cargoCapacityDisplay = $cargoCapacityValue !== '' && (int) $cargoCapacityValue > 0
            ? number_format((int) $cargoCapacityValue).' '.$weightLabel
            : 'Not filled. Fetch from SimBrief.';
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> <a href="{{ route('admin.fleet.index') }}">Fleet</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> {{ $airframe->exists ? 'Edit' : 'Add' }}</p>
            <h2>{{ $airframe->exists ? 'Edit airframe type' : 'Add airframe type' }}</h2>
            <p>{{ $airframe->exists ? 'Update this airframe type. Existing PIREPs and bookings keep their saved aircraft name and fare details.' : 'Choose the aircraft type and SimBrief variant. SimBrief fills the weight unit, role and total capacity. Standard class prices are filled automatically when you save.' }}</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('admin.fleet.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to fleet</a>
        </div>
    </div>

    <div class="adm-card adm-form-narrow">
        <div class="adm-card-body pt-4">
            <div class="adm-decision-box mb-4">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                Enter an ICAO type code and use <strong>Fetch from SimBrief</strong> to pick the exact airframe variant. SimBrief fills the weight unit, role and total capacity. Total capacity is shown read-only, and standard ticket prices are filled automatically when you save. Only range and cruise speed need review before saving. When SimBrief leaves cargo capacity empty, the app uses maximum zero fuel weight minus operating empty weight.
            </div>

            <form method="POST" action="{{ $airframe->exists ? route('admin.fleet.update', $airframe) : route('admin.fleet.store') }}" class="adm-form" novalidate id="fleet-form">
                @csrf
                @if ($airframe->exists)
                    @method('PUT')
                @endif
                <input type="hidden" name="weight_unit" id="weight_unit" value="{{ $selectedUnit }}">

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
                                <div class="form-text" id="simbrief-variant-help">Select a variant to fill the weight unit, role and total capacity.</div>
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
                                        {{ $label }} — {{ $value === 'cargo' ? 'no passenger seats, C class only' : 'passenger seats, F/J/W/Y classes' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">SimBrief sets the role when you pick a variant.</div>
                        </div>

                        <div class="col-sm-4">
                            <label class="form-label" for="range_nm">Range <span class="adm-required" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input type="number" name="range_nm" id="range_nm" value="{{ old('range_nm', $airframe->range_nm) }}" min="50" max="20000" step="1" required class="form-control @error('range_nm') is-invalid @enderror" placeholder="2935">
                                <span class="input-group-text">nm</span>
                                @error('range_nm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="cruise_speed_kts">Cruise speed <span class="adm-required" aria-hidden="true">*</span></label>
                            <div class="input-group">
                                <input type="number" name="cruise_speed_kts" id="cruise_speed_kts" value="{{ old('cruise_speed_kts', $airframe->cruise_speed_kts) }}" min="50" max="1000" step="1" required class="form-control @error('cruise_speed_kts') is-invalid @enderror" placeholder="453">
                                <span class="input-group-text">kts</span>
                                @error('cruise_speed_kts') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="adm-fieldset">
                    <h3 class="adm-fieldset-title"><i class="bi bi-speedometer2" aria-hidden="true"></i> Total capacity</h3>
                    <p class="adm-card-sub mb-3">Filled from SimBrief and shown read-only. The total capacity cannot be changed here. Standard ticket prices for the selected role are filled automatically when you save.</p>

                    <div class="row g-3">
                        <div class="col-md-6" id="passenger-capacity-section">
                            <label class="form-label d-block">Total passenger seats</label>
                            <div class="adm-decision-box">
                                <i class="bi bi-people me-1" aria-hidden="true"></i>
                                <span class="fw-semibold" id="passenger-capacity-display">{{ $passengerCapacityDisplay }}</span>
                                <div class="adm-cell-sub mt-1">Taken from the SimBrief airframe variant.</div>
                            </div>
                            <input type="hidden" name="passenger_capacity" id="passenger_capacity" value="{{ $passengerCapacityValue }}">
                            @error('passenger_capacity') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6" id="cargo-capacity-section">
                            <label class="form-label d-block">Total cargo capacity</label>
                            <div class="adm-decision-box">
                                <i class="bi bi-box-seam me-1" aria-hidden="true"></i>
                                <span class="fw-semibold" id="cargo-capacity-display">{{ $cargoCapacityDisplay }}</span>
                                <div class="adm-cell-sub mt-1">From SimBrief max cargo, or maximum zero fuel weight minus operating empty weight in <span class="js-weight-label">{{ $weightLabel }}</span>.</div>
                            </div>
                            <input type="hidden" name="cargo_capacity" id="cargo_capacity" value="{{ $cargoCapacityValue }}">
                            @error('cargo_capacity') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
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

    const typeSelect = document.getElementById('type');
    const weightInput = document.getElementById('weight_unit');
    const passengerSection = document.getElementById('passenger-capacity-section');
    const cargoSection = document.getElementById('cargo-capacity-section');
    const passengerCapacity = document.getElementById('passenger_capacity');
    const cargoCapacity = document.getElementById('cargo_capacity');
    const passengerDisplay = document.getElementById('passenger-capacity-display');
    const cargoDisplay = document.getElementById('cargo-capacity-display');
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

    function formatNumber(value) {
        return Number(value).toLocaleString('en-US');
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

    function syncCapacityDisplay() {
        const cargo = typeSelect.value === 'cargo';
        passengerSection.classList.toggle('d-none', cargo);
        cargoSection.classList.toggle('d-none', !cargo);
        passengerCapacity.disabled = cargo;
        cargoCapacity.disabled = !cargo;

        const pax = parseInt(passengerCapacity.value || '0', 10);
        const cargoValue = parseInt(cargoCapacity.value || '0', 10);

        if (passengerDisplay) {
            passengerDisplay.textContent = pax > 0
                ? formatNumber(pax) + ' seats'
                : 'Not filled. Fetch from SimBrief.';
        }
        if (cargoDisplay) {
            cargoDisplay.textContent = cargoValue > 0
                ? formatNumber(cargoValue) + ' ' + weightLabel()
                : 'Not filled. Fetch from SimBrief.';
        }
    }

    function syncType() {
        syncCapacityDisplay();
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

        passengerCapacity.value = '';
        cargoCapacity.value = '';

        const isCargo = !!option.is_cargo;

        if (isCargo) {
            typeSelect.value = 'cargo';
            weightInput.value = option.weight_unit === 'kg' ? 'kg' : 'lbs';
            if (option.max_cargo) {
                cargoCapacity.value = option.max_cargo;
            }
        } else {
            typeSelect.value = 'passenger';
            weightInput.value = option.weight_unit === 'kg' ? 'kg' : 'lbs';
            if (option.max_pax) {
                passengerCapacity.value = option.max_pax;
            }
        }

        syncUnitLabels();
        syncType();

        const hasCapacity = isCargo ? !!option.max_cargo : !!option.max_pax;
        const capacityText = isCargo
            ? (option.max_cargo ? formatNumber(option.max_cargo) + ' ' + option.weight_label + ' cargo' : 'not provided')
            : (option.max_pax ? formatNumber(option.max_pax) + ' seats' : 'not provided');

        const details = [
            option.name,
            option.comments,
            option.engines,
            'Weight unit: ' + option.weight_label,
            'Total capacity: ' + capacityText,
        ].filter(Boolean);

        if (hasCapacity) {
            setStatus('Loaded from SimBrief: ' + details.join(' · ') + '. Standard ticket prices will be filled automatically on save. Check range and cruise speed, then save.', 'ok');
            if (variantHelp) {
                variantHelp.textContent = 'Weight unit and total capacity come from SimBrief. Standard ticket prices are filled automatically on save.';
            }
        } else {
            setStatus('SimBrief did not provide a total capacity for this variant. Choose another variant.', 'error');
            if (variantHelp) {
                variantHelp.textContent = 'This variant has no total capacity in SimBrief. Choose another variant.';
            }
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
                    if (option.max_pax) parts.push(option.max_pax + ' pax');
                    if (option.max_cargo) parts.push(option.max_cargo.toLocaleString() + ' ' + option.weight_label + ' cargo');
                    opt.textContent = parts.join(' · ');
                    variantSelect.appendChild(opt);
                });

                picker.classList.remove('d-none');
                setStatus(data.options.length
                    ? 'SimBrief found ' + data.options.length + ' variant' + (data.options.length === 1 ? '' : 's') + ' for ' + data.icao + '. Choose one to fill the weight unit, role and total capacity.'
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

    typeSelect.addEventListener('change', syncType);
    syncUnitLabels();
    syncType();
})();
</script>
@endpush
