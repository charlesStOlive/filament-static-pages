{{--
    Le sélecteur de langue d'une page du front : la même page dans chaque langue (routes par langue,
    livewire-localization). Rien quand le multilingue est désactivé ou que la page n'existe pas dans chaque langue.

    <x-filament-static-pages::locale-switcher />
    <x-filament-static-pages::locale-switcher class="text-white" active-class="font-bold underline" :short="false" />

    short : le code (FR, EN) plutôt que le nom de la langue (Français, English).
--}}
@props([
    'activeClass' => 'font-semibold underline underline-offset-4',
    'linkClass' => 'hover:underline underline-offset-4',
    'short' => true,
])

@php
    use CharlesStOlive\FilamentStaticPages\Support\Localization;

    $alternates = Localization::alternates();
    $names = Localization::locales();
    $current = Localization::currentLocale();
@endphp

@if (count($alternates) > 1)
    <nav {{ $attributes->class(['flex items-center gap-3 text-sm']) }}
        aria-label="{{ __('filament-static-pages::front.locale_switcher.label') }}">
        @foreach ($alternates as $code => $url)
            @if ($code === $current)
                <span class="{{ $activeClass }}" aria-current="true" lang="{{ str_replace('_', '-', $code) }}"
                    title="{{ $names[$code] ?? $code }}">{{ $short ? strtoupper($code) : $names[$code] ?? $code }}</span>
            @else
                <a href="{{ $url }}" class="{{ $linkClass }}" hreflang="{{ str_replace('_', '-', $code) }}"
                    lang="{{ str_replace('_', '-', $code) }}"
                    title="{{ $names[$code] ?? $code }}">{{ $short ? strtoupper($code) : $names[$code] ?? $code }}</a>
            @endif
        @endforeach
    </nav>
@endif
