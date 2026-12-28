@php
    $brandLogoUrl = appearance_image('logo');
@endphp
@if ($brandLogoUrl)
    <img src="{{ $brandLogoUrl }}" alt="" class="rb-brand-logo">
@else
    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
        <rect width="48" height="48" rx="14" fill="var(--rb-accent, #C8102E)"/>
        <path d="M9.5 33.8 38.6 11.6l-7.8 23.7-6.4-8.1-7.6 5.3 1.1-9.1z" fill="#FFFFFF"/>
        <path d="m20.8 31.2 6.4-11.2-10 7.2z" fill="var(--rb-gold, #FFD4AD)"/>
    </svg>
@endif
