@props([
    'variant' => 'light', // light | dark
    'badge' => null,
    'height' => null,
    'layout' => 'auto', // auto | inline | stacked
])

@php
    $isAuthRoute = request()->routeIs('filament.*.auth.*');
    $isStacked = $layout === 'stacked' || ($layout === 'auto' && $isAuthRoute);
    $isDark = $variant === 'dark';

    $resolved = app(\App\Core\Services\BrandLogoService::class)->resolveLogo($isStacked || $isAuthRoute);
    $logoSrc = $resolved['url'] ?? asset('images/housing365-internal-logo.jpg');
    $logoAlt = $resolved['name'] ?? 'Housing365';
    $imgHeight = $height ?? ($isStacked ? '112px' : ($isDark ? '34px' : '54px'));
@endphp

@if($isStacked)
    <span data-logo-id="{{ $resolved['id'] ?? 'stacked-emblem' }}" style="display: inline-flex; flex-direction: column; align-items: center; gap: 0.45rem; user-select: none;">
        <img
            src="{{ $logoSrc }}"
            alt="{{ $logoAlt }}"
            style="height: {{ $imgHeight }}; width: auto; max-width: 100%; object-fit: contain; display: block; border-radius: 0.75rem; background: #FFFFFF;"
        >
        @if($badge)
            <span style="font-size: 0.68rem; font-weight: 800; letter-spacing: 0.1em; text-transform: uppercase; padding: 0.22rem 0.65rem; border-radius: 9999px; background: rgba(0, 174, 239, 0.12); color: #03234B; border: 1px solid rgba(0, 174, 239, 0.3);">
                {{ $badge }}
            </span>
        @endif
    </span>
@else
    <span data-logo-id="{{ $resolved['id'] ?? 'stacked-emblem' }}" style="display: inline-flex; align-items: center; gap: 0.6rem; user-select: none;">
        @if($isDark)
            <span style="display: inline-flex; align-items: center; justify-content: center; background: #FFFFFF; padding: 3px 7px; border-radius: 0.5rem; box-shadow: 0 1px 4px rgba(0, 0, 0, 0.18);">
                <img
                    src="{{ $logoSrc }}"
                    alt="{{ $logoAlt }}"
                    style="height: {{ $imgHeight }}; width: auto; object-fit: contain; display: block;"
                >
            </span>
        @else
            <img
                src="{{ $logoSrc }}"
                alt="{{ $logoAlt }}"
                style="height: {{ $imgHeight }}; width: auto; object-fit: contain; display: block; border-radius: 0.5rem;"
            >
        @endif
        @if($badge)
            <span style="font-size: 0.65rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; padding: 0.2rem 0.55rem; border-radius: 9999px; background: {{ $isDark ? 'rgba(0, 174, 239, 0.22)' : 'rgba(0, 174, 239, 0.12)' }}; color: {{ $isDark ? '#38BDF8' : '#03234B' }}; border: 1px solid rgba(0, 174, 239, 0.3);">
                {{ $badge }}
            </span>
        @endif
    </span>
@endif
