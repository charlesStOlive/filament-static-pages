<?php

namespace CharlesStOlive\FilamentStaticPages\Livewire\Concerns;

use CharlesStOlive\FilamentStaticPages\Filament\Resources\Pages\PageResource;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Illuminate\Http\Exceptions\HttpResponseException;

trait HandlesConstructionMode
{
    /**
     * Mode construction actif : les visiteurs vont sur la page de construction (dans leur langue), seuls les
     * utilisateurs connectés autorisés à lister les pages voient le site. Sans réglages, ou sans page de construction,
     * rien n'est bloqué.
     */
    protected function checkConstruction(): void
    {
        $settings = filament_static_pages_settings();

        if (! $settings || ! config('filament-static-pages.route.use_construction_page', true)) {
            return;
        }

        $construction = data_get($settings, 'construction');

        if (($construction['activate'] ?? false) && ! (auth()->check() && PageResource::canViewAny())) {
            throw new HttpResponseException(redirect()->to(Localization::route('construction')));
        }
    }
}
