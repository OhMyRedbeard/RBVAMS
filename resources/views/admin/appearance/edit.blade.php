@extends('admin::layouts.app')

@section('title', 'Appearance')
@section('eyebrow', 'System')

@section('content')
    @php
        $previewColors = [];

        foreach ($defaults as $name => $definition) {
            $previewColors[$name] = \App\Support\Color::normalize(old('colors.'.$name, $colors[$name]), $definition['default']);
        }

        $logoUrl = $imageUrls['logo'] ?? null;

        $wordingFields = [];

        foreach ($wording as $key => $value) {
            $wordingFields[$key] = 'wording_'.str_replace('.', '_', $key);
        }

        $titleValue = old($wordingFields['home.hero_title'], $wording['home.hero_title']);
        $kickerValue = old($wordingFields['home.hero_kicker'], $wording['home.hero_kicker']);
        $taglineValue = old($wordingFields['airline.tagline'], $wording['airline.tagline']);
    @endphp

    <div class="adm-page-head">
        <div>
            <p class="adm-breadcrumb"><a href="{{ route('admin.dashboard') }}">RBVAMS</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Appearance</p>
            <h2>Appearance</h2>
            <p>One solid base theme, branded by you. Change the palette, swap the logo and hero image, rewrite the taglines and catchphrases, or add custom CSS. Every public page updates at once.</p>
        </div>
        <div class="adm-page-actions">
            <a class="btn adm-btn-outline" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View crew center
            </a>
            <form method="POST" action="{{ route('admin.appearance.reset') }}" onsubmit="return confirm('Reset the appearance to RBVAMS defaults? Colours, wording, custom CSS and uploaded images are reset. Your airline name, ICAO and contact email are kept.');">
                @csrf
                <button type="submit" class="btn adm-btn-danger">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset to defaults
                </button>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.appearance.update') }}" enctype="multipart/form-data" class="adm-form" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Palette</h3>
                            <p class="adm-card-sub">Six colours drive the whole crew center: buttons, navigation, backgrounds, cards and highlights.</p>
                        </div>
                        <span class="adm-badge adm-badge-neutral"><i class="bi bi-droplet-half" aria-hidden="true"></i> CSS variables</span>
                    </div>
                    <div class="adm-card-body pt-0">
                        <div class="adm-color-list">
                            @foreach ($colors as $name => $hex)
                                @php
                                    $definition = $defaults[$name];
                                    $value = old('colors.'.$name, $hex);
                                    $pickerValue = \App\Support\Color::normalize($value, $definition['default']);
                                @endphp
                                <div class="adm-color-row" data-color-row data-color-name="{{ $name }}">
                                    <input type="color" value="{{ $pickerValue }}" class="adm-color-picker" data-color-picker aria-label="{{ $definition['label'] }} colour picker" tabindex="-1">
                                    <div class="adm-color-info">
                                        <label class="form-label mb-0" for="color-{{ $name }}">{{ $definition['label'] }}</label>
                                        <p class="adm-color-desc">{{ $definition['description'] }}</p>
                                        @error('colors.'.$name)
                                            <div class="text-danger small fw-semibold">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="adm-color-value">
                                        <input type="text" name="colors[{{ $name }}]" id="color-{{ $name }}" value="{{ $value }}" maxlength="7" class="form-control adm-hex-input @error('colors.'.$name) is-invalid @enderror" data-color-text spellcheck="false" autocomplete="off" placeholder="{{ $definition['default'] }}">
                                        <span class="adm-color-default">Default {{ $definition['default'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Logos &amp; images</h3>
                            <p class="adm-card-sub">Upload a logo, a hero image and a browser favicon. PNG, JPG or WebP. The logo sits on a soft light badge so it stays readable on the dark header.</p>
                        </div>
                    </div>
                    <div class="adm-card-body pt-0">
                        <div class="adm-upload-list">
                            @foreach ($images as $image => $definition)
                                @php
                                    $currentUrl = $imageUrls[$image] ?? null;
                                    $placeholderIcon = match ($image) {
                                        'logo' => 'bi-airplane-engines-fill',
                                        'hero_image' => 'bi-image',
                                        default => 'bi-bookmark-star',
                                    };
                                @endphp
                                <div class="adm-upload-row">
                                    <div class="adm-upload-preview adm-upload-preview-{{ $image }}">
                                        <img src="{{ $currentUrl }}" alt="" data-preview-for="{{ $image }}" class="{{ $currentUrl ? '' : 'd-none' }}">
                                        <i class="bi {{ $placeholderIcon }} {{ $currentUrl ? 'd-none' : '' }}" data-preview-placeholder="{{ $image }}" aria-hidden="true"></i>
                                    </div>
                                    <div class="adm-upload-controls">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <label class="form-label mb-0" for="{{ $image }}">{{ $definition['label'] }}</label>
                                            @if ($currentUrl)
                                                <span class="adm-badge adm-badge-approved"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Custom image live</span>
                                            @else
                                                <span class="adm-badge adm-badge-neutral">Using default</span>
                                            @endif
                                        </div>
                                        <p class="adm-card-sub mt-1 mb-2">{{ $definition['description'] }}</p>
                                        <input type="file" name="{{ $image }}" id="{{ $image }}" accept="{{ $definition['accept'] }}" class="form-control @error($image) is-invalid @enderror" data-image-input="{{ $image }}">
                                        @error($image)
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                        @if ($currentUrl)
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" name="remove_{{ $image }}" id="remove_{{ $image }}" value="1" @checked(old('remove_'.$image))>
                                                <label class="form-check-label small" for="remove_{{ $image }}">Remove current image and go back to the default</label>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="adm-card mb-3">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Wording, taglines &amp; catchphrases</h3>
                            <p class="adm-card-sub">The words pilots read on the home page, footer and browser search results. Leave a field blank to use the RBVAMS default.</p>
                        </div>
                    </div>
                    <div class="adm-card-body pt-0">
                        @foreach (\App\Services\Appearance::WORDING as $key => $definition)
                            @php
                                $field = $wordingFields[$key];
                                $fieldValue = old($field, $wording[$key]);
                            @endphp
                            <div class="adm-wording-row">
                                <label class="form-label" for="{{ $field }}">{{ $definition['label'] }}</label>
                                @if (($definition['type'] ?? 'input') === 'textarea')
                                    <textarea name="{{ $field }}" id="{{ $field }}" rows="{{ $definition['rows'] ?? 2 }}" maxlength="{{ $definition['max'] }}" class="form-control @error($field) is-invalid @enderror" data-wording-preview="{{ $key }}" placeholder="{{ $definition['default'] ?: 'Airline name · Virtual airline' }}">{{ $fieldValue }}</textarea>
                                @else
                                    <input type="text" name="{{ $field }}" id="{{ $field }}" value="{{ $fieldValue }}" maxlength="{{ $definition['max'] }}" class="form-control @error($field) is-invalid @enderror" data-wording-preview="{{ $key }}" placeholder="{{ $definition['default'] ?: 'Airline name · Virtual airline' }}">
                                @endif
                                @error($field)
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text">{{ $definition['help'] }} Up to {{ $definition['max'] }} characters.</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="adm-card">
                    <div class="adm-card-head">
                        <div>
                            <h3 class="adm-card-title">Custom CSS <span class="fw-normal text-muted">(optional)</span></h3>
                            <p class="adm-card-sub">For deeper tweaks. Added to every public page after the base theme and your palette. It does not change the admin panel.</p>
                        </div>
                    </div>
                    <div class="adm-card-body pt-0">
                        <label class="visually-hidden" for="custom_css">Custom CSS</label>
                        <textarea name="custom_css" id="custom_css" rows="8" maxlength="20000" class="form-control adm-code @error('custom_css') is-invalid @enderror" spellcheck="false" placeholder="/* Example: rounder cards and a brighter hero highlight */&#10;:root { --rb-radius: 0.85rem; }&#10;.rb-hero-title span { color: #ffffff; background: none; -webkit-text-fill-color: currentColor; }">{{ old('custom_css', $customCss) }}</textarea>
                        @error('custom_css')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="form-text mt-2">
                            Useful variables: <code>--rb-accent</code> (primary), <code>--rb-navy-950</code> (dark), <code>--rb-bg</code> (page background), <code>--rb-surface</code> (cards), <code>--rb-text</code>, <code>--rb-gold</code> (highlight), <code>--rb-radius</code> (corner rounding).
                        </div>
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button type="submit" class="btn adm-btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Save appearance
                    </button>
                    <a class="btn adm-btn-ghost" href="{{ route('home') }}" target="_blank" rel="noopener">Preview crew center</a>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="adm-preview-sticky">
                    <div class="adm-card mb-3">
                        <div class="adm-card-head">
                            <div>
                                <h3 class="adm-card-title">Live preview</h3>
                                <p class="adm-card-sub">The crew center home page, in miniature. Updates as you edit.</p>
                            </div>
                        </div>
                        <div class="adm-card-body pt-0">
                            @php
                                $pvOnDark = \App\Support\Color::contrastText($previewColors['dark']);
                                $pvOnDarkSoft = \App\Support\Color::ensureContrast(\App\Support\Color::mix($pvOnDark, $previewColors['dark'], 0.2), $previewColors['dark'], 7.0, $pvOnDark);
                                $pvOnDarkGold = \App\Support\Color::ensureContrast($pvOnDark === '#ffffff' ? $previewColors['highlight'] : \App\Support\Color::darken($previewColors['highlight'], 0.5), $previewColors['dark'], 4.5, $pvOnDark);
                            @endphp
                            <div class="adm-preview" data-brand-preview style="--pv-primary: {{ $previewColors['primary'] }}; --pv-dark: {{ $previewColors['dark'] }}; --pv-bg: {{ $previewColors['background'] }}; --pv-surface: {{ $previewColors['surface'] }}; --pv-text: {{ $previewColors['text'] }}; --pv-highlight: {{ $previewColors['highlight'] }}; --pv-on-dark: {{ $pvOnDark }}; --pv-on-dark-soft: {{ $pvOnDarkSoft }}; --pv-on-dark-line: {{ \App\Support\Color::rgba($pvOnDark, 0.3) }}; --pv-on-dark-gold: {{ $pvOnDarkGold }};">
                                <div class="adm-preview-nav">
                                    <span class="adm-preview-mark">
                                        <img src="{{ $logoUrl }}" alt="" data-preview-for="logo" class="{{ $logoUrl ? '' : 'd-none' }}">
                                        <i class="bi bi-airplane-engines-fill {{ $logoUrl ? 'd-none' : '' }}" data-preview-placeholder="logo" aria-hidden="true"></i>
                                    </span>
                                    <span class="adm-preview-brand">{{ setting('airline.name', 'Redbeard Virtual Airlines') }}</span>
                                    <span class="adm-preview-navpill">Book</span>
                                </div>
                                <div class="adm-preview-hero">
                                    <span class="adm-preview-kicker" data-preview-wording="home.hero_kicker">{{ $kickerValue !== '' ? $kickerValue : setting('airline.name', 'Redbeard Virtual Airlines').' · Virtual airline' }}</span>
                                    <div class="adm-preview-title" data-preview-wording="home.hero_title">{!! nl2br(e($titleValue)) !!}</div>
                                    <p class="adm-preview-lead" data-preview-wording="airline.tagline">{{ $taglineValue }}</p>
                                    <div class="adm-preview-actions">
                                        <span class="adm-preview-btn">Book a flight</span>
                                        <span class="adm-preview-ghost">Schedules</span>
                                    </div>
                                </div>
                                <div class="adm-preview-cards">
                                    <div class="adm-preview-card">
                                        <strong>Unique routes</strong>
                                        <span>Built from approved PIREPs</span>
                                    </div>
                                    <div class="adm-preview-card">
                                        <strong>Airframe fleet</strong>
                                        <span>SimBrief variants &amp; weight units</span>
                                    </div>
                                </div>
                            </div>

                            <div class="adm-preview-swatches">
                                @foreach ($colors as $name => $hex)
                                    <span class="adm-preview-swatch" title="{{ $defaults[$name]['label'] }}">
                                        <i data-preview-swatch="{{ $name }}" style="background: {{ $previewColors[$name] }}"></i>
                                        <em>{{ ucfirst($name) }}</em>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="adm-card mb-3">
                        <div class="adm-card-head">
                            <div>
                                <h3 class="adm-card-title">How branding works</h3>
                                <p class="adm-card-sub">Safe to change at any time.</p>
                            </div>
                        </div>
                        <div class="adm-card-body pt-0">
                            <div class="adm-decision-box mb-3">
                                <i class="bi bi-layers me-1" aria-hidden="true"></i>
                                RBVAMS ships one base theme in <code>themes/base</code>. Your colours, wording and CSS are stored in the database and your images in <code>storage/app/public/appearance</code>, so updates never overwrite your branding.
                            </div>
                            <ul class="adm-help-list">
                                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span><strong>Palette</strong> re-skins every public page, including bookings, schedules and module pages.</span></li>
                                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span><strong>Logo</strong> appears in the header and footer; upload a wide image with a transparent background for the best fit.</span></li>
                                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span><strong>Hero image</strong> replaces the built-in artwork behind the home page headline.</span></li>
                                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span><strong>Reset to defaults</strong> restores the base theme look and copy but keeps your airline name, ICAO and contact email.</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const preview = document.querySelector('[data-brand-preview]');
            const colorRows = document.querySelectorAll('[data-color-row]');
            const colorNames = ['primary', 'dark', 'background', 'surface', 'text', 'highlight'];

            const hexToRgb = (hex) => {
                const value = hex.replace('#', '');

                return [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16));
            };

            const luminance = (hex) => {
                const channels = hexToRgb(hex).map((channel) => {
                    const value = channel / 255;

                    return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
                });

                return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
            };

            const contrastRatio = (a, b) => {
                const light = Math.max(luminance(a), luminance(b));
                const dark = Math.min(luminance(a), luminance(b));

                return (light + 0.05) / (dark + 0.05);
            };

            const contrastText = (background) => {
                const white = contrastRatio(background, '#ffffff');
                const ink = contrastRatio(background, '#0b1b2b');

                if (Math.max(white, ink) >= 4.5) {
                    return white >= ink ? '#ffffff' : '#0b1b2b';
                }

                return white >= contrastRatio(background, '#000000') ? '#ffffff' : '#000000';
            };

            const mixHex = (a, b, weight) => {
                const first = hexToRgb(a);
                const second = hexToRgb(b);
                const mixed = first.map((channel, index) => Math.round(channel + (second[index] - channel) * weight));

                return '#' + mixed.map((channel) => channel.toString(16).padStart(2, '0')).join('');
            };

            const ensureContrast = (color, background, minimum = 4.5, fallback = null) => {
                if (contrastRatio(color, background) >= minimum) {
                    return color;
                }

                let target = fallback || contrastText(background);

                if (contrastRatio(target, background) < minimum && contrastRatio('#000000', background) > contrastRatio(target, background)) {
                    target = '#000000';
                }

                if (contrastRatio(target, background) < minimum) {
                    return target;
                }

                let low = 0;
                let high = 1;
                let best = target;

                for (let i = 0; i < 14; i++) {
                    const weight = (low + high) / 2;
                    const candidate = mixHex(color, target, weight);

                    if (contrastRatio(candidate, background) >= minimum) {
                        high = weight;
                        best = candidate;
                    } else {
                        low = weight;
                    }
                }

                return best;
            };

            const setPreviewColor = (name, hex) => {
                if (!preview || !/^#[0-9a-f]{6}$/i.test(hex)) {
                    return;
                }

                const cssName = name === 'background' ? 'bg' : name;
                preview.style.setProperty('--pv-' + cssName, hex);

                if (name === 'dark' || name === 'highlight') {
                    const dark = preview.style.getPropertyValue('--pv-dark').trim();
                    const highlight = preview.style.getPropertyValue('--pv-highlight').trim();

                    if (/^#[0-9a-f]{6}$/i.test(dark) && /^#[0-9a-f]{6}$/i.test(highlight)) {
                        const onDark = contrastText(dark);
                        const goldBase = onDark === '#ffffff' ? highlight : mixHex(highlight, '#000000', 0.5);
                        const line = onDark === '#ffffff' ? 'rgba(255, 255, 255, 0.3)' : onDark === '#000000' ? 'rgba(0, 0, 0, 0.3)' : 'rgba(11, 27, 43, 0.3)';

                        preview.style.setProperty('--pv-on-dark', onDark);
                        preview.style.setProperty('--pv-on-dark-soft', ensureContrast(mixHex(onDark, dark, 0.2), dark, 7, onDark));
                        preview.style.setProperty('--pv-on-dark-line', line);
                        preview.style.setProperty('--pv-on-dark-gold', ensureContrast(goldBase, dark, 4.5, onDark));
                    }
                }

                const swatch = document.querySelector('[data-preview-swatch="' + name + '"]');

                if (swatch) {
                    swatch.style.background = hex;
                }
            };

            colorRows.forEach((row) => {
                const name = row.dataset.colorName;
                const picker = row.querySelector('[data-color-picker]');
                const text = row.querySelector('[data-color-text]');

                if (!picker || !text) {
                    return;
                }

                picker.addEventListener('input', () => {
                    text.value = picker.value.toLowerCase();
                    text.classList.remove('is-invalid');
                    setPreviewColor(name, picker.value);
                });

                text.addEventListener('input', () => {
                    let value = text.value.trim();

                    if (value !== '' && value.charAt(0) !== '#') {
                        value = '#' + value.replace(/^#+/, '');
                    }

                    if (/^#[0-9a-f]{6}$/i.test(value)) {
                        picker.value = value;
                        setPreviewColor(name, value.toLowerCase());
                    }
                });
            });

            const renderTitle = (value) => {
                const lines = String(value || '').split(/\r\n|\r|\n/).map((line) => line.trim()).filter((line) => line !== '');

                return lines.length > 0 ? lines : ['The airline,', 'without the bloat.'];
            };

            const wordingInputs = document.querySelectorAll('[data-wording-preview]');

            const updatePreviewWording = (key, value) => {
                const target = document.querySelector('[data-preview-wording="' + key + '"]');

                if (!target) {
                    return;
                }

                if (key === 'home.hero_title') {
                    const lines = renderTitle(value);
                    target.textContent = '';

                    lines.forEach((line, index) => {
                        if (index > 0) {
                            target.appendChild(document.createElement('br'));
                        }

                        const el = document.createElement('span');

                        if (index === lines.length - 1 && lines.length > 1) {
                            el.className = 'is-accent';
                        }

                        el.textContent = line;
                        target.appendChild(el);
                    });

                    return;
                }

                if (key === 'home.hero_kicker' && String(value).trim() === '') {
                    target.textContent = @js(setting('airline.name', 'Redbeard Virtual Airlines').' · Virtual airline');

                    return;
                }

                target.textContent = value;
            };

            wordingInputs.forEach((input) => {
                updatePreviewWording(input.dataset.wordingPreview, input.value);
                input.addEventListener('input', () => updatePreviewWording(input.dataset.wordingPreview, input.value));
            });

            document.querySelectorAll('[data-image-input]').forEach((input) => {
                input.addEventListener('change', () => {
                    const key = input.dataset.imageInput;
                    const file = input.files && input.files[0];

                    if (!file || !file.type.startsWith('image/')) {
                        return;
                    }

                    const url = URL.createObjectURL(file);

                    document.querySelectorAll('[data-preview-for="' + key + '"]').forEach((img) => {
                        img.src = url;
                        img.classList.remove('d-none');
                    });

                    document.querySelectorAll('[data-preview-placeholder="' + key + '"]').forEach((placeholder) => {
                        placeholder.classList.add('d-none');
                    });
                });
            });
        })();
    </script>
@endpush
