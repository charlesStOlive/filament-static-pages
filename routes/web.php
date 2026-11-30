<?php

use CharlesStOlive\FilamentStaticPages\Http\Controllers\PreviewBlockController;
use CharlesStOlive\FilamentStaticPages\Livewire\ConstructionPage;
use CharlesStOlive\FilamentStaticPages\Livewire\HomePage;
use CharlesStOlive\FilamentStaticPages\Livewire\StaticPage;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Illuminate\Support\Facades\Route;

// Les pages du front : dans chaque langue quand le multilingue est activé (/pages/x et /en/pages/x, / et /en),
// une seule fois sinon. Voir Support\Localization.
Localization::routes(function () {
    $middleware = config('filament-static-pages.route.middleware', ['web']);

    if (config('filament-static-pages.route.use_static_page_as_home_page', true)) {
        Route::middleware($middleware)
            ->get('/', HomePage::class)
            ->name('home');
    }

    if (config('filament-static-pages.route.use_construction_page', true)) {
        Route::middleware($middleware)
            ->get('/construction', ConstructionPage::class)
            ->name('construction');
    }

    if (config('filament-static-pages.route.enabled', true)) {
        Route::middleware($middleware)
            ->get(
                trim(config('filament-static-pages.route.prefix', 'pages'), '/').'/{slug}',
                StaticPage::class
            )
            ->where('slug', '[a-zA-Z0-9\-_]+')
            ->name(config('filament-static-pages.route.name', 'page'));
    }
});

Route::middleware([
    'web',
    'auth',
    'signed',
])
    ->get('/filament-static-pages/preview/block/{key}', PreviewBlockController::class)
    ->name('filament-static-pages.preview.block');
