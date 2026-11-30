{{-- Styles : resources/css/filament-static-pages.css (asset Filament du plugin), sans dépendre du thème du panel. --}}
@php
    $settings = filament_static_pages_settings();
    $title = \CharlesStOlive\FilamentStaticPages\Support\Localization::text($settings?->construction['titre'] ?? null) ?: 'Site en maintenance';
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="fi-sp-construction">
            {{-- Icône et titre --}}
            <div class="fi-sp-construction-status">
                @if ($this->isActive)
                    <x-heroicon-s-exclamation-triangle class="fi-sp-construction-icon fi-sp-construction-icon--on" />
                @else
                    <x-heroicon-s-check-circle class="fi-sp-construction-icon fi-sp-construction-icon--off" />
                @endif

                <div>
                    <h3 class="fi-sp-construction-title">Mode Construction</h3>
                    <p class="fi-sp-construction-text">
                        @if ($this->isActive)
                            <span class="fi-sp-construction-state fi-sp-construction-state--on">Activé</span>
                            - {{ $title }}
                        @else
                            <span class="fi-sp-construction-state fi-sp-construction-state--off">Désactivé</span>
                            - Site accessible à tous
                        @endif
                    </p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="fi-sp-construction-actions">
                <x-filament::button
                    wire:click="toggleConstruction"
                    :color="$this->isActive ? 'warning' : 'success'"
                    :icon="$this->isActive ? 'heroicon-m-x-mark' : 'heroicon-m-wrench-screwdriver'"
                    size="sm"
                >
                    {{ $this->isActive ? 'Désactiver' : 'Activer' }}
                </x-filament::button>

                {{-- Lien vers les paramètres --}}
                @if (($settingsPage = config('filament-static-pages.filament.settings_page')) && $settingsPage::canAccess())
                    <x-filament::button
                        :href="$settingsPage::getUrl()"
                        tag="a"
                        color="gray"
                        size="sm"
                        outlined
                        icon="heroicon-m-cog-6-tooth"
                    >
                        Paramètres
                    </x-filament::button>
                @endif
            </div>
        </div>

        @if ($this->isActive)
            <div class="fi-sp-construction-alert">
                <x-heroicon-s-information-circle class="fi-sp-construction-alert-icon" />
                <div>
                    <p class="fi-sp-construction-alert-title">Attention : Le site affiche la page de maintenance</p>
                    <p class="fi-sp-construction-alert-text">Seuls les administrateurs connectés peuvent voir le site normal.</p>
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
