{{--
    Dans le <head> : la même page dans les autres langues, pour les moteurs de recherche.
    <x-filament-static-pages::alternate-links />
--}}
@php
    use CharlesStOlive\FilamentStaticPages\Support\Localization;

    $alternates = Localization::alternates();
@endphp

@if (count($alternates) > 1)
    @foreach ($alternates as $code => $url)
        <link rel="alternate" hreflang="{{ str_replace('_', '-', $code) }}" href="{{ $url }}">
    @endforeach
    @isset($alternates[Localization::defaultLocale()])
        <link rel="alternate" hreflang="x-default" href="{{ $alternates[Localization::defaultLocale()] }}">
    @endisset
@endif
