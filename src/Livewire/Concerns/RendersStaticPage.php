<?php

namespace CharlesStOlive\FilamentStaticPages\Livewire\Concerns;

/**
 * Le rendu commun de la page d'accueil et des pages : la vue des blocs dans le layout du front, avec le titre et le SEO
 * dans la langue de la page (Support\Localization). Le layout reçoit aussi la page elle-même (`$staticPage`).
 */
trait RendersStaticPage
{
    public function render()
    {
        return view(config('filament-static-pages.front.view', 'filament-static-pages::livewire.static-page'))
            ->layout(config('filament-static-pages.front.layout', 'layouts.front'), [
                'hasForm' => $this->page->has_form,
                'metaDescription' => $this->page->localizedMetaDescription(),
                'metaKeywords' => $this->page->localizedMetaKeywords(),
                'staticPage' => $this->page,
            ])
            ->title($this->page->localizedTitle());
    }
}
