<?php

namespace CharlesStOlive\FilamentStaticPages\Livewire;

use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Livewire\Component;

class ConstructionPage extends Component
{
    public function mount()
    {
        // Si le mode construction n'est pas activé, retour à l'accueil (dans la langue de la page).
        $construction = data_get(filament_static_pages_settings(), 'construction');

        if (! ($construction['activate'] ?? false)) {
            return redirect()->to(Localization::route('home'));
        }
    }

    public function render()
    {
        $construction = data_get(filament_static_pages_settings(), 'construction', []);

        return view('filament-static-pages::livewire.construction-page')
            ->layout('filament-static-pages::layouts.construction')
            ->title(Localization::text($construction['titre'] ?? null) ?: 'Site en maintenance');
    }
}
