<?php

namespace CharlesStOlive\FilamentStaticPages;

use CharlesStOlive\FilamentStaticPages\Blocks\SubBlockRegistry;
use CharlesStOlive\FilamentStaticPages\Commands\InstallCommand;
use CharlesStOlive\FilamentStaticPages\Support\Localization;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentStaticPagesServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-static-pages')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->hasRoute('web')
            ->hasMigration('create_cms_pages_table')
            ->hasCommand(InstallCommand::class);
    }

    public function packageBooted(): void
    {
        // Namespace 'filament-static-pages' → resources/views
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'filament-static-pages');

        // <x-filament-static-pages::locale-switcher />, <x-filament-static-pages::alternate-links />
        Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'filament-static-pages');

        Localization::assertInstalled();

        // Les vues du plugin dans le B.O. (aperçu des blocs, widget du mode construction) ont leur propre feuille : le
        // thème du panel de l'application n'a pas à scanner le plugin. Publiée par `php artisan filament:assets`.
        FilamentAsset::register([
            Css::make('filament-static-pages', __DIR__ . '/../resources/css/filament-static-pages.css'),
        ], 'charlesstolive/filament-static-pages');

        // Register sub-blocks from config
        foreach (config('filament-static-pages.sub_blocks', []) as $class) {
            SubBlockRegistry::register($class);
        }

        // Injecte $headerPages, $footerPages et $siteLogo dans les vues front configurées
        $this->shareNavigationData();

        // Publish front assets (css, js) — preserves subdirectory structure
        $this->publishes([
            __DIR__ . '/../stubs/css' => resource_path('css'),
            __DIR__ . '/../stubs/js'  => resource_path('js'),
        ], 'filament-static-pages-assets');

        // Publish front views stubs
        $this->publishes([
            __DIR__ . '/../stubs/views' => resource_path('views'),
        ], 'filament-static-pages-views');
    }

    private function shareNavigationData(): void
    {
        if (! config('filament-static-pages.navigation.enabled', true)) {
            return;
        }

        $views = config('filament-static-pages.navigation.views', []);

        if (empty($views)) {
            return;
        }

        View::composer($views, function ($view) {
            $pageModel = config('filament-static-pages.model');

            if (! $pageModel || ! class_exists($pageModel)) {
                $view->with([
                    'headerPages' => collect(),
                    'footerPages' => collect(),
                    'siteLogo' => null,
                ]);

                return;
            }

            static $headerPages = null;
            static $footerPages = null;
            static $siteLogo = null;
            static $siteLogoResolved = false;

            // Les pages et le logo sont lus une fois ; la langue (titre des pages, logo par langue) se choisit à chaque
            // rendu : $page->localizedTitle() dans les vues, Localization::pick() pour le logo.

            $headerPages ??= $pageModel::query()
                ->where('is_in_header', true)
                ->where('status', 'published')
                ->orderBy('order', 'asc')
                ->get(['titre', 'slug']);

            $footerPages ??= $pageModel::query()
                ->where('is_in_footer', true)
                ->where('status', 'published')
                ->orderBy('order', 'asc')
                ->get(['titre', 'slug']);

            if (! $siteLogoResolved) {
                $siteLogo = $this->resolveSiteLogo();
                $siteLogoResolved = true;
            }

            $view->with([
                'headerPages' => $headerPages,
                'footerPages' => $footerPages,
                'siteLogo' => Localization::pick($siteLogo),
            ]);
        });
    }

    private function resolveSiteLogo(): mixed
    {
        $settingsClass = config('filament-static-pages.settings.class');

        if (! $settingsClass || ! class_exists($settingsClass)) {
            return null;
        }

        $settings = app($settingsClass);

        return data_get(
            $settings,
            config('filament-static-pages.settings.logo_key', 'logo')
        );
    }
}
