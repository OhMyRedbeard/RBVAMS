@php
    $leg = is_array($leg ?? null) ? $leg : [];
    $selectedDeparture = (string) old("legs.$index.departure_airport_id", $leg['departure_airport_id'] ?? '');
    $selectedArrival = (string) old("legs.$index.arrival_airport_id", $leg['arrival_airport_id'] ?? '');
    $legNote = old("legs.$index.note", $leg['note'] ?? '');
@endphp

<div class="adm-leg-row" data-leg-row>
    <div class="adm-leg-marker" data-leg-number aria-hidden="true">{{ is_numeric($index) ? ((int) $index + 1) : '#' }}</div>

    <div class="adm-leg-fields">
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label adm-leg-label" for="leg-{{ $index }}-departure">From <span class="adm-required" aria-hidden="true">*</span></label>
                <select name="legs[{{ $index }}][departure_airport_id]" id="leg-{{ $index }}-departure" class="form-select @error("legs.$index.departure_airport_id") is-invalid @enderror">
                    <option value="">Choose departure…</option>
                    @foreach ($airports as $airport)
                        <option value="{{ $airport->id }}" @selected($selectedDeparture === (string) $airport->id)>{{ $airport->label }}</option>
                    @endforeach
                </select>
                @error("legs.$index.departure_airport_id")
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label adm-leg-label" for="leg-{{ $index }}-arrival">To <span class="adm-required" aria-hidden="true">*</span></label>
                <select name="legs[{{ $index }}][arrival_airport_id]" id="leg-{{ $index }}-arrival" class="form-select @error("legs.$index.arrival_airport_id") is-invalid @enderror">
                    <option value="">Choose arrival…</option>
                    @foreach ($airports as $airport)
                        <option value="{{ $airport->id }}" @selected($selectedArrival === (string) $airport->id)>{{ $airport->label }}</option>
                    @endforeach
                </select>
                @error("legs.$index.arrival_airport_id")
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label class="form-label adm-leg-label" for="leg-{{ $index }}-note">Leg note <span class="fw-normal text-muted">(optional)</span></label>
                <input type="text" name="legs[{{ $index }}][note]" id="leg-{{ $index }}-note" value="{{ $legNote }}" maxlength="255" class="form-control @error("legs.$index.note") is-invalid @enderror" placeholder="A hint or highlight for this leg, shown to pilots.">
                @error("legs.$index.note")
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <button type="button" class="btn adm-btn-ghost adm-btn-sm adm-leg-remove" data-remove-leg title="Remove this leg" aria-label="Remove this leg">
        <i class="bi bi-x-lg" aria-hidden="true"></i>
    </button>
</div>
