<?php

namespace CharlesStOlive\FilamentStaticPages\Livewire;

use CharlesStOlive\FilamentStaticPages\Livewire\Concerns\HandlesConstructionMode;
use CharlesStOlive\FilamentStaticPages\Livewire\Concerns\RendersStaticPage;
use Livewire\Component;

class HomePage extends Component
{
    use HandlesConstructionMode;
    use RendersStaticPage;

    public mixed $page;

    public string $slug;

    public function mount($slug = 'home')
    {
        $this->checkConstruction();

        $this->slug = $slug;

        $model = config('filament-static-pages.model');

        // La page d'accueil publiée ; un brouillon n'est jamais servi au public.
        $this->page = $model::where('is_homepage', true)->where('status', 'published')->first();

        if (! $this->page) {
            abort(404, "Page '{$slug}' non trouvée");
        }
    }
}
