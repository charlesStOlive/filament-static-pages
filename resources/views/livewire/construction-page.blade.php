@php
    use CharlesStOlive\FilamentStaticPages\Support\Localization;

    // Les réglages du site : le logo et les textes de construction peuvent être par langue (multilingue activé),
    // l'email et le téléphone n'existent que sur les sites qui les ont.
    $settings = filament_static_pages_settings();
    $construction = data_get($settings, 'construction', []);
    $logo = Localization::pick(data_get($settings, config('filament-static-pages.settings.logo_key', 'logo')));
    $email = data_get($settings, 'email');
    $telephone = data_get($settings, 'telephone');
@endphp

<div class="bg-white p-8 rounded-lg shadow-lg text-center max-w-md w-full">
    {{-- Logo si disponible --}}
    @if ($logo)
        <div class="mb-6">
            <img src="{{ Storage::url($logo) }}" alt="Logo" class="h-16 mx-auto">
        </div>
    @endif

    {{-- Titre de maintenance --}}
    <h1 class="text-2xl font-bold text-gray-800 mb-4">
        {{ Localization::text($construction['titre'] ?? null) ?: 'Site en maintenance' }}
    </h1>

    {{-- Description --}}
    <p class="text-gray-600 mb-6 leading-relaxed">
        {{ Localization::text($construction['description'] ?? null) ?: 'Nous travaillons actuellement sur notre site.' }}
    </p>

    {{-- Informations de contact --}}
    @if ($email || $telephone)
        <div class="text-sm text-gray-500 space-y-1">
            <p class="font-medium">{{ __('filament-static-pages::front.construction.contact') }}</p>
            @if ($email)
                <p>{{ $email }}</p>
            @endif
            @if ($telephone)
                <p>{{ $telephone }}</p>
            @endif
        </div>
    @endif
</div>
