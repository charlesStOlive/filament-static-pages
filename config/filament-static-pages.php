<?php

use CharlesStOlive\FilamentStaticPages\Models\Page;
use CharlesStOlive\FilamentStaticPages\RichEditor\Plugins\OrderedListPlugin;
use CharlesStOlive\FilamentStaticPages\RichEditor\Plugins\PageLinkPlugin;

return [
    'table_name' => 'cms_pages',

    'model' => Page::class,

    'route' => [
        'enabled' => true,
        'prefix' => 'pages',
        'name' => 'page',
        'middleware' => ['web'],
        'use_static_page_as_home_page' => true,
        'use_construction_page' => true,
    ],

    'front' => [
        'layout' => 'layouts.front',
        'view' => 'filament-static-pages::livewire.static-page',
        // Le composant Alpine racine de l'aperçu des blocs dans le B.O. (celui du kit vitrine) ; null : aucun.
        'alpine_root' => 'frontApp()',
    ],

    /*
    |--------------------------------------------------------------------------
    | Multilingue
    |--------------------------------------------------------------------------
    |
    | Désactivé : une seule langue, comme avant. Activé, avec
    | charlesstolive/livewire-localization (langues : config/livewire-localization.php)
    | et charlesstolive/filament-front-localization :
    | - le titre, le SEO et les textes des blocs ont une valeur par langue
    |   (pastilles [FR] [EN] dans le B.O.), une langue vide reprend la langue
    |   par défaut ;
    | - les routes existent dans chaque langue, la langue par défaut sans
    |   préfixe : /pages/x et /en/pages/x, / et /en ;
    | - le slug est commun aux langues.
    | Un site existant qui passe au multilingue publie d'abord la migration
    | localize_cms_pages_table (filament-static-pages:install --localized).
    |
    */
    'localization' => [
        'enabled' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Liens des blocs
    |--------------------------------------------------------------------------
    |
    | routes : les pages de l'application que les boutons et les cartes
    | peuvent viser, nom de route => libellé dans le B.O. Une route qui existe
    | dans chaque langue (Route::localized) est donnée dans la langue de la page.
    | Exemple : 'filament.admin.auth.login' => 'Connexion au B.O.'
    |
    */
    'links' => [
        'routes' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation front
    |--------------------------------------------------------------------------
    |
    | Ces vues sont celles de l'application finale.
    | Le plugin leur injectera :
    | - $headerPages
    | - $footerPages
    | - $siteLogo
    |
    */
    'navigation' => [
        'enabled' => true,

        'views' => [
            'layouts.front',
            'partials.header',
            'partials.footer',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Settings de l'application hôte
    |--------------------------------------------------------------------------
    |
    */
    'settings' => [
        'class' => \App\Settings\AdminSettings::class,
        'logo_key' => 'logo',
    ],

    'filament' => [
        'register_resource' => true,
        'navigation_group' => 'CMS',
        'navigation_label' => 'Pages',
        'navigation_icon' => 'heroicon-o-rectangle-stack',
        'settings_page' => null, // e.g. \App\Filament\Pages\AdminSettingsPage::class
    ],

    // Populated by: php artisan filament-static-pages:install
    'blocks' => [],

    // Populated by: php artisan filament-static-pages:install
    'sub_blocks' => [],

    'rich_editor' => [
        'plugins' => [
            PageLinkPlugin::class,
            OrderedListPlugin::class,
        ],
    ],
];
